<?php

/**
 * Test runner. Executes every tests/*-test.php inside a loaded WordPress with Account Genius active:
 *
 *   wp eval-file wp-content/plugins/wc-account-genius/tests/run.php
 *
 * or `npm run test` (see scripts/test.mjs). Set ACCOUNT_GENIUS_TEST_ONLY to a comma-separated list of
 * file name fragments to run only those files (`npm run test -- --only=settings`).
 *
 * The plugin options are backed up before the tests and restored afterwards, so the harnesses can
 * write settings, tabs and appearance freely. The tests run on the development site the merchant
 * settings live on, so the restore also runs on shutdown (a fatal error or an `exit` skips `finally`),
 * and one run at a time holds the `account_genius_test_lock` option: a second run started meanwhile
 * would back up the first run's test values and "restore" them over the real ones.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 * @author MeuMouse.com
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'account_genius' ) || ! account_genius() ) {
	fwrite( STDERR, "Account Genius is not active on this site.\n" );
	exit( 1 );
}

$GLOBALS['account_genius_test_failures'] = 0;
$GLOBALS['account_genius_test_passes']   = 0;

/**
 * Assert a condition.
 *
 * @since 3.0.0
 * @param bool   $condition Condition.
 * @param string $message Description.
 * @param mixed  $detail Printed on failure.
 * @return void
 */
function account_genius_check( bool $condition, string $message, mixed $detail = null ): void {
	if ( $condition ) {
		++$GLOBALS['account_genius_test_passes'];

		return;
	}

	++$GLOBALS['account_genius_test_failures'];

	echo "  FAIL: {$message}\n";

	if ( null !== $detail ) {
		echo '        ' . wp_json_encode( $detail ) . "\n";
	}
}

/**
 * Assert equality.
 *
 * @since 3.0.0
 * @param mixed  $expected Expected value.
 * @param mixed  $actual Actual value.
 * @param string $message Description.
 * @return void
 */
function account_genius_check_same( mixed $expected, mixed $actual, string $message ): void {
	account_genius_check( $expected === $actual, $message, array( 'expected' => $expected, 'actual' => $actual ) );
}

/**
 * Dispatch a REST request as a user.
 *
 * @since 3.0.0
 * @param string $method HTTP method.
 * @param string $route Route relative to the namespace, e.g. "/admin/bootstrap".
 * @param array  $body JSON body or query params.
 * @param int    $user_id User id (0: visitor).
 * @param array  $headers Extra headers (e.g. X-WP-Nonce).
 * @return WP_REST_Response
 */
function account_genius_rest( string $method, string $route, array $body = array(), int $user_id = 0, array $headers = array() ): WP_REST_Response {
	$previous = get_current_user_id();

	wp_set_current_user( $user_id );

	$request = new WP_REST_Request( $method, '/' . ACCOUNT_GENIUS_REST_NAMESPACE . $route );

	foreach ( $headers as $name => $value ) {
		$request->set_header( $name, $value );
	}

	if ( 'GET' === $method ) {
		$request->set_query_params( $body );
	} elseif ( ! empty( $body ) ) {
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
	}

	$response = rest_get_server()->dispatch( $request );

	wp_set_current_user( $previous );

	return $response;
}

/**
 * Id of a user with a role, created for the tests when the site has none.
 *
 * @since 3.0.0
 * @param string $role Role.
 * @return int
 */
function account_genius_test_user( string $role ): int {
	static $users = array();

	if ( isset( $users[ $role ] ) ) {
		return $users[ $role ];
	}

	$login = 'ag_test_' . $role;
	$user  = get_user_by( 'login', $login );

	if ( ! $user ) {
		$id = wp_insert_user( array(
			'user_login' => $login,
			'user_email' => $login . '@example.test',
			'user_pass'  => wp_generate_password( 24 ),
			'role'       => $role,
		) );

		$GLOBALS['account_genius_test_created_users'][] = $id;
		$user = get_user_by( 'id', $id );
	}

	$users[ $role ] = (int) $user->ID;

	return $users[ $role ];
}

$account_genius_test_options = array(
	'account_genius_settings',
	'account_genius_modules',
	'account_genius_tabs',
	'account_genius_appearance',
	'account_genius_appearance_css',
	'account_genius_appearance_history',
	'account_genius_icon_cache',
	'account_genius_v2_migration',
	'account_genius_legacy_license_key',
	'account_genius_legacy_license',
	'account_genius_alternative_license',
	'wc-account-genius-setting',
	'account_genius_get_tabs_options',
	'wc_account_genius_license_key',
	'wc_account_genius_license_status',
	// WooCommerce options the General settings edit (`option` fields).
	'woocommerce_enable_myaccount_registration',
);

