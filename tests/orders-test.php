<?php

/**
 * Order list filters (several statuses, search, period, order), status counts, the order tracker,
 * tracking numbers and documents.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

$account_genius_buyer = account_genius_test_user( 'customer' );

$account_genius_mug = new WC_Product_Simple();
$account_genius_mug->set_name( 'AG Ceramic Mug' );
$account_genius_mug->set_regular_price( '20' );
$account_genius_mug->save();

$account_genius_lamp = new WC_Product_Simple();
$account_genius_lamp->set_name( 'AG Desk Lamp' );
$account_genius_lamp->set_regular_price( '60' );
$account_genius_lamp->save();

$account_genius_created = array();

foreach ( array( array( 'completed', $account_genius_mug ), array( 'processing', $account_genius_lamp ), array( 'cancelled', $account_genius_mug ) ) as $account_genius_spec ) {
	$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_buyer ) );
	$account_genius_order->add_product( $account_genius_spec[1], 1 );
	$account_genius_order->calculate_totals();
	// Distinct dates: orders created in the same second would tie when sorted.
	$account_genius_order->set_date_created( time() - ( 3 - count( $account_genius_created ) ) * HOUR_IN_SECONDS );
	$account_genius_order->update_status( $account_genius_spec[0] );
	$account_genius_created[ $account_genius_spec[0] ] = $account_genius_order;
}

$account_genius_ids = fn( $response ) => array_map( 'intval', array_column( $response->get_data(), 'id' ) );

// Several statuses at once.
$account_genius_list = account_genius_rest( 'GET', '/customer/orders', array( 'status' => 'processing,completed' ), $account_genius_buyer );
$account_genius_got  = $account_genius_ids( $account_genius_list );

account_genius_check( in_array( $account_genius_created['processing']->get_id(), $account_genius_got, true ) && in_array( $account_genius_created['completed']->get_id(), $account_genius_got, true ), 'a comma-separated status list matches each status' );
account_genius_check( ! in_array( $account_genius_created['cancelled']->get_id(), $account_genius_got, true ), 'other statuses are left out' );

// Search by product name and by number.
$account_genius_list = account_genius_rest( 'GET', '/customer/orders', array( 'search' => 'desk lamp' ), $account_genius_buyer );

account_genius_check_same( array( $account_genius_created['processing']->get_id() ), $account_genius_ids( $account_genius_list ), 'search finds orders by product name' );
account_genius_check_same( '1', (string) ( $account_genius_list->get_headers()['X-WP-Total'] ?? '' ), 'the total follows the search' );

$account_genius_number = (string) $account_genius_created['cancelled']->get_order_number();
$account_genius_list   = account_genius_rest( 'GET', '/customer/orders', array( 'search' => '#' . $account_genius_number ), $account_genius_buyer );

account_genius_check( in_array( $account_genius_created['cancelled']->get_id(), $account_genius_ids( $account_genius_list ), true ), 'search finds orders by number (with or without #)' );

// Period and order.
$account_genius_recent = $account_genius_ids( account_genius_rest( 'GET', '/customer/orders', array( 'period' => '30d', 'per_page' => 50 ), $account_genius_buyer ) );

account_genius_check( array() === array_diff( array_map( fn( $order ) => $order->get_id(), array_values( $account_genius_created ) ), $account_genius_recent ), 'recent orders are inside the period' );
account_genius_check_same( 400, account_genius_rest( 'GET', '/customer/orders', array( 'period' => 'forever' ), $account_genius_buyer )->get_status(), 'unknown periods are refused' );

$account_genius_mine = array_map( fn( $order ) => $order->get_id(), array_values( $account_genius_created ) );
$account_genius_asc  = array_values( array_intersect( $account_genius_ids( account_genius_rest( 'GET', '/customer/orders', array( 'order' => 'asc', 'per_page' => 50 ), $account_genius_buyer ) ), $account_genius_mine ) );
$account_genius_desc = array_values( array_intersect( $account_genius_ids( account_genius_rest( 'GET', '/customer/orders', array( 'per_page' => 50 ), $account_genius_buyer ) ), $account_genius_mine ) );

account_genius_check_same( $account_genius_mine, $account_genius_asc, 'oldest first lists the orders by date' );
account_genius_check_same( array_reverse( $account_genius_mine ), $account_genius_desc, 'newest first is the default' );

// Status counts.
account_genius()->container()->get( 'customer.dashboard' )->flush( $account_genius_buyer );

$account_genius_counts = account_genius_rest( 'GET', '/customer/orders/statuses', array(), $account_genius_buyer )->get_data();
$account_genius_by_key = array_column( $account_genius_counts['statuses'] ?? array(), 'count', 'key' );

account_genius_check( ( $account_genius_by_key['processing'] ?? 0 ) >= 1 && ( $account_genius_by_key['cancelled'] ?? 0 ) >= 1, 'the status counts list every status the customer has', $account_genius_counts );
account_genius_check_same( array_sum( $account_genius_by_key ), $account_genius_counts['total'] ?? null, 'the total is the sum of the counts' );

// Tracker, tracking and documents.
$account_genius_detail = account_genius_rest( 'GET', '/customer/orders/' . $account_genius_created['processing']->get_id(), array(), $account_genius_buyer )->get_data();
$account_genius_steps  = array_column( $account_genius_detail['tracker']['steps'] ?? array(), 'done', 'key' );

account_genius_check_same( 'active', $account_genius_detail['tracker']['state'] ?? null, 'an order in progress is active' );
account_genius_check_same( array( 'placed' => true, 'paid' => true, 'processing' => true, 'completed' => false ), $account_genius_steps, 'processing orders reached every step but the last' );

$account_genius_cancelled = account_genius_rest( 'GET', '/customer/orders/' . $account_genius_created['cancelled']->get_id(), array(), $account_genius_buyer )->get_data();
account_genius_check_same( 'cancelled', $account_genius_cancelled['tracker']['state'] ?? null, 'a cancelled order shows its final state' );

$account_genius_created['completed']->update_meta_data( '_wc_shipment_tracking_items', array(
	array( 'tracking_provider' => 'Correios', 'tracking_number' => 'AB123BR', 'custom_tracking_link' => 'https://example.test/t/AB123BR', 'date_shipped' => time() ),
) );
$account_genius_created['completed']->save();

$account_genius_docs = fn( $documents ) => array_merge( $documents, array( array( 'label' => 'Invoice', 'url' => 'https://example.test/invoice.pdf' ) ) );

$account_genius_invoices = fn( $invoices ) => array_merge( $invoices, array(
	array(
		'id'          => 'erp-7',
		'title'       => 'NF-e 1234',
		'description' => 'Series 1',
		'date'        => '2026-06-17 19:31:00',
		'reference'   => array( 'label' => 'Access key', 'value' => '41260612345678000190550010000012341000012345' ),
		'documents'   => array( array( 'label' => 'PDF', 'url' => 'https://example.test/danfe.pdf' ), array( 'label' => 'Bad', 'url' => 'javascript:alert(1)' ) ),
	),
	array( 'id' => 'no-title' ),
	'not an invoice',
) );

add_filter( 'Account_Genius/Orders/Documents', $account_genius_docs );
add_filter( 'Account_Genius/Orders/Invoices', $account_genius_invoices );
$account_genius_detail = account_genius_rest( 'GET', '/customer/orders/' . $account_genius_created['completed']->get_id(), array(), $account_genius_buyer )->get_data();
remove_filter( 'Account_Genius/Orders/Documents', $account_genius_docs );
remove_filter( 'Account_Genius/Orders/Invoices', $account_genius_invoices );

$account_genius_invoice = $account_genius_detail['invoices'][0] ?? array();

account_genius_check_same( 1, count( $account_genius_detail['invoices'] ?? array() ), 'invoices without an id or a title are dropped' );
account_genius_check_same( 'NF-e 1234', $account_genius_invoice['title'] ?? null, 'plugins add order invoices' );
account_genius_check_same( '41260612345678000190550010000012341000012345', $account_genius_invoice['reference']['value'] ?? null, 'the invoice reference comes with its value' );
account_genius_check_same( '2026-06-17T19:31:00+00:00', isset( $account_genius_invoice['date']['iso'] ) ? gmdate( DATE_ATOM, strtotime( $account_genius_invoice['date']['iso'] ) ) : null, 'invoice dates in UTC are read as UTC' );
account_genius_check_same( array( 'https://example.test/danfe.pdf' ), array_column( $account_genius_invoice['documents'] ?? array(), 'url' ), 'invoice documents keep only safe URLs' );

account_genius_check_same( 'AB123BR', $account_genius_detail['tracking'][0]['number'] ?? null, 'WooCommerce Shipment Tracking numbers are read' );
account_genius_check_same( 'Correios', $account_genius_detail['tracking'][0]['carrier'] ?? null, 'the carrier comes with the number' );
account_genius_check_same( 'Invoice', $account_genius_detail['documents'][0]['label'] ?? null, 'plugins add order documents' );

// Action links are URLs, not HTML: WooCommerce escapes them (`&amp;`) with wp_nonce_url().
$account_genius_pending = wc_create_order( array( 'customer_id' => $account_genius_buyer ) );
$account_genius_pending->add_product( $account_genius_mug, 1 );
$account_genius_pending->calculate_totals();
$account_genius_pending->update_status( 'pending' );

$account_genius_created['pending'] = $account_genius_pending;

$account_genius_urls = array_merge(
	array_column( account_genius_rest( 'GET', '/customer/orders/' . $account_genius_pending->get_id(), array(), $account_genius_buyer )->get_data()['actions'] ?? array(), 'url', 'id' ),
	array_column( account_genius_rest( 'GET', '/customer/orders/' . $account_genius_created['completed']->get_id(), array(), $account_genius_buyer )->get_data()['actions'] ?? array(), 'url', 'id' )
);
$account_genius_query = array();
wp_parse_str( (string) wp_parse_url( (string) ( $account_genius_urls['cancel'] ?? '' ), PHP_URL_QUERY ), $account_genius_query );

account_genius_check( isset( $account_genius_urls['cancel'], $account_genius_urls['order-again'] ), 'pending orders offer cancel, completed ones order again', $account_genius_urls );
account_genius_check( array() === array_filter( $account_genius_urls, fn( $url ) => str_contains( (string) $url, '&amp;' ) ), 'action links have no HTML escaping', $account_genius_urls );
account_genius_check_same( $account_genius_pending->get_id(), (int) ( $account_genius_query['order_id'] ?? 0 ), 'the cancel link carries the order for WooCommerce to read' );

foreach ( $account_genius_created as $account_genius_order ) {
	$account_genius_order->delete( true );
}

$account_genius_mug->delete( true );
$account_genius_lamp->delete( true );
account_genius()->container()->get( 'customer.dashboard' )->flush( $account_genius_buyer );
