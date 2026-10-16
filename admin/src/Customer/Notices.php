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
}
