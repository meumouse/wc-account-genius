<?php

/**
 * Sign in with Google (module google_login): the secret and copy settings fields, the start and
 * callback routes (Google's token endpoint is answered by a test filter), account matching, linking
 * and the notices the callback redirects with.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Customer\Notices;
use MeuMouse\Account_Genius\Modules\Google_Login\Google_Client;
use MeuMouse\Account_Genius\Modules\Google_Login\Google_Login_Module;
use MeuMouse\Account_Genius\Modules\Google_Login\Google_Login_Service;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_settings  = $account_genius_container->get( 'settings' );

account_genius_check_same( true, $account_genius_container->get( 'modules' )->set_enabled( Google_Login_Module::ID, true ), 'the module turns on' );

$account_genius_google = $account_genius_container->get( 'google_login' );

// The module was turned on during this request: run what it does on boot (notices, privacy tools).
$account_genius_container->get( 'modules' )->all()[ Google_Login_Module::ID ]->boot();

// Google needs HTTPS: the dev site may run on plain HTTP.
$account_genius_redirect = fn() => 'https://store.example.test/wp-json/account-genius/v1/auth/google/callback';

add_filter( 'Account_Genius/Google_Login/Redirect_Uri', $account_genius_redirect );

account_genius_check( ! $account_genius_google->is_ready(), 'not ready without credentials' );

// Settings: the secret is write only, the redirect URI is computed, neither is exported.
$account_genius_saved = $account_genius_settings->save( Google_Login_Module::ID, array(
	'client_id'     => 'test-client.apps.googleusercontent.com',
	'client_secret' => 'GOCSPX-test%secret<1>',
	'redirect_uri'  => 'https://evil.example/',
) );

account_genius_check( ! is_wp_error( $account_genius_saved ), 'the credentials save', $account_genius_saved );
account_genius_check_same( '', $account_genius_saved['values']->client_secret ?? null, 'the admin client never gets the secret back' );
account_genius_check_same( true, $account_genius_saved['secrets']->client_secret ?? null, 'it learns that one is saved' );
account_genius_check_same( 'GOCSPX-test%secret<1>', $account_genius_settings->get( Google_Login_Module::ID, 'client_secret' ), 'the secret keeps its characters' );
account_genius_check_same( $account_genius_redirect(), $account_genius_saved['values']->redirect_uri ?? null, 'the redirect URI comes from the service, not from the input' );
account_genius_check( ! isset( get_option( 'account_genius_settings' )[ Google_Login_Module::ID ]['redirect_uri'] ), 'the redirect URI is not stored' );

$account_genius_kept = $account_genius_settings->save( Google_Login_Module::ID, array( 'client_secret' => '', 'button_position' => 'bottom' ) );

account_genius_check_same( 'GOCSPX-test%secret<1>', $account_genius_settings->get( Google_Login_Module::ID, 'client_secret' ), 'an empty secret keeps the saved one' );

$account_genius_export = $account_genius_settings->export()[ Google_Login_Module::ID ] ?? array();

account_genius_check( ! array_key_exists( 'client_secret', $account_genius_export ) && ! array_key_exists( 'redirect_uri', $account_genius_export ), 'secrets and computed values stay out of exports', array_keys( $account_genius_export ) );
account_genius_check_same( 'bottom', $account_genius_export['button_position'] ?? null, 'the other settings are exported' );
account_genius_check( ! array_key_exists( 'client_secret', $account_genius_settings->public_values( Google_Login_Module::ID ) ), 'secrets are never public' );

$account_genius_settings->save( Google_Login_Module::ID, array( 'client_secret' => null ) );

account_genius_check_same( '', $account_genius_settings->get( Google_Login_Module::ID, 'client_secret' ), 'null removes the secret' );
account_genius_check( ! $account_genius_google->is_ready(), 'not ready without the secret' );

$account_genius_settings->save( Google_Login_Module::ID, array( 'client_secret' => 'GOCSPX-test' ) );

account_genius_check( $account_genius_google->is_ready(), 'ready with both credentials over HTTPS' );

// Notices carried by a redirect: registered codes only.
$_GET[ Notices::QUERY_ARG ] = 'google_linked';
account_genius_check_same( 'success', Notices::from_url()[0]['tone'] ?? null, 'a registered code shows its notice' );
$_GET[ Notices::QUERY_ARG ] = '<b>made up</b>';
account_genius_check_same( array(), Notices::from_url(), 'an unknown code shows nothing' );
unset( $_GET[ Notices::QUERY_ARG ] );

// Google's token endpoint: answers an ID token with the claims of the test.
$GLOBALS['account_genius_google_claims'] = array();
$GLOBALS['account_genius_google_posted'] = array();

$account_genius_token = function( $preempt, $args, $url ) {
	if ( 'https://oauth2.googleapis.com/token' !== $url ) {
		return $preempt;
	}

	$GLOBALS['account_genius_google_posted'] = (array) $args['body'];
	$encode = fn( $data ) => rtrim( strtr( base64_encode( wp_json_encode( $data ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- test JWT.

	return array(
		'headers'  => array(),
		'body'     => wp_json_encode( array( 'id_token' => $encode( array( 'alg' => 'RS256' ) ) . '.' . $encode( $GLOBALS['account_genius_google_claims'] ) . '.sig' ) ),
		'response' => array( 'code' => 200, 'message' => 'OK' ),
		'cookies'  => array(),
		'filename' => null,
	);
};

$account_genius_signed_in = array();
$account_genius_track     = function( $user, $identity, $created ) use ( &$account_genius_signed_in ) {
	$account_genius_signed_in[] = array( 'user' => $user->ID, 'created' => $created );
};

add_filter( 'pre_http_request', $account_genius_token, 10, 3 );
add_filter( 'send_auth_cookies', '__return_false' );
add_filter( 'pre_wp_mail', '__return_false' );
add_filter( 'pre_option_woocommerce_enable_myaccount_registration', fn() => 'yes' );
add_action( 'Account_Genius/Google_Login/Signed_In', $account_genius_track, 10, 3 );

/**
 * Run a whole sign in: start, then come back from Google with these claims.
 *
 * @param array $claims Claims over the valid defaults.
 * @param array $flow intent (login, link), user_id, state (override), cookie (override), error.
 * @return string Location of the callback's redirect.
 */
