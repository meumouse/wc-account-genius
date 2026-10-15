<?php

/**
 * REST: route registration, admin permissions, bootstrap payload, settings and module routes.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

$account_genius_admin      = account_genius_test_user( 'administrator' );
$account_genius_subscriber = account_genius_test_user( 'subscriber' );

$account_genius_routes = rest_get_server()->get_routes( ACCOUNT_GENIUS_REST_NAMESPACE );

foreach ( array( '/admin/bootstrap', '/admin/modules', '/admin/license', '/admin/license/activate', '/admin/updates/check' ) as $account_genius_route ) {
	account_genius_check( isset( $account_genius_routes[ '/' . ACCOUNT_GENIUS_REST_NAMESPACE . $account_genius_route ] ), "route {$account_genius_route} is registered" );
}

// Permissions.
account_genius_check_same( 401, account_genius_rest( 'GET', '/admin/bootstrap' )->get_status(), 'visitors get 401 on admin routes' );
account_genius_check_same( 403, account_genius_rest( 'GET', '/admin/bootstrap', array(), $account_genius_subscriber )->get_status(), 'users without the capability get 403' );

$account_genius_response = account_genius_rest( 'GET', '/admin/bootstrap', array(), $account_genius_admin );
$account_genius_data     = $account_genius_response->get_data();

account_genius_check_same( 200, $account_genius_response->get_status(), 'administrators can read the bootstrap' );
account_genius_check_same( 'no-store', $account_genius_response->get_headers()['Cache-Control'] ?? null, 'admin responses are not cached' );
account_genius_check_same( ACCOUNT_GENIUS_VERSION, $account_genius_data['version'] ?? null, 'the bootstrap carries the version' );
account_genius_check( isset( ( (array) $account_genius_data['schema'] )['general']['fields'] ), 'the bootstrap carries the settings schema', array_keys( (array) ( $account_genius_data['schema'] ?? array() ) ) );
account_genius_check( isset( ( (array) $account_genius_data['settings'] )['general']['values'] ), 'the bootstrap carries the settings values' );
account_genius_check( is_array( $account_genius_data['license'] ?? null ) && array_key_exists( 'configured', $account_genius_data['license'] ), 'the bootstrap carries the license summary' );
account_genius_check( in_array( 'avatar', array_column( $account_genius_data['modules'] ?? array(), 'id' ), true ), 'the bootstrap lists the modules' );

// Settings routes.
$account_genius_invalid = account_genius_rest( 'PUT', '/admin/settings/general', array( 'render_mode' => 'fullscreen' ), $account_genius_admin );
account_genius_check_same( 422, $account_genius_invalid->get_status(), 'invalid settings answer 422' );
account_genius_check_same( 'account_genius_validation_failed', $account_genius_invalid->get_data()['code'] ?? null, 'the validation error code is stable' );

$account_genius_valid = account_genius_rest( 'PUT', '/admin/settings/general', array( 'render_mode' => 'canvas' ), $account_genius_admin );
account_genius_check_same( 200, $account_genius_valid->get_status(), 'valid settings save' );
account_genius_check_same( 'canvas', ( (array) ( $account_genius_valid->get_data()['values'] ?? array() ) )['render_mode'] ?? null, 'the response carries the saved values' );
account_genius_check_same( 404, account_genius_rest( 'GET', '/admin/settings/nope', array(), $account_genius_admin )->get_status(), 'unknown settings modules answer 404' );
account_genius()->container()->get( 'settings' )->reset( 'general' );

// Module routes.
$account_genius_toggle = account_genius_rest( 'PUT', '/admin/modules/avatar', array( 'enabled' => false ), $account_genius_admin );
account_genius_check_same( 200, $account_genius_toggle->get_status(), 'modules can be toggled' );
account_genius_check_same( false, $account_genius_toggle->get_data()['enabled'] ?? null, 'the toggle response carries the new state' );
account_genius_check_same( 409, account_genius_rest( 'PUT', '/admin/modules/general', array( 'enabled' => false ), $account_genius_admin )->get_status(), 'core modules answer 409 to a toggle' );
account_genius_rest( 'PUT', '/admin/modules/avatar', array( 'enabled' => true ), $account_genius_admin );

// Every response is noindex.
account_genius_check_same( 'noindex', $account_genius_response->get_headers()['X-Robots-Tag'] ?? null, 'responses are noindex' );
