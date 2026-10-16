<?php

/**
 * Integrations: navigation of third-party endpoints, Vue endpoints, tab localization (WPML and
 * Polylang), cache and optimization exclusions, the block and the Subscriptions module.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Core\Dependencies;
use MeuMouse\Account_Genius\Integrations\Block;
use MeuMouse\Account_Genius\Integrations\Cache;
use MeuMouse\Account_Genius\Integrations\Multilingual;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_boot      = $account_genius_container->get( 'boot_payload' );
$account_genius_customer  = get_userdata( account_genius_test_user( 'customer' ) );

delete_option( 'account_genius_tabs' );

// Endpoints added by other plugins appear before "Log out" until the merchant places them.
$account_genius_menu = fn( $items ) => array_merge( (array) $items, array( 'ag-test-points' => 'Points' ) );
$account_genius_vue  = fn( $endpoints ) => array_merge( (array) $endpoints, array( 'ag-test-points' ) );

add_filter( 'woocommerce_account_menu_items', $account_genius_menu, 99 );

$account_genius_items = $account_genius_boot->navigation( $account_genius_customer );
$account_genius_ids   = array_column( $account_genius_items, 'id' );
$account_genius_extra = $account_genius_items[ array_search( 'ag-test-points', $account_genius_ids, true ) ] ?? array();

account_genius_check( in_array( 'ag-test-points', $account_genius_ids, true ), 'third-party endpoints without a tab reach the navigation' );
account_genius_check_same( array_search( 'customer-logout', $account_genius_ids, true ) - 1, array_search( 'ag-test-points', $account_genius_ids, true ), 'they are placed before "Log out"' );
account_genius_check_same( 'server', $account_genius_extra['renderer'] ?? null, 'they are rendered by PHP by default' );

add_filter( 'Account_Genius/Customer/Vue_Endpoints', $account_genius_vue );

$account_genius_items = $account_genius_boot->navigation( $account_genius_customer );
$account_genius_extra = $account_genius_items[ array_search( 'ag-test-points', array_column( $account_genius_items, 'id' ), true ) ] ?? array();
account_genius_check_same( 'vue', $account_genius_extra['renderer'] ?? null, 'Account_Genius/Customer/Vue_Endpoints moves an endpoint to a Vue view' );

remove_filter( 'woocommerce_account_menu_items', $account_genius_menu, 99 );
remove_filter( 'Account_Genius/Customer/Vue_Endpoints', $account_genius_vue );

// Tab localization.
$account_genius_tabs = $account_genius_container->get( 'tabs' );
$account_genius_tabs->save( array_merge( $account_genius_tabs->all(), array(
	array( 'id' => 'ag-test-help', 'type' => 'content', 'label' => 'Help', 'content' => 'Hello', 'enabled' => true ),
) ) );

$account_genius_localize = function( $tab ) {
	if ( 'ag-test-help' === $tab['id'] ) {
		$tab['label']   = 'Ajuda';
		$tab['content'] = 'Olá';
	}

	return $tab;
};

add_filter( 'Account_Genius/Tabs/Localize', $account_genius_localize );

$account_genius_labels = array_column( $account_genius_boot->navigation( $account_genius_customer ), 'label', 'id' );
account_genius_check_same( 'Ajuda', $account_genius_labels['ag-test-help'] ?? null, 'tab labels pass through Account_Genius/Tabs/Localize' );
account_genius_check_same( 'Help', $account_genius_tabs->get( 'ag-test-help' )['label'] ?? null, 'the stored tab keeps the original text' );

$account_genius_content = account_genius_rest( 'GET', '/customer/tabs/ag-test-help', array(), $account_genius_customer->ID )->get_data();
account_genius_check( str_contains( (string) ( $account_genius_content['html'] ?? '' ), 'Olá' ), 'tab content is localized too' );

remove_filter( 'Account_Genius/Tabs/Localize', $account_genius_localize );

$account_genius_strings = Multilingual::strings( array( 'id' => 'x', 'label' => 'Help', 'content' => '<p>Text</p>', 'url' => '' ) );
account_genius_check_same( array( 'tab_x_label', 'tab_x_content' ), array_keys( $account_genius_strings ), 'non-empty tab texts become translatable strings' );
account_genius_check( $account_genius_strings['tab_x_content']['multiline'], 'tab content is registered as multiline' );

$account_genius_wpml = fn( $value, $context, $name ) => 'tab_x_label' === $name && Multilingual::CONTEXT === $context ? 'Ayuda' : $value;
add_filter( 'wpml_translate_single_string', $account_genius_wpml, 10, 3 );
account_genius_check_same( 'Ayuda', ( new Multilingual( $account_genius_tabs ) )->translate_tab( array( 'id' => 'x', 'label' => 'Help' ) )['label'] ?? null, 'WPML translations are applied' );
remove_filter( 'wpml_translate_single_string', $account_genius_wpml, 10 );

// Cache and optimization plugins.
$account_genius_cache = new Cache();
account_genius_check( in_array( 'wc-account-genius/app/dist/', $account_genius_cache->exclude_scripts( array( 'jquery' ) ), true ), 'the panel scripts are excluded from JavaScript optimizations' );
account_genius_check( str_contains( $account_genius_cache->exclude_scripts_csv( 'a.js, b.js' ), 'accountGeniusCustomer' ), 'the comma-separated exclusion list gets the panel scripts' );
account_genius_check( in_array( 'account-genius-customer', $account_genius_cache->exclude_handles( array() ), true ), 'the panel handles are excluded' );

$account_genius_rejected = $account_genius_cache->reject_uris( array() );
$account_genius_path     = (string) wp_parse_url( (string) wc_get_page_permalink( 'myaccount' ), PHP_URL_PATH );
account_genius_check_same( array( rtrim( $account_genius_path, '/' ) . '/(.*)' ), $account_genius_rejected, 'WP Rocket never caches the My Account page' );

// Block.
account_genius_check( WP_Block_Type_Registry::get_instance()->is_registered( Block::NAME ), 'the Account Genius block is registered' );
account_genius_check_same( '', ( new Block() )->render( array() ), 'the block renders nothing outside the My Account page' );

// Subscriptions module.
$account_genius_module = $account_genius_container->get( 'modules' )->get( 'subscriptions' );
account_genius_check( null !== $account_genius_module, 'the Subscriptions module is registered' );

if ( Dependencies::is_active( 'woocommerce-subscriptions' ) ) {
	account_genius_check_same( 200, account_genius_rest( 'GET', '/customer/subscriptions', array(), $account_genius_customer->ID )->get_status(), 'GET /customer/subscriptions answers' );
	account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/subscriptions/999999999', array(), $account_genius_customer->ID )->get_status(), 'unknown subscriptions answer 404' );
} else {
	account_genius_check( ! $account_genius_module->is_available() && str_contains( $account_genius_module->unavailable_reason(), 'WooCommerce Subscriptions' ), 'without WooCommerce Subscriptions the module says what it needs' );
	account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/subscriptions', array(), $account_genius_customer->ID )->get_status(), 'without WooCommerce Subscriptions its routes do not exist' );
}