function account_genius_google_flow( array $claims = array(), array $flow = array() ): string {
	$service = account_genius()->container()->get( 'google_login' );
	$started = $service->start( $flow['intent'] ?? 'login', false, (int) ( $flow['user_id'] ?? 0 ) );

	if ( is_wp_error( $started ) ) {
		return 'error:' . $started->get_error_code();
	}

	wp_parse_str( (string) wp_parse_url( $started['url'], PHP_URL_QUERY ), $query );

	$GLOBALS['account_genius_google_challenge'] = $query['code_challenge'] ?? '';

	if ( array_key_exists( 'cookie', $flow ) ) {
		$_COOKIE[ Google_Login_Service::COOKIE ] = $flow['cookie'];
	}

	$GLOBALS['account_genius_google_claims'] = array_merge( array(
		'iss'            => 'https://accounts.google.com',
		'aud'            => $service->client_id(),
		'sub'            => '1000001',
		'email'          => 'ag-google-new@example.test',
		'email_verified' => true,
		'given_name'     => 'Ada',
		'family_name'    => 'Lovelace',
		'iat'            => time(),
		'exp'            => time() + 3600,
		'nonce'          => $query['nonce'] ?? '',
	), $claims );

	$response = account_genius_rest( 'GET', '/auth/google/callback', array_filter( array(
		'state' => $flow['state'] ?? ( $query['state'] ?? '' ),
		'code'  => empty( $flow['error'] ) ? 'test-code' : '',
		'error' => $flow['error'] ?? '',
	) ) );

	return 302 === $response->get_status() ? (string) ( $response->get_headers()['Location'] ?? '' ) : 'status:' . $response->get_status();
}

/**
 * Notice code of a redirect.
 *
 * @param string $location Redirect URL.
 * @return string
 */
function account_genius_google_notice( string $location ): string {
	wp_parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );

	return (string) ( $query[ Notices::QUERY_ARG ] ?? '' );
}

