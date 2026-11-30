<?php

/**
 * WooCommerce Subscriptions in the panel (Subscriptions module): the subscription detail (dates,
 * items, notes, related orders, action links and confirmations, early renewal), the auto-renew
 * route, access, the subscriptions of an order, addresses that update subscriptions, saved cards
 * that renew them, notifications, search and the "Subscriptions" tab of the Navigation screen.
 * Skipped without WooCommerce Subscriptions.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Core\Dependencies;

defined( 'ABSPATH' ) || exit;

if ( ! Dependencies::is_active( 'woocommerce-subscriptions' ) || ! function_exists( 'wcs_create_subscription' ) ) {
	WP_CLI::log( '  (skipped: WooCommerce Subscriptions is not active)' );
	return;
}

// The "Subscriptions" tab: part of the navigation like the WooCommerce tabs, URL slug included.
$account_genius_tabs_backup = get_option( 'account_genius_tabs', '__missing__' );
$account_genius_slug_backup = get_option( 'woocommerce_myaccount_subscriptions_endpoint', '__missing__' );
$account_genius_admin       = account_genius_test_user( 'administrator' );

delete_option( 'account_genius_tabs' );

// Tabs of other modules the site may have on (reviews) are left out.
$account_genius_tab_ids = array_column( array_filter( account_genius()->container()->get( 'tabs' )->all(), fn( $tab ) => in_array( $tab['module'], array( '', 'subscriptions' ), true ) ), 'id' );
$account_genius_payload = account_genius_rest( 'GET', '/admin/tabs', array(), $account_genius_admin )->get_data();
$account_genius_sub_tab = array_column( (array) ( $account_genius_payload['tabs'] ?? array() ), null, 'id' )['subscriptions'] ?? array();

account_genius_check( array_search( 'subscriptions', $account_genius_tab_ids, true ) === array_search( 'customer-logout', $account_genius_tab_ids, true ) - 1, 'the Subscriptions tab joins the default navigation before "Log out"', $account_genius_tab_ids );
account_genius_check( 'subscriptions' === ( $account_genius_sub_tab['module'] ?? '' ) && isset( $account_genius_sub_tab['slug'] ), 'the Subscriptions tab is a module tab with an editable URL slug', $account_genius_sub_tab );

// Saved without it (removed on the screen): it comes back, before "Log out".
$account_genius_without = array_values( array_filter( $account_genius_payload['tabs'], fn( $tab ) => 'subscriptions' !== $tab['id'] ) );

account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_without ), $account_genius_admin );
account_genius_check( in_array( 'subscriptions', array_column( account_genius()->container()->get( 'tabs' )->all(), 'id' ), true ), 'the Subscriptions tab can be hidden but comes back when removed' );

// A tab migrated from version 2 with another id keeps its place: no second tab.
$account_genius_migrated = array_map( fn( $tab ) => 'subscriptions' === $tab['id'] ? array_merge( $tab, array( 'id' => 'my-subscriptions', 'label' => 'My plans' ) ) : $tab, $account_genius_payload['tabs'] );

account_genius()->container()->get( 'tabs' )->save( $account_genius_migrated );
account_genius_check_same( 1, count( array_filter( account_genius()->container()->get( 'tabs' )->all(), fn( $tab ) => 'subscriptions' === $tab['endpoint'] ) ), 'a tab that already opens Subscriptions is not doubled' );

// URL slug: saved where Subscriptions keeps it; a slug another endpoint uses is refused.
$account_genius_renamed = array_map( fn( $tab ) => 'subscriptions' === $tab['id'] ? array_merge( $tab, array( 'slug' => 'my-plans' ) ) : $tab, $account_genius_payload['tabs'] );
$account_genius_saved   = account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_renamed ), $account_genius_admin );

account_genius_check_same( 'my-plans', get_option( 'woocommerce_myaccount_subscriptions_endpoint' ), 'the URL slug of the Subscriptions tab is saved in the Subscriptions setting' );
account_genius_check_same( 'my-plans', array_column( (array) ( $account_genius_saved->get_data()['tabs'] ?? array() ), 'slug', 'id' )['subscriptions'] ?? '', 'the saved tabs carry the new slug' );

$account_genius_clash = array_map( fn( $tab ) => 'subscriptions' === $tab['id'] ? array_merge( $tab, array( 'slug' => 'view-subscription' ) ) : $tab, $account_genius_payload['tabs'] );

account_genius_check_same( 422, account_genius_rest( 'PUT', '/admin/tabs', array( 'tabs' => $account_genius_clash ), $account_genius_admin )->get_status(), 'a slug another endpoint uses is refused' );

if ( '__missing__' === $account_genius_slug_backup ) {
	delete_option( 'woocommerce_myaccount_subscriptions_endpoint' );
} else {
	update_option( 'woocommerce_myaccount_subscriptions_endpoint', $account_genius_slug_backup );
}

if ( '__missing__' === $account_genius_tabs_backup ) {
	delete_option( 'account_genius_tabs' );
} else {
	update_option( 'account_genius_tabs', $account_genius_tabs_backup );
}

$account_genius_subscriber = account_genius_test_user( 'customer' );
$account_genius_stranger   = account_genius_test_user( 'subscriber' );

// Subscriptions options the tests turn on, restored at the end.
$account_genius_wcs_options = array(
	'woocommerce_subscriptions_enable_early_renewal'       => 'yes',
	'woocommerce_subscriptions_enable_early_renewal_via_modal' => 'yes',
	'woocommerce_subscriptions_enable_auto_renewal_toggle' => 'yes',
);
$account_genius_wcs_backup  = array();

foreach ( $account_genius_wcs_options as $account_genius_option => $account_genius_value ) {
	$account_genius_wcs_backup[ $account_genius_option ] = get_option( $account_genius_option, '__missing__' );
	update_option( $account_genius_option, $account_genius_value );
}

$account_genius_products = array();

foreach ( array( 'AG Sub Coffee' => '30', 'AG Sub Filter' => '10' ) as $account_genius_name => $account_genius_price ) {
	$account_genius_product = new WC_Product_Simple();
	$account_genius_product->set_name( $account_genius_name );
	$account_genius_product->set_regular_price( $account_genius_price );
	$account_genius_product->save();
	$account_genius_products[] = $account_genius_product;
}

$account_genius_parent = wc_create_order( array( 'customer_id' => $account_genius_subscriber ) );
$account_genius_parent->add_product( $account_genius_products[0], 1 );
$account_genius_parent->calculate_totals();
$account_genius_parent->update_status( 'completed' );

$account_genius_subscription = wcs_create_subscription( array(
	'customer_id'      => $account_genius_subscriber,
	'status'           => 'pending',
	'billing_period'   => 'month',
	'billing_interval' => 1,
	'start_date'       => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ),
	'order_id'         => $account_genius_parent->get_id(),
) );

foreach ( $account_genius_products as $account_genius_product ) {
	$account_genius_subscription->add_product( $account_genius_product, 1 );
}

$account_genius_subscription->set_requires_manual_renewal( true );
$account_genius_subscription->set_address( array( 'first_name' => 'Ana', 'city' => 'Recife', 'country' => 'BR' ), 'shipping' );
$account_genius_subscription->calculate_totals();
$account_genius_subscription->update_dates( array( 'next_payment' => gmdate( 'Y-m-d H:i:s', time() + 10 * DAY_IN_SECONDS ) ) );
$account_genius_subscription->update_status( 'active' );

$account_genius_renewal = wcs_create_renewal_order( $account_genius_subscription );
$account_genius_renewal->update_status( 'completed' );

$account_genius_subscription->add_order_note( 'AG note for the subscriber', 1 );

$account_genius_id   = $account_genius_subscription->get_id();
$account_genius_path = '/customer/subscriptions/' . $account_genius_id;

// List and access.
$account_genius_list = account_genius_rest( 'GET', '/customer/subscriptions', array(), $account_genius_subscriber )->get_data();
$account_genius_mine = array_values( array_filter( (array) $account_genius_list, fn( $item ) => (int) $item['id'] === $account_genius_id ) )[0] ?? array();

account_genius_check_same( 'AG Sub Coffee and 1 more', $account_genius_mine['name'] ?? null, 'the list names the first product and how many others' );
account_genius_check( true === ( $account_genius_mine['current'] ?? null ), 'an active subscription is current' );
account_genius_check( true === ( $account_genius_mine['manual'] ?? null ), 'manual renewal is reported' );
account_genius_check_same( 404, account_genius_rest( 'GET', $account_genius_path, array(), $account_genius_stranger )->get_status(), 'someone else\'s subscription answers 404' );

// Detail.
$account_genius_detail = account_genius_rest( 'GET', $account_genius_path, array(), $account_genius_subscriber )->get_data();
$account_genius_dates  = array_column( (array) ( $account_genius_detail['dates'] ?? array() ), 'key' );

account_genius_check( in_array( 'start_date', $account_genius_dates, true ) && in_array( 'next_payment', $account_genius_dates, true ), 'the details list the dates that are set', $account_genius_dates );
account_genius_check_same( array( 'AG note for the subscriber' ), array_column( (array) ( $account_genius_detail['notes'] ?? array() ), 'content' ), 'notes for the customer are listed' );
account_genius_check_same(
	array( 'renewal', 'parent' ),
	array_map( fn( $order ) => $order['relation']['key'], (array) ( $account_genius_detail['related_orders'] ?? array() ) ),
	'related orders say how they relate, newest first'
);
account_genius_check( ! in_array( 'payment_method', array_column( (array) ( $account_genius_detail['totals'] ?? array() ), 'key' ), true ), 'the payment method is not repeated in the totals' );
account_genius_check( str_contains( (string) ( $account_genius_detail['items'][0]['line'] ?? '' ), '/' ), 'item lines carry the billing period', $account_genius_detail['items'][0] ?? null );

$account_genius_actions = array_column( (array) ( $account_genius_detail['actions'] ?? array() ), null, 'id' );
$account_genius_cancel  = $account_genius_actions['cancel'] ?? array();

account_genius_check( '' !== (string) ( $account_genius_cancel['confirm'] ?? '' ), 'cancelling asks for a confirmation' );
account_genius_check(
	str_starts_with( (string) ( $account_genius_cancel['url'] ?? '' ), 'http' ) && ! str_contains( (string) $account_genius_cancel['url'], '&amp;' ) && ! str_contains( (string) $account_genius_cancel['url'], rest_get_url_prefix() ),
	'action links are absolute, unescaped and never point at the API',
	$account_genius_cancel['url'] ?? null
);
account_genius_check( str_contains( (string) ( $account_genius_cancel['url'] ?? '' ), 'view-subscription' ), 'action links built on the current URL go back to the subscription page' );

$account_genius_remove = array_column( (array) ( $account_genius_detail['items'][0]['actions'] ?? array() ), null, 'id' )['remove'] ?? array();

account_genius_check( str_contains( (string) ( $account_genius_remove['url'] ?? '' ), 'remove_item=' ) && '' !== (string) ( $account_genius_remove['confirm'] ?? '' ), 'items of a subscription with several can be removed, with a confirmation' );
account_genius_check( isset( $account_genius_detail['early_renewal']['pay_url'] ) && str_contains( (string) $account_genius_detail['early_renewal']['pay_url'], 'process_early_renewal' ), 'early renewal in a dialog comes with the link that pays', $account_genius_detail['early_renewal'] ?? null );

// Auto-renew.
account_genius_check_same( 409, account_genius_rest( 'POST', $account_genius_path . '/auto-renew', array( 'enabled' => true ), $account_genius_subscriber )->get_status(), 'automatic renewal needs a payment method' );
account_genius_check_same( 404, account_genius_rest( 'POST', $account_genius_path . '/auto-renew', array( 'enabled' => false ), $account_genius_stranger )->get_status(), 'nobody else can change automatic renewal' );

$account_genius_subscription = wcs_get_subscription( $account_genius_id );
$account_genius_subscription->set_payment_method( 'bacs' );
$account_genius_subscription->set_requires_manual_renewal( false );
$account_genius_subscription->save();

$account_genius_response = account_genius_rest( 'POST', $account_genius_path . '/auto-renew', array( 'enabled' => false ), $account_genius_subscriber );

account_genius_check_same( 200, $account_genius_response->get_status(), 'automatic renewal can be turned off', $account_genius_response->get_data() );
account_genius_check( wcs_get_subscription( $account_genius_id )->is_manual(), 'turning it off makes the subscription manual' );
account_genius_check_same( false, $account_genius_response->get_data()['auto_renew']['enabled'] ?? null, 'the response carries the new state' );
account_genius_check_same( 200, account_genius_rest( 'POST', $account_genius_path . '/auto-renew', array( 'enabled' => true ), $account_genius_subscriber )->get_status(), 'and turned back on' );
account_genius_check( ! wcs_get_subscription( $account_genius_id )->is_manual(), 'turning it on makes it renew automatically' );

// Orders.
$account_genius_order = account_genius_rest( 'GET', '/customer/orders/' . $account_genius_parent->get_id(), array(), $account_genius_subscriber )->get_data();

account_genius_check_same( array( $account_genius_id ), array_map( 'intval', array_column( (array) ( $account_genius_order['subscriptions'] ?? array() ), 'id' ) ), 'an order lists the subscriptions it created' );

// Addresses.
update_user_meta( $account_genius_subscriber, 'shipping_country', 'BR' );

$account_genius_form = account_genius_rest( 'GET', '/customer/addresses/shipping', array( 'context' => array( 'subscription' => (string) $account_genius_id ) ), $account_genius_subscriber )->get_data();
$account_genius_vals = array_column( (array) ( $account_genius_form['fields'] ?? array() ), 'value', 'key' );

account_genius_check( '' !== (string) ( $account_genius_form['notice'] ?? '' ), 'opened from a subscription, the form says what saving updates' );
account_genius_check_same( 'Recife', $account_genius_vals['shipping_city'] ?? null, 'opened from a subscription, the form shows its address' );
account_genius_check_same( array( 'endpoint' => 'view-subscription', 'value' => (string) $account_genius_id ), $account_genius_form['return_to'] ?? null, 'the form returns to the subscription' );

$account_genius_plain = account_genius_rest( 'GET', '/customer/addresses/shipping', array(), $account_genius_subscriber )->get_data();

account_genius_check_same( array( 'update_all_subscriptions' ), array_column( (array) ( $account_genius_plain['options'] ?? array() ), 'key' ), 'subscribers are offered to update every subscription' );
account_genius_check( empty( account_genius_rest( 'GET', '/customer/addresses/shipping', array(), $account_genius_stranger )->get_data()['options'] ?? array() ), 'customers without subscriptions are not' );

// Every required field of a Brazilian address (the form may add CPF/number fields).
$account_genius_vals  = array_merge( $account_genius_vals, array(
	'shipping_first_name' => 'Ana',
	'shipping_last_name'  => 'Demo',
	'shipping_country'    => 'BR',
	'shipping_postcode'   => '01310-100',
	'shipping_address_1'  => 'Rua das Flores',
	'shipping_number'     => '42',
	'shipping_state'      => 'SP',
	'shipping_city'       => 'Olinda',
) );
$account_genius_saved = account_genius_rest( 'PUT', '/customer/addresses/shipping', array_merge( $account_genius_vals, array( 'context' => array( 'subscription' => (string) $account_genius_id ) ) ), $account_genius_subscriber );

if ( 200 === $account_genius_saved->get_status() ) {
	account_genius_check_same( 'Olinda', wcs_get_subscription( $account_genius_id )->get_shipping_city(), 'saving from a subscription updates its address' );

	$account_genius_vals['shipping_city'] = 'Caruaru';

	account_genius_rest( 'PUT', '/customer/addresses/shipping', array_merge( $account_genius_vals, array( 'options' => array( 'update_all_subscriptions' => false ) ) ), $account_genius_subscriber );
	account_genius_check_same( 'Olinda', wcs_get_subscription( $account_genius_id )->get_shipping_city(), 'without the option, subscriptions keep their address' );

	account_genius_rest( 'PUT', '/customer/addresses/shipping', array_merge( $account_genius_vals, array( 'options' => array( 'update_all_subscriptions' => true ) ) ), $account_genius_subscriber );
	account_genius_check_same( 'Caruaru', wcs_get_subscription( $account_genius_id )->get_shipping_city(), 'with the option, every active subscription is updated' );
} else {
	account_genius_check( false, 'the shipping address saves', $account_genius_saved->get_data() );
}

// Saved cards.
$account_genius_token = new WC_Payment_Token_CC();
$account_genius_token->set_token( 'ag_test_' . wp_generate_password( 12, false ) );
$account_genius_token->set_gateway_id( 'bacs' );
$account_genius_token->set_card_type( 'visa' );
$account_genius_token->set_last4( '4242' );
$account_genius_token->set_expiry_month( '12' );
$account_genius_token->set_expiry_year( gmdate( 'Y', strtotime( '+2 years' ) ) );
$account_genius_token->set_user_id( $account_genius_subscriber );
$account_genius_token->save();

$account_genius_subscription = wcs_get_subscription( $account_genius_id );
$account_genius_subscription->update_meta_data( '_ag_test_token', $account_genius_token->get_token() );
$account_genius_subscription->save();

/**
 * Subscriptions caches each customer's tokens for the request; a test adds tokens within one.
 *
 * @return void
 */
