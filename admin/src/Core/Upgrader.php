<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Re-runs the install routine when the code version differs from the installed data version.
 *
 * Updates (and the jump from 2.x, whose activation hook never ran this code) don't trigger the
 * activation hook, so capabilities and options are refreshed here.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Upgrader {

	/**
	 * Install or upgrade when the stored version is behind the code.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		$installed = (string) get_option( Activator::VERSION_OPTION, '' );

		if ( '' !== $installed && version_compare( $installed, ACCOUNT_GENIUS_VERSION, '>=' ) ) {
			return;
		}

		Activator::install();

		/**
		 * Fires after the plugin data was installed or upgraded.
		 *
		 * @since 3.0.0
		 * @param string $installed Previously installed version ('' on a fresh install or from 2.x).
		 * @param string $version Current version.
		 */
		do_action( 'Account_Genius/Core/Upgraded', $installed, ACCOUNT_GENIUS_VERSION );
	}
}