// Rebuild the REST server so the routes of the module (on only now) are registered.
$GLOBALS['wp_rest_server'] = null;

$account_genius_nonce = array( 'X-WP-Nonce' => ( function() {
	wp_set_current_user( 0 );

	return wp_create_nonce( 'wp_rest' );
} )() );

$account_genius_customer = account_genius_test_user( 'customer' );
$account_genius_admin    = account_genius_test_user( 'administrator' );
$account_genius_other    = account_genius_test_user( 'subscriber' );

try {
	account_genius_check_same( 403, account_genius_rest( 'POST', '/auth/google/start' )->get_status(), 'the start route needs the nonce' );

	$account_genius_start = account_genius_rest( 'POST', '/auth/google/start', array(), 0, $account_genius_nonce );
	$account_genius_url   = (string) ( $account_genius_start->get_data()['url'] ?? '' );

	wp_parse_str( (string) wp_parse_url( $account_genius_url, PHP_URL_QUERY ), $account_genius_query );

	account_genius_check_same( 200, $account_genius_start->get_status(), 'the start route answers the consent URL', $account_genius_start->get_data() );
	account_genius_check( str_starts_with( $account_genius_url, 'https://accounts.google.com/o/oauth2/v2/auth?' ), 'the URL is Google\'s consent screen' );
	account_genius_check_same( 'test-client.apps.googleusercontent.com', $account_genius_query['client_id'] ?? null, 'with the client id' );
	account_genius_check_same( 'S256', $account_genius_query['code_challenge_method'] ?? null, 'with a PKCE challenge' );
	account_genius_check_same( $account_genius_redirect(), $account_genius_query['redirect_uri'] ?? null, 'with the redirect URI' );
	account_genius_check( ! empty( $account_genius_query['state'] ) && ! empty( $account_genius_query['nonce'] ), 'with a state and a nonce' );

	// A new customer: the account is created, linked and signed in.
	$account_genius_location = account_genius_google_flow();
	$account_genius_new      = get_user_by( 'email', 'ag-google-new@example.test' );

	if ( $account_genius_new ) {
		$GLOBALS['account_genius_test_created_users'][] = $account_genius_new->ID;
	}

	account_genius_check( $account_genius_new instanceof WP_User, 'a new Google account creates a customer', $account_genius_location );
	account_genius_check_same( '', account_genius_google_notice( $account_genius_location ), 'and redirects without a notice' );
	account_genius_check_same( 'Ada', $account_genius_new ? $account_genius_new->first_name : null, 'with the name from Google' );
	account_genius_check_same( '1000001', $account_genius_new ? get_user_meta( $account_genius_new->ID, Google_Login_Service::SUB_META, true ) : null, 'linked to the Google account' );
	account_genius_check_same( true, $account_genius_signed_in[0]['created'] ?? null, 'and signed in' );
	account_genius_check_same( $GLOBALS['account_genius_google_challenge'], Google_Client::challenge( (string) ( $GLOBALS['account_genius_google_posted']['code_verifier'] ?? '' ) ), 'the code exchange sends the PKCE verifier of the challenge' );
	account_genius_check_same( 'GOCSPX-test', $GLOBALS['account_genius_google_posted']['client_secret'] ?? null, 'and the client secret' );

	// A required phone on registration doesn't stop accounts created by Google.
	$account_genius_settings->save( 'general', array( 'register_phone' => 'required' ) );
	account_genius_check( ! $account_genius_container->get( 'auth.phone' )->errors( new WP_Error(), array( 'source' => 'google' ) )->has_errors(), 'Google accounts skip the phone' );
	account_genius_check( $account_genius_container->get( 'auth.phone' )->errors( new WP_Error(), array( 'source' => 'form' ) )->has_errors(), 'the registration form still asks for it' );

	if ( $account_genius_container->has( 'whatsapp_login' ) ) {
		account_genius_check( ! $account_genius_container->get( 'whatsapp_login' )->registration_errors( new WP_Error(), array( 'source' => 'google', 'phone' => '+5511982821717' ) )->has_errors(), 'Google accounts skip the WhatsApp checks' );
	}

	// The same Google account again: the same customer.
	$account_genius_signed_in = array();
	account_genius_google_flow( array( 'email' => 'changed@example.test' ) );
	account_genius_check_same( array( array( 'user' => $account_genius_new ? $account_genius_new->ID : 0, 'created' => false ) ), $account_genius_signed_in, 'a linked Google account signs in its customer, whatever the email' );

	// The flow is single use and bound to the browser.
	$account_genius_started = $account_genius_google->start( 'login' );

	wp_parse_str( (string) wp_parse_url( $account_genius_started['url'], PHP_URL_QUERY ), $account_genius_reused );

	$account_genius_cookie = $_COOKIE[ Google_Login_Service::COOKIE ] ?? '';

	account_genius_check_same( 'google_expired', account_genius_google_notice( account_genius_google_flow( array(), array( 'cookie' => 'another-browser' ) ) ), 'another browser cannot finish the flow' );
	account_genius_check_same( 'google_expired', account_genius_google_notice( account_genius_google_flow( array(), array( 'state' => 'made-up' ) ) ), 'an unknown state is refused' );

	$_COOKIE[ Google_Login_Service::COOKIE ]          = $account_genius_cookie;
	$GLOBALS['account_genius_google_claims']['nonce'] = $account_genius_reused['nonce'];
	account_genius_check_same( '', account_genius_google_notice( (string) account_genius_rest( 'GET', '/auth/google/callback', array( 'state' => $account_genius_reused['state'], 'code' => 'x' ) )->get_headers()['Location'] ), 'the first use of a state works' );
	$_COOKIE[ Google_Login_Service::COOKIE ] = $account_genius_cookie;
	account_genius_check_same( 'google_expired', account_genius_google_notice( (string) account_genius_rest( 'GET', '/auth/google/callback', array( 'state' => $account_genius_reused['state'], 'code' => 'x' ) )->get_headers()['Location'] ), 'a state works once' );

	account_genius_test_clear_rate_limits();

	// Claims that don't check out.
	account_genius_check_same( 'google_failed', account_genius_google_notice( account_genius_google_flow( array( 'aud' => 'other.apps.googleusercontent.com' ) ) ), 'a token for another client is refused' );
	account_genius_check_same( 'google_failed', account_genius_google_notice( account_genius_google_flow( array( 'iss' => 'https://evil.example' ) ) ), 'a token from another issuer is refused' );
	account_genius_check_same( 'google_expired', account_genius_google_notice( account_genius_google_flow( array( 'exp' => time() - 3600 ) ) ), 'an expired token is refused' );
	account_genius_check_same( 'google_expired', account_genius_google_notice( account_genius_google_flow( array( 'nonce' => 'other' ) ) ), 'a token with another nonce is refused' );
	account_genius_check_same( 'google_unverified', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000002', 'email' => 'ag-unverified@example.test', 'email_verified' => false ) ) ), 'an unverified email cannot create or find an account' );
	account_genius_check_same( 'google_canceled', account_genius_google_notice( account_genius_google_flow( array(), array( 'error' => 'access_denied' ) ) ), 'canceling on Google shows a notice' );

	$account_genius_settings->save( Google_Login_Module::ID, array( 'allowed_domains' => array( 'example.com' ) ) );
	account_genius_check_same( 'google_domain', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000003', 'hd' => 'other.com' ) ) ), 'a domain outside the list is refused' );
	$account_genius_settings->save( Google_Login_Module::ID, array( 'allowed_domains' => array() ) );

	account_genius_test_clear_rate_limits();

	// Existing accounts with the same email.
	$account_genius_customer_email = get_userdata( $account_genius_customer )->user_email;

	account_genius_check_same( 'google_forbidden', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000004', 'email' => get_userdata( $account_genius_admin )->user_email ) ) ), 'site managers keep their password' );

	$account_genius_settings->save( Google_Login_Module::ID, array( 'link_existing' => Google_Login_Service::LINK_PASSWORD ) );
	account_genius_check_same( 'google_link_password', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000005', 'email' => $account_genius_customer_email ) ) ), 'link_existing "password" asks for the password first' );
	account_genius_check_same( '', (string) get_user_meta( $account_genius_customer, Google_Login_Service::SUB_META, true ), 'and links nothing' );

	$account_genius_settings->save( Google_Login_Module::ID, array( 'link_existing' => Google_Login_Service::LINK_AUTO ) );
	$account_genius_signed_in = array();
	account_genius_google_flow( array( 'sub' => '1000005', 'email' => $account_genius_customer_email ) );
	account_genius_check_same( '1000005', (string) get_user_meta( $account_genius_customer, Google_Login_Service::SUB_META, true ), 'link_existing "auto" links the account with the verified email' );
	account_genius_check_same( $account_genius_customer, $account_genius_signed_in[0]['user'] ?? null, 'and signs it in' );
	account_genius_check_same( 'google_mismatch', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000006', 'email' => $account_genius_customer_email ) ) ), 'an account linked to another Google account is not taken over by its email' );

	$account_genius_settings->save( Google_Login_Module::ID, array( 'allow_register' => false ) );
	account_genius_check_same( 'google_no_account', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000007', 'email' => 'ag-google-closed@example.test' ) ) ), 'no account is created when the setting is off' );
	account_genius_check( ! get_user_by( 'email', 'ag-google-closed@example.test' ), 'and none was' );
	$account_genius_settings->save( Google_Login_Module::ID, array( 'allow_register' => true ) );

	account_genius_test_clear_rate_limits();

	// Linking from the account details.
	$account_genius_link_url = account_genius_rest( 'POST', '/customer/google/link', array(), $account_genius_other );

	account_genius_check_same( 200, $account_genius_link_url->get_status(), 'the link route answers the consent URL', $account_genius_link_url->get_data() );
	account_genius_check_same( 401, account_genius_rest( 'POST', '/customer/google/link' )->get_status(), 'visitors cannot link' );
	account_genius_check_same( 403, account_genius_rest( 'POST', '/customer/google/link', array(), $account_genius_admin )->get_status(), 'site managers cannot link' );

	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $account_genius_other, time() + HOUR_IN_SECONDS, 'logged_in' );

	$account_genius_linked = account_genius_google_flow( array( 'sub' => '1000008', 'email' => 'ag-google-other@example.test' ), array( 'intent' => 'link', 'user_id' => $account_genius_other ) );

	account_genius_check_same( 'google_linked', account_genius_google_notice( $account_genius_linked ), 'the link finishes with a notice' );
	account_genius_check( str_contains( $account_genius_linked, 'edit-account' ), 'back on the account details', $account_genius_linked );
	account_genius_check_same( 'ag-google-other@example.test', $account_genius_google->linked( $account_genius_other )['email'] ?? null, 'the Google account is linked' );
	account_genius_check_same( 'google_taken', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000005' ), array( 'intent' => 'link', 'user_id' => $account_genius_other ) ) ), 'a Google account linked to someone else is refused' );

	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $account_genius_customer, time() + HOUR_IN_SECONDS, 'logged_in' );
	account_genius_check_same( 'google_expired', account_genius_google_notice( account_genius_google_flow( array( 'sub' => '1000009' ), array( 'intent' => 'link', 'user_id' => $account_genius_other ) ) ), 'the link needs the same customer signed in' );
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );

	// The account details and the preview say which Google account is linked.
	$account_genius_details = account_genius_rest( 'GET', '/customer/account', array(), $account_genius_other )->get_data();

	account_genius_check_same( 'ag-google-other@example.test', $account_genius_details['google']['email'] ?? null, 'the account details carry the linked Google account' );
	account_genius_check( ! empty( $account_genius_details['google']['linked_at']['formatted'] ), 'with the date it was linked' );
	account_genius_check( array_key_exists( 'google', account_genius_rest( 'GET', '/customer/account', array(), $account_genius_customer )->get_data() ), 'accounts without one say so (null)' );
	account_genius_check( isset( $account_genius_container->get( 'preview.data' )->get()['routes']['customer/account']['google']['email'] ), 'the preview shows a linked Google account' );

	// The Google picture of new accounts (import_avatar), from Google's image hosts only.
	$account_genius_png     = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a 1x1 PNG.
	$account_genius_picture = function( $preempt, $args, $url ) use ( $account_genius_png ) {
		if ( ! str_starts_with( (string) $url, 'https://lh3.googleusercontent.com/' ) ) {
			return $preempt;
		}

		if ( ! empty( $args['filename'] ) ) {
			file_put_contents( $args['filename'], $account_genius_png ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- download_url() streams to this file.
		}

		return array( 'headers' => array( 'content-type' => 'image/png' ), 'body' => '', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => $args['filename'] ?? null );
	};

	add_filter( 'pre_http_request', $account_genius_picture, 10, 3 );

	$account_genius_avatar_on = $account_genius_container->get( 'modules' )->set_enabled( 'avatar', true );

	account_genius_check( ! $account_genius_google->import_picture( $account_genius_other, 'https://lh3.googleusercontent.com/a/photo=s96-c' ), 'the picture is not imported while the setting is off' );

	$account_genius_settings->save( Google_Login_Module::ID, array( 'import_avatar' => true ) );

	account_genius_check( ! $account_genius_google->import_picture( $account_genius_other, 'https://evil.example/photo.png' ), 'other hosts are never fetched' );

	if ( true === $account_genius_avatar_on ) {
		account_genius_check( $account_genius_google->import_picture( $account_genius_other, 'https://lh3.googleusercontent.com/a/photo=s96-c' ), 'a Google picture becomes the profile picture' );
		account_genius_check( (int) get_user_meta( $account_genius_other, 'profile_pic', true ) > 0, 'saved as the avatar attachment' );
		$account_genius_container->get( 'avatar' )->delete( $account_genius_other );
	}

	remove_filter( 'pre_http_request', $account_genius_picture, 10 );
	$account_genius_settings->save( Google_Login_Module::ID, array( 'import_avatar' => false ) );

	// Personal data and unlinking.
	$account_genius_exported = $account_genius_google->export_personal_data( 'ag-google-other@example.test' );
	account_genius_check_same( array(), $account_genius_exported['data'], 'the exporter looks the account up by its own email' );

	$account_genius_exported = $account_genius_google->export_personal_data( get_userdata( $account_genius_other )->user_email );
	account_genius_check_same( 3, count( $account_genius_exported['data'][0]['data'] ?? array() ), 'the exporter lists the linked Google account' );

	$account_genius_unlinked = account_genius_rest( 'DELETE', '/customer/google/link', array(), $account_genius_other );

	account_genius_check_same( 200, $account_genius_unlinked->get_status(), 'the unlink route answers 200' );
	account_genius_check_same( null, $account_genius_google->linked( $account_genius_other ), 'the Google account is no longer linked' );

	$account_genius_erased = $account_genius_google->erase_personal_data( get_userdata( $account_genius_customer )->user_email );
	account_genius_check( $account_genius_erased['items_removed'], 'the eraser removes the link' );
	account_genius_check_same( '', (string) get_user_meta( $account_genius_customer, Google_Login_Service::SUB_META, true ), 'and its meta' );
} finally {
	foreach ( array( $account_genius_customer, $account_genius_admin, $account_genius_other ) as $account_genius_id ) {
		delete_user_meta( $account_genius_id, Google_Login_Service::SUB_META );
		delete_user_meta( $account_genius_id, Google_Login_Service::DATA_META );
	}

	unset( $_COOKIE[ Google_Login_Service::COOKIE ], $_COOKIE[ LOGGED_IN_COOKIE ] );

	remove_filter( 'Account_Genius/Google_Login/Redirect_Uri', $account_genius_redirect );
	remove_filter( 'pre_http_request', $account_genius_token, 10 );
	remove_filter( 'send_auth_cookies', '__return_false' );
	remove_filter( 'pre_wp_mail', '__return_false' );
	remove_all_filters( 'pre_option_woocommerce_enable_myaccount_registration' );
	remove_action( 'Account_Genius/Google_Login/Signed_In', $account_genius_track, 10 );

	$GLOBALS['wp_rest_server'] = null;
}
