<?php

namespace MeuMouse\Account_Genius\Customer;

use DateTimeInterface;
use DateTimeZone;
use MeuMouse\Account_Genius\Ui\Ui;
use WC_DateTime;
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
	 * Periods the order list can be filtered by, in days.
	 *
	 * @since 3.0.0
	 * @var array<string, int>
	 */
	public const PERIODS = array(
		'30d' => 30,
		'90d' => 90,
		'1y'  => 365,
	);

	/**
	 * Orders searched in PHP (by number or product name) when the list is filtered by a search term.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const SEARCH_LIMIT = 500;

	/**
	 * A page of the customer's orders.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User id.
	 * @param int    $page Page (1-based).
	 * @param int    $per_page Orders per page.
	 * @param string $status Status filter without "wc-" (comma-separated for several), or '' for every
	 *                       status shown in My Account.
	 * @param array  $filters `search` (order number or product name), `period` (a PERIODS key) and
	 *                        `order` (desc, the default, or asc by date).
	 * @return array{items: array[], total: int, pages: int}
	 */
	public function list( int $user_id, int $page = 1, int $per_page = 10, string $status = '', array $filters = array() ): array {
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

		$statuses = array_values( array_filter( array_map( fn( $key ) => 'wc-' . sanitize_key( $key ), explode( ',', $status ) ), 'wc_is_order_status' ) );

		if ( ! empty( $statuses ) ) {
			$args['status'] = $statuses;
		}

		$period = (string) ( $filters['period'] ?? '' );

		if ( isset( self::PERIODS[ $period ] ) ) {
			$args['date_created'] = '>' . ( time() - self::PERIODS[ $period ] * DAY_IN_SECONDS );
		}

		$args['orderby'] = 'date';
		$args['order']   = 'asc' === ( $filters['order'] ?? '' ) ? 'ASC' : 'DESC';

		$search = trim( (string) ( $filters['search'] ?? '' ) );

		if ( '' !== $search ) {
			return $this->search( $args, $search );
		}

		$result = wc_get_orders( $args );

		return array(
			'items' => array_values( array_map( array( $this, 'summary' ), array_filter( (array) $result->orders, fn( $order ) => $order instanceof WC_Order ) ) ),
			'total' => (int) $result->total,
			'pages' => (int) $result->max_num_pages,
		);
	}

	/**
	 * Orders whose number or product names contain a term, paginated in PHP (WooCommerce has no
	 * product-name search for a customer's orders that works with both order storages).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $args Query arguments of list().
	 * @param string $search Term.
	 * @return array{items: array[], total: int, pages: int}
	 */
	private function search( array $args, string $search ): array {
		$per_page = (int) $args['limit'];
		$page     = (int) $args['page'];
		$needle   = mb_strtolower( ltrim( $search, '#' ) );

		$args['limit']    = self::SEARCH_LIMIT;
		$args['page']     = 1;
		$args['paginate'] = false;

		$matches = array_values( array_filter( (array) wc_get_orders( $args ), function( $order ) use ( $needle ) {
			if ( ! $order instanceof WC_Order ) {
				return false;
			}

			if ( str_contains( mb_strtolower( (string) $order->get_order_number() ), $needle ) ) {
				return true;
			}

			foreach ( $order->get_items() as $item ) {
				if ( str_contains( mb_strtolower( $item->get_name() ), $needle ) ) {
					return true;
				}
			}

			return false;
		} ) );

		return array(
			'items' => array_map( array( $this, 'summary' ), array_slice( $matches, ( $page - 1 ) * $per_page, $per_page ) ),
			'total' => count( $matches ),
			'pages' => (int) ceil( count( $matches ) / max( 1, $per_page ) ),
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

		$detail = array_merge( $this->summary( $order ), array(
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
			'tracker'          => $this->tracker( $order ),
			'tracking'         => $this->tracking( $order ),
			'documents'        => $this->documents( $order ),
			'invoices'         => $this->invoices( $order ),
		) );

		/**
		 * Filter the detail of an order in the panel (GET /customer/orders/{id}). Modules add their
		 * data here: the Subscriptions module adds `subscriptions`, the subscriptions the order created
		 * or renewed.
		 *
		 * @since 3.0.0
		 * @param array    $detail Order detail.
		 * @param WC_Order $order Order.
		 */
		return (array) apply_filters( 'Account_Genius/Orders/Detail', $detail, $order );
	}

	/**
	 * Steps of the order (placed, paid, processing, completed, plus the statuses of plugins that are
	 * steps, such as "Shipped": `Order_Statuses`) with the current one, or the final state of an order
	 * that stopped (cancelled, refunded, failed, or a status set to end the progress).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array{state: string, steps: array[]}
	 */
	public function tracker( WC_Order $order ): array {
		$statuses = account_genius() ? account_genius()->container()->get( 'customer.statuses' ) : null;
		$status   = $order->get_status();
		$info     = $statuses ? $statuses->get( $status ) : null;
		$paid     = null !== $order->get_date_paid() || $order->has_status( (array) wc_get_is_paid_statuses() );
		$stopped  = null !== $info ? (bool) $info['stopped'] : in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true );
		$custom   = $statuses ? $statuses->custom_steps() : array();

		$core = array(
			'placed'     => array( 'label' => __( 'Order placed', 'wc-account-genius' ), 'date' => Formatter::date( $order->get_date_created() ) ),
			'paid'       => array( 'label' => __( 'Payment confirmed', 'wc-account-genius' ), 'date' => Formatter::date( $order->get_date_paid() ) ),
			'processing' => array( 'label' => __( 'Being prepared', 'wc-account-genius' ), 'date' => null ),
			'completed'  => array( 'label' => __( 'Completed', 'wc-account-genius' ), 'date' => Formatter::date( $order->get_date_completed() ) ),
		);

		// The core steps in order, each followed by the statuses of plugins placed after it.
		$steps = array();

		foreach ( $core as $key => $step ) {
			$steps[] = array( 'key' => $key, 'label' => $step['label'], 'date' => $step['date'], 'custom' => false );

			if ( 'completed' === $key ) {
				break;
			}

			foreach ( (array) ( $custom[ $key ] ?? array() ) as $extra ) {
				$time    = $statuses->date( $order, $extra['key'] );
				$steps[] = array(
					'key'    => $extra['key'],
					'label'  => $extra['label'],
					'date'   => null === $time ? null : Formatter::date( ( new WC_DateTime() )->setTimestamp( $time ) ),
					'custom' => true,
				);
			}
		}

		$keys      = array_column( $steps, 'key' );
		$current   = array_search( $status, $keys, true );
		$completed = $order->has_status( 'completed' );
		$reached   = array(
			'placed'     => true,
			'paid'       => $paid,
			'processing' => $order->has_status( array( 'processing', 'completed' ) ),
			'completed'  => $completed,
		);

		foreach ( $steps as $index => $step ) {
			// A step is done when the order reached it, or reached a later one.
			$done = $step['custom'] ? $completed : (bool) ( $reached[ $step['key'] ] ?? false );

			if ( false !== $current && $index <= $current ) {
				$done = true;
			}

			unset( $steps[ $index ]['custom'] );
			$steps[ $index ]['done'] = $done;
		}

		$tracker = array(
			'state' => $stopped ? $status : ( $completed ? 'completed' : 'active' ),
			'steps' => array_values( $steps ),
		);

		/**
		 * Filter the steps shown at the top of an order (add "Shipped", "Delivered"… from a shipping
		 * plugin). Each step: key, label, date (Formatter::date() or null) and done.
		 *
		 * @since 3.0.0
		 * @param array    $tracker State (active, completed, cancelled, refunded, failed) and steps.
		 * @param WC_Order $order Order.
		 */
		return (array) apply_filters( 'Account_Genius/Orders/Tracker', $tracker, $order );
	}

	/**
	 * Shipment tracking numbers: WooCommerce Shipment Tracking items when present, and whatever
	 * other plugins add through the filter.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array<int, array{carrier: string, number: string, url: string, date: array|null}>
	 */
	public function tracking( WC_Order $order ): array {
		$tracking = array();

		foreach ( (array) $order->get_meta( '_wc_shipment_tracking_items' ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['tracking_number'] ) ) {
				continue;
			}

			$date    = ! empty( $item['date_shipped'] ) ? (int) $item['date_shipped'] : 0;
			$carrier = (string) ( $item['custom_tracking_provider'] ?? '' );

			if ( '' === $carrier ) {
				$carrier = (string) ( $item['tracking_provider'] ?? '' );
			}

			$tracking[] = array(
				'carrier' => sanitize_text_field( $carrier ),
				'number'  => sanitize_text_field( (string) $item['tracking_number'] ),
				'url'     => esc_url_raw( (string) ( $item['custom_tracking_link'] ?? '' ) ),
				'date'    => $date > 0 ? array( 'iso' => gmdate( DATE_ATOM, $date ), 'formatted' => date_i18n( (string) get_option( 'date_format' ), $date ) ) : null,
			);
		}

		/**
		 * Filter the tracking numbers of an order (shipping and tracking plugins).
		 *
		 * @since 3.0.0
		 * @param array[]  $tracking Items: carrier, number, url, date.
		 * @param WC_Order $order Order.
		 */
		return array_values( (array) apply_filters( 'Account_Genius/Orders/Tracking', $tracking, $order ) );
	}

	/**
	 * Documents of an order (invoices, receipts) that plugins offer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array<int, array{label: string, url: string}>
	 */
	public function documents( WC_Order $order ): array {
		/**
		 * Filter the documents of an order: `array( 'label' => 'Invoice', 'url' => … )`.
		 *
		 * @since 3.0.0
		 * @param array[]  $documents Documents.
		 * @param WC_Order $order Order.
		 */
		return array_values( (array) apply_filters( 'Account_Genius/Orders/Documents', array(), $order ) );
	}

	/**
	 * Invoices of an order that plugins offer (fiscal notes from an ERP, PDF invoices), each shown
	 * as a card with its number, date, reference to copy (an access key) and files.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array<int, array{id: string, title: string, description: string, date: array|null, reference: array|null, documents: array[]}>
	 */
	public function invoices( WC_Order $order ): array {
		/**
		 * Filter the invoices of an order. Each invoice:
		 *
		 * - `id` (string, unique in the order) and `title` ("NF-e 1234"), required;
		 * - `description` (one line, e.g. "Series 1"), optional;
		 * - `date` (WC_DateTime, DateTimeInterface, Unix timestamp or a UTC date string), optional;
		 * - `reference` (`array( 'label' => 'Access key', 'value' => … )`, shown with a copy button), optional;
		 * - `documents` (`array( array( 'label' => 'PDF', 'url' => … ) )`), the files to open.
		 *
		 * Invoices without an id or a title are dropped.
		 *
		 * @since 3.0.0
		 * @param array[]  $invoices Invoices.
		 * @param WC_Order $order Order.
		 */
		$invoices = (array) apply_filters( 'Account_Genius/Orders/Invoices', array(), $order );

		return array_values( array_filter( array_map( array( $this, 'invoice_shape' ), $invoices ) ) );
	}

	/**
	 * One invoice from the filter, sanitized, or null when it lacks an id or a title.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $invoice Invoice from Account_Genius/Orders/Invoices.
	 * @return array|null
	 */
	private function invoice_shape( $invoice ): ?array {
		if ( ! is_array( $invoice ) ) {
			return null;
		}

		$id    = sanitize_text_field( (string) ( $invoice['id'] ?? '' ) );
		$title = sanitize_text_field( (string) ( $invoice['title'] ?? '' ) );

		if ( '' === $id || '' === $title ) {
			return null;
		}

		$reference = null;

		if ( is_array( $invoice['reference'] ?? null ) && '' !== (string) ( $invoice['reference']['value'] ?? '' ) ) {
			$reference = array(
				'label' => sanitize_text_field( (string) ( $invoice['reference']['label'] ?? '' ) ),
				'value' => sanitize_text_field( (string) $invoice['reference']['value'] ),
			);
		}

		$documents = array();

		foreach ( (array) ( $invoice['documents'] ?? array() ) as $document ) {
			$url = is_array( $document ) ? esc_url_raw( (string) ( $document['url'] ?? '' ) ) : '';

			if ( '' !== $url ) {
				$documents[] = array(
					'label' => sanitize_text_field( (string) ( $document['label'] ?? '' ) ),
					'url'   => $url,
				);
			}
		}

		return array(
			'id'          => $id,
			'title'       => $title,
			'description' => sanitize_text_field( (string) ( $invoice['description'] ?? '' ) ),
			'date'        => Formatter::date( $this->invoice_date( $invoice['date'] ?? null ) ),
			'reference'   => $reference,
			'documents'   => $documents,
		);
	}

	/**
	 * An invoice date as a WooCommerce date, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $date WC_DateTime, DateTimeInterface, Unix timestamp or UTC date string.
	 * @return WC_DateTime|null
	 */
	private function invoice_date( $date ): ?WC_DateTime {
		if ( $date instanceof WC_DateTime ) {
			return $date;
		}

		if ( $date instanceof DateTimeInterface ) {
			$date = $date->getTimestamp();
		} elseif ( is_string( $date ) && '' !== $date && ! is_numeric( $date ) ) {
			$date = strtotime( $date . ( preg_match( '/(Z|[+-]\d{2}:?\d{2}|UTC)$/i', $date ) ? '' : ' UTC' ) );
		}

		if ( ! is_numeric( $date ) || (int) $date <= 0 ) {
			return null;
		}

		$value = new WC_DateTime( '@' . (int) $date, new DateTimeZone( 'UTC' ) );
		$value->setTimezone( new DateTimeZone( wc_timezone_string() ) );

		return $value;
	}

	/**
	 * Number of orders per status (every status the customer has), from the dashboard aggregates.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $breakdown Dashboard status breakdown.
	 * @return array{statuses: array[], total: int}
	 */
	public static function status_counts( array $breakdown ): array {
		return array(
			'statuses' => array_values( $breakdown ),
			'total'    => array_sum( array_column( $breakdown, 'count' ) ),
		);
	}

	/**
	 * Actions WooCommerce offers for the order in My Account (filterable by plugins), plus "order
	 * again" for completed orders, with what plugins add (icon, variant, actions through the API).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array<int, array{id: string, label: string, url: string, icon?: string, variant?: string, node?: array}>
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
				'url'   => $this->action_url( (string) $action['url'] ),
			);
		}

		if ( $order->has_status( (array) apply_filters( 'woocommerce_valid_order_statuses_for_order_again', array( 'completed' ) ) ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			$actions[] = array(
				'id'    => 'order-again',
				'label' => __( 'Order again', 'wc-account-genius' ),
				'url'   => $this->action_url( wp_nonce_url( add_query_arg( 'order_again', $order->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ) ),
			);
		}

		/**
		 * Filter the actions of an order in the panel (after WooCommerce's, which plugins extend
		 * through `woocommerce_my_account_my_orders_actions`). An action here may call a REST route
		 * instead of opening a URL: `id`, `label` and `request` (`method`, `path`, `body`, `confirm`).
		 *
		 * @since 3.0.0
		 * @param array    $actions Actions: `id`, `label`, `url` or `request`.
		 * @param WC_Order $order Order.
		 */
		$actions = (array) apply_filters( 'Account_Genius/Orders/Actions', $actions, $order );
		$clean   = array();

		foreach ( $actions as $action ) {
			$action = (array) $action;
			$id     = sanitize_key( (string) ( $action['id'] ?? '' ) );

			if ( '' === $id ) {
				continue;
			}

			/**
			 * Filter how an order action looks and works in the panel: `icon` (Boxicons name),
			 * `variant` (primary, secondary, outline, ghost, danger), `confirm` (question asked
			 * first) and `request` (`method`, `path` under the REST root, `body`): the button then
			 * calls that route without leaving the page and reloads the order.
			 *
			 * @since 3.0.0
			 * @param array    $meta Meta.
			 * @param string   $id Action id (pay, cancel, order-again, or a plugin's).
			 * @param WC_Order $order Order.
			 */
			$meta  = array_merge( array_intersect_key( $action, array_flip( array( 'icon', 'variant', 'confirm', 'request' ) ) ), (array) apply_filters( 'Account_Genius/Orders/Action_Meta', array(), $id, $order ) );
			$entry = array(
				'id'    => $id,
				'label' => (string) ( $action['label'] ?? $id ),
				'url'   => (string) ( $action['url'] ?? '' ),
			);

			if ( is_string( $meta['icon'] ?? null ) && '' !== $meta['icon'] ) {
				$entry['icon'] = $meta['icon'];
			}

			if ( in_array( $meta['variant'] ?? '', array( 'primary', 'secondary', 'outline', 'ghost', 'danger' ), true ) ) {
				$entry['variant'] = $meta['variant'];
			}

			// Actions through the API become a node, validated like any other (same-site routes only).
			if ( is_array( $meta['request'] ?? null ) && ! empty( $meta['request']['path'] ) ) {
				$button        = Ui::button( $entry['label'], array_filter( array( 'size' => 'sm', 'variant' => $entry['variant'] ?? 'outline', 'icon' => $entry['icon'] ?? null ) ) );
				$entry['node'] = Ui::payload( array(
					$button->action( Ui::request( (string) ( $meta['request']['method'] ?? 'POST' ), (string) $meta['request']['path'], array_filter( array(
						'body'    => is_array( $meta['request']['body'] ?? null ) ? $meta['request']['body'] : null,
						'confirm' => $meta['confirm'] ?? null,
						'then'    => 'reload',
					) ) ) ),
				) );
			} elseif ( '' === $entry['url'] ) {
				continue;
			}

			$clean[] = $entry;
		}

		return $clean;
	}

	/**
	 * An action link as the panel follows it: WooCommerce builds them for HTML (`wp_nonce_url()`
	 * escapes `&` as `&amp;`), which breaks the query when the link is used as a URL.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $url Link from WooCommerce or a plugin.
	 * @return string
	 */
	private function action_url( string $url ): string {
		return html_entity_decode( $url, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Visible item meta (variation attributes, add-on options) as label/value pairs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order_Item_Product $item Item.
	 * @return array<int, array{label: string, value: string}>
	 */
	public function item_meta( WC_Order_Item_Product $item ): array {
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
	public function downloads( WC_Order $order ): array {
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
