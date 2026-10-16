<?php

namespace MeuMouse\Account_Genius\Customer;

use WC_Order;
use WC_Order_Item_Product;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Orders of the current customer, shaped for the panel. Every order is checked to belong to the
 * user before anything is returned; actions (pay, cancel, order again…) are the URLs WooCommerce
 * builds, nonces included, so plugins that add actions keep working.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Orders_Service {

	/**
	 * A page of the customer's orders.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User id.
	 * @param int    $page Page (1-based).
	 * @param int    $per_page Orders per page.
	 * @param string $status Status filter without "wc-", or '' for every status shown in My Account.
	 * @return array{items: array[], total: int, pages: int}
	 */
	public function list( int $user_id, int $page = 1, int $per_page = 10, string $status = '' ): array {
		/** This filter is documented in woocommerce/includes/wc-template-functions.php. */
		$args = (array) apply_filters( 'woocommerce_my_account_my_orders_query', array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook, so My Account customizations apply to the panel too.
			'customer' => $user_id,
			'page'     => max( 1, $page ),
			'paginate' => true,
		) );

		$args['customer'] = $user_id;
		$args['limit']    = max( 1, min( 50, $per_page ) );
		$args['page']     = max( 1, $page );
		$args['paginate'] = true;

		if ( '' !== $status && wc_is_order_status( 'wc-' . $status ) ) {
			$args['status'] = array( 'wc-' . $status );
		}

		$result = wc_get_orders( $args );

		return array(
			'items' => array_values( array_map( array( $this, 'summary' ), array_filter( (array) $result->orders, fn( $order ) => $order instanceof WC_Order ) ) ),
			'total' => (int) $result->total,
			'pages' => (int) $result->max_num_pages,
		);
	}

	/**
	 * One order of the customer, or a 404 error when it does not exist or belongs to someone else.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $order_id Order id.
	 * @return array|WP_Error
	 */
	public function get( int $user_id, int $order_id ): array|WP_Error {
		$order = $this->owned( $user_id, $order_id );

		return $order instanceof WC_Order ? $this->detail( $order ) : $order;
	}

	/**
	 * The order when it belongs to the user (404 otherwise, never 403: no hint that it exists).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $order_id Order id.
	 * @return WC_Order|WP_Error
	 */
	public function owned( int $user_id, int $order_id ): WC_Order|WP_Error {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order || $user_id <= 0 || $order->get_customer_id() !== $user_id || ! current_user_can( 'view_order', $order_id ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Order not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $order;
	}

	/**
	 * List shape of an order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public function summary( WC_Order $order ): array {
		return array(
			'id'         => $order->get_id(),
			'number'     => (string) $order->get_order_number(),
			'date'       => Formatter::date( $order->get_date_created() ),
			'status'     => Formatter::status( $order ),
			'total'      => Formatter::money( $order->get_total(), $order->get_currency() ),
			'item_count' => (int) $order->get_item_count(),
			'actions'    => $this->actions( $order ),
		);
	}

	/**
	 * Full shape of an order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public function detail( WC_Order $order ): array {
		$currency = $order->get_currency();
		$items    = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product = $item->get_product();
			$image   = $product ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ) : false;

			$items[] = array(
				'id'        => $item->get_id(),
				'name'      => $item->get_name(),
				'quantity'  => (int) $item->get_quantity(),
				'total'     => Formatter::money( (float) $order->get_line_subtotal( $item, $order->get_prices_include_tax() ), $currency ),
				'image'     => $image ? (string) $image : '',
				'permalink' => $product && $product->is_visible() ? (string) $product->get_permalink() : '',
				'meta'      => $this->item_meta( $item ),
			);
		}

		$totals = array();

		foreach ( $order->get_order_item_totals() as $key => $total ) {
			$totals[] = array(
				'key'   => (string) $key,
				'label' => Formatter::text( (string) $total['label'] ),
				'value' => Formatter::text( (string) $total['value'] ),
			);
		}

		$notes = array();

		foreach ( $order->get_customer_order_notes() as $note ) {
			$notes[] = array(
				'id'      => (int) $note->comment_ID,
				'date'    => array(
					'iso'       => mysql2date( DATE_ATOM, $note->comment_date_gmt . ' +0000' ),
					'formatted' => date_i18n( (string) get_option( 'date_format' ), strtotime( $note->comment_date ) ),
				),
				'content' => wp_strip_all_tags( wptexturize( $note->comment_content ) ),
			);
		}

		return array_merge( $this->summary( $order ), array(
			'items'            => $items,
			'totals'           => $totals,
			'payment_method'   => $order->get_payment_method_title(),
			'customer_note'    => (string) $order->get_customer_note(),
			'billing_address'  => $this->address_lines( (string) $order->get_formatted_billing_address() ),
			'shipping_address' => $order->needs_shipping_address() ? $this->address_lines( (string) $order->get_formatted_shipping_address() ) : array(),
			'billing_email'    => (string) $order->get_billing_email(),
			'billing_phone'    => (string) $order->get_billing_phone(),
			'notes'            => $notes,
			'downloads'        => $order->is_download_permitted() ? $this->downloads( $order ) : array(),
		) );
	}

	/**
	 * Actions WooCommerce offers for the order in My Account (filterable by plugins), plus "order
	 * again" for completed orders.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array<int, array{id: string, label: string, url: string}>
	 */
	private function actions( WC_Order $order ): array {
		$actions = array();

		foreach ( (array) wc_get_account_orders_actions( $order ) as $id => $action ) {
			if ( 'view' === $id || empty( $action['url'] ) ) {
				continue;
			}

			$actions[] = array(
				'id'    => (string) $id,
				'label' => (string) ( $action['name'] ?? $id ),
				'url'   => (string) $action['url'],
			);
		}

		if ( $order->has_status( (array) apply_filters( 'woocommerce_valid_order_statuses_for_order_again', array( 'completed' ) ) ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			$actions[] = array(
				'id'    => 'order-again',
				'label' => __( 'Order again', 'wc-account-genius' ),
				'url'   => wp_nonce_url( add_query_arg( 'order_again', $order->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ),
			);
		}

		return $actions;
	}

	/**
	 * Visible item meta (variation attributes, add-on options) as label/value pairs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order_Item_Product $item Item.
	 * @return array<int, array{label: string, value: string}>
	 */
	private function item_meta( WC_Order_Item_Product $item ): array {
		$meta = array();

		foreach ( $item->get_all_formatted_meta_data() as $entry ) {
			$meta[] = array(
				'label' => Formatter::text( (string) $entry->display_key ),
				'value' => Formatter::text( (string) $entry->display_value ),
			);
		}

		return $meta;
	}

	/**
	 * Downloadable files of the order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array[]
	 */
	private function downloads( WC_Order $order ): array {
		return array_map( fn( $download ) => Downloads_Service::shape( $download ), array_values( $order->get_downloadable_items() ) );
	}

	/**
	 * Lines of a formatted address.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $formatted Formatted address (with <br/>).
	 * @return string[]
	 */
	private function address_lines( string $formatted ): array {
		return array_values( array_filter( array_map( fn( $line ) => Formatter::text( $line ), preg_split( '/<br\s*\/?>/i', $formatted ) ) ) );
	}
}
