<?php

/**
 * Global helpers: the public PHP API for themes and add-ons.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */

use MeuMouse\Account_Genius\Core\Plugin;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'account_genius' ) ) {
	/**
	 * Get the booted plugin instance.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Plugin|null
	 */
	function account_genius(): ?Plugin {
		return Plugin::instance();
	}
}
