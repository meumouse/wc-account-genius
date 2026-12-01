<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

defined( 'ABSPATH' ) || exit;

/**
 * Where a customer's vault lives: one user meta entry with the key material (salt, verifier,
 * encrypted server share, wrapped key) and the cards (metadata in clear, the rest encrypted in the
 * browser). A customer saves a handful of cards, so no table is needed.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Vault_Repository {

	/**
	 * User meta key.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const META = 'account_genius_card_vault';

	/**
	 * Format version of the stored vault.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const VERSION = 1;

	/**
	 * The stored vault, or null when the customer has none.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array|null
	 */
	public function get( int $user_id ): ?array {
		$vault = get_user_meta( $user_id, self::META, true );

		if ( ! is_array( $vault ) || empty( $vault['salt'] ) ) {
			return null;
		}

		return array_merge( $this->defaults(), $vault, array( 'cards' => is_array( $vault['cards'] ?? null ) ? $vault['cards'] : array() ) );
	}

	/**
	 * Store the vault.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id Customer.
	 * @param array $vault Vault.
	 * @return void
	 */
	public function save( int $user_id, array $vault ): void {
		$vault['version'] = self::VERSION;
		$vault['updated'] = time();

		update_user_meta( $user_id, self::META, $vault );
	}

	/**
	 * Remove the vault and every card.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return bool Whether there was one.
	 */
	public function delete( int $user_id ): bool {
		return delete_user_meta( $user_id, self::META );
	}

	/**
	 * A new vault (not confirmed until the browser sends the wrapped key).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function defaults(): array {
		return array(
			'version'        => self::VERSION,
			'salt'           => '',
			'iterations'     => 0,
			'verifier'       => '',
			'share'          => '',
			'wrapped_dek'    => null,
			'created'        => time(),
			'updated'        => time(),
			'failures'       => 0,
			'failures_since' => 0,
			'locked_until'   => 0,
			'cards'          => array(),
		);
	}
}
