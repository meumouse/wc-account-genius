<?php

/**
 * Fixtures of the end-to-end tests, run through WP-CLI by e2e/support/wp.ts:
 *
 *   wp eval-file app/e2e/support/fixtures.php setup
 *   wp eval-file app/e2e/support/fixtures.php mode canvas|classic [base64 JSON layout]
 *   wp eval-file app/e2e/support/fixtures.php teardown
 *
 * `setup` backs up the plugin options (restored by `teardown`), creates a customer with orders,
 * products and notifications, and prints a login cookie for it: the tests never type a password.
 * Each command prints one JSON line.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/user.php';

const ACCOUNT_GENIUS_E2E_LOGIN   = 'ag_e2e_customer';
const ACCOUNT_GENIUS_E2E_BACKUP  = 'account_genius_e2e_backup';
const ACCOUNT_GENIUS_E2E_PREFIX  = 'AG E2E ';
const ACCOUNT_GENIUS_E2E_MISSING = '__account_genius_missing__';
const ACCOUNT_GENIUS_E2E_OPTIONS = array( 'account_genius_settings', 'account_genius_appearance', 'account_genius_tabs', 'account_genius_modules', 'woocommerce_enable_myaccount_registration' );

/**
 * Print the answer of a command.
 *
 * @param array $data Data.
 * @return void
 */
function account_genius_e2e_out( array $data ): void {
	echo "\n" . wp_json_encode( $data ) . "\n";
}

/**
 * Remove what a previous run left behind (orders, products, customer).
 *
 * @return void
 */
function account_genius_e2e_clean(): void {
	$user = get_user_by( 'login', ACCOUNT_GENIUS_E2E_LOGIN );

	if ( $user ) {
		foreach ( wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => -1 ) ) as $order ) {
			$order->delete( true );
		}

		WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		wp_delete_user( $user->ID );
	}

	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'any' ) ) as $product ) {
		if ( str_starts_with( $product->get_name(), ACCOUNT_GENIUS_E2E_PREFIX ) ) {
			$product->delete( true );
		}
	}
}

/**
 * Plugin settings of a render mode.
 *
 * @param string $mode canvas or classic.
 * @param array  $layout Layout overrides.
 * @return void
 */
function account_genius_e2e_mode( string $mode, array $layout = array() ): void {
	$settings = (array) get_option( 'account_genius_settings', array() );

	$settings['general'] = array_merge( (array) ( $settings['general'] ?? array() ), array(
		'enable_panel'  => true,
		'render_mode'   => 'canvas' === $mode ? 'canvas' : 'classic',
		'full_width'    => 'classic' === $mode,
		'notifications' => true,
		'search'        => true,
	) );

	update_option( 'account_genius_settings', $settings );
	update_option( 'account_genius_appearance', array( 'schema_version' => 1, 'preset' => 'default', 'tokens' => array(), 'tokens_dark' => array(), 'components' => array(), 'layout' => $layout ) );
}

$account_genius_command = (string) ( $args[0] ?? '' );

