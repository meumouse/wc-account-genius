<?php

/**
 * Review requests (Reviews module): the products to review (statuses, delay, age, variations), the
 * review route (validation, purchase check, duplicates, rating meta, product rating), "Not now", the
 * navigation counter and tab, and the notification when an order reaches a status.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Account\Tab_Repository;
use MeuMouse\Account_Genius\Modules\Reviews\Reviews_Module;
use MeuMouse\Account_Genius\Modules\Reviews\Reviews_Service;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_settings  = $account_genius_container->get( 'settings' );
$account_genius_options   = array( 'woocommerce_enable_reviews', 'woocommerce_enable_review_rating', 'woocommerce_review_rating_required', 'comment_moderation', 'comment_previously_approved' );
$account_genius_backup    = array();

foreach ( $account_genius_options as $account_genius_option ) {
	$account_genius_backup[ $account_genius_option ] = get_option( $account_genius_option, '__missing__' );
}

// WooCommerce reviews off: the module can't be turned on.
update_option( 'woocommerce_enable_reviews', 'no' );

account_genius_check( ! $account_genius_container->get( 'modules' )->get( Reviews_Module::ID )->is_available(), 'the module needs WooCommerce product reviews' );

update_option( 'woocommerce_enable_reviews', 'yes' );
update_option( 'woocommerce_enable_review_rating', 'yes' );
update_option( 'woocommerce_review_rating_required', 'yes' );
update_option( 'comment_moderation', '0' );
update_option( 'comment_previously_approved', '0' );

account_genius_check_same( true, $account_genius_container->get( 'modules' )->set_enabled( Reviews_Module::ID, true ), 'the module turns on' );
account_genius_check( (bool) get_option( 'account_genius_flush_rewrites' ), 'turning it on flushes the rewrite rules once' );

// Turned on during this request: run its boot and register its routes.
$account_genius_container->get( 'modules' )->all()[ Reviews_Module::ID ]->boot();
$GLOBALS['wp_rest_server'] = null;

$account_genius_buyer  = account_genius_test_user( 'customer' );
$account_genius_fresh  = fn() => new Reviews_Service( $account_genius_settings, $account_genius_container->get( 'customer.statuses' ), $account_genius_container->get( 'customer.notifications' ) );
$account_genius_create = function( string $name ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( '10' );
	$product->set_reviews_allowed( true );
	$product->save();

	return $product;
};

$account_genius_mug    = $account_genius_create( 'AG Review Mug' );
$account_genius_lamp   = $account_genius_create( 'AG Review Lamp' );
$account_genius_stool  = $account_genius_create( 'AG Review Stool' );
$account_genius_shirt  = new WC_Product_Variable();
$account_genius_shirt->set_name( 'AG Review Shirt' );
$account_genius_shirt->set_reviews_allowed( true );
$account_genius_shirt->save();
$account_genius_blue   = new WC_Product_Variation();
$account_genius_blue->set_parent_id( $account_genius_shirt->get_id() );
$account_genius_blue->set_regular_price( '30' );
$account_genius_blue->save();
$account_genius_orders = array();
$account_genius_order  = function( array $products, string $status ) use ( $account_genius_buyer, &$account_genius_orders ) {
	$order = wc_create_order( array( 'customer_id' => $account_genius_buyer ) );

	foreach ( $products as $product ) {
		$order->add_product( $product, 1 );
	}

	$order->calculate_totals();
	$order->update_status( $status );

	$account_genius_orders[] = $order;

	return $order;
};

delete_user_meta( $account_genius_buyer, Reviews_Service::SKIPPED_META );
delete_user_meta( $account_genius_buyer, 'account_genius_notifications' );

$account_genius_settings->save( Reviews_Module::ID, array( 'statuses' => array( 'completed' ), 'delay_days' => 0, 'max_age_days' => 90, 'notify' => true ) );

$account_genius_done    = $account_genius_order( array( $account_genius_mug, $account_genius_lamp, $account_genius_blue ), 'completed' );
$account_genius_working = $account_genius_order( array( $account_genius_stool ), 'processing' );

// Products to review.
$account_genius_pending = $account_genius_fresh()->pending( $account_genius_buyer );
$account_genius_ids     = array_column( $account_genius_pending, 'product_id' );

account_genius_check( in_array( $account_genius_mug->get_id(), $account_genius_ids, true ) && in_array( $account_genius_lamp->get_id(), $account_genius_ids, true ), 'products of a completed order wait for a review', $account_genius_ids );
account_genius_check( in_array( $account_genius_shirt->get_id(), $account_genius_ids, true ) && ! in_array( $account_genius_blue->get_id(), $account_genius_ids, true ), 'a variation is reviewed as its parent product', $account_genius_ids );
account_genius_check( ! in_array( $account_genius_stool->get_id(), $account_genius_ids, true ), 'products of an order still processing are not asked about' );
account_genius_check_same( $account_genius_done->get_id(), $account_genius_pending[0]['order']['id'] ?? 0, 'each product names its order' );

$account_genius_settings->save( Reviews_Module::ID, array( 'statuses' => array( 'processing' ) ) );

account_genius_check_same( array( $account_genius_stool->get_id() ), array_column( $account_genius_fresh()->pending( $account_genius_buyer ), 'product_id' ), 'the statuses setting decides which orders ask' );

$account_genius_settings->save( Reviews_Module::ID, array( 'statuses' => array( 'completed' ), 'delay_days' => 3 ) );

account_genius_check_same( array(), $account_genius_fresh()->pending( $account_genius_buyer ), 'the delay holds the request back' );

$account_genius_settings->save( Reviews_Module::ID, array( 'delay_days' => 0 ) );

// The notification of the completed order.
$account_genius_notes = $account_genius_container->get( 'customer.notifications' )->list( $account_genius_buyer )['items'];

account_genius_check( in_array( 'review_request', array_column( $account_genius_notes, 'type' ), true ), 'reaching the status notifies the customer', array_column( $account_genius_notes, 'type' ) );

// The route.
$account_genius_list = account_genius_rest( 'GET', '/customer/reviews', array(), $account_genius_buyer );

account_genius_check_same( 200, $account_genius_list->get_status(), 'customers read their reviews tab' );
account_genius_check_same( array( 'enabled' => true, 'required' => true ), $account_genius_list->get_data()['rating'] ?? null, 'the rating options follow WooCommerce' );
account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/reviews' )->get_status(), 'visitors get nothing' );

$account_genius_missing = account_genius_rest( 'POST', '/customer/reviews', array( 'product_id' => $account_genius_mug->get_id(), 'content' => 'Nice mug.' ), $account_genius_buyer );

account_genius_check_same( 422, $account_genius_missing->get_status(), 'a required rating is asked for' );
account_genius_check( isset( $account_genius_missing->get_data()['data']['fields']['rating'] ), 'the error names the rating field', $account_genius_missing->get_data() );

$account_genius_other = $account_genius_create( 'AG Review Never Bought' );

account_genius_check_same( 403, account_genius_rest( 'POST', '/customer/reviews', array( 'product_id' => $account_genius_other->get_id(), 'rating' => 5, 'content' => 'Great.' ), $account_genius_buyer )->get_status(), 'products the customer did not buy are refused' );

$account_genius_created = account_genius_rest( 'POST', '/customer/reviews', array( 'product_id' => $account_genius_mug->get_id(), 'rating' => 4, 'content' => "Nice mug.\nKeeps the coffee warm." ), $account_genius_buyer );
$account_genius_review  = $account_genius_created->get_data()['created'] ?? array();

account_genius_check_same( 200, $account_genius_created->get_status(), 'the review is posted', $account_genius_created->get_data() );
account_genius_check_same( array( 4, 'approved', true ), array( $account_genius_review['rating'] ?? 0, $account_genius_review['status'] ?? '', $account_genius_review['verified'] ?? false ), 'it keeps the stars, follows the moderation settings and is a verified purchase' );
account_genius_check_same( 'review', get_comment( (int) ( $account_genius_review['id'] ?? 0 ) )->comment_type ?? '', 'it is a WooCommerce product review' );
account_genius_check( ! in_array( $account_genius_mug->get_id(), array_column( $account_genius_created->get_data()['pending'], 'product_id' ), true ), 'the product leaves the list to review' );
account_genius_check_same( array( 4.0, 1 ), array( (float) wc_get_product( $account_genius_mug->get_id() )->get_average_rating(), (int) wc_get_product( $account_genius_mug->get_id() )->get_review_count() ), 'the product rating counts the review' );
account_genius_check_same( 409, account_genius_rest( 'POST', '/customer/reviews', array( 'product_id' => $account_genius_mug->get_id(), 'rating' => 5, 'content' => 'Again.' ), $account_genius_buyer )->get_status(), 'a product is reviewed once' );

// A reply the customer wrote to a review (staff replying as the store) is not one of their reviews.
wp_insert_comment( array( 'comment_post_ID' => $account_genius_lamp->get_id(), 'comment_parent' => (int) ( $account_genius_review['id'] ?? 0 ), 'comment_type' => 'review', 'comment_content' => 'Thanks!', 'comment_approved' => 1, 'user_id' => $account_genius_buyer ) );

account_genius_check_same( array( (int) ( $account_genius_review['id'] ?? 0 ) ), array_column( $account_genius_fresh()->reviews( $account_genius_buyer ), 'id' ), 'replies are not listed as the customer\'s reviews' );

// "Not now".
$account_genius_skipped = account_genius_rest( 'POST', '/customer/reviews/skip', array( 'product_id' => $account_genius_lamp->get_id() ), $account_genius_buyer );

account_genius_check( ! in_array( $account_genius_lamp->get_id(), array_column( $account_genius_skipped->get_data()['pending'] ?? array(), 'product_id' ), true ), 'a skipped product is not asked about again' );

// Counter and tab.
$account_genius_counts = $account_genius_container->get( 'navigation.counts' );

account_genius_check( isset( $account_genius_counts->sources()['reviews'] ), 'the products to review are a navigation counter' );
account_genius_check_same( 1, $account_genius_fresh()->count( $account_genius_buyer ), 'the counter counts what is left (the shirt)' );

delete_option( 'account_genius_tabs' );

$account_genius_tab = array_column( $account_genius_container->get( 'tabs' )->all(), null, 'id' )['reviews'] ?? array();

account_genius_check_same( array( 'endpoint', Reviews_Module::ID, 'reviews' ), array( $account_genius_tab['type'] ?? '', $account_genius_tab['module'] ?? '', $account_genius_tab['count'] ?? '' ), 'the Reviews tab joins the navigation with its counter', $account_genius_tab );
account_genius_check_same( Reviews_Module::SLUG_OPTION, Tab_Repository::module_endpoints()['reviews']['slug_option'] ?? '', 'its URL slug is editable' );
account_genius_check( isset( WC()->query->get_query_vars()['reviews'] ), 'the endpoint is a WooCommerce query var' );

// Clean up.
foreach ( get_comments( array( 'user_id' => $account_genius_buyer, 'post_type' => 'product' ) ) as $account_genius_comment ) {
	wp_delete_comment( (int) $account_genius_comment->comment_ID, true );
}

foreach ( $account_genius_orders as $account_genius_item ) {
	$account_genius_item->delete( true );
}

foreach ( array( $account_genius_mug, $account_genius_lamp, $account_genius_stool, $account_genius_other, $account_genius_blue, $account_genius_shirt ) as $account_genius_item ) {
	$account_genius_item->delete( true );
}

delete_user_meta( $account_genius_buyer, Reviews_Service::SKIPPED_META );
delete_user_meta( $account_genius_buyer, 'account_genius_notifications' );
delete_option( 'account_genius_flush_rewrites' );

foreach ( $account_genius_backup as $account_genius_option => $account_genius_value ) {
	if ( '__missing__' === $account_genius_value ) {
		delete_option( $account_genius_option );
	} else {
		update_option( $account_genius_option, $account_genius_value );
	}
}

$account_genius_container->get( 'modules' )->set_enabled( Reviews_Module::ID, false );
