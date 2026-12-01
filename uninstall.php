<?php

/**
 * Uninstall routine. Capabilities and scheduled events always go; settings, tabs, appearance,
 * uploaded icons and the license are removed only when "Delete data on uninstall" is on
 * (General → Advanced).
 *
 * Runs without the plugin loaded: no autoloader, plain WordPress functions only.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius
 * @author MeuMouse.com
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the plugin data of the current site.
 *
 * @since 3.0.0
 * @return void
 */
function account_genius_uninstall_site(): void {
	foreach ( wp_roles()->role_objects as $role ) {
		$role->remove_cap( 'manage_account_genius' );
	}

	wp_clear_scheduled_hook( 'account_genius_activate_legacy_license' );
	wp_clear_scheduled_hook( 'mds_wc_account_genius_heartbeat' );

	$settings = get_option( 'account_genius_settings', array() );

	if ( empty( $settings['general']['delete_data_on_uninstall'] ) ) {
		return;
	}

	$options = array(
		'account_genius_settings',
		'account_genius_modules',
		'account_genius_tabs',
		'account_genius_appearance',
		'account_genius_appearance_css',
		'account_genius_icon_cache',
		'account_genius_db_version',
		'account_genius_v2_migration',
		'account_genius_legacy_license_key',
		'account_genius_legacy_license',
		'account_genius_flush_rewrites',
		'account_genius_vault_key',
		'account_genius_vault_key_config',
		'account_genius_screen_endpoints',
		'mds_wc_account_genius_license_key',
		'mds_wc_account_genius_license_state',
		// Version 2 options, kept by the migration for rollbacks.
		'wc-account-genius-setting',
		'account_genius_get_tabs_options',
		'wc_account_genius_license_key',
		'wc_account_genius_temp_license_key',
		'wc_account_genius_license_status',
		'account_genius_license_response_object',
		'account_genius_alternative_license',
		'account_genius_alternative_license_decrypted',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	delete_site_option( 'mds_wc_account_genius_license_key' );
	delete_site_option( 'mds_wc_account_genius_license_state' );

	// Icons uploaded by the merchant (custom post type `ag_icon`).
	$icons = get_posts( array(
		'post_type'      => 'ag_icon',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	foreach ( $icons as $icon_id ) {
		wp_delete_post( (int) $icon_id, true );
	}

	// Google accounts linked to customers (module google_login): every user's.
	delete_metadata( 'user', 0, 'account_genius_google_sub', '', true );
	delete_metadata( 'user', 0, 'account_genius_google', '', true );

	// Card vaults (module card_vault): every customer's encrypted cards and key material.
	delete_metadata( 'user', 0, 'account_genius_card_vault', '', true );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $account_genius_site_id ) {
		switch_to_blog( (int) $account_genius_site_id );
		account_genius_uninstall_site();
		restore_current_blog();
	}
} else {
	account_genius_uninstall_site();
}
