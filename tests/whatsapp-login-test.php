<?php

/**
 * Sign in with WhatsApp (module whatsapp_login): number matching, the request and verify routes and
 * the boot payload. Codes go through a test Joinotify OTP channel that keeps them instead of sending.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Core\Dependencies;
use MeuMouse\Account_Genius\Modules\Whatsapp_Login\Whatsapp_Login_Module;
use MeuMouse\Joinotify\Otp_Login\Channel_Interface;
use MeuMouse\Joinotify\Otp_Login\Otp_Message;

defined( 'ABSPATH' ) || exit;

if ( ! Dependencies::is_active( 'joinotify' ) ) {
	echo "  skipped: Joinotify is not active\n";

	return;
}

$account_genius_container = account_genius()->container();
$account_genius_modules   = $account_genius_container->get( 'modules' );

account_genius_check_same( true, $account_genius_modules->set_enabled( Whatsapp_Login_Module::ID, true ), 'the module turns on while Joinotify is active' );

$account_genius_wa = $account_genius_container->get( 'whatsapp_login' );

// Numbers: E.164 only, formatting ignored, strict matching.
account_genius_check_same( '+5511961234567', $account_genius_wa->normalize( '+55 (11) 96123-4567' ), 'normalize keeps the digits' );
account_genius_check_same( '', $account_genius_wa->normalize( '1234' ), 'too short to be a number' );
account_genius_check( $account_genius_wa->same_number( '(11) 96123-4567', '5511961234567' ), 'a formatted national number matches' );
account_genius_check( $account_genius_wa->same_number( '+55 11 96123 4567', '5511961234567' ), 'the full number matches' );
account_genius_check( $account_genius_wa->same_number( '011 96123-4567', '5511961234567' ), 'a trunk zero is ignored' );
account_genius_check( ! $account_genius_wa->same_number( '96123-4567', '5511961234567' ), 'a number without its area code does not match' );
account_genius_check( ! $account_genius_wa->same_number( '(21) 96123-4567', '5511961234567' ), 'another area code does not match' );
account_genius_check( ! str_contains( $account_genius_wa->mask( '+5511961234567' ), '961234' ), 'the masked number hides the middle digits' );

// A test channel keeps the last code instead of sending it.
$GLOBALS['account_genius_test_otp'] = '';

$account_genius_channel = new class() implements Channel_Interface {
	public function get_id() {
		return 'ag_test';
	}

	public function get_label() {
		return 'Test';
	}

	public function is_configured() {
		return true;
	}

	public function supports( Otp_Message $message ) {
		return '' !== $message->phone;
	}

	public function send( Otp_Message $message ) {
		$GLOBALS['account_genius_test_otp'] = (string) $message->code;

		return true;
	}
};

$account_genius_channels = fn( $channels ) => array_merge( (array) $channels, array( 'ag_test' => $account_genius_channel ) );
$account_genius_settings = fn( $value ) => array_merge( is_array( $value ) ? $value : array(), array( 'otp_login_channel' => 'ag_test' ) );

add_filter( 'Joinotify/Otp_Login/Channels', $account_genius_channels );
add_filter( 'option_joinotify_settings', $account_genius_settings );
add_filter( 'default_option_joinotify_settings', $account_genius_settings );
add_filter( 'send_auth_cookies', '__return_false' );

account_genius_check( $account_genius_wa->is_ready(), 'ready once Joinotify has a configured channel' );

$account_genius_customer = account_genius_test_user( 'customer' );
$account_genius_admin    = account_genius_test_user( 'administrator' );
$account_genius_phones   = array();

foreach ( array( $account_genius_customer, $account_genius_admin ) as $account_genius_id ) {
	$account_genius_phones[ $account_genius_id ] = array(
		'billing'   => get_user_meta( $account_genius_id, 'billing_phone', true ),
		'joinotify' => get_user_meta( $account_genius_id, 'joinotify_user_phone', true ),
		'user'      => metadata_exists( 'user', $account_genius_id, 'user_phone' ) ? get_user_meta( $account_genius_id, 'user_phone', true ) : null,
	);

	delete_user_meta( $account_genius_id, 'user_phone' );
}

update_user_meta( $account_genius_customer, 'billing_phone', '(11) 93141-5926' );
update_user_meta( $account_genius_admin, 'billing_phone', '(11) 92718-2818' );

// Rebuild the REST server so the routes of the module (on only now) are registered.
$GLOBALS['wp_rest_server'] = null;

$account_genius_nonce = array( 'X-WP-Nonce' => ( function() {
	wp_set_current_user( 0 );

	return wp_create_nonce( 'wp_rest' );
} )() );

try {
	account_genius_check_same( 403, account_genius_rest( 'POST', '/auth/whatsapp/request', array( 'phone' => '+5511931415926' ) )->get_status(), 'the request route needs the nonce' );
	account_genius_check_same( 422, account_genius_rest( 'POST', '/auth/whatsapp/request', array( 'phone' => '123' ), 0, $account_genius_nonce )->get_status(), 'an invalid number answers 422' );
	account_genius_check_same( 404, account_genius_rest( 'POST', '/auth/whatsapp/request', array( 'phone' => '+5511900000001' ), 0, $account_genius_nonce )->get_status(), 'an unknown number answers 404' );
	account_genius_check_same( 403, account_genius_rest( 'POST', '/auth/whatsapp/request', array( 'phone' => '+5511927182818' ), 0, $account_genius_nonce )->get_status(), 'site managers keep their password' );

	$account_genius_sent = account_genius_rest( 'POST', '/auth/whatsapp/request', array( 'phone' => '+55 11 93141-5926' ), 0, $account_genius_nonce );

	account_genius_check_same( 200, $account_genius_sent->get_status(), 'a known number gets a code', $account_genius_sent->get_data() );
	account_genius_check( 6 === strlen( $GLOBALS['account_genius_test_otp'] ), 'the code went through the Joinotify channel' );
	account_genius_check_same( 60, $account_genius_sent->get_data()['resend_in'] ?? null, 'the answer says when to resend' );
	account_genius_check_same( 429, account_genius_rest( 'POST', '/auth/whatsapp/request', array( 'phone' => '+5511931415926' ), 0, $account_genius_nonce )->get_status(), 'a second code waits for the resend delay' );

	$account_genius_wrong = account_genius_rest( 'POST', '/auth/whatsapp/verify', array( 'phone' => '+5511931415926', 'code' => '000000' === $GLOBALS['account_genius_test_otp'] ? '111111' : '000000' ), 0, $account_genius_nonce );

	account_genius_check_same( 422, $account_genius_wrong->get_status(), 'a wrong code answers 422' );
	account_genius_check( isset( $account_genius_wrong->get_data()['data']['fields']['code'] ), 'the error belongs to the code field' );

	$account_genius_ok = account_genius_rest( 'POST', '/auth/whatsapp/verify', array( 'phone' => '+5511931415926', 'code' => $GLOBALS['account_genius_test_otp'] ), 0, $account_genius_nonce );

	account_genius_check_same( $account_genius_customer, $account_genius_ok->get_data()['user_id'] ?? null, 'the right code signs the customer in', $account_genius_ok->get_data() );
	account_genius_check_same( 422, account_genius_rest( 'POST', '/auth/whatsapp/verify', array( 'phone' => '+5511931415926', 'code' => $GLOBALS['account_genius_test_otp'] ), 0, $account_genius_nonce )->get_status(), 'a code works once' );
	account_genius_check_same( true, $account_genius_wa->whatsapp_state( $account_genius_customer )['verified'], 'signing in with a code confirms the number' );

	// Numbers saved without their calling code read as numbers of the store's country.
	$account_genius_br = fn() => 'BR';

	add_filter( 'woocommerce_countries_base_country', $account_genius_br );
	account_genius_check_same( '+5511961234567', $account_genius_wa->international( '(11) 96123-4567' ), 'a national number gets the store calling code' );
	account_genius_check_same( '+5511961234567', $account_genius_wa->international( '011 96123-4567' ), 'a trunk zero is dropped' );
	account_genius_check_same( '+5511961234567', $account_genius_wa->international( '5511961234567' ), 'a number with its calling code stays' );
	account_genius_check_same( '+5555991234567', $account_genius_wa->international( '(55) 99123-4567' ), 'area code 55 is not mistaken for the calling code' );
	account_genius_check_same( '+14155550100', $account_genius_wa->international( '+1 415 555 0100' ), 'an international number stays' );
	remove_filter( 'woocommerce_countries_base_country', $account_genius_br );

	// Two accounts with the same number: neither signs in.
	update_user_meta( $account_genius_admin, 'billing_phone', '11931415926' );
	account_genius_check_same( 'account_genius_whatsapp_not_found', $account_genius_wa->find_user( '+5511931415926' )->get_error_code() ?? null, 'a shared number signs no account in' );

	// Boot payload: guests get the state, the store country and the registration mode.
	wp_set_current_user( 0 );

	$account_genius_config = ( new Whatsapp_Login_Module() )->customer_config( array() );

	account_genius_check( $account_genius_config['ready'] ?? false, 'the panel knows the module is ready' );
	account_genius_check( '' !== ( $account_genius_config['default_country'] ?? '' ), 'the store country preselects the number field' );

	// Registration: the number is validated, unique and saved where Joinotify reads it, before user_register.
	// Whether it is asked for is a General setting (Auth\Registration_Phone); this module adds its checks.
	$account_genius_container->get( 'settings' )->save( 'general', array( 'register_phone' => 'required' ) );

	if ( ! has_action( 'Account_Genius/Auth/Before_Register' ) ) {
		( new Whatsapp_Login_Module() )->boot();
		$GLOBALS['wp_rest_server'] = null;
	}

	$account_genius_open = fn() => 'yes';

	add_filter( 'pre_option_woocommerce_enable_myaccount_registration', $account_genius_open );
	add_filter( 'pre_option_woocommerce_registration_generate_username', $account_genius_open );
	add_filter( 'pre_option_woocommerce_registration_generate_password', $account_genius_open );

	$GLOBALS['account_genius_test_seen_phone'] = null;

	$account_genius_seen = function( $user_id ) {
		$GLOBALS['account_genius_test_seen_phone'] = get_user_meta( $user_id, 'joinotify_user_phone', true );
	};

	add_action( 'user_register', $account_genius_seen, 1 );

	$account_genius_register = fn( array $body ) => account_genius_rest( 'POST', '/auth/register', $body, 0, $account_genius_nonce );

	update_user_meta( $account_genius_customer, 'billing_phone', '(11) 93141-5926' );
	account_genius_test_clear_rate_limits(); // Registrations of an earlier run count for an hour.

	$account_genius_missing = $account_genius_register( array( 'email' => 'ag_wa_reg1@example.test' ) );
	$account_genius_taken   = $account_genius_register( array( 'email' => 'ag_wa_reg1@example.test', 'phone' => '+5511931415926' ) );

	account_genius_check_same( 422, $account_genius_missing->get_status(), 'the number is required when the General setting asks for it' );
	account_genius_check( isset( $account_genius_missing->get_data()['data']['fields']['phone'] ), 'the error belongs to the number field' );
	account_genius_check_same( 422, $account_genius_taken->get_status(), 'a number another account uses is refused' );
	account_genius_check_same( 422, $account_genius_register( array( 'email' => 'ag_wa_reg1@example.test', 'phone' => '12' ) )->get_status(), 'an invalid number is refused' );

	// The number is confirmed with a code before the account exists.
	$account_genius_no_code = $account_genius_register( array( 'email' => 'ag_wa_reg1@example.test', 'phone' => '+55 11 98282-1717' ) );

	account_genius_check( isset( $account_genius_no_code->get_data()['data']['fields']['phone_code'] ), 'registration asks for the code sent to the number' );
	account_genius_check_same( 422, account_genius_rest( 'POST', '/auth/whatsapp/register-code', array( 'phone' => '+5511931415926' ), 0, $account_genius_nonce )->get_status(), 'no code for a number another account uses' );
	account_genius_check_same( 200, account_genius_rest( 'POST', '/auth/whatsapp/register-code', array( 'phone' => '+55 11 98282-1717' ), 0, $account_genius_nonce )->get_status(), 'a free number gets a code' );

	$account_genius_signup_otp = $GLOBALS['account_genius_test_otp'];
	$account_genius_bad        = $account_genius_register( array( 'email' => 'ag_wa_reg1@example.test', 'phone' => '+5511982821717', 'phone_code' => '000000' === $account_genius_signup_otp ? '111111' : '000000' ) );

	account_genius_check( isset( $account_genius_bad->get_data()['data']['fields']['phone_code'] ), 'a wrong code is refused' );

	// Another field wrong (an e-mail in use): the confirmed number needs no new code on the next try.
	account_genius_test_clear_rate_limits(); // The registration route allows 5 tries an hour per IP.
	$account_genius_used_email = $account_genius_register( array( 'email' => get_userdata( $account_genius_customer )->user_email, 'phone' => '+5511982821717', 'phone_code' => $account_genius_signup_otp ) );

	account_genius_check( isset( $account_genius_used_email->get_data()['data']['fields']['email'] ), 'the e-mail error comes back', $account_genius_used_email->get_data() );

	$account_genius_created = $account_genius_register( array( 'email' => 'ag_wa_reg1@example.test', 'phone' => '+55 11 98282-1717' ) );
	$account_genius_new_id  = (int) ( $account_genius_created->get_data()['user_id'] ?? 0 );

	if ( $account_genius_new_id ) {
		$GLOBALS['account_genius_test_created_users'][] = $account_genius_new_id;
	}

	account_genius_check_same( 200, $account_genius_created->get_status(), 'a new number creates the account', $account_genius_created->get_data() );
	account_genius_check_same( '+5511982821717', get_user_meta( $account_genius_new_id, 'user_phone', true ), 'the number is the account phone' );
	account_genius_check_same( '', get_user_meta( $account_genius_new_id, 'billing_phone', true ), 'the billing phone is left to the address' );
	account_genius_check_same( '+5511982821717', get_user_meta( $account_genius_new_id, 'joinotify_user_phone', true ), 'and Joinotify\'s phone' );
	account_genius_check_same( '+5511982821717', $GLOBALS['account_genius_test_seen_phone'], 'saved before user_register (Joinotify workflows and sync see it)' );
	account_genius_check_same( array( $account_genius_new_id ), $account_genius_wa->matching_users( '+5511982821717' ), 'the new account signs in with it' );
	account_genius_check_same( true, $account_genius_wa->whatsapp_state( $account_genius_new_id )['verified'], 'and its number is confirmed' );

	// Profile: confirm a new number with a code; it becomes the customer's.
	account_genius_test_clear_rate_limits();
	$account_genius_taken_code = account_genius_rest( 'POST', '/customer/whatsapp/code', array( 'phone' => '+5511982821717' ), $account_genius_customer );

	account_genius_check_same( 422, $account_genius_taken_code->get_status(), 'no code for a number another account uses' );

	$account_genius_profile_code = account_genius_rest( 'POST', '/customer/whatsapp/code', array( 'phone' => '+55 11 97373-1212' ), $account_genius_customer );

	account_genius_check_same( 200, $account_genius_profile_code->get_status(), 'a customer gets a code for a new number', $account_genius_profile_code->get_data() );
	account_genius_check_same( 422, account_genius_rest( 'POST', '/customer/whatsapp/confirm', array( 'phone' => '+5511973731212', 'code' => '000000' === $GLOBALS['account_genius_test_otp'] ? '111111' : '000000' ), $account_genius_customer )->get_status(), 'a wrong code keeps the old number' );
	account_genius_check( '+5511973731212' !== get_user_meta( $account_genius_customer, 'joinotify_user_phone', true ), 'the number did not change yet' );

	$account_genius_confirmed = account_genius_rest( 'POST', '/customer/whatsapp/confirm', array( 'phone' => '+5511973731212', 'code' => $GLOBALS['account_genius_test_otp'] ), $account_genius_customer );

	account_genius_check_same( true, $account_genius_confirmed->get_data()['verified'] ?? null, 'the right code confirms the number', $account_genius_confirmed->get_data() );
	account_genius_check_same( '+5511973731212', get_user_meta( $account_genius_customer, 'user_phone', true ), 'the confirmed number is the account phone' );
	account_genius_check_same( '(11) 93141-5926', get_user_meta( $account_genius_customer, 'billing_phone', true ), 'the billing phone stays' );
	account_genius_check_same( '+5511973731212', get_user_meta( $account_genius_customer, 'joinotify_user_phone', true ), 'and Joinotify\'s phone' );
	account_genius_check_same( true, account_genius_rest( 'GET', '/customer/account', array(), $account_genius_customer )->get_data()['whatsapp']['verified'] ?? null, 'the account details carry the state' );

	// The phone of the profile is the WhatsApp number: one account per number, a new one needs a new confirmation.
	$account_genius_details = array_merge(
		array_intersect_key( account_genius_rest( 'GET', '/customer/account', array(), $account_genius_customer )->get_data(), array_flip( array( 'display_name', 'email' ) ) ),
		array( 'first_name' => 'Wa', 'last_name' => 'Customer' )
	);
	$account_genius_shared  = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_details, array( 'phone' => '+5511982821717' ) ), $account_genius_customer );

	account_genius_check( isset( $account_genius_shared->get_data()['data']['fields']['phone'] ), 'the profile refuses a number another account uses', $account_genius_shared->get_data() );

	$account_genius_changed = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_details, array( 'phone' => '+55 11 90000-1111' ) ), $account_genius_customer );

	account_genius_check_same( 200, $account_genius_changed->get_status(), 'the profile saves a new number' );
	account_genius_check_same( false, $account_genius_changed->get_data()['whatsapp']['verified'] ?? null, 'another number needs a new confirmation' );
	account_genius_check_same( '+5511900001111', get_user_meta( $account_genius_customer, 'joinotify_user_phone', true ), 'Joinotify\'s phone follows the profile' );
	account_genius_check_same( array( $account_genius_customer ), $account_genius_wa->matching_users( '+5511900001111' ), 'the customer signs in with the new number' );

	// A number the customer already has never blocks the other fields (a billing phone shared with family).
	update_user_meta( $account_genius_admin, 'billing_phone', '(11) 90000-1111' );
	account_genius_check_same( 200, account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_details, array( 'phone' => '+5511900001111' ) ), $account_genius_customer )->get_status(), 'the current number saves with the other fields' );

	remove_action( 'user_register', $account_genius_seen, 1 );
	remove_filter( 'pre_option_woocommerce_enable_myaccount_registration', $account_genius_open );
	remove_filter( 'pre_option_woocommerce_registration_generate_username', $account_genius_open );
	remove_filter( 'pre_option_woocommerce_registration_generate_password', $account_genius_open );
} finally {
	foreach ( $account_genius_phones as $account_genius_id => $account_genius_phone ) {
		update_user_meta( $account_genius_id, 'billing_phone', $account_genius_phone['billing'] );
		update_user_meta( $account_genius_id, 'joinotify_user_phone', $account_genius_phone['joinotify'] );
		delete_user_meta( $account_genius_id, 'account_genius_whatsapp_verified' );

		if ( null === $account_genius_phone['user'] ) {
			delete_user_meta( $account_genius_id, 'user_phone' );
		} else {
			update_user_meta( $account_genius_id, 'user_phone', $account_genius_phone['user'] );
		}
	}

	remove_filter( 'Joinotify/Otp_Login/Channels', $account_genius_channels );
	remove_filter( 'option_joinotify_settings', $account_genius_settings );
	remove_filter( 'default_option_joinotify_settings', $account_genius_settings );
	remove_filter( 'send_auth_cookies', '__return_false' );
	wp_set_current_user( 0 );
	$GLOBALS['wp_rest_server'] = null;
}
