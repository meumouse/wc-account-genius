<?php
/**
 * Plugin Name:       Account Genius — Shipping statuses (example)
 * Description:       Example add-on: "Shipped" and "Delivered" order statuses that become steps of the order progress in the Account Genius panel, an "On the way" tab in the order list and a "Confirm delivery" button that works without leaving the page.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce, wc-account-genius
 * Author:            MeuMouse.com
 * License:           GPL-2.0-or-later
 * Text Domain:       account-genius-shipping-status
 *
 * @package Account_Genius_Shipping_Status
 */

defined( 'ABSPATH' ) || exit;

/**
 * 1. The statuses, as WooCommerce knows them (any plugin that adds order statuses does this part).
 */
add_action( 'init', function () {
	register_post_status( 'wc-shipped', array(
		'label'                     => _x( 'Shipped', 'Order status', 'account-genius-shipping-status' ),
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: number of orders */
		'label_count'               => _n_noop( 'Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>', 'account-genius-shipping-status' ),
	) );
	register_post_status( 'wc-delivered', array(
		'label'                     => _x( 'Delivered', 'Order status', 'account-genius-shipping-status' ),
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: number of orders */
		'label_count'               => _n_noop( 'Delivered <span class="count">(%s)</span>', 'Delivered <span class="count">(%s)</span>', 'account-genius-shipping-status' ),
	) );
} );

add_filter( 'wc_order_statuses', function ( array $statuses ): array {
	$statuses['wc-shipped']   = _x( 'Shipped', 'Order status', 'account-genius-shipping-status' );
	$statuses['wc-delivered'] = _x( 'Delivered', 'Order status', 'account-genius-shipping-status' );

	return $statuses;
} );

/**
 * 2. How the panel presents them: steps after "Being prepared", in an "On the way" tab. The merchant
 *    can still change tab, color and icon in Account Genius → Features → Order statuses: this filter
 *    runs after those choices, so set only what the add-on must decide.
 */
add_filter( 'Account_Genius/Orders/Statuses', function ( array $statuses ): array {
	if ( isset( $statuses['shipped'] ) ) {
		$statuses['shipped']['group'] = 'on_the_way';
		$statuses['shipped']['step']  = array( 'after' => 'processing', 'label' => __( 'Shipped', 'account-genius-shipping-status' ) );
		$statuses['shipped']['icon']  = array( 'source' => 'boxicons', 'name' => 'truck', 'pack' => 'basic' );
	}

	if ( isset( $statuses['delivered'] ) ) {
		$statuses['delivered']['group'] = 'completed';
		$statuses['delivered']['tone']  = 'success';
		$statuses['delivered']['step']  = array( 'after' => 'processing', 'label' => __( 'Delivered', 'account-genius-shipping-status' ) );
	}

	return $statuses;
} );

add_filter( 'Account_Genius/Orders/Status_Groups', function ( array $groups ): array {
	// After "In progress": tabs keep the order of this list.
	return array_slice( $groups, 0, 1, true ) + array( 'on_the_way' => __( 'On the way', 'account-genius-shipping-status' ) ) + array_slice( $groups, 1, null, true );
} );

/**
 * 3. "Confirm delivery" on shipped orders: a button that calls the route below and reloads the order.
 */
add_filter( 'Account_Genius/Orders/Actions', function ( array $actions, WC_Order $order ): array {
	if ( $order->has_status( 'shipped' ) ) {
		$actions[] = array(
			'id'      => 'confirm-delivery',
			'label'   => __( 'Confirm delivery', 'account-genius-shipping-status' ),
			'request' => array( 'path' => 'account-genius-shipping-status/v1/delivered', 'body' => array( 'order' => $order->get_id() ) ),
		);
	}

	return $actions;
}, 10, 2 );

add_filter( 'Account_Genius/Orders/Action_Meta', function ( array $meta, string $id ): array {
	if ( 'confirm-delivery' === $id ) {
		$meta['icon']    = 'check-circle';
		$meta['variant'] = 'primary';
		$meta['confirm'] = __( 'Did your order arrive?', 'account-genius-shipping-status' );
	}

	return $meta;
}, 10, 2 );

add_action( 'rest_api_init', function () {
	register_rest_route( 'account-genius-shipping-status/v1', '/delivered', array(
		'methods'             => 'POST',
		'permission_callback' => fn() => is_user_logged_in(),
		'args'                => array( 'order' => array( 'type' => 'integer', 'required' => true ) ),
		'callback'            => function ( WP_REST_Request $request ) {
			$order = wc_get_order( (int) $request['order'] );

			// Only the customer's own shipped orders (404 for anything else, like the panel does).
			if ( ! $order || $order->get_customer_id() !== get_current_user_id() || ! $order->has_status( 'shipped' ) ) {
				return new WP_Error( 'account_genius_shipping_not_found', __( 'Order not found.', 'account-genius-shipping-status' ), array( 'status' => 404 ) );
			}

			$order->update_status( 'delivered', __( 'Delivery confirmed by the customer.', 'account-genius-shipping-status' ) );

			return array( 'message' => __( 'Thanks for confirming the delivery.', 'account-genius-shipping-status' ) );
		},
	) );
} );
