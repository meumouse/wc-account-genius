<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Logger that writes to the WooCommerce log when available, and to the PHP error log in debug mode otherwise.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Logger {

	/**
	 * Log source name used in the WooCommerce logs screen.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SOURCE = 'account-genius';

	/**
	 * Write a log entry.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $level PSR-3 level (debug, info, notice, warning, error, critical).
	 * @param string $message Message.
	 * @param array  $context Extra data, never personal data or secrets.
	 * @return void
	 */
	public function log( string $level, string $message, array $context = array() ): void {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log( $level, $message, array_merge( $context, array( 'source' => self::SOURCE ) ) );

			return;
		}

		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			$suffix = empty( $context ) ? '' : ' ' . wp_json_encode( $context );

			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug-only fallback without WooCommerce.
			error_log( sprintf( '[account-genius] [%s] %s%s', $level, $message, $suffix ) );
		}
	}

	/**
	 * Log an error.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $message Message.
	 * @param array  $context Extra data.
	 * @return void
	 */
	public function error( string $message, array $context = array() ): void {
		$this->log( 'error', $message, $context );
	}

	/**
	 * Log a warning.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $message Message.
	 * @param array  $context Extra data.
	 * @return void
	 */
	public function warning( string $message, array $context = array() ): void {
		$this->log( 'warning', $message, $context );
	}

	/**
	 * Log an informational message.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $message Message.
	 * @param array  $context Extra data.
	 * @return void
	 */
	public function info( string $message, array $context = array() ): void {
		$this->log( 'info', $message, $context );
	}
}
