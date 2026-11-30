<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Frontend\Preview;
use MeuMouse\Account_Genius\Modules\Abstract_Module;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Card_Add;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Card_Delete;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Card_Update;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Card_Used;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Commit;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Get;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Password;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Reset;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Reset_Code;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Setup;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Card_Vault_Unlock;

defined( 'ABSPATH' ) || exit;

/**
 * Card vault: customers save cards in the panel and the checkout fills the payment fields with them.
 * Cards are encrypted in the browser with a key that needs the customer's vault password and a
 * share the server releases only after checking it (Vault_Crypto); the security code is never
 * saved. Off by default, and offered to customers only after the merchant accepts the terms.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Card_Vault_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'card_vault';

	/**
	 * Card brands the vault knows (ids of WooCommerce's `card_type`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	public static function brands(): array {
		/**
		 * Filter the card brands of the vault (id => label). Ids match the brand detection of
		 * app/src/shared/cards/brands.ts.
		 *
		 * @since 3.0.0
		 * @param array<string, string> $brands Brands.
		 */
		return (array) apply_filters( 'Account_Genius/Card_Vault/Brands', array(
			'visa'       => 'Visa',
			'mastercard' => 'Mastercard',
			'elo'        => 'Elo',
			'amex'       => 'American Express',
			'hipercard'  => 'Hipercard',
			'diners'     => 'Diners Club',
			'discover'   => 'Discover',
			'jcb'        => 'JCB',
			'unionpay'   => 'UnionPay',
		) );
	}

	/**
	 * Id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function id(): string {
		return self::ID;
	}

	/**
	 * Label.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function label(): string {
		return __( 'Card vault', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Customers save cards in their account, protected by a vault password, and the checkout fills in the card fields with them. Cards are encrypted in the browser; the security code is never saved.', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'credit-card';
	}

	/**
	 * What the Features card says: why customers don't see the vault yet, or where its key lives.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function notice(): array {
		$service = account_genius()?->container()->get( 'card_vault' );

		if ( ! $service instanceof Card_Vault_Service ) {
			return array();
		}

		if ( ! $service->is_ready() ) {
			return array( 'tone' => 'warning', 'message' => $service->unavailable_reason() );
		}

		if ( $service->key_in_config() ) {
			return array(
				'tone'    => 'info',
				'message' => __( 'The vault key is in wp-config.php (ACCOUNT_GENIUS_VAULT_KEY). Never change or remove it: saved cards could no longer be opened.', 'wc-account-genius' ),
			);
		}

		if ( defined( 'ACCOUNT_GENIUS_VAULT_KEY' ) ) {
			return array(
				'tone'    => 'warning',
				'message' => __( 'ACCOUNT_GENIUS_VAULT_KEY in wp-config.php is too short (it needs at least 32 characters), so the vault keeps using the key in the database. Replace its value with the one under "Vault key" in "Configure".', 'wc-account-genius' ),
			);
		}

		$writer = account_genius()?->container()->get( 'card_vault.config' );
		$state  = $writer instanceof Config_Writer ? $writer->state() : null;

		if ( 'failed' === ( $state['status'] ?? '' ) ) {
			return array(
				'tone'    => 'warning',
				/* translators: %s: why wp-config.php could not be changed. */
				'message' => sprintf( __( 'The vault key is still in the database: it could not be saved in wp-config.php (%s). Open "Configure" and add the line under "Vault key" to wp-config.php, above "That\'s all, stop editing!".', 'wc-account-genius' ), $state['reason'] ),
			);
		}

		return array(
			'tone'    => 'warning',
			'message' => __( 'The vault key is still in the database. Account Genius saves it in wp-config.php the next time an administrator opens wp-admin, if the file is writable.', 'wc-account-genius' ),
		);
	}

	/**
	 * Sections.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function sections(): array {
		return array(
			'terms'    => array(
				'label'       => __( 'Before you turn it on', 'wc-account-genius' ),
				'description' => __( 'The vault keeps the card number, the name on the card and the expiry, encrypted in the customer\'s browser with their vault password; the store can\'t read them and never keeps the security code. Even so, saving card numbers on the store may affect your PCI DSS obligations: ask your acquirer or payment provider. Any script running on the checkout (a compromised plugin, for example) can read the fields it fills, just as it could read a card typed by hand, so keep the site updated. Gateways whose card fields live in an iframe (Stripe, Mercado Pago and similar) can\'t be filled. Prefer the gateway\'s own saved cards (tokens) when it offers them.', 'wc-account-genius' ),
			),
			'key'      => array(
				'label'       => __( 'Vault key', 'wc-account-genius' ),
				'description' => __( 'The key that protects the vaults on the server. Account Genius writes it into wp-config.php when the file is writable; otherwise add the line below yourself. Keep it secret and never change it.', 'wc-account-genius' ),
			),
			'general'  => array(
				'label'       => __( 'Vault', 'wc-account-genius' ),
				'description' => '',
			),
			'checkout' => array(
				'label'       => __( 'Checkout', 'wc-account-genius' ),
				'description' => __( 'Customers with a vault get a "Fill with a saved card" button next to the card fields of the payment method.', 'wc-account-genius' ),
			),
		);
	}

	/**
	 * Settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'         => 'acknowledged',
				'type'        => 'toggle',
				'section'     => 'terms',
				'label'       => __( 'I understand and want to offer the card vault', 'wc-account-genius' ),
				'description' => __( 'Customers see the vault only after this is on.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'            => 'config_line',
				'type'           => 'copy',
				'section'        => 'key',
				'label'          => __( 'Line for wp-config.php', 'wc-account-genius' ),
				'description'    => __( 'Shown while the key is only in the database. Add it above "That\'s all, stop editing!".', 'wc-account-genius' ),
				'value_callback' => function() {
					$crypto = account_genius()?->container()->get( 'card_vault.crypto' );

					return $crypto instanceof Vault_Crypto && $crypto->is_supported() && ! $crypto->key_in_config() ? Config_Writer::line( $crypto->config_value() ) : '';
				},
			),
			array(
				'key'         => 'max_cards',
				'type'        => 'number',
				'label'       => __( 'Cards per customer', 'wc-account-genius' ),
				'description' => __( 'Most cards a customer can save.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => 5,
				'min'         => 1,
				'max'         => 20,
			),
			array(
				'key'         => 'lock_minutes',
				'type'        => 'number',
				'label'       => __( 'Lock after (minutes)', 'wc-account-genius' ),
				'description' => __( 'How long the vault stays open in the browser after the password is typed.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => 10,
				'min'         => 1,
				'max'         => 60,
			),
			array(
				'key'         => 'brands',
				'type'        => 'multiselect',
				'label'       => __( 'Accepted brands', 'wc-account-genius' ),
				'description' => __( 'Cards of other brands can\'t be saved. Leave empty to accept any brand.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'options'     => self::brands(),
			),
			array(
				'key'         => 'notify_email',
				'type'        => 'toggle',
				'label'       => __( 'E-mail the customer', 'wc-account-genius' ),
				'description' => __( 'When a card is saved, the vault password changes, the vault is reset or locked after wrong passwords. The panel notifications always show these.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'checkout_classic',
				'type'        => 'toggle',
				'section'     => 'checkout',
				'label'       => __( 'Classic checkout', 'wc-account-genius' ),
				'description' => __( 'The checkout page made with the [woocommerce_checkout] shortcode.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'checkout_blocks',
				'type'        => 'toggle',
				'section'     => 'checkout',
				'label'       => __( 'Checkout block', 'wc-account-genius' ),
				'description' => __( 'The checkout page made with the WooCommerce Checkout block.', 'wc-account-genius' ),
				'default'     => true,
			),
		);
	}

	/**
	 * Register the services.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set( 'card_vault.crypto', fn() => new Vault_Crypto() );
		$container->set( 'card_vault.repository', fn() => new Vault_Repository() );
		$container->set( 'card_vault', fn( Container $c ) => new Card_Vault_Service(
			$c->get( 'settings' ),
			$c->get( 'card_vault.repository' ),
			$c->get( 'card_vault.crypto' ),
			$c->get( 'customer.notifications' ),
			$c->get( 'logger' )
		) );
		$container->set( 'card_vault.config', fn( Container $c ) => new Config_Writer( $c->get( 'card_vault.crypto' ) ) );
		$container->set( 'card_vault.checkout', fn( Container $c ) => new Checkout_Integration(
			$c->get( 'card_vault' ),
			$c->get( 'card_vault.repository' ),
			$c->get( 'settings' ),
			$c->get( 'vite' )
		) );
	}

	/**
	 * The checkout button, the vault key's move to wp-config.php (wp-admin), personal data tools and
	 * the preview's sample vault.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {
		$service = fn() => account_genius()?->container()->get( 'card_vault' );

		account_genius()?->container()->get( 'card_vault.checkout' )->register_hooks();

		if ( is_admin() ) {
			account_genius()?->container()->get( 'card_vault.config' )->register_hooks();
		}

		add_filter( 'wp_privacy_personal_data_exporters', function( $exporters ) use ( $service ) {
			$exporters['account-genius-card-vault'] = array(
				'exporter_friendly_name' => __( 'Cards saved for checkout', 'wc-account-genius' ),
				'callback'               => fn( $email ) => $service()?->export_personal_data( (string) $email ) ?? array( 'data' => array(), 'done' => true ),
			);

			return $exporters;
		} );

		add_filter( 'wp_privacy_personal_data_erasers', function( $erasers ) use ( $service ) {
			$erasers['account-genius-card-vault'] = array(
				'eraser_friendly_name' => __( 'Cards saved for checkout', 'wc-account-genius' ),
				'callback'             => fn( $email ) => $service()?->erase_personal_data( (string) $email ) ?? array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ),
			);

			return $erasers;
		} );

		// The appearance preview shows a vault with two sample cards (metadata only: it stays locked).
		add_filter( 'Account_Genius/Preview/Data', function( $data ) {
			$data = (array) $data;

			$data['routes']['customer/card-vault'] = array(
				'ready'        => true,
				'configured'   => true,
				'kdf'          => array( 'salt' => 'AAAAAAAAAAAAAAAAAAAAAA==', 'iterations' => 600000 ),
				'cards'        => array(
					array( 'id' => 'preview-1', 'brand' => 'visa', 'last4' => '4242', 'exp_month' => 9, 'exp_year' => (int) gmdate( 'Y' ) + 3, 'expires' => sprintf( '09/%s', gmdate( 'y', strtotime( '+3 years' ) ) ), 'expired' => false, 'nickname' => __( 'Personal', 'wc-account-genius' ), 'created' => time(), 'last_used' => time(), 'sealed' => array( 'iv' => '', 'data' => '' ) ),
					array( 'id' => 'preview-2', 'brand' => 'mastercard', 'last4' => '4444', 'exp_month' => 3, 'exp_year' => (int) gmdate( 'Y' ) + 1, 'expires' => sprintf( '03/%s', gmdate( 'y', strtotime( '+1 year' ) ) ), 'expired' => false, 'nickname' => __( 'Work', 'wc-account-genius' ), 'created' => time(), 'last_used' => null, 'sealed' => array( 'iv' => '', 'data' => '' ) ),
				),
				'locked_until' => null,
				'max_cards'    => 5,
			);

			return $data;
		} );
	}

	/**
	 * Routes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function routes(): array {
		return array(
			Card_Vault_Get::class,
			Card_Vault_Setup::class,
			Card_Vault_Commit::class,
			Card_Vault_Unlock::class,
			Card_Vault_Card_Add::class,
			Card_Vault_Card_Update::class,
			Card_Vault_Card_Delete::class,
			Card_Vault_Card_Used::class,
			Card_Vault_Password::class,
			Card_Vault_Reset_Code::class,
			Card_Vault_Reset::class,
		);
	}

	/**
	 * What the panel needs: whether customers can use the vault.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $settings Module settings.
	 * @return array
	 */
	public function customer_config( array $settings ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- the public settings reach the panel on their own.
		$service = account_genius()?->container()->get( 'card_vault' );

		return array( 'ready' => Preview::is_active() || ( $service instanceof Card_Vault_Service && $service->is_ready() ) );
	}
}
