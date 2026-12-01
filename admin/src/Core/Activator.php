<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Activation routine. Idempotent, so the upgrader can run it again after updates.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Activator {

	/**
	 * Option holding the installed data version.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const VERSION_OPTION = 'account_genius_db_version';

	/**
	 * Activation hook callback.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function activate(): void {
		self::install();
	}

	/**
	 * Create or refresh everything the plugin needs to run.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function install(): void {
		Capabilities::grant();

		update_option( self::VERSION_OPTION, defined( 'ACCOUNT_GENIUS_VERSION' ) ? ACCOUNT_GENIUS_VERSION : '0.0.0' );
	}
}
