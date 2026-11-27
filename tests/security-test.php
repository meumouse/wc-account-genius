<?php

/**
 * Account security and privacy: signed-in devices, signing out the others, personal data requests,
 * the switches that turn them off and the account details extras.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Customer\Security_Service;

defined( 'ABSPATH' ) || exit;

$account_genius_member   = account_genius_test_user( 'customer' );
$account_genius_security = account_genius()->container()->get( 'customer.security' );
$account_genius_manager  = WP_Session_Tokens::get_instance( $account_genius_member );
$account_genius_settings = account_genius()->container()->get( 'settings' );

$account_genius_manager->destroy_all();

$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
$account_genius_phone_token = $account_genius_manager->create( time() + DAY_IN_SECONDS );

// A second later, so the two sessions have distinct sign-in times.
sleep( 1 );


$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
$account_genius_desk_token  = $account_genius_manager->create( time() + DAY_IN_SECONDS );

$account_genius_sessions = $account_genius_security->sessions( $account_genius_member, $account_genius_desk_token );

account_genius_check_same( 2, count( $account_genius_sessions ), 'every session is listed' );
account_genius_check( true === $account_genius_sessions[0]['current'], 'the current session comes first' );
account_genius_check_same( array( 'Chrome', 'Windows', 'desktop' ), array( $account_genius_sessions[0]['browser'], $account_genius_sessions[0]['os'], $account_genius_sessions[0]['device'] ), 'the user agent is described' );
account_genius_check_same( array( 'Safari', 'iOS', 'mobile' ), array( $account_genius_sessions[1]['browser'], $account_genius_sessions[1]['os'], $account_genius_sessions[1]['device'] ), 'phones are recognized' );
account_genius_check( ! str_contains( (string) wp_json_encode( $account_genius_sessions ), hash( 'sha256', $account_genius_desk_token ) ), 'session verifiers never leave the server' );

account_genius_check_same( '203.0.113.***', Security_Service::mask_ip( '203.0.113.42' ), 'IPv4 addresses are masked' );
account_genius_check_same( '2001:db8:85a3:****', Security_Service::mask_ip( '2001:db8:85a3::8a2e:370:7334' ), 'IPv6 addresses are masked' );
account_genius_check_same( '', Security_Service::mask_ip( 'not an ip' ), 'invalid addresses are dropped' );

account_genius_check_same( 1, $account_genius_security->destroy_others( $account_genius_member, $account_genius_desk_token ), 'signing out the others closes them' );
account_genius_check( null !== $account_genius_manager->get( $account_genius_desk_token ) && null === $account_genius_manager->get( $account_genius_phone_token ), 'the current session stays' );

// Routes.
account_genius_check_same( 200, account_genius_rest( 'GET', '/customer/sessions', array(), $account_genius_member )->get_status(), 'customers list their sessions' );
account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/sessions' )->get_status(), 'visitors get 401' );

$account_genius_settings->save( 'general', array( 'show_sessions' => false ) );
account_genius_check_same( 403, account_genius_rest( 'GET', '/customer/sessions', array(), $account_genius_member )->get_status(), 'the sessions list can be turned off' );
$account_genius_settings->save( 'general', array( 'show_sessions' => true ) );

// Privacy requests.
$account_genius_settings->save( 'general', array( 'privacy_erasure' => false ) );
account_genius_check_same( 403, account_genius_rest( 'POST', '/customer/privacy/erase', array(), $account_genius_member )->get_status(), 'erasure requests are off by default' );

$account_genius_mail = fn() => false;
add_filter( 'pre_wp_mail', $account_genius_mail );

$account_genius_export = account_genius_rest( 'POST', '/customer/privacy/export', array(), $account_genius_member );

account_genius_check_same( 200, $account_genius_export->get_status(), 'customers request a copy of their data', $account_genius_export->get_data() );
account_genius_check_same( 409, account_genius_rest( 'POST', '/customer/privacy/export', array(), $account_genius_member )->get_status(), 'a second request while one is waiting is refused' );

remove_filter( 'pre_wp_mail', $account_genius_mail );

foreach ( get_posts( array( 'post_type' => 'user_request', 'post_status' => 'any', 'author' => $account_genius_member, 'numberposts' => -1, 'fields' => 'ids' ) ) as $account_genius_request ) {
	wp_delete_post( $account_genius_request, true );
}

foreach ( get_posts( array( 'post_type' => 'user_request', 'post_status' => 'any', 'title' => get_userdata( $account_genius_member )->user_email, 'numberposts' => -1, 'fields' => 'ids' ) ) as $account_genius_request ) {
	wp_delete_post( $account_genius_request, true );
}

account_genius_test_clear_rate_limits();

// Account details extras.
$account_genius_account = account_genius_rest( 'GET', '/customer/account', array(), $account_genius_member )->get_data();

account_genius_check( array_key_exists( 'phone', $account_genius_account ) && ! empty( $account_genius_account['registered']['iso'] ), 'account details carry the phone and the registration date', $account_genius_account );

$account_genius_manager->destroy_all();
