<?php

/**
 * Screens, dashboard widgets, forms, islands and add-on section blocks described in PHP.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Account\Tab_Repository;
use MeuMouse\Account_Genius\Ui\Ui;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_screens   = $account_genius_container->get( 'ui.screens' );
$account_genius_customer  = account_genius_test_user( 'customer' );

// A screen: registered once, with its endpoint, tab and Vue renderer.
$account_genius_screens->register( 'test-points', array(
	'label'  => 'Test points',
	'icon'   => 'gift',
	'render' => fn( WP_User $user, array $query ) => array(
		Ui::metric( array( 'label' => 'Balance', 'value' => 10 + (int) ( $query['value'] ?? 0 ) ) ),
		Ui::form( array( array( 'key' => 'points', 'type' => 'number', 'label' => 'Points', 'value' => 100 ) ), 'Redeem' )->action( Ui::request( 'POST', 'my/v1/redeem', array( 'then' => 'reload' ) ) ),
	),
) );
$account_genius_screens->register( 'test-hidden', array(
	'label'   => 'Hidden',
	'render'  => fn() => array( Ui::text( 'Secret' ) ),
	'visible' => fn() => false,
) );

// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- the refused registration notice is expected.
set_error_handler( fn() => true, E_USER_NOTICE );
account_genius_check_same( false, $account_genius_screens->register( 'test-points', array( 'label' => 'Again', 'render' => fn() => array() ) ), 'screen ids are unique' );
account_genius_check_same( false, $account_genius_screens->register( 'no-render', array( 'label' => 'No render' ) ), 'screens need a render callback' );
restore_error_handler();

account_genius_check( in_array( 'test-points', $account_genius_screens->vue_endpoints( array() ), true ), 'screens render in Vue' );
account_genius_check_same( 'test-points', $account_genius_screens->query_vars( array() )['test-points'] ?? null, 'screens add their query var' );
account_genius_check_same( 'Test points', $account_genius_screens->module_endpoints( array() )['test-points']['label'] ?? null, 'screens become navigation tabs' );

$account_genius_items = $account_genius_screens->menu_items( array( 'dashboard' => 'Dashboard', 'customer-logout' => 'Log out' ) );

account_genius_check_same( array( 'dashboard', 'test-points', 'customer-logout' ), array_keys( $account_genius_items ), 'screen menu items land before "Log out"; hidden screens are left out' );

$account_genius_response = account_genius_rest( 'GET', '/customer/screens/test-points', array( 'value' => '5' ), $account_genius_customer );
$account_genius_data     = $account_genius_response->get_data();

account_genius_check_same( 200, $account_genius_response->get_status(), 'GET /customer/screens/{id} answers' );
account_genius_check_same( 'Test points', $account_genius_data['title'] ?? null, 'the title defaults to the label' );
account_genius_check_same( array( 'content-1', 'content-2' ), array_column( $account_genius_data['ui']['sections'] ?? array(), 'id' ), 'the nodes are the sections of the screen view' );
account_genius_check_same( 15, $account_genius_data['ui']['sections'][0]['node']['props']['value'] ?? null, 'the callback gets the endpoint value' );
account_genius_check_same( 'form', $account_genius_data['ui']['sections'][1]['node']['component'] ?? null, 'forms are sent' );
account_genius_check_same( 'request', $account_genius_data['ui']['sections'][1]['node']['action']['type'] ?? null, 'forms keep their request action' );
account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/screens/test-hidden', array(), $account_genius_customer )->get_status(), 'hidden screens answer 404' );
account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/screens/nope', array(), $account_genius_customer )->get_status(), 'unknown screens answer 404' );
account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/screens/test-points' )->get_status(), 'visitors get 401' );

// Plugins change a screen like any view.
$account_genius_after = fn( array $nodes ) => array_merge( $nodes, array( Ui::notice( array( 'text' => 'Added' ) ) ) );

add_filter( 'Account_Genius/Ui/Region/screen.test-points.after', $account_genius_after );
$account_genius_data = account_genius_rest( 'GET', '/customer/screens/test-points', array(), $account_genius_customer )->get_data();
remove_filter( 'Account_Genius/Ui/Region/screen.test-points.after', $account_genius_after );

account_genius_check_same( 'notice', end( $account_genius_data['ui']['sections'] )['node']['component'] ?? null, 'screens have an "after" region' );

// Forms: fields are validated like any prop.
$account_genius_clean = $account_genius_container->get( 'ui.sanitizer' )->sanitize( array(
	Ui::form(
		array(
			array( 'key' => 'email', 'type' => 'email', 'label' => 'E-mail', 'onclick' => 'x' ),
			array( 'type' => 'text', 'label' => 'No key' ),
			array( 'key' => 'plan', 'type' => 'select', 'options' => array( array( 'value' => 'a', 'label' => 'A' ), array( 'value' => 'b' ) ) ),
			array( 'key' => 'weird', 'type' => 'script' ),
		),
		'Send'
	)->action( Ui::open( 'https://example.com' ) ),
) );

account_genius_check_same(
	array(
		array( 'key' => 'email', 'type' => 'email', 'label' => 'E-mail' ),
		array( 'key' => 'plan', 'type' => 'select', 'options' => array( array( 'value' => 'a', 'label' => 'A' ) ) ),
		array( 'key' => 'weird' ),
	),
	$account_genius_clean['nodes'][0]['props']['fields'] ?? null,
	'form fields: unknown props, fields without a key and options without a label are dropped'
);
account_genius_check( ! isset( $account_genius_clean['nodes'][0]['action'] ), 'forms only take request actions' );

// Dashboard widgets.
$account_genius_widgets = $account_genius_container->get( 'ui.widgets' );

$account_genius_widgets->register( 'test-widget', array(
	'label'  => 'Test widget',
	'size'   => 'third',
	'render' => fn( int $user_id, array $context ) => array( Ui::stat_tile( array( 'label' => 'User', 'value' => empty( $context['preview'] ) ? $user_id : 'sample' ) ) ),
) );

account_genius_check_same( 'Test widget', $account_genius_widgets->layout_options( array( 'dashboard_widgets' => array( 'options' => array() ) ) )['dashboard_widgets']['options']['test-widget'] ?? null, 'widgets join the Dashboard screen options' );
account_genius_check_same( 'third', $account_genius_widgets->sizes()['test-widget'] ?? null, 'widgets have a default size' );
account_genius_check_same( array(), $account_genius_widgets->payloads( $account_genius_customer, array( 'welcome' ) ), 'disabled widgets are not built' );
account_genius_check_same( $account_genius_customer, $account_genius_widgets->payloads( $account_genius_customer, array( 'test-widget' ) )['test-widget']['nodes'][0]['props']['value'] ?? null, 'enabled widgets are built for the customer' );
account_genius_check_same( 'sample', $account_genius_widgets->payloads( 0, array( 'test-widget' ), true )['test-widget']['nodes'][0]['props']['value'] ?? null, 'the preview gets sample data' );

// Islands: markup a plugin prints, drawn by the panel.
$account_genius_html = account_genius_render_ui( array( Ui::heading( 'Hello <b>there</b>' ), Ui::button( 'Store' )->action( Ui::open( 'https://example.com/shop' ) ) ) );

account_genius_check( str_contains( $account_genius_html, 'class="ag-ui-island" data-ag-ui="' ), 'islands carry their payload' );
account_genius_check( str_contains( $account_genius_html, '<h3>Hello &lt;b&gt;there&lt;/b&gt;</h3>' ), 'the fallback HTML escapes text' );
account_genius_check( str_contains( $account_genius_html, '<a href="https://example.com/shop" class="button">Store</a>' ), 'the fallback HTML keeps links' );
account_genius_check_same( '', account_genius_render_ui( array( Ui::component( 'nope' ) ) ), 'islands without valid nodes print nothing' );

// Blocks add-ons offer to "sections" tabs.
$account_genius_types = function ( array $types ): array {
	$types['coupon'] = array(
		'label'  => 'Coupon',
		'fields' => array(
			array( 'key' => 'code', 'type' => 'text', 'label' => 'Code', 'default' => 'WELCOME' ),
			array( 'key' => 'big', 'type' => 'toggle', 'label' => 'Big', 'default' => false ),
		),
		'render' => fn( array $values, WP_User $user ) => array( Ui::copy_field( $values['code'], $user->exists() ? 'Yours' : '' ) ),
	);
	$types['text']   = array( 'label' => 'Not allowed', 'render' => fn() => array() );

	return $types;
};

add_filter( 'Account_Genius/Tabs/Section_Types', $account_genius_types );

$account_genius_section_types = new MeuMouse\Account_Genius\Ui\Section_Types();

account_genius_check_same( array( 'coupon' ), array_column( $account_genius_section_types->for_admin(), 'type' ), 'add-ons can\'t replace core blocks' );
account_genius_check_same( array( 'code' => 'x', 'big' => true ), $account_genius_section_types->sanitize( 'coupon', array( 'code' => '<b>x</b>', 'big' => '1', 'extra' => 'y' ) ), 'block values follow their fields' );
account_genius_check_same( array( 'code' => 'WELCOME', 'big' => false ), $account_genius_section_types->sanitize( 'coupon', array() ), 'missing values take their default' );
account_genius_check_same( 'Yours', $account_genius_section_types->payload( array( 'type' => 'coupon', 'values' => array() ), get_userdata( $account_genius_customer ) )['nodes'][0]['props']['label'] ?? null, 'blocks become nodes for the customer' );

remove_filter( 'Account_Genius/Tabs/Section_Types', $account_genius_types );
