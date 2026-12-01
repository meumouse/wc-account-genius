<?php

namespace MeuMouse\Account_Genius\Core;

use MeuMouse\Account_Genius\Migration\V2_Migrator;

defined( 'ABSPATH' ) || exit;

/**
 * Deactivation routine. Unschedules events and keeps every setting (and the license) intact.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Deactivator {

	/**
	 * Deactivation hook callback.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function deactivate(): void {
		// The daily MDS license check; the site's activation is kept for a later reactivation.
		License::shutdown();

		wp_clear_scheduled_hook( V2_Migrator::LICENSE_EVENT );

		/**
		 * Fires when the plugin is deactivated.
		 *
		 * @since 3.0.0
		 */
		do_action( 'Account_Genius/Core/Deactivated' );
	}
}
