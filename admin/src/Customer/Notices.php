<?php

namespace MeuMouse\Account_Genius\Customer;

defined( 'ABSPATH' ) || exit;

/**
 * Bridge between WooCommerce notices and the panel: plugins report validation errors with
 * `wc_add_notice( …, 'error' )` during WooCommerce hooks, and the panel shows the queued notices.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Notices {

	/**
	 * Query argument of a notice carried by a redirect (see url()).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const QUERY_ARG = 'ag_notice';

	/**
	 * Take the queued error notices (they are removed from the session).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Error messages keyed by field key when the notice names one, by index otherwise.
	 */
	public static function take_errors(): array {
		if ( ! function_exists( 'wc_get_notices' ) || ! WC()->session ) {
			return array();
		}

		$errors = array();

		foreach ( (array) wc_get_notices( 'error' ) as $index => $notice ) {
			$id             = (string) ( $notice['data']['id'] ?? '' );
			$key            = '' !== $id ? $id : 'notice_' . $index;
			$errors[ $key ] = Formatter::text( (string) ( $notice['notice'] ?? '' ) );
		}

		wc_clear_notices();

		return $errors;
	}

	/**
	 * Take every queued notice for the panel (success, notice and error), clearing the queue.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<int, array{tone: string, message: string}>
	 */
	public static function take_all(): array {
		if ( ! function_exists( 'wc_get_notices' ) || ! WC()->session ) {
			return array();
		}

		$tones   = array( 'success' => 'success', 'notice' => 'info', 'error' => 'error' );
		$notices = array();

		foreach ( (array) wc_get_notices() as $type => $entries ) {
			foreach ( (array) $entries as $notice ) {
				$notices[] = array(
					'tone'    => $tones[ $type ] ?? 'info',
					'message' => Formatter::text( (string) ( $notice['notice'] ?? '' ) ),
				);
			}
		}

		wc_clear_notices();

		return $notices;
	}

	/**
	 * Add a notice to a redirect. For flows that end outside a WooCommerce session (a REST route the
	 * browser is sent to, such as the Google sign in callback): only the code travels, and the panel
	 * shows the message registered for it on `Account_Genius/Customer/Url_Notices`, so the URL can't
	 * carry text of its own.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $url Redirect URL.
	 * @param string $code Notice code.
	 * @return string
	 */
	public static function url( string $url, string $code ): string {
		return add_query_arg( self::QUERY_ARG, rawurlencode( $code ), $url );
	}

	/**
	 * The notice of the current URL (see url()), when its code is registered.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<int, array{tone: string, message: string}>
	 */
	public static function from_url(): array {
		$code = isset( $_GET[ self::QUERY_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only: picks one of the registered messages.

		if ( '' === $code ) {
			return array();
		}

		/**
		 * Filter the notices a redirect may show through `?ag_notice=<code>`.
		 *
		 * @since 3.0.0
		 * @param array<string, array{tone: string, message: string}> $notices Notices keyed by code (tone: success, info, warning or error).
		 */
		$notices = (array) apply_filters( 'Account_Genius/Customer/Url_Notices', array() );
		$notice  = $notices[ $code ] ?? null;

		if ( ! is_array( $notice ) || '' === (string) ( $notice['message'] ?? '' ) ) {
			return array();
		}

		return array(
			array(
				'tone'    => in_array( $notice['tone'] ?? '', array( 'success', 'info', 'warning', 'error' ), true ) ? $notice['tone'] : 'info',
				'message' => Formatter::text( (string) $notice['message'] ),
			),
		);
	}
}
