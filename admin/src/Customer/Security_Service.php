<?php

namespace MeuMouse\Account_Genius\Customer;

use WP_Error;
use WP_Session_Tokens;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Security and privacy of the customer's account: the devices signed in (WordPress session tokens),
 * signing out the others, and personal data requests (export, erasure) through the WordPress privacy
 * tools, which the store handles under Tools → Export / Erase Personal Data.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Security_Service {

	/**
	 * Request types the customer may send.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const REQUESTS = array(
		'export' => 'export_personal_data',
		'erase'  => 'remove_personal_data',
	);

	/**
	 * Sessions of a user, the current one first.
	 *
	 * Sessions are told apart by a short hash of their sign-in time, expiry and browser: nothing that
	 * leaves the server can be used to take a session over.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User ID.
	 * @param string $current_token Session token of the request (wp_get_session_token()).
	 * @return array<int, array{id: string, current: bool, login: array|null, expires: array|null, ip: string, browser: string, os: string, device: string}>
	 */
	public function sessions( int $user_id, string $current_token ): array {
		$manager  = WP_Session_Tokens::get_instance( $user_id );
		$current  = '' !== $current_token ? $manager->get( $current_token ) : null;
		$current  = is_array( $current ) ? self::fingerprint( $current ) : '';
		$sessions = array();

		foreach ( (array) $manager->get_all() as $session ) {
			$session     = (array) $session;
			$fingerprint = self::fingerprint( $session );
			$agent       = self::parse_agent( (string) ( $session['ua'] ?? '' ) );

			$sessions[] = array(
				'id'      => substr( $fingerprint, 0, 16 ),
				'current' => '' !== $current && hash_equals( $current, $fingerprint ),
				'login'   => self::date( (int) ( $session['login'] ?? 0 ) ),
				'expires' => self::date( (int) ( $session['expiration'] ?? 0 ) ),
				'ip'      => self::mask_ip( (string) ( $session['ip'] ?? '' ) ),
				'browser' => $agent['browser'],
				'os'      => $agent['os'],
				'device'  => $agent['device'],
			);
		}

		usort(
			$sessions,
			function( $a, $b ) {
				if ( $a['current'] !== $b['current'] ) {
					return $a['current'] ? -1 : 1;
				}

				return strcmp( (string) ( $b['login']['iso'] ?? '' ), (string) ( $a['login']['iso'] ?? '' ) );
			}
		);

		return $sessions;
	}

	/**
	 * Stable, non-reversible identifier of a session.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $session Session data (login, expiration, ua, ip).
	 * @return string
	 */
	private static function fingerprint( array $session ): string {
		return hash_hmac( 'sha256', (int) ( $session['login'] ?? 0 ) . '|' . (int) ( $session['expiration'] ?? 0 ) . '|' . (string) ( $session['ua'] ?? '' ) . '|' . (string) ( $session['ip'] ?? '' ), wp_salt( 'auth' ) );
	}

	/**
	 * Sign the user out everywhere except the current session.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User ID.
	 * @param string $current_token Session token to keep.
	 * @return int Sessions that were closed.
	 */
	public function destroy_others( int $user_id, string $current_token ): int {
		$manager = WP_Session_Tokens::get_instance( $user_id );
		$before  = count( (array) $manager->get_all() );

		if ( '' === $current_token ) {
			return 0;
		}

		$manager->destroy_others( $current_token );

		return max( 0, $before - count( (array) $manager->get_all() ) );
	}

	/**
	 * Ask for a copy (export) or the erasure of the user's personal data. WordPress sends the
	 * confirmation e-mail; the store completes the request in Tools.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_User $user User.
	 * @param string  $type "export" or "erase".
	 * @return array{sent: bool, type: string}|WP_Error
	 */
	public function request( WP_User $user, string $type ): array|WP_Error {
		if ( ! isset( self::REQUESTS[ $type ] ) || ! function_exists( 'wp_create_user_request' ) ) {
			return new WP_Error( 'account_genius_invalid_request', __( 'Unknown request.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		$request_id = wp_create_user_request( $user->user_email, self::REQUESTS[ $type ] );

		if ( is_wp_error( $request_id ) ) {
			$duplicate = 'duplicate_request' === $request_id->get_error_code();

			return new WP_Error(
				$duplicate ? 'account_genius_request_pending' : 'account_genius_request_failed',
				$duplicate ? __( 'You already have a request like this waiting. Check your e-mail.', 'wc-account-genius' ) : $request_id->get_error_message(),
				array( 'status' => $duplicate ? 409 : 400 )
			);
		}

		$sent = wp_send_user_request( $request_id );

		return array(
			'sent' => true === $sent,
			'type' => $type,
		);
	}

	/**
	 * Date shape (ISO and site format) of a timestamp, null for none.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $time Timestamp.
	 * @return array{iso: string, formatted: string}|null
	 */
	private static function date( int $time ): ?array {
		if ( $time <= 0 ) {
			return null;
		}

		return array(
			'iso'       => gmdate( DATE_ATOM, $time ),
			'formatted' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ),
		);
	}

	/**
	 * Hide the end of an IP address (enough to recognize a network, not to locate someone).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function mask_ip( string $ip ): string {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return preg_replace( '/\.\d+$/', '.***', $ip );
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			return implode( ':', array_slice( explode( ':', $ip ), 0, 3 ) ) . ':****';
		}

		return '';
	}

	/**
	 * Browser, operating system and device type from a user agent (the common ones; "Unknown" else).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $agent User agent.
	 * @return array{browser: string, os: string, device: string}
	 */
	public static function parse_agent( string $agent ): array {
		$browsers = array(
			'Edge'             => '/Edg(e|A|iOS)?\//',
			'Opera'            => '/OPR\/|Opera/',
			'Samsung Internet' => '/SamsungBrowser\//',
			'Firefox'          => '/Firefox\/|FxiOS\//',
			'Chrome'           => '/Chrome\/|CriOS\//',
			'Safari'           => '/Safari\//',
		);
		$systems  = array(
			'iOS'      => '/iPhone|iPad|iPod/',
			'Android'  => '/Android/',
			'Windows'  => '/Windows/',
			'macOS'    => '/Mac OS X|Macintosh/',
			'ChromeOS' => '/CrOS/',
			'Linux'    => '/Linux/',
		);
		$unknown  = __( 'Unknown', 'wc-account-genius' );
		$browser  = $unknown;
		$os       = $unknown;

		foreach ( $browsers as $name => $pattern ) {
			if ( preg_match( $pattern, $agent ) ) {
				$browser = $name;
				break;
			}
		}

		foreach ( $systems as $name => $pattern ) {
			if ( preg_match( $pattern, $agent ) ) {
				$os = $name;
				break;
			}
		}

		$device = preg_match( '/iPad|Tablet/i', $agent ) ? 'tablet' : ( preg_match( '/Mobi|iPhone|Android/i', $agent ) ? 'mobile' : 'desktop' );

		return array(
			'browser' => $browser,
			'os'      => $os,
			'device'  => $device,
		);
	}
}
