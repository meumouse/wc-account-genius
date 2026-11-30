<?php

/**
 * Plugin Name:             Account Genius for WooCommerce
 * Plugin URI:              https://meumouse.com/plugins/account-genius/
 * Description:             Replaces the WooCommerce My Account page with a modern, fully customizable customer panel.
 * Author:                  MeuMouse.com
 * Author URI:              https://meumouse.com/
 * Version:                 3.0.0
 * Requires at least:       6.8
 * Requires PHP:            8.1
 * Requires Plugins:        woocommerce
 * Tested up to:            7.1
 * WC requires at least:    9.0
 * WC tested up to:         11.2
 * Text Domain:             wc-account-genius
 * Domain Path:             /languages
 * License:                 GPLv2 or later
 * License URI:             https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:              https://cloud.meumouse.com/wc-account-genius
 *
 * @copyright               2026 MeuMouse.com
 * @license                 GPL-2.0-or-later - See license.md for details
 */

use MeuMouse\Account_Genius\Core\Activator;
use MeuMouse\Account_Genius\Core\Deactivator;
use MeuMouse\Account_Genius\Core\Plugin;

defined( 'ABSPATH' ) || exit;

$account_genius_plugin_version = '3.0.0';

// The source uses PHP 8.1 syntax, so the version check must happen before any of it is loaded.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action( 'admin_notices', function() {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Account Genius requires PHP 8.1 or newer. The plugin is inactive until PHP is updated.', 'wc-account-genius' )
		);
	} );

	return;
}

$account_genius_autoload = plugin_dir_path( __FILE__ ) . 'admin/vendor/autoload.php';

if ( ! file_exists( $account_genius_autoload ) ) {
	add_action( 'admin_notices', function() {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Account Genius is missing its dependencies. Run "composer install" in the plugin admin directory or install a release package.', 'wc-account-genius' )
		);
	} );

	return;
}

require_once $account_genius_autoload;

// MDS SDK loader (licensing, signed updates, rollback): it only registers this copy here; the newest
// copy embedded by any active plugin boots on plugins_loaded and fires mds_sdk_loaded.
require_once plugin_dir_path( __FILE__ ) . 'admin/vendor/meumouse/mds-php-sdk/mds-sdk.php';

register_activation_hook( __FILE__, array( Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Deactivator::class, 'deactivate' ) );

Plugin::boot( __FILE__, $account_genius_plugin_version );
