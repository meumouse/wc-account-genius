<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

defined( 'ABSPATH' ) || exit;

/**
 * The server's part of the card vault: the password verifier, the per-customer share of the key
 * (encrypted with the vault key) and the short session tokens that writes require.
 *
 * The server never sees a card number nor the vault password: it gets an auth hash derived from the
 * password in the browser, keeps an HMAC of it and releases the share only when it matches. Cards
 * are opened in the browser with a key made of the password and that share (see
 * app/src/shared/cards/vault-crypto.ts).
 *
 * The vault key comes from `ACCOUNT_GENIUS_VAULT_KEY` in wp-config.php (32 bytes in base64, or any
 * long random string), or from a key generated in the `account_genius_vault_key` option, which keeps
 * it next to the data it protects (the Features card warns about it).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Vault_Crypto {

	/**
	 * Option holding the generated vault key (base64) when wp-config.php defines none.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const KEY_OPTION = 'account_genius_vault_key';

	/**
	 * Vault key (raw bytes), once resolved.
	 *
	 * @since 3.0.0
	 * @var string|null
	 */
	private ?string $key = null;

	/**
	 * Whether the vault can run: libsodium (bundled with PHP 7.2+, or WordPress's polyfill).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_supported(): bool {
		return function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'sodium_crypto_secretbox_open' );
	}

	/**
	 * Whether the vault key is defined in wp-config.php.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function key_in_config(): bool {
		return defined( 'ACCOUNT_GENIUS_VAULT_KEY' ) && strlen( (string) ACCOUNT_GENIUS_VAULT_KEY ) >= 32;
	}

	/**
	 * The key the vault uses now, in base64, for wp-config.php (generated on first use when there is
	 * none yet).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function config_value(): string {
		return base64_encode( $this->key() ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary key, not obfuscation.
	}

	/**
	 * HMAC of an auth hash, bound to the customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $auth_hash Auth hash (base64, as sent by the browser).
	 * @return string Hex.
	 */
	public function verifier( int $user_id, string $auth_hash ): string {
		return hash_hmac( 'sha256', $user_id . '|' . $auth_hash, $this->subkey( 'verifier' ) );
	}

	/**
	 * Whether an auth hash matches the stored verifier (constant time).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $verifier Stored verifier.
	 * @param string $auth_hash Auth hash sent by the browser.
	 * @return bool
	 */
	public function matches( int $user_id, string $verifier, string $auth_hash ): bool {
		return '' !== $verifier && hash_equals( $verifier, $this->verifier( $user_id, $auth_hash ) );
	}

	/**
	 * A new server share (32 random bytes): raw and encrypted for storage.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{raw: string, sealed: string}
	 */
	public function new_share(): array {
		$raw = random_bytes( 32 );

		return array( 'raw' => $raw, 'sealed' => $this->seal( $raw ) );
	}

	/**
	 * The raw share from its stored form, or null when it can't be opened (another vault key).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $sealed Stored share (base64 nonce + box).
	 * @return string|null
	 */
	public function open_share( string $sealed ): ?string {
		$bytes = base64_decode( $sealed, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary key material, not code.

		if ( false === $bytes || strlen( $bytes ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return null;
		}

		$nonce = substr( $bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$box   = substr( $bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain = sodium_crypto_secretbox_open( $box, $nonce, $this->subkey( 'share' ) );

		return false === $plain ? null : $plain;
	}

	/**
	 * Encrypt a share with the vault key, for storage.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $raw Raw share.
	 * @return string
	 */
	public function seal( string $raw ): string {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

		return base64_encode( $nonce . sodium_crypto_secretbox( $raw, $nonce, $this->subkey( 'share' ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary ciphertext, not obfuscation.
	}

	/**
	 * A vault session token for the customer's current login session.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @param int $ttl Lifetime in seconds.
	 * @return array{token: string, expires: int}
	 */
	public function session( int $user_id, int $ttl ): array {
		$expires = time() + max( 60, $ttl );
		$payload = $user_id . '.' . $expires;

		return array(
			'token'   => $payload . '.' . $this->session_mac( $payload ),
			'expires' => $expires,
		);
	}

	/**
	 * Whether a vault session token is the customer's, for this login session, and not expired.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $token Token.
	 * @param int    $user_id Customer.
	 * @return bool
	 */
	public function session_valid( string $token, int $user_id ): bool {
		$parts = explode( '.', $token );

		if ( 3 !== count( $parts ) || (int) $parts[0] !== $user_id || (int) $parts[1] < time() ) {
			return false;
		}

		return hash_equals( $this->session_mac( $parts[0] . '.' . $parts[1] ), $parts[2] );
	}

	/**
	 * MAC of a session payload, bound to the WordPress login session (a token from another login of
	 * the same account, or from before a logout, doesn't work).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $payload User id and expiry.
	 * @return string
	 */
	private function session_mac( string $payload ): string {
		$login = function_exists( 'wp_get_session_token' ) ? (string) wp_get_session_token() : '';

		return hash_hmac( 'sha256', $payload . '|' . hash( 'sha256', $login ), $this->subkey( 'session' ) );
	}

	/**
	 * A key for one purpose, derived from the vault key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $purpose Purpose.
	 * @return string Raw 32 bytes.
	 */
	private function subkey( string $purpose ): string {
		return hash_hmac( 'sha256', 'account-genius:vault:' . $purpose, $this->key(), true );
	}

	/**
	 * The vault key (raw bytes): from wp-config.php, or generated once and kept in an option.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function key(): string {
		if ( null !== $this->key ) {
			return $this->key;
		}

		if ( $this->key_in_config() ) {
			$value   = (string) ACCOUNT_GENIUS_VAULT_KEY;
			$decoded = base64_decode( $value, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary key material, not code.

			$this->key = false !== $decoded && 32 === strlen( $decoded ) ? $decoded : hash( 'sha256', $value, true );

			// The generated key moved to wp-config.php (Config_Writer): the copy in the database goes.
			// A different stored key stays, so it is never lost by mistake.
			$stored = (string) get_option( self::KEY_OPTION, '' );

			if ( '' !== $stored && hash_equals( $stored, base64_encode( $this->key ) ) ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary key, not obfuscation.
				delete_option( self::KEY_OPTION );
			}

			return $this->key;
		}

		$stored  = (string) get_option( self::KEY_OPTION, '' );
		$decoded = '' !== $stored ? base64_decode( $stored, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary key material, not code.

		if ( false === $decoded || 32 !== strlen( $decoded ) ) {
			$decoded = random_bytes( 32 );

			update_option( self::KEY_OPTION, base64_encode( $decoded ), false ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary key, not obfuscation.
		}

		$this->key = $decoded;

		return $this->key;
	}
}