$account_genius_forget_tokens = function (): void {
	$property = new ReflectionProperty( WCS_Payment_Tokens::class, 'customer_tokens' );
	$property->setAccessible( true );
	$property->setValue( null, array() );
};

$account_genius_forget_tokens();

$account_genius_methods = array_column( (array) ( account_genius_rest( 'GET', '/customer/payment-methods', array(), $account_genius_subscriber )->get_data()['methods'] ?? array() ), null, 'id' );
$account_genius_method  = $account_genius_methods[ $account_genius_token->get_id() ] ?? array();

account_genius_check_same( 1, $account_genius_method['subscriptions'] ?? null, 'a card says how many subscriptions renew with it', $account_genius_method );
account_genius_check_same( false, $account_genius_method['can_delete'] ?? null, 'the only card that renews a subscription can\'t be deleted' );
account_genius_check_same( 409, account_genius_rest( 'DELETE', '/customer/payment-methods/' . $account_genius_token->get_id(), array(), $account_genius_subscriber )->get_status(), 'deleting it is refused' );

$account_genius_other = new WC_Payment_Token_CC();
$account_genius_other->set_token( 'ag_test_' . wp_generate_password( 12, false ) );
$account_genius_other->set_gateway_id( 'bacs' );
$account_genius_other->set_card_type( 'mastercard' );
$account_genius_other->set_last4( '5454' );
$account_genius_other->set_expiry_month( '12' );
$account_genius_other->set_expiry_year( gmdate( 'Y', strtotime( '+2 years' ) ) );
$account_genius_other->set_user_id( $account_genius_subscriber );
$account_genius_other->save();
$account_genius_forget_tokens();

