<?php

/**
 * Sign-in providers: buttons of the sign-in screens, the "Connected accounts" card and the login
 * challenge.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Ui\Ui;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_providers = $account_genius_container->get( 'auth.providers' );
$account_genius_customer  = account_genius_test_user( 'customer' );

$account_genius_providers->register( 'test-social', array(
	'label'    => 'Continue with Test',
	'labels'   => array( 'register' => 'Sign up with Test', 'account' => 'Test' ),
	'mark'     => array( 'source' => 'boxicons', 'name' => 'facebook', 'pack' => 'brands' ),
	'url'      => fn( string $context ) => 'https://social.example/auth?context=' . $context,
	'position' => 'below',
	'order'    => 5,
	'account'  => array(
		'linked' => fn( int $user_id ) => (string) get_user_meta( $user_id, 'account_genius_test_social', true ),
		'link'   => fn() => 'https://social.example/link',
		'unlink' => fn( int $user_id ) => delete_user_meta( $user_id, 'account_genius_test_social' ),
	),
) );
$account_genius_providers->register( 'test-down', array(
	'label' => 'Down',
	'start' => 'my-plugin/v1/start',
	'ready' => fn() => false,
) );
$account_genius_providers->register( 'test-start', array(
	'label'    => 'Started',
	'start'    => 'my-plugin/v1/start',
	'contexts' => array( 'login' ),
	'order'    => 50,
) );

// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- the refused registration notice is expected.
set_error_handler( fn() => true, E_USER_NOTICE );
account_genius_check_same( false, $account_genius_providers->register( 'no-target', array( 'label' => 'Nowhere' ) ), 'buttons need a URL or a start route' );
restore_error_handler();

$account_genius_panel = array_column( $account_genius_providers->for_panel(), null, 'id' );

account_genius_check( ! isset( $account_genius_panel['test-down'] ), 'providers that are not ready are left out' );
account_genius_check_same( 'below', $account_genius_panel['test-social']['position'] ?? null, 'providers keep their position' );
account_genius_check_same( 'https://social.example/auth?context=register', ( (array) $account_genius_panel['test-social']['urls'] )['register'] ?? null, 'URLs are built per screen' );
account_genius_check_same( 'Sign up with Test', ( (array) $account_genius_panel['test-social']['labels'] )['register'] ?? null, 'labels can change per screen' );
account_genius_check_same( rest_url( 'my-plugin/v1/start' ), $account_genius_panel['test-start']['start'] ?? null, 'start routes become REST URLs' );
account_genius_check_same( array( 'login' ), $account_genius_panel['test-start']['contexts'] ?? null, 'providers can skip the registration screen' );

$account_genius_order = array_keys( $account_genius_panel );

account_genius_check( array_search( 'test-social', $account_genius_order, true ) < array_search( 'test-start', $account_genius_order, true ), 'providers follow their order' );
account_genius_check( in_array( array( 'source' => 'boxicons', 'name' => 'facebook', 'pack' => 'brands' ), $account_genius_providers->icon_refs(), true ), 'marks are sent as icons' );

// "Connected accounts".
update_user_meta( $account_genius_customer, 'account_genius_test_social', 'alex@social.example' );

$account_genius_rows = array_column( account_genius_rest( 'GET', '/customer/account', array(), $account_genius_customer )->get_data()['connections'] ?? array(), null, 'id' );

account_genius_check_same(
	array( 'id' => 'test-social', 'label' => 'Test', 'mark' => array( 'source' => 'boxicons', 'name' => 'facebook', 'pack' => 'brands' ), 'linked' => true, 'detail' => 'alex@social.example', 'link_url' => '', 'can_unlink' => true ),
	$account_genius_rows['test-social'] ?? null,
	'the account details list the linked providers'
);

$account_genius_response = account_genius_rest( 'DELETE', '/customer/connections/test-social', array(), $account_genius_customer );
$account_genius_rows     = array_column( $account_genius_response->get_data()['connections'] ?? array(), null, 'id' );

account_genius_check_same( 200, $account_genius_response->get_status(), 'customers unlink a provider' );
account_genius_check_same( 'https://social.example/link', $account_genius_rows['test-social']['link_url'] ?? null, 'an unlinked provider offers to link again' );
account_genius_check_same( 404, account_genius_rest( 'DELETE', '/customer/connections/test-start', array(), $account_genius_customer )->get_status(), 'providers without an account can\'t be unlinked' );

// The login challenge: a plugin asks for a second step once the password matched.
$account_genius_login    = 'ag_challenge_' . wp_rand( 1000, 9999 );
$account_genius_password = wp_generate_password( 20 );
$account_genius_user     = wp_insert_user( array( 'user_login' => $account_genius_login, 'user_pass' => $account_genius_password, 'user_email' => $account_genius_login . '@example.com', 'role' => 'customer' ) );
$account_genius_filter   = fn( $error, WP_User $user ) => new WP_Error( 'my_plugin_2fa', 'Enter the code we sent.', array( 'challenge' => array( Ui::text( 'Code for ' . $user->user_login ) ) ) );

// Auth routes take the visitor's REST nonce.
wp_set_current_user( 0 );
$account_genius_nonce = array( 'X-WP-Nonce' => wp_create_nonce( 'wp_rest' ) );

account_genius_test_clear_rate_limits();
add_filter( 'Account_Genius/Auth/Login_Challenge', $account_genius_filter, 10, 2 );

$account_genius_wrong = account_genius_rest( 'POST', '/auth/login', array( 'login' => $account_genius_login, 'password' => 'wrong-password' ), 0, $account_genius_nonce );
$account_genius_right = account_genius_rest( 'POST', '/auth/login', array( 'login' => $account_genius_login, 'password' => $account_genius_password ), 0, $account_genius_nonce );

remove_filter( 'Account_Genius/Auth/Login_Challenge', $account_genius_filter, 10 );

account_genius_check_same( 'account_genius_login_failed', $account_genius_wrong->get_data()['code'] ?? null, 'a wrong password never reaches the challenge' );
account_genius_check_same( 'account_genius_login_challenge', $account_genius_right->get_data()['code'] ?? null, 'the right password meets the challenge' );
account_genius_check_same( 401, $account_genius_right->get_status(), 'the sign-in is refused' );
account_genius_check_same( 'Code for ' . $account_genius_login, $account_genius_right->get_data()['data']['challenge']['nodes'][0]['props']['text'] ?? null, 'the challenge carries its nodes' );

account_genius_test_clear_rate_limits();
$account_genius_ok = account_genius_rest( 'POST', '/auth/login', array( 'login' => $account_genius_login, 'password' => $account_genius_password ), 0, $account_genius_nonce );

account_genius_check_same( 200, $account_genius_ok->get_status(), 'without a challenge the sign-in goes on' );

wp_set_current_user( 0 );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( (int) $account_genius_user );
account_genius_test_clear_rate_limits();