if ( 'setup' === $account_genius_command ) {
	if ( false === get_option( ACCOUNT_GENIUS_E2E_BACKUP, false ) ) {
		$account_genius_backup = array();

		foreach ( ACCOUNT_GENIUS_E2E_OPTIONS as $account_genius_option ) {
			$account_genius_backup[ $account_genius_option ] = get_option( $account_genius_option, ACCOUNT_GENIUS_E2E_MISSING );
		}

		update_option( ACCOUNT_GENIUS_E2E_BACKUP, $account_genius_backup, false );
	}

	account_genius_e2e_clean();
	delete_option( 'account_genius_tabs' );
	account_genius_e2e_mode( 'canvas' );

	$account_genius_user_id = wp_insert_user( array(
		'user_login'   => ACCOUNT_GENIUS_E2E_LOGIN,
		'user_email'   => ACCOUNT_GENIUS_E2E_LOGIN . '@example.test',
		'user_pass'    => wp_generate_password( 32 ),
		'first_name'   => 'Ana',
		'last_name'    => 'Tester',
		'display_name' => 'Ana Tester',
		'role'         => 'customer',
	) );

	$account_genius_products = array();

	foreach ( array( 'Ceramic Mug' => '20', 'Desk Lamp' => '60' ) as $account_genius_name => $account_genius_price ) {
		$account_genius_product = new WC_Product_Simple();
		$account_genius_product->set_name( ACCOUNT_GENIUS_E2E_PREFIX . $account_genius_name );
		$account_genius_product->set_regular_price( $account_genius_price );
		$account_genius_product->save();
		$account_genius_products[] = $account_genius_product;
	}

	$account_genius_orders = array();

	foreach ( array( array( 'completed', 0, 3 ), array( 'processing', 1, 2 ), array( 'pending', 0, 1 ) ) as $account_genius_spec ) {
		$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_user_id ) );
		$account_genius_order->add_product( $account_genius_products[ $account_genius_spec[1] ], 1 );
		$account_genius_order->set_billing_first_name( 'Ana' );
		$account_genius_order->set_billing_email( ACCOUNT_GENIUS_E2E_LOGIN . '@example.test' );
		$account_genius_order->calculate_totals();
		$account_genius_order->set_date_created( time() - $account_genius_spec[2] * DAY_IN_SECONDS );
		$account_genius_order->update_status( $account_genius_spec[0] );
		$account_genius_orders[ $account_genius_spec[0] ] = $account_genius_order;
	}

	$account_genius_orders['completed']->update_meta_data( '_wc_shipment_tracking_items', array(
		array( 'tracking_provider' => 'Correios', 'tracking_number' => 'AG123456789BR', 'custom_tracking_link' => 'https://example.test/track', 'date_shipped' => time() ),
	) );
	$account_genius_orders['completed']->save();
	$account_genius_orders['processing']->add_order_note( 'Packed and ready.', 1 );

	account_genius()->container()->get( 'customer.dashboard' )->flush( $account_genius_user_id );

	$account_genius_expires = time() + DAY_IN_SECONDS;
	$account_genius_token   = WP_Session_Tokens::get_instance( $account_genius_user_id )->create( $account_genius_expires );
	$account_genius_account = (string) wp_parse_url( home_url( '/' . strtolower( get_page_uri( wc_get_page_id( 'myaccount' ) ) ) . '/' ), PHP_URL_PATH );

	account_genius_e2e_out( array(
		'home'    => home_url( '/' ),
		'account' => $account_genius_account,
		'user'    => array( 'id' => $account_genius_user_id, 'first_name' => 'Ana', 'email' => ACCOUNT_GENIUS_E2E_LOGIN . '@example.test' ),
		'orders'  => array_map( fn( $order ) => array( 'id' => $order->get_id(), 'number' => (string) $order->get_order_number() ), $account_genius_orders ),
		'cookie'  => array(
			'name'    => LOGGED_IN_COOKIE,
			'value'   => wp_generate_auth_cookie( $account_genius_user_id, $account_genius_expires, 'logged_in', $account_genius_token ),
			'path'    => COOKIEPATH,
			'expires' => $account_genius_expires,
		),
	) );
} elseif ( 'mode' === $account_genius_command ) {
	$account_genius_layout = json_decode( base64_decode( (string) ( $args[2] ?? '' ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- layout JSON passed through the shell.

	account_genius_e2e_mode( (string) ( $args[1] ?? 'canvas' ), is_array( $account_genius_layout ) ? $account_genius_layout : array() );
	account_genius_e2e_out( array( 'mode' => (string) ( $args[1] ?? 'canvas' ) ) );
} elseif ( 'google' === $account_genius_command ) {
	// Sign in with Google with demo credentials (Google itself is never reached: the test intercepts it),
	// with the registration screen open; `off` puts the site's registration setting back.
	$account_genius_container = account_genius()->container();
	$account_genius_on        = 'off' !== (string) ( $args[1] ?? 'on' );
	$account_genius_backup    = (array) get_option( ACCOUNT_GENIUS_E2E_BACKUP, array() );
	$account_genius_register  = $account_genius_backup['woocommerce_enable_myaccount_registration'] ?? ACCOUNT_GENIUS_E2E_MISSING;

	$account_genius_container->get( 'modules' )->set_enabled( 'google_login', $account_genius_on );

	if ( ! $account_genius_on && ACCOUNT_GENIUS_E2E_MISSING === $account_genius_register ) {
		delete_option( 'woocommerce_enable_myaccount_registration' );
	} elseif ( ! $account_genius_on ) {
		update_option( 'woocommerce_enable_myaccount_registration', $account_genius_register );
	}

	if ( $account_genius_on ) {
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		$account_genius_container->get( 'settings' )->save( 'google_login', array(
			'client_id'       => 'e2e-client.apps.googleusercontent.com',
			'client_secret'   => 'e2e-secret',
			'button_position' => (string) ( $args[2] ?? 'top' ),
		) );
	}

	account_genius_e2e_out( array( 'google' => $account_genius_on ) );
} elseif ( 'teardown' === $account_genius_command ) {
	account_genius_e2e_clean();

	$account_genius_backup = get_option( ACCOUNT_GENIUS_E2E_BACKUP, false );

	if ( is_array( $account_genius_backup ) ) {
		foreach ( $account_genius_backup as $account_genius_option => $account_genius_value ) {
			if ( ACCOUNT_GENIUS_E2E_MISSING === $account_genius_value ) {
				delete_option( $account_genius_option );
			} else {
				update_option( $account_genius_option, $account_genius_value );
			}
		}
	}

	delete_option( ACCOUNT_GENIUS_E2E_BACKUP );
	account_genius_e2e_out( array( 'restored' => is_array( $account_genius_backup ) ) );
} else {
	account_genius_e2e_out( array( 'error' => 'Unknown command.' ) );
}
