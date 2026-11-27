<?php

/**
 * Dashboard data: statistics with trends, spending per month, orders per status, attention items,
 * the per-user cache and its invalidation.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Customer\Dashboard_Service;

defined( 'ABSPATH' ) || exit;

$account_genius_dashboard = account_genius()->container()->get( 'customer.dashboard' );
$account_genius_customer  = account_genius_test_user( 'customer' );

$account_genius_product = new WC_Product_Simple();
$account_genius_product->set_name( 'AG Dashboard Product' );
$account_genius_product->set_regular_price( '40' );
$account_genius_product->save();

$account_genius_dashboard_orders = array();

foreach ( array( 'completed', 'completed', 'pending' ) as $account_genius_status ) {
	$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_customer ) );
	$account_genius_order->add_product( $account_genius_product, 1 );
	$account_genius_order->calculate_totals();
	$account_genius_order->update_status( $account_genius_status );
	$account_genius_dashboard_orders[] = $account_genius_order;
}

// Other harnesses save an address for this customer: start without one.
$account_genius_wc_customer = new WC_Customer( $account_genius_customer );
$account_genius_wc_customer->set_billing_address_1( '' );
$account_genius_wc_customer->set_billing_postcode( '' );
$account_genius_wc_customer->save();

$account_genius_dashboard->flush( $account_genius_customer );

$account_genius_data = account_genius_rest( 'GET', '/customer/dashboard', array(), $account_genius_customer )->get_data();

account_genius_check_same( Dashboard_Service::MONTHS, count( $account_genius_data['spending'] ?? array() ), 'spending covers twelve months' );
account_genius_check_same( 80.0, (float) end( $account_genius_data['spending'] )['total'], 'paid orders count in the current month' );
account_genius_check_same( 80.0, (float) ( $account_genius_data['spending_total']['amount'] ?? 0 ), 'the spending total sums the chart' );
account_genius_check_same( 1, $account_genius_data['stats']['pending_payment'] ?? null, 'orders awaiting payment are counted' );
account_genius_check( array_key_exists( 'change', $account_genius_data['stats']['trends']['orders'] ?? array() ), 'statistics carry their trend', $account_genius_data['stats'] ?? null );
account_genius_check_same( null, $account_genius_data['stats']['trends']['orders']['change'], 'a trend without a previous period has no change' );

$account_genius_statuses = array_column( $account_genius_data['status_breakdown'] ?? array(), 'count', 'key' );

account_genius_check_same( array( 'completed' => 2, 'pending' => 1 ), $account_genius_statuses, 'orders are counted per status' );

$account_genius_types = array_column( $account_genius_data['attention'] ?? array(), 'type' );

account_genius_check( in_array( 'pay_order', $account_genius_types, true ), 'unpaid orders need attention' );
account_genius_check( in_array( 'address_missing', $account_genius_types, true ), 'a missing billing address needs attention' );
account_genius_check( str_contains( (string) ( $account_genius_data['attention'][0]['action']['url'] ?? '' ), 'order-pay' ), 'the pay action opens the payment page' );

// Cache: kept between requests, cleared when an order of the customer changes.
account_genius_check( false !== get_transient( Dashboard_Service::CACHE_PREFIX . $account_genius_customer ), 'aggregates are cached per customer' );

$account_genius_dashboard_orders[2]->update_status( 'completed' );

account_genius_check( false === get_transient( Dashboard_Service::CACHE_PREFIX . $account_genius_customer ), 'a status change clears the cache' );

$account_genius_data = account_genius_rest( 'GET', '/customer/dashboard', array(), $account_genius_customer )->get_data();
account_genius_check_same( 0, $account_genius_data['stats']['pending_payment'] ?? null, 'the next request recomputes the aggregates' );

// Filter for add-on widgets.
$account_genius_filter = fn( $data ) => array_merge( $data, array( 'points' => 120 ) );

add_filter( 'Account_Genius/Customer/Dashboard', $account_genius_filter );
account_genius_check_same( 120, account_genius_rest( 'GET', '/customer/dashboard', array(), $account_genius_customer )->get_data()['points'] ?? null, 'add-ons add their widget data' );
remove_filter( 'Account_Genius/Customer/Dashboard', $account_genius_filter );

foreach ( $account_genius_dashboard_orders as $account_genius_order ) {
	$account_genius_order->delete( true );
}

$account_genius_product->delete( true );
$account_genius_dashboard->flush( $account_genius_customer );