// One run at a time. A lock older than the longest run is left over from a killed process.
$account_genius_test_lock = 'account_genius_test_lock';

if ( ! add_option( $account_genius_test_lock, time(), '', false ) ) {
	$account_genius_test_locked_at = (int) get_option( $account_genius_test_lock, 0 );

	if ( time() - $account_genius_test_locked_at < 15 * MINUTE_IN_SECONDS ) {
		fwrite( STDERR, sprintf( "Another test run started %d seconds ago and is still running. Wait for it (or delete the %s option if it was killed).\n", time() - $account_genius_test_locked_at, $account_genius_test_lock ) );
		exit( 1 );
	}

	update_option( $account_genius_test_lock, time(), false );
}

$GLOBALS['account_genius_test_backup']        = array();
$GLOBALS['account_genius_test_created_users'] = array();

foreach ( $account_genius_test_options as $account_genius_test_option ) {
	$GLOBALS['account_genius_test_backup'][ $account_genius_test_option ] = get_option( $account_genius_test_option, '__missing__' );
}

/**
 * Put the backed-up options back, delete the test users and release the lock. Runs once: from the
 * `finally` of the run and, for fatal errors and `exit` calls, on shutdown.
 *
 * @since 3.0.0
 * @return void
 */
function account_genius_test_restore(): void {
	static $done = false;

	if ( $done ) {
		return;
	}

	$done = true;

	foreach ( $GLOBALS['account_genius_test_backup'] as $option => $value ) {
		if ( '__missing__' === $value ) {
			delete_option( $option );
		} else {
			update_option( $option, $value );
		}
	}

	require_once ABSPATH . 'wp-admin/includes/user.php';

	foreach ( $GLOBALS['account_genius_test_created_users'] as $user_id ) {
		wp_delete_user( (int) $user_id );
	}

	wp_clear_scheduled_hook( 'account_genius_activate_legacy_license' );
	account_genius_test_clear_rate_limits();
	delete_option( 'account_genius_test_lock' );
}

register_shutdown_function( 'account_genius_test_restore' );

/**
 * Forget every rate-limit counter (they live in transients and would carry over between runs).
 *
 * @since 3.0.0
 * @return void
 */
function account_genius_test_clear_rate_limits(): void {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test cleanup of the plugin's own transients.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_account_genius_rl_%', '_transient_timeout_account_genius_rl_%' ) );
	wp_cache_flush();
}

account_genius_test_clear_rate_limits();

$account_genius_test_files = glob( __DIR__ . '/*-test.php' );
$account_genius_test_only  = array_filter( array_map( 'trim', explode( ',', (string) getenv( 'ACCOUNT_GENIUS_TEST_ONLY' ) ) ) );

if ( $account_genius_test_only ) {
	$account_genius_test_files = array_values( array_filter( $account_genius_test_files, function ( $file ) use ( $account_genius_test_only ) {
		foreach ( $account_genius_test_only as $fragment ) {
			if ( str_contains( basename( $file ), $fragment ) ) {
				return true;
			}
		}

		return false;
	} ) );
}

// The harnesses assert the English source strings, whatever language the dev site uses.
$account_genius_test_locale = static fn(): string => 'en_US';

add_filter( 'determine_locale', $account_genius_test_locale, PHP_INT_MAX );
unload_textdomain( 'wc-account-genius', true );

try {
	foreach ( $account_genius_test_files as $account_genius_test_file ) {
		echo basename( $account_genius_test_file ) . "\n";

		try {
			require $account_genius_test_file;
		} catch ( Throwable $account_genius_error ) {
			account_genius_check( false, 'uncaught ' . get_class( $account_genius_error ) . ': ' . $account_genius_error->getMessage(), $account_genius_error->getFile() . ':' . $account_genius_error->getLine() );
		}
	}
} finally {
	account_genius_test_restore();
	remove_filter( 'determine_locale', $account_genius_test_locale, PHP_INT_MAX );
}

printf( "\n%d passed, %d failed\n", $GLOBALS['account_genius_test_passes'], $GLOBALS['account_genius_test_failures'] );

if ( $GLOBALS['account_genius_test_failures'] > 0 ) {
	exit( 1 );
}