$account_genius_methods = array_column( (array) ( account_genius_rest( 'GET', '/customer/payment-methods', array(), $account_genius_subscriber )->get_data()['methods'] ?? array() ), null, 'id' );

account_genius_check_same( 1, $account_genius_methods[ $account_genius_other->get_id() ]['subscriptions_elsewhere'] ?? null, 'another card of the gateway counts the subscriptions it could take over' );

$account_genius_deleted = account_genius_rest( 'DELETE', '/customer/payment-methods/' . $account_genius_token->get_id(), array(), $account_genius_subscriber );

account_genius_check_same( 200, $account_genius_deleted->get_status(), 'with another card, it can be deleted', $account_genius_deleted->get_data() );
account_genius_check( ! empty( $account_genius_deleted->get_data()['notices'] ?? array() ), 'the response says what happened to the subscriptions', $account_genius_deleted->get_data() );

// Notifications and search.
$account_genius_subscription = wcs_get_subscription( $account_genius_id );
$account_genius_subscription->set_requires_manual_renewal( true );
$account_genius_subscription->save();
$account_genius_subscription->update_status( 'on-hold' );

$account_genius_types = array_column( (array) get_user_meta( $account_genius_subscriber, 'account_genius_notifications', true ), 'type' );

account_genius_check( in_array( 'subscription_status', $account_genius_types, true ), 'a status change of a subscription notifies the customer', $account_genius_types );
account_genius_check( in_array( 'subscription_note', $account_genius_types, true ), 'notes on a subscription are notified as subscription updates', $account_genius_types );

$account_genius_search = account_genius_rest( 'GET', '/customer/search', array( 'q' => 'Sub Coffee' ), $account_genius_subscriber )->get_data();

account_genius_check( in_array( $account_genius_id, array_map( 'intval', array_column( (array) ( $account_genius_search['subscriptions'] ?? array() ), 'id' ) ), true ), 'search finds subscriptions by product' );

// Clean up.
WC_Payment_Tokens::delete( $account_genius_other->get_id() );
$account_genius_renewal->delete( true );
wcs_get_subscription( $account_genius_id )->delete( true );
$account_genius_parent->delete( true );

foreach ( $account_genius_products as $account_genius_product ) {
	$account_genius_product->delete( true );
}

delete_user_meta( $account_genius_subscriber, 'account_genius_notifications' );

foreach ( $account_genius_wcs_backup as $account_genius_option => $account_genius_value ) {
	if ( '__missing__' === $account_genius_value ) {
		delete_option( $account_genius_option );
	} else {
		update_option( $account_genius_option, $account_genius_value );
	}
}
