<?php

/**
 * Admin routes of the panel screens: tabs, appearance, tools, and the WooCommerce menu integration.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Account\Tab_Endpoints;

defined( 'ABSPATH' ) || exit;

$account_genius_admin = account_genius_test_user( 'administrator' );

delete_option( 'account_genius_tabs' );
delete_option( 'account_genius_appearance' );

// Tabs.
$account_genius_tabs = account_genius_rest( 'GET', '/admin/tabs', array(), $account_genius_admin )->get_data();

// Module endpoints (Subscriptions, when active) join before "Log out".
$account_genius_default_ids = array_merge( array( 'dashboard', 'orders', 'downloads', 'edit-address', 'payment-methods', 'edit-account' ), array_keys( MeuMouse\Account_Genius\Account\Tab_Repository::module_endpoints() ), array( 'customer-logout' ) );

account_genius_check_same( $account_genius_default_ids, array_column( $account_genius_tabs['tabs'] ?? array(), 'id' ), 'default tabs are the WooCommerce endpoints and the module ones' );
account_genius_check( in_array( 'orders', array_column( $account_genius_tabs['endpoints'] ?? array(), 'key' ), true ), 'available endpoints are listed' );
account_genius_check( isset( ( (array) $account_genius_tabs['icons'] )['boxicons:cart:basic'] ), 'the icons of the tabs are resolved' );

$account_genius_list   = $account_genius_tabs['tabs'];
$account_genius_list[] = array( 'id' => 'courses', 'type' => 'content', 'label' => 'Courses', 'content' => '<p>Hello</p>[my_shortcode]<script>alert(1)</script>' );
$account_genius_list[] = array( 'id' => 'support', 'type' => 'link', 'label' => 'Support', 'url' => 'https://example.test/help', 'new_tab' => true );

$account_genius_saved = account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_list ), $account_genius_admin );

account_genius_check_same( 200, $account_genius_saved->get_status(), 'tabs save' );
account_genius_check( 1 === (int) get_option( Tab_Endpoints::FLUSH_OPTION ), 'saving tabs schedules a rewrite flush' );

$account_genius_saved_tabs = array_column( $account_genius_saved->get_data()['tabs'], null, 'id' );

account_genius_check( str_contains( $account_genius_saved_tabs['courses']['content'] ?? '', '[my_shortcode]' ), 'content tabs keep shortcodes' );
account_genius_check( ! str_contains( $account_genius_saved_tabs['courses']['content'] ?? '', '<script>' ) || user_can( $account_genius_admin, 'unfiltered_html' ), 'scripts are stripped without unfiltered_html' );

$account_genius_editor_tabs   = $account_genius_list;
$account_genius_editor_tabs[] = array( 'id' => 'news', 'type' => 'content', 'label' => 'News', 'content' => '<p>Hi</p><script>alert(1)</script>' );

$account_genius_shop_manager = account_genius_test_user( 'shop_manager' );
$account_genius_by_manager   = account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_editor_tabs ), $account_genius_shop_manager );
$account_genius_manager_tabs = array_column( $account_genius_by_manager->get_data()['tabs'] ?? array(), null, 'id' );

account_genius_check_same( 200, $account_genius_by_manager->get_status(), 'shop managers can save tabs' );
account_genius_check( ! str_contains( $account_genius_manager_tabs['news']['content'] ?? '<script>', '<script>' ), 'scripts are stripped for users without unfiltered_html' );

$account_genius_without_native = array_values( array_filter( $account_genius_list, fn( $tab ) => 'orders' !== $tab['id'] ) );
account_genius_check_same( 422, account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_without_native ), $account_genius_admin )->get_status(), 'native tabs cannot be removed' );

$account_genius_duplicate   = $account_genius_list;
$account_genius_duplicate[] = array( 'id' => 'courses', 'type' => 'content', 'label' => 'Again' );
account_genius_check_same( 422, account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_duplicate ), $account_genius_admin )->get_status(), 'duplicate tab ids are refused' );

// URL slugs of the WooCommerce tabs, saved in the WooCommerce settings.
$account_genius_slug_backup = get_option( 'woocommerce_myaccount_orders_endpoint', false );
$account_genius_slug_tabs   = array_column( $account_genius_tabs['tabs'], null, 'id' );

account_genius_check_same( WC()->query->query_vars['orders'], $account_genius_slug_tabs['orders']['slug'] ?? null, 'WooCommerce tabs carry their current slug' );
account_genius_check( ! isset( $account_genius_slug_tabs['dashboard']['slug'] ), 'the dashboard has no slug' );

$account_genius_with_slug = function( string $slug, array $extra = array() ) use ( $account_genius_list ): array {
	$tabs = array_map( fn( $tab ) => 'orders' === $tab['id'] ? array_merge( $tab, array( 'slug' => $slug ) ) : $tab, $account_genius_list );

	return array_merge( $tabs, $extra );
};

delete_option( Tab_Endpoints::FLUSH_OPTION );

$account_genius_renamed = account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_with_slug( 'Meus Pedidos' ) ), $account_genius_admin );
$account_genius_renamed_tabs = array_column( $account_genius_renamed->get_data()['tabs'] ?? array(), null, 'id' );

account_genius_check_same( 200, $account_genius_renamed->get_status(), 'a WooCommerce tab slug saves', $account_genius_renamed->get_data() );
account_genius_check_same( 'meus-pedidos', get_option( 'woocommerce_myaccount_orders_endpoint' ), 'the slug is sanitized and saved in the WooCommerce settings' );
account_genius_check_same( 'meus-pedidos', $account_genius_renamed_tabs['orders']['slug'] ?? null, 'the response carries the new slug' );
account_genius_check( ! isset( get_option( 'account_genius_tabs' )[1]['slug'] ), 'slugs are not stored with the tabs' );
account_genius_check( 1 === (int) get_option( Tab_Endpoints::FLUSH_OPTION ), 'a new slug schedules a rewrite flush' );

$account_genius_taken = account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_with_slug( (string) WC()->query->query_vars['downloads'] ) ), $account_genius_admin );

account_genius_check_same( 422, $account_genius_taken->get_status(), 'a slug another endpoint uses is refused' );
account_genius_check( isset( $account_genius_taken->get_data()['data']['fields']['tabs.1'] ), 'the error points at the tab', $account_genius_taken->get_data() );
account_genius_check_same( 'meus-pedidos', get_option( 'woocommerce_myaccount_orders_endpoint' ), 'nothing is saved when a slug is refused' );

account_genius_check_same( 422, account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_with_slug( '' ) ), $account_genius_admin )->get_status(), 'an empty slug is refused' );
account_genius_check_same( 422, account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_with_slug( 'pedidos', array( array( 'id' => 'pedidos', 'type' => 'content', 'label' => 'Pedidos' ) ) ) ), $account_genius_admin )->get_status(), 'a slug a content tab uses is refused' );
account_genius_check_same( 200, account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_with_slug( 'meus-pedidos' ) ), $account_genius_admin )->get_status(), 'an unchanged slug saves' );

if ( false === $account_genius_slug_backup ) {
	delete_option( 'woocommerce_myaccount_orders_endpoint' );
} else {
	update_option( 'woocommerce_myaccount_orders_endpoint', $account_genius_slug_backup );
}

WC()->query->query_vars['orders'] = get_option( 'woocommerce_myaccount_orders_endpoint', 'orders' );

// WooCommerce integration of the tabs.
$account_genius_endpoints = new Tab_Endpoints( account_genius()->container()->get( 'tabs' ) );
$account_genius_menu      = $account_genius_endpoints->menu_items( array( 'dashboard' => 'Dashboard', 'orders' => 'Orders', 'third-party' => 'Third party' ) );

account_genius_check_same( array( 'dashboard', 'orders', 'courses', 'support', 'third-party' ), array_values( array_intersect( array_keys( $account_genius_menu ), array( 'dashboard', 'orders', 'courses', 'support', 'third-party' ) ) ), 'the WooCommerce menu follows the tab order and keeps unknown items at the end' );
account_genius_check_same( 'https://example.test/help', $account_genius_endpoints->link_url( 'https://site.test/my-account/support/', 'support' ), 'link tabs point at their URL' );
account_genius_check_same( 'courses', $account_genius_endpoints->query_vars( array() )['courses'] ?? null, 'content tabs become WooCommerce query vars' );
account_genius_check( str_contains( Tab_Endpoints::render_content( array( 'content' => 'Line' ) ), '<p>Line</p>' ), 'content tabs render paragraphs' );

delete_option( Tab_Endpoints::FLUSH_OPTION );

// Appearance routes.
account_genius_check_same( 200, account_genius_rest( 'GET', '/admin/appearance', array(), $account_genius_admin )->get_status(), 'the appearance payload loads' );

account_genius_rest( 'PUT', '/admin/appearance', array( 'layout' => array( 'nav_position' => 'top' ) ), $account_genius_admin );
account_genius_rest( 'PUT', '/admin/appearance', array( 'layout' => array( 'dashboard_widgets' => array( 'welcome' ) ) ), $account_genius_admin );

$account_genius_layout = account_genius()->container()->get( 'appearance' )->layout();
account_genius_check_same( 'top', $account_genius_layout['nav_position'], 'layout saves merge with the stored layout' );
account_genius_check_same( array( 'welcome' ), $account_genius_layout['dashboard_widgets'], 'dashboard widgets save' );
account_genius_check_same( 200, account_genius_rest( 'POST', '/admin/appearance/reset', array(), $account_genius_admin )->get_status(), 'the appearance resets' );

// Tools.
$account_genius_export = account_genius_rest( 'GET', '/admin/tools/export', array(), $account_genius_admin )->get_data();

account_genius_check_same( 'account-genius', $account_genius_export['plugin'] ?? null, 'exports carry the format marker' );
account_genius_check( isset( $account_genius_export['settings']['general'], $account_genius_export['tabs'], $account_genius_export['appearance'] ), 'exports carry settings, tabs and appearance' );

$account_genius_export['settings']['general']['render_mode'] = 'classic';
$account_genius_export['appearance']['tokens']['color.primary'] = 'not-a-color';

$account_genius_report = account_genius_rest( 'POST', '/admin/tools/import', $account_genius_export, $account_genius_admin )->get_data();

account_genius_check( in_array( 'settings.general', $account_genius_report['imported'] ?? array(), true ), 'valid sections are imported' );
account_genius_check( isset( $account_genius_report['errors']['appearance'] ), 'invalid sections are reported and skipped' );
account_genius_check_same( 'classic', account_genius()->container()->get( 'settings' )->get( 'general', 'render_mode' ), 'imported settings apply' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/tools/import', array( 'plugin' => 'other' ), $account_genius_admin )->get_status(), 'foreign files are refused' );

account_genius_check_same( 204, account_genius_rest( 'POST', '/admin/tools/reset', array( 'scope' => 'settings' ), $account_genius_admin )->get_status(), 'settings reset' );
account_genius_check_same( 'canvas', account_genius()->container()->get( 'settings' )->get( 'general', 'render_mode' ), 'reset restores the default settings' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/tools/reset', array( 'scope' => 'everything' ), $account_genius_admin )->get_status(), 'unknown reset scopes are refused' );

$account_genius_status = account_genius_rest( 'GET', '/admin/tools/status', array(), $account_genius_admin )->get_data();
account_genius_check( in_array( 'WooCommerce', array_column( $account_genius_status, 'label' ), true ), 'the status lists WooCommerce' );

// The bootstrap carries the screen data.
$account_genius_bootstrap = account_genius_rest( 'GET', '/admin/bootstrap', array(), $account_genius_admin )->get_data();
account_genius_check( in_array( 'administrator', array_column( $account_genius_bootstrap['roles'] ?? array(), 'value' ), true ), 'the bootstrap lists the roles' );
account_genius_check( isset( ( (array) $account_genius_bootstrap['schema'] )['dashboard'] ), 'the dashboard module has settings' );
