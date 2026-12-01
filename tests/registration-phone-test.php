<?php

/**
 * Phone on registration (General setting `register_phone`, Auth\Registration_Phone): asked for with or
 * without Joinotify, refused when missing or not international, saved as the account phone, and moved
 * from the 3.0.0 setting of Sign in with WhatsApp on upgrade.
 *
 * @since 3.0.1
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Auth\Registration_Phone;
use MeuMouse\Account_Genius\Modules\Module_Registry;
use MeuMouse\Account_Genius\Settings\Repository;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_settings  = $account_genius_container->get( 'settings' );
$account_genius_phone     = $account_genius_container->get( 'auth.phone' );
$account_genius_stored    = (array) get_option( Repository::OPTION, array() );
$account_genius_modules   = get_option( Module_Registry::OPTION, array() );

// Without a saved choice the registration doesn't ask (stores without Joinotify keep their form).
$account_genius_without = $account_genius_stored;
unset( $account_genius_without['general']['register_phone'] );
update_option( Repository::OPTION, $account_genius_without );

account_genius_check_same( Registration_Phone::HIDDEN, $account_genius_phone->mode(), 'the phone is not asked by default' );
account_genius_check_same( Registration_Phone::HIDDEN, $account_genius_container->get( 'auth' )->settings()['register_phone'] ?? null, 'the panel gets the mode with the auth settings' );

// Upgrade from 3.0.0: the choice made in Sign in with WhatsApp moves to the General settings.
update_option( Repository::OPTION, array_merge( $account_genius_without, array( 'whatsapp_login' => array( 'register_phone' => 'optional' ) ) ) );
Registration_Phone::migrate();
account_genius_check_same( 'optional', get_option( Repository::OPTION )['general']['register_phone'] ?? null, 'the WhatsApp choice moves to General' );

update_option( Repository::OPTION, array_merge( $account_genius_without, array( 'whatsapp_login' => array() ) ) );
update_option( Module_Registry::OPTION, array_merge( (array) $account_genius_modules, array( 'whatsapp_login' => true ) ) );
Registration_Phone::migrate();
account_genius_check_same( 'required', get_option( Repository::OPTION )['general']['register_phone'] ?? null, 'an active WhatsApp module keeps its default (required)' );

update_option( Repository::OPTION, array_merge( $account_genius_without, array( 'general' => array( 'register_phone' => 'hidden' ), 'whatsapp_login' => array( 'register_phone' => 'required' ) ) ) );
Registration_Phone::migrate();
account_genius_check_same( 'hidden', get_option( Repository::OPTION )['general']['register_phone'] ?? null, 'a General choice already saved stays' );

update_option( Module_Registry::OPTION, $account_genius_modules );
update_option( Repository::OPTION, $account_genius_without );

// Validation, without any module: required, international, only for the registration form.
$account_genius_settings->save( 'general', array( 'register_phone' => Registration_Phone::REQUIRED ) );

account_genius_check_same( array( 'account_genius_phone_required' ), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'form' ) )->get_error_codes(), 'a required phone must be sent' );
account_genius_check_same( array( 'account_genius_phone_invalid' ), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'form', 'phone' => '(11) 98765-4321' ) )->get_error_codes(), 'a number without its country is refused' );
account_genius_check_same( array( 'account_genius_phone_invalid' ), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'form', 'phone' => '+12' ) )->get_error_codes(), 'a number too short is refused' );
account_genius_check_same( array(), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'form', 'phone' => '+55 11 98765-4321' ) )->get_error_codes(), 'an international number passes' );
account_genius_check_same( array(), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'google' ) )->get_error_codes(), 'accounts from another service skip it' );
account_genius_check_same( array( 'user_phone' => '+5511987654321' ), $account_genius_phone->meta( array( 'source' => 'form', 'phone' => '+55 (11) 98765-4321' ) ), 'saved as the account phone, E.164' );

$account_genius_settings->save( 'general', array( 'register_phone' => Registration_Phone::OPTIONAL ) );
account_genius_check_same( array(), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'form' ) )->get_error_codes(), 'an optional phone may be left out' );
account_genius_check_same( array( 'account_genius_phone_invalid' ), $account_genius_phone->errors( new WP_Error(), array( 'source' => 'form', 'phone' => 'abc' ) )->get_error_codes(), 'but a typed one must be valid' );

$account_genius_settings->save( 'general', array( 'register_phone' => Registration_Phone::HIDDEN ) );
account_genius_check_same( array(), $account_genius_phone->meta( array( 'source' => 'form', 'phone' => '+5511987654321' ) ), 'a phone not asked for is not saved' );

// Through POST /auth/register. Sign in with WhatsApp, when booted, adds a code step (covered by its own
// test): turned off here, so the same checks run with or without Joinotify.
if ( $account_genius_container->has( 'whatsapp_login' ) ) {
	$account_genius_settings->save( 'whatsapp_login', array( 'verify_register' => false ) );
}

{
	$account_genius_open  = fn() => 'yes';
	$account_genius_nonce = array( 'X-WP-Nonce' => ( function() {
		wp_set_current_user( 0 );

		return wp_create_nonce( 'wp_rest' );
	} )() );

	add_filter( 'pre_option_woocommerce_enable_myaccount_registration', $account_genius_open );
	add_filter( 'pre_option_woocommerce_registration_generate_username', $account_genius_open );
	add_filter( 'pre_option_woocommerce_registration_generate_password', $account_genius_open );
	add_filter( 'send_auth_cookies', '__return_false' );

	try {
		account_genius_test_clear_rate_limits();
		$account_genius_settings->save( 'general', array( 'register_phone' => Registration_Phone::REQUIRED ) );

		$account_genius_missing = account_genius_rest( 'POST', '/auth/register', array( 'email' => 'ag_phone_reg1@example.test' ), 0, $account_genius_nonce );

		account_genius_check_same( 422, $account_genius_missing->get_status(), 'the route refuses a registration without the required phone' );
		account_genius_check( isset( $account_genius_missing->get_data()['data']['fields']['phone'] ), 'under the phone field' );

		$account_genius_created = account_genius_rest( 'POST', '/auth/register', array( 'email' => 'ag_phone_reg1@example.test', 'phone' => '+351 912 345 678' ), 0, $account_genius_nonce );
		$account_genius_user    = (int) ( $account_genius_created->get_data()['user_id'] ?? 0 );

		if ( $account_genius_user ) {
			$GLOBALS['account_genius_test_created_users'][] = $account_genius_user;
		}

		account_genius_check_same( 200, $account_genius_created->get_status(), 'an international number creates the account', $account_genius_created->get_data() );
		account_genius_check_same( '+351912345678', get_user_meta( $account_genius_user, 'user_phone', true ), 'the number is the account phone' );
		account_genius_check_same( '', get_user_meta( $account_genius_user, 'billing_phone', true ), 'the billing phone is left to the address' );

		$account_genius_settings->save( 'general', array( 'register_phone' => Registration_Phone::OPTIONAL ) );
		wp_set_current_user( 0 );

		$account_genius_optional = account_genius_rest( 'POST', '/auth/register', array( 'email' => 'ag_phone_reg2@example.test' ), 0, $account_genius_nonce );
		$account_genius_user     = (int) ( $account_genius_optional->get_data()['user_id'] ?? 0 );

		if ( $account_genius_user ) {
			$GLOBALS['account_genius_test_created_users'][] = $account_genius_user;
		}

		account_genius_check_same( 200, $account_genius_optional->get_status(), 'an optional phone may be left out', $account_genius_optional->get_data() );
		account_genius_check( ! metadata_exists( 'user', $account_genius_user, 'user_phone' ), 'and no phone is saved' );
	} finally {
		remove_filter( 'pre_option_woocommerce_enable_myaccount_registration', $account_genius_open );
		remove_filter( 'pre_option_woocommerce_registration_generate_username', $account_genius_open );
		remove_filter( 'pre_option_woocommerce_registration_generate_password', $account_genius_open );
		remove_filter( 'send_auth_cookies', '__return_false' );
		wp_set_current_user( 0 );
	}
}

update_option( Repository::OPTION, $account_genius_stored );
