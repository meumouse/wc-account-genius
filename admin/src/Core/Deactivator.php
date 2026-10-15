<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Deactivation routine. Keeps every setting intact for a later reactivation.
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
		/**
		 * Fires when the plugin is deactivated. The MDS license integration (phase 1) unschedules its
		 * heartbeat here.
		 *
		 * @since 3.0.0
		 */
		do_action( 'Account_Genius/Core/Deactivated' );
	}
}
