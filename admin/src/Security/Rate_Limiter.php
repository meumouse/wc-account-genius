<?php

namespace MeuMouse\Account_Genius\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed-window rate limiter for write routes (login, registration, password reset, uploads).
 *
 * Buckets are keyed by a salted hash of the client IP (`hit()`) or of a subject such as a login name
 * (`hit_subject()`). With a persistent object cache the counter is atomic; otherwise transients hold it.
 * A refused hit remembers how long the client has to wait (`retry_after()`).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Security
 * @author MeuMouse.com
 */
class Rate_Limiter {

	/**
	 * Object cache group.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private const GROUP = 'account_genius_rate_limit';

	/**
	 * Seconds until the longest window refused in the current request resets; 0 when none was refused.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	private static int $retry_after = 0;

	/**
	 * Register a hit for the client and tell whether it is still within the limit.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $bucket Bucket name, e.g. "login".
	 * @param int    $limit Hits allowed per window.
	 * @param int    $window Window in seconds.
	 * @return bool False when the limit is exceeded.
	 */
	public static function hit( string $bucket, int $limit, int $window ): bool {
		return self::count( $bucket . '_' . substr( self::client_hash(), 0, 32 ), $limit, $window );
	}

	/**
	 * Register a hit for a subject (e.g. a login name), whatever the client. Stops credential stuffing
	 * spread over many IPs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $bucket Bucket name.
	 * @param string $subject Subject, normalized by the caller.
	 * @param int    $limit Hits allowed per window.
	 * @param int    $window Window in seconds.
	 * @return bool False when the limit is exceeded.
	 */
	public static function hit_subject( string $bucket, string $subject, int $limit, int $window ): bool {
		return self::count( $bucket . '_' . substr( hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) ), 0, 32 ), $limit, $window );
	}

	/**
	 * Salted hash of the client IP (never stored in clear).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function client_hash(): string {
		return hash_hmac( 'sha256', self::client_ip(), wp_salt( 'nonce' ) );
	}

	/**
	 * Client IP: the connecting address. Sites behind a reverse proxy resolve the real address with the
	 * `Account_Genius/Security/Client_IP` filter (never trust forwarded headers by default).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filter the client IP used for rate limits.
		 *
		 * @since 3.0.0
		 * @param string $ip Connecting address.
		 */
		$ip = (string) apply_filters( 'Account_Genius/Security/Client_IP', $ip );

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Seconds the client has to wait after a refusal in the current request; 0 when none.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public static function retry_after(): int {
		return self::$retry_after;
	}

	/**
	 * Forget the wait of a previous refusal (`rest_do_request()` may dispatch several requests in one
	 * PHP process).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function reset_retry_after(): void {
		self::$retry_after = 0;
	}

	/**
	 * Clear a bucket for the current client (e.g. after a successful login).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $bucket Bucket name.
	 * @return void
	 */
	public static function clear( string $bucket ): void {
		$key = 'account_genius_rl_' . $bucket . '_' . substr( self::client_hash(), 0, 32 );

		if ( wp_using_ext_object_cache() ) {
			wp_cache_delete( $key, self::GROUP );
			wp_cache_delete( $key . '_reset', self::GROUP );

			return;
		}

		delete_transient( $key );
	}

	/**
	 * Increment a counter and compare it with the limit.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Counter key.
	 * @param int    $limit Hits allowed per window.
	 * @param int    $window Window in seconds.
	 * @return bool
	 */
	private static function count( string $key, int $limit, int $window ): bool {
		$key = 'account_genius_rl_' . $key;

		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $key . '_reset', time() + $window, self::GROUP, $window );
			wp_cache_add( $key, 0, self::GROUP, $window );

			if ( (int) wp_cache_incr( $key, 1, self::GROUP ) <= $limit ) {
				return true;
			}

			self::refused( (int) wp_cache_get( $key . '_reset', self::GROUP ), $window );

			return false;
		}

		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			self::refused( (int) get_option( '_transient_timeout_' . $key, 0 ), $window );

			return false;
		}

		if ( 0 === $count ) {
			set_transient( $key, 1, $window );
		} else {
			// Keep the original expiry: set_transient() would restart the window on every hit.
			update_option( '_transient_' . $key, $count + 1, false );
		}

		return true;
	}

	/**
	 * Remember the wait of a refused hit.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $reset_at Unix time the window resets, 0 when unknown.
	 * @param int $window Window in seconds.
	 * @return void
	 */
	private static function refused( int $reset_at, int $window ): void {
		$wait = $reset_at > 0 ? $reset_at - time() : $window;

		self::$retry_after = max( self::$retry_after, max( 1, min( $window, $wait ) ) );
	}
}
