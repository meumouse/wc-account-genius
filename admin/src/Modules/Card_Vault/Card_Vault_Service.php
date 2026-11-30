<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

use MeuMouse\Account_Genius\Core\Logger;
use MeuMouse\Account_Genius\Customer\Notifications_Service;
use MeuMouse\Account_Genius\Settings\Repository;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * The card vault of a customer: setup, unlock (with attempt limits), cards, password change and
 * reset. Card numbers never reach this class: the browser sends ciphertexts and the metadata the
 * panel lists (brand, last digits, expiry, nickname). See docs/PLANO-COFRE-CARTOES.md.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Card_Vault_Service {

	/**
	 * Wrong passwords in a row before a 15 minute lock.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const SHORT_LOCK_FAILURES = 5;

	/**
	 * Wrong passwords in 24 hours before a 24 hour lock (and an e-mail to the customer).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const LONG_LOCK_FAILURES = 10;

	/**
	 * Lowest PBKDF2 iteration count accepted from the browser.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MIN_ITERATIONS = 100000;

	/**
	 * Transient prefix of reset codes (sent by e-mail to reset a vault without the account password).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private const RESET_CODE = 'account_genius_vault_reset_';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository            $settings Settings.
	 * @param Vault_Repository      $vaults Stored vaults.
	 * @param Vault_Crypto          $crypto Server cryptography.
	 * @param Notifications_Service $notifications Panel notifications.
	 * @param Logger                $logger Logger (never receives key material).
	 */
	public function __construct(
		private Repository $settings,
		private Vault_Repository $vaults,
		private Vault_Crypto $crypto,
		private Notifications_Service $notifications,
		private Logger $logger
	) {}

	/**
	 * Whether customers can use the vault: the merchant accepted the terms, the site runs over HTTPS
	 * (or is a local environment) and libsodium is available.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_ready(): bool {
		return '' === $this->unavailable_reason();
	}

	/**
	 * Why the vault is off for customers ('' when it is on).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function unavailable_reason(): string {
		if ( ! $this->crypto->is_supported() ) {
			return __( 'The server has no libsodium, which the card vault needs to protect its keys.', 'wc-account-genius' );
		}

		if ( ! is_ssl() && 'local' !== wp_get_environment_type() ) {
			return __( 'The card vault needs the store to run over HTTPS.', 'wc-account-genius' );
		}

		if ( ! (bool) $this->settings->get( Card_Vault_Module::ID, 'acknowledged', false ) ) {
			return __( 'Open "Configure" and accept the terms of the card vault to offer it to your customers.', 'wc-account-genius' );
		}

		return '';
	}

	/**
	 * Whether the vault key comes from wp-config.php.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function key_in_config(): bool {
		return $this->crypto->key_in_config();
	}

	/**
	 * The customer's vault as the panel sees it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array
	 */
	public function state( int $user_id ): array {
		$vault      = $this->vaults->get( $user_id );
		$configured = null !== $vault && is_array( $vault['wrapped_dek'] );
		$cards      = $configured ? array_values( array_map( array( $this, 'shape_card' ), $vault['cards'] ) ) : array();

		usort( $cards, fn( $a, $b ) => array( $b['last_used'] ?? 0, $b['created'] ) <=> array( $a['last_used'] ?? 0, $a['created'] ) );

		return array(
			'ready'        => $this->is_ready(),
			'configured'   => $configured,
			'kdf'          => $configured ? array( 'salt' => $vault['salt'], 'iterations' => (int) $vault['iterations'] ) : null,
			'cards'        => $cards,
			'locked_until' => $configured && (int) $vault['locked_until'] > time() ? (int) $vault['locked_until'] : null,
			'max_cards'    => $this->max_cards(),
		);
	}

	/**
	 * Start a vault: keep the verifier of the password and hand the browser the server share, which
	 * it needs to wrap the vault key. `commit()` confirms it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $auth_hash Auth hash (base64).
	 * @param string $salt PBKDF2 salt (base64).
	 * @param int    $iterations PBKDF2 iterations.
	 * @return array|WP_Error `server_share` (base64).
	 */
	public function setup( int $user_id, string $auth_hash, string $salt, int $iterations ): array|WP_Error {
		$ready = $this->ensure_ready();

		if ( is_wp_error( $ready ) ) {
			return $ready;
		}

		$existing = $this->vaults->get( $user_id );

		if ( null !== $existing && is_array( $existing['wrapped_dek'] ) ) {
			return new WP_Error( 'account_genius_vault_exists', __( 'You already have a card vault.', 'wc-account-genius' ), array( 'status' => 409 ) );
		}

		if ( null === $this->bytes( $auth_hash, 32, 32 ) || null === $this->bytes( $salt, 16, 64 ) || $iterations < self::MIN_ITERATIONS || $iterations > 10000000 ) {
			return $this->invalid();
		}

		$share = $this->crypto->new_share();
		$vault = array_merge( $this->vaults->defaults(), array(
			'salt'       => $salt,
			'iterations' => $iterations,
			'verifier'   => $this->crypto->verifier( $user_id, $auth_hash ),
			'share'      => $share['sealed'],
		) );

		$this->vaults->save( $user_id, $vault );

		return array( 'server_share' => base64_encode( $share['raw'] ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary key share, not obfuscation.
	}

	/**
	 * Confirm a vault started with `setup()`: store the wrapped key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $auth_hash Auth hash (base64), proving it is the same password.
	 * @param mixed  $wrapped_dek Wrapped vault key (`iv`, `data`).
	 * @return array|WP_Error The state with a vault `session`.
	 */
	public function commit( int $user_id, string $auth_hash, $wrapped_dek ): array|WP_Error {
		$vault = $this->vaults->get( $user_id );

		if ( null === $vault ) {
			return $this->missing();
		}

		if ( is_array( $vault['wrapped_dek'] ) ) {
			return new WP_Error( 'account_genius_vault_exists', __( 'You already have a card vault.', 'wc-account-genius' ), array( 'status' => 409 ) );
		}

		$wrapped = $this->sealed( $wrapped_dek, 48, 48 );

		if ( null === $wrapped || ! $this->crypto->matches( $user_id, $vault['verifier'], $auth_hash ) ) {
			return $this->invalid();
		}

		$vault['wrapped_dek'] = $wrapped;
		$vault['created']     = time();

		$this->vaults->save( $user_id, $vault );

		/**
		 * A customer created a card vault.
		 *
		 * @since 3.0.0
		 * @param int $user_id Customer.
		 */
		do_action( 'Account_Genius/Card_Vault/Created', $user_id );

		return array_merge( $this->state( $user_id ), array( 'session' => $this->session( $user_id ) ) );
	}

	/**
	 * Check the password and release what the browser needs to open the cards.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $auth_hash Auth hash (base64).
	 * @return array|WP_Error `server_share`, `wrapped_dek`, `session` and the state.
	 */
	public function unlock( int $user_id, string $auth_hash ): array|WP_Error {
		$vault = $this->configured( $user_id );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		$checked = $this->check_password( $user_id, $vault, $auth_hash );

		if ( is_wp_error( $checked ) ) {
			return $checked;
		}

		$share = $this->crypto->open_share( (string) $vault['share'] );

		if ( null === $share ) {
			$this->logger->error( 'Card vault: the server share could not be opened (was the vault key changed?).', array( 'user_id' => $user_id ) );

			return new WP_Error( 'account_genius_vault_key_mismatch', __( 'Your card vault can no longer be opened on this store. Reset it to start again.', 'wc-account-genius' ), array( 'status' => 500 ) );
		}

		return array_merge( $this->state( $user_id ), array(
			'server_share' => base64_encode( $share ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary key share, not obfuscation.
			'wrapped_dek'  => $vault['wrapped_dek'],
			'session'      => $this->session( $user_id ),
		) );
	}

	/**
	 * Save a card the browser encrypted.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $session Vault session.
	 * @param array  $input `id`, `sealed`, `brand`, `last4`, `exp_month`, `exp_year`, `nickname`.
	 * @return array|WP_Error The state.
	 */
	public function add_card( int $user_id, string $session, array $input ): array|WP_Error {
		$vault = $this->writable( $user_id, $session );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		if ( count( $vault['cards'] ) >= $this->max_cards() ) {
			/* translators: %d: maximum number of cards. */
			return new WP_Error( 'account_genius_vault_full', sprintf( _n( 'You can save up to %d card.', 'You can save up to %d cards.', $this->max_cards(), 'wc-account-genius' ), $this->max_cards() ), array( 'status' => 422 ) );
		}

		$id = strtolower( (string) ( $input['id'] ?? '' ) );

		if ( ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id ) || isset( $vault['cards'][ $id ] ) ) {
			return $this->invalid();
		}

		$card = $this->card_fields( $input, true );

		if ( is_wp_error( $card ) ) {
			return $card;
		}

		$vault['cards'][ $id ] = array_merge( $card, array( 'id' => $id, 'created' => time(), 'last_used' => null ) );

		$this->vaults->save( $user_id, $vault );

		$shape = $this->shape_card( $vault['cards'][ $id ] );

		$this->notify( $user_id, 'card_added', $shape );

		/**
		 * A card was saved in a customer's vault (metadata only: the number is never on the server).
		 *
		 * @since 3.0.0
		 * @param array $card Brand, last digits, expiry, nickname.
		 * @param int   $user_id Customer.
		 */
		do_action( 'Account_Genius/Card_Vault/Card_Added', array_diff_key( $shape, array( 'sealed' => true ) ), $user_id );

		return $this->state( $user_id );
	}

	/**
	 * Change a card: a new ciphertext (with its metadata) or only the nickname.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $session Vault session.
	 * @param string $id Card id.
	 * @param array  $input Fields to change.
	 * @return array|WP_Error The state.
	 */
	public function update_card( int $user_id, string $session, string $id, array $input ): array|WP_Error {
		$vault = $this->writable( $user_id, $session );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		if ( ! isset( $vault['cards'][ $id ] ) ) {
			return $this->card_missing();
		}

		$card = $vault['cards'][ $id ];

		if ( isset( $input['sealed'] ) ) {
			$fields = $this->card_fields( $input, true );

			if ( is_wp_error( $fields ) ) {
				return $fields;
			}

			$card = array_merge( $card, $fields );
		} elseif ( array_key_exists( 'nickname', $input ) ) {
			$card['nickname'] = $this->nickname( $input['nickname'] );
		}

		$vault['cards'][ $id ] = $card;

		$this->vaults->save( $user_id, $vault );

		return $this->state( $user_id );
	}

	/**
	 * Delete a card.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $session Vault session.
	 * @param string $id Card id.
	 * @return array|WP_Error The state.
	 */
	public function delete_card( int $user_id, string $session, string $id ): array|WP_Error {
		$vault = $this->writable( $user_id, $session );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		if ( ! isset( $vault['cards'][ $id ] ) ) {
			return $this->card_missing();
		}

		unset( $vault['cards'][ $id ] );

		$this->vaults->save( $user_id, $vault );

		return $this->state( $user_id );
	}

	/**
	 * Note that a card was used at checkout (cards used last come first).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $session Vault session.
	 * @param string $id Card id.
	 * @return array|WP_Error The state.
	 */
	public function mark_used( int $user_id, string $session, string $id ): array|WP_Error {
		$vault = $this->writable( $user_id, $session );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		if ( ! isset( $vault['cards'][ $id ] ) ) {
			return $this->card_missing();
		}

		$vault['cards'][ $id ]['last_used'] = time();

		$this->vaults->save( $user_id, $vault );

		return $this->state( $user_id );
	}

	/**
	 * Change the vault password: the browser sends the new salt, verifier input and the same vault
	 * key wrapped under the new password (the cards don't change).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $session Vault session.
	 * @param array  $input `auth_hash` (current), `new_auth_hash`, `salt`, `iterations`, `wrapped_dek`.
	 * @return array|WP_Error The state with a new `session`.
	 */
	public function change_password( int $user_id, string $session, array $input ): array|WP_Error {
		$vault = $this->writable( $user_id, $session );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		$checked = $this->check_password( $user_id, $vault, (string) ( $input['auth_hash'] ?? '' ) );

		if ( is_wp_error( $checked ) ) {
			return $checked;
		}

		$vault      = $checked;
		$new_hash   = (string) ( $input['new_auth_hash'] ?? '' );
		$salt       = (string) ( $input['salt'] ?? '' );
		$iterations = (int) ( $input['iterations'] ?? 0 );
		$wrapped    = $this->sealed( $input['wrapped_dek'] ?? null, 48, 48 );

		if ( null === $this->bytes( $new_hash, 32, 32 ) || null === $this->bytes( $salt, 16, 64 ) || $iterations < self::MIN_ITERATIONS || $iterations > 10000000 || null === $wrapped ) {
			return $this->invalid();
		}

		$vault['salt']        = $salt;
		$vault['iterations']  = $iterations;
		$vault['verifier']    = $this->crypto->verifier( $user_id, $new_hash );
		$vault['wrapped_dek'] = $wrapped;

		$this->vaults->save( $user_id, $vault );
		$this->notify( $user_id, 'password_changed' );

		return array_merge( $this->state( $user_id ), array( 'session' => $this->session( $user_id ) ) );
	}

	/**
	 * E-mail a code that resets the vault, for customers who don't know their account password
	 * (accounts created with Google or WhatsApp).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array|WP_Error `sent` and the masked address.
	 */
	public function send_reset_code( int $user_id ): array|WP_Error {
		$user = get_userdata( $user_id );

		if ( ! $user || null === $this->vaults->get( $user_id ) ) {
			return $this->missing();
		}

		$code = (string) random_int( 100000, 999999 );

		set_transient( self::RESET_CODE . $user_id, wp_hash( $user_id . '|' . $code, 'nonce' ), 15 * MINUTE_IN_SECONDS );

		$sent = $this->mail(
			$user,
			__( 'Code to reset your card vault', 'wc-account-genius' ),
			/* translators: %s: six-digit code. */
			sprintf( __( 'Your code to reset the card vault is %s. It expires in 15 minutes. Resetting deletes the saved cards. If you did not ask for it, ignore this e-mail.', 'wc-account-genius' ), $code )
		);

		if ( ! $sent ) {
			return new WP_Error( 'account_genius_mail_failed', __( 'The e-mail could not be sent. Try again later.', 'wc-account-genius' ), array( 'status' => 500 ) );
		}

		return array( 'sent' => true, 'email' => $this->mask_email( $user->user_email ) );
	}

	/**
	 * Reset the vault (password forgotten): delete the key material and every card. Requires the
	 * account password or an e-mailed code.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $password Account password ('' to use the code).
	 * @param string $code E-mailed code.
	 * @return array|WP_Error The state (no vault).
	 */
	public function reset( int $user_id, string $password, string $code ): array|WP_Error {
		$user = get_userdata( $user_id );

		if ( ! $user || null === $this->vaults->get( $user_id ) ) {
			return $this->missing();
		}

		if ( '' !== $password ) {
			$allowed = wp_check_password( $password, $user->user_pass, $user_id );
		} else {
			$stored  = (string) get_transient( self::RESET_CODE . $user_id );
			$allowed = '' !== $stored && '' !== $code && hash_equals( $stored, wp_hash( $user_id . '|' . preg_replace( '/\D/', '', $code ), 'nonce' ) );
		}

		if ( ! $allowed ) {
			return new WP_Error( 'account_genius_vault_reset_denied', '' !== $password ? __( 'Your account password is incorrect.', 'wc-account-genius' ) : __( 'The code is invalid or has expired.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		delete_transient( self::RESET_CODE . $user_id );
		$this->vaults->delete( $user_id );
		$this->notify( $user_id, 'reset' );

		/**
		 * A customer reset their card vault (every card was deleted).
		 *
		 * @since 3.0.0
		 * @param int $user_id Customer.
		 */
		do_action( 'Account_Genius/Card_Vault/Reset', $user_id );

		return $this->state( $user_id );
	}

	/**
	 * Personal data exporter: the saved cards' metadata (never the ciphertexts).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail of the request.
	 * @return array{data: array, done: bool}
	 */
	public function export_personal_data( string $email ): array {
		$user  = get_user_by( 'email', $email );
		$vault = $user ? $this->vaults->get( $user->ID ) : null;
		$data  = array();

		foreach ( $vault['cards'] ?? array() as $card ) {
			$data[] = array(
				'group_id'    => 'account-genius-card-vault',
				'group_label' => __( 'Cards saved for checkout', 'wc-account-genius' ),
				'item_id'     => 'card-' . $card['id'],
				'data'        => array(
					array( 'name' => __( 'Brand', 'wc-account-genius' ), 'value' => (string) $card['brand'] ),
					array( 'name' => __( 'Last digits', 'wc-account-genius' ), 'value' => (string) $card['last4'] ),
					array( 'name' => __( 'Expiry', 'wc-account-genius' ), 'value' => sprintf( '%02d/%d', (int) $card['exp_month'], (int) $card['exp_year'] ) ),
					array( 'name' => __( 'Nickname', 'wc-account-genius' ), 'value' => (string) $card['nickname'] ),
				),
			);
		}

		return array( 'data' => $data, 'done' => true );
	}

	/**
	 * Personal data eraser: the whole vault.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail of the request.
	 * @return array{items_removed: bool, items_retained: bool, messages: array, done: bool}
	 */
	public function erase_personal_data( string $email ): array {
		$user    = get_user_by( 'email', $email );
		$removed = $user && $this->vaults->delete( $user->ID );

		return array( 'items_removed' => (bool) $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	/**
	 * Most cards a customer may save.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public function max_cards(): int {
		return max( 1, min( 20, (int) $this->settings->get( Card_Vault_Module::ID, 'max_cards', 5 ) ) );
	}

	/**
	 * Accepted brands (empty: any).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function brands(): array {
		return array_values( array_intersect( (array) $this->settings->get( Card_Vault_Module::ID, 'brands', array() ), array_keys( Card_Vault_Module::brands() ) ) );
	}

	/**
	 * Minutes a vault stays open in the browser (and a vault session lasts).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public function lock_minutes(): int {
		return max( 1, min( 60, (int) $this->settings->get( Card_Vault_Module::ID, 'lock_minutes', 10 ) ) );
	}

	/**
	 * A card as the panel gets it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $card Stored card.
	 * @return array
	 */
	private function shape_card( array $card ): array {
		$month = (int) $card['exp_month'];
		$year  = (int) $card['exp_year'];

		return array(
			'id'        => (string) $card['id'],
			'brand'     => (string) $card['brand'],
			'last4'     => (string) $card['last4'],
			'exp_month' => $month,
			'exp_year'  => $year,
			'expires'   => sprintf( '%02d/%s', $month, substr( (string) $year, -2 ) ),
			'expired'   => $this->expired( $month, $year ),
			'nickname'  => (string) ( $card['nickname'] ?? '' ),
			'created'   => (int) $card['created'],
			'last_used' => isset( $card['last_used'] ) ? (int) $card['last_used'] : null,
			'sealed'    => $card['sealed'],
		);
	}

	/**
	 * Validated card fields from a request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input Request fields.
	 * @param bool  $fresh Whether this is a new ciphertext (refuses expired cards).
	 * @return array|WP_Error
	 */
	private function card_fields( array $input, bool $fresh ): array|WP_Error {
		$sealed = $this->sealed( $input['sealed'] ?? null, 17, 4096 );
		$brand  = strtolower( (string) ( $input['brand'] ?? '' ) );
		$last4  = (string) ( $input['last4'] ?? '' );
		$month  = (int) ( $input['exp_month'] ?? 0 );
		$year   = (int) ( $input['exp_year'] ?? 0 );
		$brands = $this->brands();

		if ( null === $sealed || ! preg_match( '/^\d{4}$/', $last4 ) || $month < 1 || $month > 12 || $year < 2000 || $year > 2100 ) {
			return $this->invalid();
		}

		if ( ! array_key_exists( $brand, Card_Vault_Module::brands() ) ) {
			$brand = 'other';
		}

		if ( ! empty( $brands ) && ! in_array( $brand, $brands, true ) ) {
			return new WP_Error( 'account_genius_vault_brand', __( 'The store does not accept cards of this brand.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		if ( $fresh && $this->expired( $month, $year ) ) {
			return new WP_Error( 'account_genius_vault_card_expired', __( 'This card has expired.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		return array(
			'sealed'    => $sealed,
			'brand'     => $brand,
			'last4'     => $last4,
			'exp_month' => $month,
			'exp_year'  => $year,
			'nickname'  => $this->nickname( $input['nickname'] ?? '' ),
		);
	}

	/**
	 * A nickname ("Work card"), up to 40 characters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @return string
	 */
	private function nickname( $value ): string {
		return mb_substr( sanitize_text_field( is_scalar( $value ) ? (string) $value : '' ), 0, 40 );
	}

	/**
	 * Whether a card expired (cards work until the end of their month).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $month Month.
	 * @param int $year Year.
	 * @return bool
	 */
	private function expired( int $month, int $year ): bool {
		$now = (int) current_time( 'Y' ) * 12 + (int) current_time( 'n' );

		return $year * 12 + $month < $now;
	}

	/**
	 * Compare a password's auth hash, counting wrong ones: five in a row lock the vault for 15
	 * minutes, ten in 24 hours lock it for a day and warn the customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param array  $vault Vault.
	 * @param string $auth_hash Auth hash.
	 * @return array|WP_Error The vault (failures cleared), or why it refused.
	 */
	private function check_password( int $user_id, array $vault, string $auth_hash ): array|WP_Error {
		$now = time();

		if ( (int) $vault['locked_until'] > $now ) {
			return $this->locked( (int) $vault['locked_until'] );
		}

		if ( null !== $this->bytes( $auth_hash, 32, 32 ) && $this->crypto->matches( $user_id, (string) $vault['verifier'], $auth_hash ) ) {
			if ( $vault['failures'] || $vault['locked_until'] ) {
				$vault['failures']       = 0;
				$vault['failures_since'] = 0;
				$vault['locked_until']   = 0;

				$this->vaults->save( $user_id, $vault );
			}

			return $vault;
		}

		if ( (int) $vault['failures_since'] < $now - DAY_IN_SECONDS ) {
			$vault['failures']       = 0;
			$vault['failures_since'] = $now;
		}

		$vault['failures'] = (int) $vault['failures'] + 1;

		if ( $vault['failures'] >= self::LONG_LOCK_FAILURES ) {
			$vault['locked_until'] = $now + DAY_IN_SECONDS;
		} elseif ( 0 === $vault['failures'] % self::SHORT_LOCK_FAILURES ) {
			$vault['locked_until'] = $now + 15 * MINUTE_IN_SECONDS;
		}

		$this->vaults->save( $user_id, $vault );

		/**
		 * A wrong vault password was typed.
		 *
		 * @since 3.0.0
		 * @param int $user_id Customer.
		 * @param int $failures Wrong passwords in the last 24 hours.
		 */
		do_action( 'Account_Genius/Card_Vault/Unlock_Failed', $user_id, (int) $vault['failures'] );

		if ( (int) $vault['locked_until'] > $now ) {
			if ( $vault['failures'] >= self::LONG_LOCK_FAILURES ) {
				$this->notify( $user_id, 'locked' );
			}

			return $this->locked( (int) $vault['locked_until'] );
		}

		$remaining = self::SHORT_LOCK_FAILURES - $vault['failures'] % self::SHORT_LOCK_FAILURES;

		return new WP_Error(
			'account_genius_vault_wrong_password',
			/* translators: %d: attempts left before the vault locks. */
			sprintf( _n( 'Wrong vault password. %d attempt left before the vault locks for a while.', 'Wrong vault password. %d attempts left before the vault locks for a while.', $remaining, 'wc-account-genius' ), $remaining ),
			array( 'status' => 403, 'remaining' => $remaining )
		);
	}

	/**
	 * The configured vault, or why there is none.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array|WP_Error
	 */
	private function configured( int $user_id ): array|WP_Error {
		$ready = $this->ensure_ready();

		if ( is_wp_error( $ready ) ) {
			return $ready;
		}

		$vault = $this->vaults->get( $user_id );

		return null !== $vault && is_array( $vault['wrapped_dek'] ) ? $vault : $this->missing();
	}

	/**
	 * The configured vault when the vault session is valid.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $session Vault session.
	 * @return array|WP_Error
	 */
	private function writable( int $user_id, string $session ): array|WP_Error {
		$vault = $this->configured( $user_id );

		if ( is_wp_error( $vault ) ) {
			return $vault;
		}

		if ( ! $this->crypto->session_valid( $session, $user_id ) ) {
			return new WP_Error( 'account_genius_vault_session_expired', __( 'Your card vault was locked. Unlock it again to continue.', 'wc-account-genius' ), array( 'status' => 401 ) );
		}

		return $vault;
	}

	/**
	 * A vault session for writes, valid while the vault stays open in the browser.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array{token: string, expires: int}
	 */
	private function session( int $user_id ): array {
		return $this->crypto->session( $user_id, $this->lock_minutes() * MINUTE_IN_SECONDS );
	}

	/**
	 * Decoded base64 bytes when their length fits, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Base64.
	 * @param int   $min Shortest length in bytes.
	 * @param int   $max Longest length in bytes.
	 * @return string|null
	 */
	private function bytes( $value, int $min, int $max ): ?string {
		if ( ! is_string( $value ) || '' === $value || strlen( $value ) > 8192 ) {
			return null;
		}

		$bytes = base64_decode( $value, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- key material sent by the browser, not code.

		return false !== $bytes && strlen( $bytes ) >= $min && strlen( $bytes ) <= $max ? $bytes : null;
	}

	/**
	 * An AES-GCM output (`iv` of 12 bytes, `data` with the tag) when well formed, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @param int   $min Shortest data in bytes.
	 * @param int   $max Longest data in bytes.
	 * @return array{iv: string, data: string}|null
	 */
	private function sealed( $value, int $min, int $max ): ?array {
		if ( ! is_array( $value ) || null === $this->bytes( $value['iv'] ?? null, 12, 12 ) || null === $this->bytes( $value['data'] ?? null, $min, $max ) ) {
			return null;
		}

		return array( 'iv' => (string) $value['iv'], 'data' => (string) $value['data'] );
	}

	/**
	 * Tell the customer about a vault event in the panel and, when enabled, by e-mail.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $event card_added, password_changed, reset or locked.
	 * @param array  $card The card, for card_added.
	 * @return void
	 */
	private function notify( int $user_id, string $event, array $card = array() ): void {
		$messages = array(
			'card_added'       => array(
				__( 'Card saved in your vault', 'wc-account-genius' ),
				/* translators: 1: card brand, 2: last digits. */
				sprintf( __( 'Your %1$s card ending in %2$s was saved in your card vault. If it was not you, reset the vault and change your password.', 'wc-account-genius' ), Card_Vault_Module::brands()[ $card['brand'] ?? '' ] ?? __( 'credit', 'wc-account-genius' ), $card['last4'] ?? '' ),
				'info',
			),
			'password_changed' => array(
				__( 'Your vault password was changed', 'wc-account-genius' ),
				__( 'The password of your card vault was changed. If it was not you, reset the vault and change your account password.', 'wc-account-genius' ),
				'info',
			),
			'reset'            => array(
				__( 'Your card vault was reset', 'wc-account-genius' ),
				__( 'Your card vault and the cards saved in it were deleted. If it was not you, change your account password.', 'wc-account-genius' ),
				'warning',
			),
			'locked'           => array(
				__( 'Your card vault was locked', 'wc-account-genius' ),
				__( 'Too many wrong vault passwords were typed in the last 24 hours, so your card vault is locked for a day. If it was not you, change your account password.', 'wc-account-genius' ),
				'error',
			),
		);

		if ( ! isset( $messages[ $event ] ) ) {
			return;
		}

		[ $title, $text, $tone ] = $messages[ $event ];

		$this->notifications->push( $user_id, array(
			'type'  => 'card_vault',
			'title' => $title,
			'text'  => $text,
			'icon'  => 'lock',
			'tone'  => $tone,
		) );

		$user = get_userdata( $user_id );

		if ( $user && (bool) $this->settings->get( Card_Vault_Module::ID, 'notify_email', true ) ) {
			$this->mail( $user, $title, $text );
		}
	}

	/**
	 * Send an e-mail in the store's WooCommerce template.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param \WP_User $user Recipient.
	 * @param string   $subject Subject (also the heading).
	 * @param string   $text Plain text.
	 * @return bool
	 */
	private function mail( \WP_User $user, string $subject, string $text ): bool {
		if ( function_exists( 'WC' ) && WC() ) {
			$mailer = WC()->mailer();

			return (bool) $mailer->send( $user->user_email, $subject, $mailer->wrap_message( $subject, wpautop( esc_html( $text ) ) ) );
		}

		return wp_mail( $user->user_email, $subject, $text );
	}

	/**
	 * "a***@example.com".
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email Address.
	 * @return string
	 */
	private function mask_email( string $email ): string {
		[ $name, $domain ] = array_pad( explode( '@', $email, 2 ), 2, '' );

		return mb_substr( $name, 0, 1 ) . str_repeat( '*', max( 2, mb_strlen( $name ) - 1 ) ) . '@' . $domain;
	}

	/**
	 * Refusal when the vault is off for customers.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return true|WP_Error
	 */
	private function ensure_ready(): bool|WP_Error {
		return $this->is_ready() ? true : new WP_Error( 'account_genius_vault_unavailable', __( 'The card vault is not available in this store.', 'wc-account-genius' ), array( 'status' => 503 ) );
	}

	/**
	 * Locked vault error.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $until Unix time.
	 * @return WP_Error
	 */
	private function locked( int $until ): WP_Error {
		return new WP_Error(
			'account_genius_vault_locked',
			/* translators: %s: date and time. */
			sprintf( __( 'Your card vault is locked after too many wrong passwords. Try again after %s.', 'wc-account-genius' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $until ) ),
			array( 'status' => 423, 'locked_until' => $until )
		);
	}

	/**
	 * No vault error.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function missing(): WP_Error {
		return new WP_Error( 'account_genius_vault_missing', __( 'You have no card vault yet.', 'wc-account-genius' ), array( 'status' => 404 ) );
	}

	/**
	 * Unknown card error.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function card_missing(): WP_Error {
		return new WP_Error( 'account_genius_not_found', __( 'Card not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
	}

	/**
	 * Malformed key material error (never a legitimate panel request).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function invalid(): WP_Error {
		return new WP_Error( 'account_genius_vault_invalid', __( 'The card vault could not process this request. Reload the page and try again.', 'wc-account-genius' ), array( 'status' => 400 ) );
	}
}
