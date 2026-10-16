<?php
/**
 * Plugin Name:       Account Genius — Loyalty points (example)
 * Description:       Example add-on: a "Loyalty points" view in the Account Genius customer panel, a dashboard widget, a REST route, sample data for the appearance preview and a styleable component. No build step.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce, wc-account-genius
 * Author:            MeuMouse.com
 * License:           GPL-2.0-or-later
 * Text Domain:       account-genius-loyalty
 *
 * @package Account_Genius_Loyalty
 */

defined( 'ABSPATH' ) || exit;

define( 'ACCOUNT_GENIUS_LOYALTY_ENDPOINT', 'loyalty' );

/**
 * 1. The endpoint: /my-account/loyalty/ must resolve to the My Account page (full page loads,
 *    reloads and links keep working). WooCommerce registers rewrite endpoints for its query vars.
 */
add_filter( 'woocommerce_get_query_vars', function( $vars ) {
	$vars[ ACCOUNT_GENIUS_LOYALTY_ENDPOINT ] = ACCOUNT_GENIUS_LOYALTY_ENDPOINT;

	return $vars;
} );

add_filter( 'woocommerce_account_menu_items', function( $items ) {
	$logout = $items['customer-logout'] ?? null;

	unset( $items['customer-logout'] );

	$items[ ACCOUNT_GENIUS_LOYALTY_ENDPOINT ] = __( 'Loyalty points', 'account-genius-loyalty' );

	if ( null !== $logout ) {
		$items['customer-logout'] = $logout;
	}

	return $items;
} );

// Fallback content when Account Genius is off (the regular WooCommerce My Account).
add_action( 'woocommerce_account_' . ACCOUNT_GENIUS_LOYALTY_ENDPOINT . '_endpoint', function() {
	/* translators: %d: points */
	echo esc_html( sprintf( __( 'You have %d points.', 'account-genius-loyalty' ), account_genius_loyalty_points( get_current_user_id() )['points'] ) );
} );

register_activation_hook( __FILE__, function() {
	add_rewrite_endpoint( ACCOUNT_GENIUS_LOYALTY_ENDPOINT, EP_ROOT | EP_PAGES );
	flush_rewrite_rules();
} );

/**
 * Points of a customer: one point per unit of currency spent on completed orders.
 *
 * @param int $user_id User id.
 * @return array{points: int, history: array[]}
 */
function account_genius_loyalty_points( int $user_id ): array {
	$orders  = wc_get_orders( array( 'customer_id' => $user_id, 'status' => array( 'completed' ), 'limit' => 20 ) );
	$history = array();
	$points  = 0;

	foreach ( $orders as $order ) {
		$earned  = (int) floor( (float) $order->get_total() );
		$points += $earned;

		$history[] = array(
			/* translators: %s: order number */
			'label'  => sprintf( __( 'Order #%s', 'account-genius-loyalty' ), $order->get_order_number() ),
			'date'   => $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '',
			'points' => $earned,
		);
	}

	return array( 'points' => $points, 'history' => $history );
}

/**
 * 2. The Account Genius integration, once it is loaded.
 */
add_action( 'plugins_loaded', function() {
	if ( ! function_exists( 'account_genius' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/Loyalty_Route.php';

	// The panel renders the endpoint in Vue (the view is registered by assets/loyalty.js).
	add_filter( 'Account_Genius/Customer/Vue_Endpoints', fn( $endpoints ) => array_merge( (array) $endpoints, array( ACCOUNT_GENIUS_LOYALTY_ENDPOINT ) ) );

	// GET /wp-json/account-genius/v1/customer/loyalty (customer scope: logged in, no-store, rate limits).
	add_filter( 'Account_Genius/Rest/Routes', fn( $routes ) => array_merge( (array) $routes, array( Account_Genius_Loyalty_Route::class ) ) );

	// Sample answer for the appearance preview.
	add_filter( 'Account_Genius/Preview/Data', function( $data ) {
		$data['routes']['customer/loyalty'] = array(
			'points'  => 1285,
			'history' => array(
				array( 'label' => __( 'Order #1042', 'account-genius-loyalty' ), 'date' => wc_format_datetime( new WC_DateTime( '-3 days' ) ), 'points' => 224 ),
				array( 'label' => __( 'Order #1038', 'account-genius-loyalty' ), 'date' => wc_format_datetime( new WC_DateTime( '-12 days' ) ), 'points' => 89 ),
			),
		);

		return $data;
	} );

	// A styleable component in the appearance editor: --ag-loyalty-bg and --ag-loyalty-text.
	add_filter( 'Account_Genius/Appearance/Components', function( $components ) {
		$components['loyalty'] = array(
			'label'      => __( 'Loyalty card', 'account-genius-loyalty' ),
			'targets'    => array( 'loyalty-card' ),
			'properties' => array(
				array( 'key' => 'bg', 'type' => 'color', 'label' => __( 'Background', 'account-genius-loyalty' ), 'default' => '{color.primary}', 'options' => array() ),
				array( 'key' => 'text', 'type' => 'color', 'label' => __( 'Text', 'account-genius-loyalty' ), 'default' => '{color.primary-contrast}', 'options' => array() ),
			),
		);

		return $components;
	} );

	// The dashboard widget can be turned on in Account Genius → Dashboard.
	add_filter( 'Account_Genius/Appearance/Layout', function( $options ) {
		if ( isset( $options['dashboard_widgets'] ) ) {
			$options['dashboard_widgets']['options']['loyalty'] = __( 'Loyalty points', 'account-genius-loyalty' );
		}

		return $options;
	} );

	// The script: plain JavaScript, queued for the panel through window.accountGeniusAddons.
	add_action( 'Account_Genius/Frontend/Enqueue_Scripts', function() {
		wp_enqueue_script( 'account-genius-loyalty', plugins_url( 'assets/loyalty.js', __FILE__ ), array(), '1.0.0', true );
	} );
}, 20 );
