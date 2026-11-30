<?php

namespace MeuMouse\Account_Genius\Frontend;

use DateTimeZone;
use MeuMouse\Account_Genius\Customer\Address_Service;
use MeuMouse\Account_Genius\Customer\Downloads_Service;
use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Orders_Service;
use MeuMouse\Account_Genius\Modules\Dashboard\Dashboard_Module;
use MeuMouse\Account_Genius\Settings\Repository;
use WC_DateTime;

defined( 'ABSPATH' ) || exit;

/**
 * Sample customer data for the appearance preview: a customer with orders in every status tone,
 * downloads, addresses and saved cards, in the exact shapes of the customer routes (prices in the
 * store currency, statuses and address formats of the store), so every view and component can be
 * styled without real orders.
 *
 * The data is keyed by customer route path; the preview client answers those requests from it.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Preview_Data {

	/**
	 * Keys of the order list shape (Orders_Service::summary()).
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const SUMMARY_KEYS = array( 'id', 'number', 'date', 'status', 'total', 'item_count', 'actions' );

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Address_Service $addresses Address fields.
	 * @param Repository      $settings Settings.
	 */
	public function __construct( private Address_Service $addresses, private Repository $settings ) {}

	/**
	 * The sample customer and the answer of each customer route.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{user: array, routes: array<string, mixed>}
	 */
	public function get(): array {
		$orders    = $this->orders();
		$summaries = array_map( fn( $order ) => array_intersect_key( $order, array_flip( self::SUMMARY_KEYS ) ), $orders );
		$downloads = array_merge( ...array_column( $orders, 'downloads' ) );
		$spent     = array_sum( array_map( fn( $order ) => 'danger' === $order['status']['tone'] ? 0 : $order['total']['amount'], $orders ) );
		$recent    = max( 1, (int) $this->settings->get( Dashboard_Module::ID, 'recent_orders', 3 ) );

		$routes = array(
			'customer/dashboard'         => $this->dashboard( $orders, $summaries, $downloads, $spent, $recent ),
			'customer/navigation/counts' => array(
				'counts' => array(
					'orders'         => count( $orders ),
					'pending_orders' => count( array_filter( $orders, fn( $order ) => in_array( $order['status']['key'], array( 'pending', 'failed' ), true ) ) ),
					'downloads'      => count( $downloads ),
					'subscriptions'  => 1,
				),
			),
			'customer/orders'            => $summaries,
			'customer/orders/statuses'   => Orders_Service::status_counts( array_values( array_reduce( $orders, function( $carry, $order ) {
				$key = $order['status']['key'];

				$carry[ $key ]           = $carry[ $key ] ?? array_merge( $order['status'], array( 'count' => 0 ) );
				$carry[ $key ]['count'] += 1;

				return $carry;
			}, array() ) ) ),
			'customer/downloads'         => $downloads,
			'customer/addresses'         => $this->address_overview(),
			'customer/account'           => array(
				'first_name'   => 'Alex',
				'last_name'    => 'Morgan',
				'display_name' => 'Alex Morgan',
				'email'        => 'alex.morgan@example.com',
				'phone'        => '+12025550123',
				'registered'   => Formatter::date( $this->date( 420 ) ),
			),
			'customer/notifications'     => array(
				'items'  => array(
					$this->notification( 'n1', __( 'Order #1038 is now processing', 'wc-account-genius' ), '', 'package', 'info', 1, false ),
					$this->notification( 'n2', __( 'New update on order #1042', 'wc-account-genius' ), __( 'Your order is on its way.', 'wc-account-genius' ), 'message', 'info', 26, false ),
					$this->notification( 'n3', __( 'Order #1042 is now completed', 'wc-account-genius' ), '', 'package', 'success', 72, true ),
				),
				'unread' => 2,
			),
			'customer/search'            => array(
				'orders'    => array_slice( $summaries, 0, 2 ),
				'downloads' => array_slice( $downloads, 0, 1 ),
			),
			'customer/sessions'          => array(
				'sessions' => array(
					array( 'id' => 'preview-1', 'current' => true, 'login' => Formatter::date( $this->date( 0 ) ), 'expires' => Formatter::date( $this->date( -14 ) ), 'ip' => '203.0.113.***', 'browser' => 'Chrome', 'os' => 'Windows', 'device' => 'desktop' ),
					array( 'id' => 'preview-2', 'current' => false, 'login' => Formatter::date( $this->date( 3 ) ), 'expires' => Formatter::date( $this->date( -11 ) ), 'ip' => '198.51.100.***', 'browser' => 'Safari', 'os' => 'iOS', 'device' => 'mobile' ),
				),
			),
			'customer/payment-methods'   => array(
				'methods' => array(
					$this->card( 1, 'visa', '4242', '12/28', true ),
					$this->card( 2, 'mastercard', '4444', '08/27', false ),
				),
				'can_add' => true,
				'add_url' => '#',
			),
		);

		foreach ( $orders as $order ) {
			$routes[ 'customer/orders/' . $order['id'] ] = $order;
		}

		foreach ( $this->addresses->enabled_types() as $type ) {
			$routes[ 'customer/addresses/' . $type ] = $this->address_form( $type );
		}

		// What plugins change in the views (Ui\Views), built without real objects: `preview` is true.
		$views   = account_genius()->container()->get( 'ui.views' );
		$context = array( 'user_id' => get_current_user_id(), 'preview' => true );

		foreach ( $orders as $order ) {
			$routes[ 'customer/orders/' . $order['id'] ]['ui'] = $views->payload( 'order', $context );
		}

		$routes['customer/account']['ui']         = $views->payload( 'account', $context );
		$routes['customer/payment-methods']['ui'] = $views->payload( 'payment_methods', $context );

		// Linkable sign-in providers (Auth\Providers) and the ways to add a method (Payments\Method_Types).
		$routes['customer/account']['connections']         = account_genius()->container()->get( 'auth.providers' )->for_account( 0 );
		$routes['customer/payment-methods']['add_options'] = account_genius()->container()->get( 'payments.types' )->add_options( '#' );

		// Dashboard widgets described in PHP: every registered one, so the editor shows them once enabled.
		$widgets                                 = account_genius()->container()->get( 'ui.widgets' );
		$routes['customer/dashboard']['widgets'] = (object) $widgets->payloads( get_current_user_id(), array_keys( $widgets->all() ), true );

		// Screens described in PHP, with their sample nodes.
		foreach ( account_genius()->container()->get( 'ui.screens' )->all() as $id => $screen ) {
			$routes[ 'customer/screens/' . $id ] = account_genius()->container()->get( 'ui.screens' )->payload( $screen, wp_get_current_user(), array( 'preview' => true ) );
		}

		$data = array(
			'user'   => array(
				'id'           => 0,
				'display_name' => 'Alex Morgan',
				'first_name'   => 'Alex',
				'last_name'    => 'Morgan',
				'email'        => 'alex.morgan@example.com',
				'avatar'       => (string) get_avatar_url( 'alex.morgan@example.com', array( 'size' => 192, 'default' => 'mystery' ) ),
				'has_avatar'   => false,
			),
			'routes' => $routes,
		);

		/**
		 * Filter the sample data of the appearance preview. Add-ons add the answers of their routes
		 * (keyed by path relative to the REST namespace, e.g. "customer/subscriptions").
		 *
		 * @since 3.0.0
		 * @param array $data Sample user and route answers.
		 */
		return (array) apply_filters( 'Account_Genius/Preview/Data', $data );
	}

	/**
	 * Sample orders in the detail shape (Orders_Service::detail()), newest first.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	/**
	 * Sample answer of GET /customer/dashboard.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[] $orders Sample orders.
	 * @param array[] $summaries Their summaries.
	 * @param array[] $downloads Sample downloads.
	 * @param float   $spent Total spent.
	 * @param int     $recent Recent orders to show.
	 * @return array
	 */
	private function dashboard( array $orders, array $summaries, array $downloads, float $spent, int $recent ): array {
		$amounts  = array( 89.9, 0, 149.9, 59.8, 0, 210.5, 129.9, 39.9, 0, 179.7, 99.9, 249.8 );
		$spending = array();
		$first    = strtotime( gmdate( 'Y-m-01' ) );

		foreach ( $amounts as $index => $amount ) {
			$time       = strtotime( '-' . ( count( $amounts ) - 1 - $index ) . ' months', $first );
			$spending[] = array(
				'month'     => gmdate( 'Y-m', $time ),
				'label'     => date_i18n( 'M', $time ),
				'total'     => $amount,
				'formatted' => Formatter::money( $amount )['formatted'],
				'orders'    => $amount > 0 ? 1 + $index % 2 : 0,
			);
		}

		$statuses = array();

		foreach ( $orders as $order ) {
			$key = $order['status']['key'];

			$statuses[ $key ]           = $statuses[ $key ] ?? array_merge( $order['status'], array( 'count' => 0 ) );
			$statuses[ $key ]['count'] += 1;
		}

		$pending = array_values( array_filter( $orders, fn( $order ) => in_array( $order['status']['key'], array( 'pending', 'failed' ), true ) ) );
		$renewal = strtotime( '+9 days' );

		$subscriptions = function_exists( 'wcs_get_users_subscriptions' );
		$stats         = array(
			'orders'          => count( $orders ),
			'total_spent'     => Formatter::money( $spent ),
			'downloads'       => count( $downloads ),
			'pending_payment' => count( $pending ),
			'trends'          => array(
				'orders' => array( 'current' => 3, 'previous' => 2, 'change' => 50.0 ),
				'spent'  => array( 'current' => 349.7, 'previous' => 389.6, 'change' => -10.2 ),
			),
		);

		// Same shape as the real answer: subscriptions only with WooCommerce Subscriptions.
		if ( $subscriptions ) {
			$stats['subscriptions'] = 1;
		}

		return array(
			'stats'            => $stats,
			'spending'         => $spending,
			'spending_total'   => Formatter::money( array_sum( $amounts ) ),
			'status_breakdown' => array_values( $statuses ),
			'attention'        => array_map( fn( $order ) => array(
				'id'     => 'pay-order-' . $order['id'],
				'type'   => 'pay_order',
				'tone'   => 'failed' === $order['status']['key'] ? 'danger' : 'warning',
				/* translators: %s: order number */
				'title'  => sprintf( __( 'Order #%s is waiting for payment', 'wc-account-genius' ), $order['number'] ),
				'text'   => $order['total']['formatted'],
				'action' => array( 'label' => __( 'Pay now', 'wc-account-genius' ), 'url' => '#' ),
			), array_slice( $pending, 0, 2 ) ),
			'next_renewal'     => ! $subscriptions ? null : array(
				'id'     => 4120,
				'number' => '4120',
				'name'   => __( 'Monthly coffee box', 'wc-account-genius' ),
				'date'   => array(
					'iso'       => gmdate( DATE_ATOM, $renewal ),
					'formatted' => date_i18n( (string) get_option( 'date_format' ), $renewal ),
				),
				'days'   => 9,
				'total'  => Formatter::money( 59.9 ),
				'url'    => '#',
			),
			'recent_orders'    => array_slice( $summaries, 0, $recent ),
			'buy_again'        => array_map( fn( $name, $index ) => array(
				'id'              => 9000 + $index,
				'name'            => $name,
				'url'             => '#',
				'image'           => function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'woocommerce_thumbnail' ) : '',
				'price'           => Formatter::money( 39.9 + $index * 20 )['formatted'],
				'add_to_cart_url' => '#',
			), array( __( 'Leather wallet', 'wc-account-genius' ), __( 'Ceramic mug', 'wc-account-genius' ), __( 'Linen tote bag', 'wc-account-genius' ), __( 'Desk lamp', 'wc-account-genius' ), __( 'Notebook set', 'wc-account-genius' ) ), array_keys( array_fill( 0, 5, 0 ) ) ),
		);
	}

	private function orders(): array {
		$billing  = $this->address_lines( 'billing' );
		$shipping = $this->address_lines( 'shipping' );

		$card     = __( 'Credit card', 'wc-account-genius' );
		$transfer = __( 'Bank transfer', 'wc-account-genius' );
		$color    = __( 'Color', 'wc-account-genius' );

		$items = array(
			1042 => array(
				array( __( 'Linen shirt', 'wc-account-genius' ), 1, 129.9, array( __( 'Size', 'wc-account-genius' ) => 'M', $color => __( 'Sand', 'wc-account-genius' ) ) ),
				array( __( 'Canvas tote bag', 'wc-account-genius' ), 2, 79.8, array() ),
			),
			1038 => array(
				array( __( 'Leather wallet', 'wc-account-genius' ), 1, 89.0, array() ),
			),
			1021 => array(
				array( __( 'Wool scarf', 'wc-account-genius' ), 1, 59.0, array( $color => __( 'Gray', 'wc-account-genius' ) ) ),
				array( __( 'Cotton socks (3 pairs)', 'wc-account-genius' ), 1, 35.0, array() ),
			),
			1009 => array(
				array( __( 'Sunglasses', 'wc-account-genius' ), 1, 149.0, array() ),
			),
		);

		$order_again = array( array( 'action' => 'order-again', 'label' => __( 'Order again', 'wc-account-genius' ) ) );

		return array(
			$this->order( 1042, 'completed', 3, $items[1042], 15.0, $card, $billing, $shipping, $order_again, array( __( 'Your order is on its way.', 'wc-account-genius' ) ), true ),
			$this->order( 1038, 'processing', 12, $items[1038], 0.0, $transfer, $billing, $shipping, array(), array( __( 'We are preparing your order.', 'wc-account-genius' ) ) ),
			$this->order( 1021, 'on-hold', 30, $items[1021], 12.0, $transfer, $billing, $shipping, array() ),
			$this->order( 1009, 'cancelled', 64, $items[1009], 0.0, $card, $billing, $shipping, array() ),
		);
	}

	/**
	 * One sample order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int      $id Order id (also its number).
	 * @param string   $status Status key.
	 * @param int      $days_ago Age.
	 * @param array[]  $lines Items: name, quantity, line total, meta (label => value).
	 * @param float    $shipping Shipping total.
	 * @param string   $payment Payment method title.
	 * @param string[] $billing Billing address lines.
	 * @param string[] $shipping_address Shipping address lines.
	 * @param array[]  $actions Actions: action id and label.
	 * @param string[] $notes Customer notes.
	 * @param bool     $downloads Whether the order has a downloadable file.
	 * @return array
	 */
	private function order( int $id, string $status, int $days_ago, array $lines, float $shipping, string $payment, array $billing, array $shipping_address, array $actions, array $notes = array(), bool $downloads = false ): array {
		$date     = $this->date( $days_ago );
		$items    = array();
		$subtotal = 0.0;
		$count    = 0;

		foreach ( $lines as $index => $line ) {
			[ $name, $quantity, $total, $meta ] = $line;

			$subtotal += $total;
			$count    += $quantity;
			$items[]   = array(
				'id'        => $id * 10 + $index,
				'name'      => $name,
				'quantity'  => $quantity,
				'total'     => Formatter::money( $total ),
				'image'     => function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'thumbnail' ) : '',
				'permalink' => '',
				'meta'      => array_map( fn( $label, $value ) => array( 'label' => $label, 'value' => $value ), array_keys( $meta ), $meta ),
			);
		}

		$total = $subtotal + $shipping;

		return array(
			'id'               => $id,
			'number'           => (string) $id,
			'date'             => Formatter::date( $date ),
			'status'           => array(
				'key'   => $status,
				'label' => wc_get_order_status_name( $status ),
				'tone'  => account_genius()->container()->get( 'customer.statuses' )->get( $status )['tone'] ?? Formatter::STATUS_TONES[ $status ] ?? 'neutral',
				'icon'  => account_genius()->container()->get( 'customer.statuses' )->get( $status )['icon'] ?? array(),
			),
			'total'            => Formatter::money( $total ),
			'item_count'       => $count,
			'actions'          => array_map( fn( $action ) => array( 'id' => $action['action'], 'label' => $action['label'], 'url' => '#' ), $actions ),
			'items'            => $items,
			'totals'           => array(
				array( 'key' => 'cart_subtotal', 'label' => __( 'Subtotal:', 'wc-account-genius' ), 'value' => Formatter::money( $subtotal )['formatted'] ),
				array( 'key' => 'shipping', 'label' => __( 'Shipping:', 'wc-account-genius' ), 'value' => $shipping > 0 ? Formatter::money( $shipping )['formatted'] : __( 'Free shipping', 'wc-account-genius' ) ),
				array( 'key' => 'payment_method', 'label' => __( 'Payment method:', 'wc-account-genius' ), 'value' => $payment ),
				array( 'key' => 'order_total', 'label' => __( 'Total:', 'wc-account-genius' ), 'value' => Formatter::money( $total )['formatted'] ),
			),
			'payment_method'   => $payment,
			'customer_note'    => '',
			'billing_address'  => $billing,
			'shipping_address' => $shipping_address,
			'billing_email'    => 'alex.morgan@example.com',
			'billing_phone'    => '(555) 010-2030',
			'notes'            => array_map( fn( $content, $index ) => array(
				'id'      => $id * 100 + $index,
				'date'    => Formatter::date( $date ),
				'content' => $content,
			), $notes, array_keys( $notes ) ),
			'downloads'        => $downloads ? array(
				Downloads_Service::shape( array(
					'download_id'         => 'preview-' . $id,
					'product_id'          => 0,
					'product_name'        => __( 'Care guide (e-book)', 'wc-account-genius' ),
					'product_url'         => '',
					'download_name'       => 'care-guide.pdf',
					'download_url'        => '#',
					'order_id'            => $id,
					'downloads_remaining' => 3,
					'access_expires'      => $this->date( -30 ),
				) ),
			) : array(),
			'tracker'          => $this->tracker( $status, $date ),
			'tracking'         => 'completed' === $status ? array(
				array( 'carrier' => 'Correios', 'number' => 'AB123456789BR', 'url' => '#', 'date' => Formatter::date( $date ) ),
			) : array(),
			'documents'        => array(),
			'invoices'         => array(),
		);
	}

	/**
	 * Sample notification (Notifications_Service::list() shape).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Id.
	 * @param string $title Title.
	 * @param string $text Text.
	 * @param string $icon Icon.
	 * @param string $tone Tone.
	 * @param int    $hours_ago Age in hours.
	 * @param bool   $read Read.
	 * @return array
	 */
	private function notification( string $id, string $title, string $text, string $icon, string $tone, int $hours_ago, bool $read ): array {
		$time = time() - $hours_ago * HOUR_IN_SECONDS;

		return array(
			'id'    => $id,
			'type'  => 'order_status',
			'title' => $title,
			'text'  => $text,
			'url'   => '#',
			'icon'  => $icon,
			'tone'  => $tone,
			'read'  => $read,
			'date'  => array(
				'iso'       => gmdate( DATE_ATOM, $time ),
				'formatted' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ),
				/* translators: %s: time difference, e.g. "5 mins" */
				'relative'  => sprintf( __( '%s ago', 'wc-account-genius' ), human_time_diff( $time ) ),
			),
		);
	}

	/**
	 * Sample order steps (Orders_Service::tracker() shape).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string      $status Status key.
	 * @param WC_DateTime $date Order date.
	 * @return array
	 */
	private function tracker( string $status, $date ): array {
		$reached = array(
			'placed'     => true,
			'paid'       => in_array( $status, array( 'processing', 'completed' ), true ),
			'processing' => in_array( $status, array( 'processing', 'completed' ), true ),
			'completed'  => 'completed' === $status,
		);
		$labels  = array(
			'placed'     => __( 'Order placed', 'wc-account-genius' ),
			'paid'       => __( 'Payment confirmed', 'wc-account-genius' ),
			'processing' => __( 'Being prepared', 'wc-account-genius' ),
			'completed'  => __( 'Completed', 'wc-account-genius' ),
		);
		$steps   = array();

		foreach ( $labels as $key => $label ) {
			$steps[] = array(
				'key'   => $key,
				'label' => $label,
				'date'  => $reached[ $key ] && 'processing' !== $key ? Formatter::date( $date ) : null,
				'done'  => $reached[ $key ],
			);
		}

		return array(
			'state' => in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true ) ? $status : ( 'completed' === $status ? 'completed' : 'active' ),
			'steps' => $steps,
		);
	}

	/**
	 * Sample saved card (Payment_Methods_Service shape).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $id Token id.
	 * @param string $brand Card brand.
	 * @param string $last4 Last digits.
	 * @param string $expires MM/YY.
	 * @param bool   $is_default Default method.
	 * @return array
	 */
	private function card( int $id, string $brand, string $last4, string $expires, bool $is_default ): array {
		return array(
			'id'         => $id,
			'type'       => 'CC',
			'gateway'    => __( 'Credit card', 'wc-account-genius' ),
			/* translators: 1: card brand, 2: last digits */
			'label'      => sprintf( __( '%1$s ending in %2$s', 'wc-account-genius' ), ucfirst( $brand ), $last4 ),
			'brand'      => $brand,
			'last4'      => $last4,
			'expires'    => $expires,
			'is_default' => $is_default,
		);
	}

	/**
	 * Sample address values, keyed by field name without the type prefix.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	private function sample_address(): array {
		$country = function_exists( 'WC' ) && WC()->countries ? (string) WC()->countries->get_base_country() : 'US';

		return array(
			'first_name' => 'Alex',
			'last_name'  => 'Morgan',
			'company'    => '',
			'address_1'  => '123 Market Street',
			'address_2'  => __( 'Apartment 4B', 'wc-account-genius' ),
			'city'       => 'Springfield',
			'state'      => function_exists( 'WC' ) && WC()->countries ? (string) WC()->countries->get_base_state() : '',
			'postcode'   => '12345-678',
			'country'    => $country,
			'email'      => 'alex.morgan@example.com',
			'phone'      => '(555) 010-2030',
		);
	}

	/**
	 * Formatted sample address lines in the store's address format.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type billing or shipping.
	 * @return string[]
	 */
	private function address_lines( string $type ): array {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return array();
		}

		$address = $this->sample_address();

		unset( $address['email'], $address['phone'] );

		if ( 'shipping' === $type ) {
			$address['address_2'] = '';
		}

		$formatted = (string) WC()->countries->get_formatted_address( $address, '<br/>' );

		return array_values( array_filter( array_map( array( Formatter::class, 'text' ), preg_split( '/<br\s*\/?>/i', $formatted ) ) ) );
	}

	/**
	 * Address overview (Address_Service::overview() shape).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	private function address_overview(): array {
		$overview = array();

		foreach ( $this->addresses->enabled_types() as $type ) {
			$overview[ $type ] = array(
				'type'  => $type,
				'title' => 'billing' === $type ? __( 'Billing address', 'wc-account-genius' ) : __( 'Shipping address', 'wc-account-genius' ),
				'lines' => $this->address_lines( $type ),
			);
		}

		return $overview;
	}

	/**
	 * Address form with the store's fields and the sample values (Address_Service::get() shape).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type billing or shipping.
	 * @return array
	 */
	private function address_form( string $type ): array {
		$sample = $this->sample_address();
		$form   = $this->addresses->get( 0, $type, $sample['country'] );

		if ( is_wp_error( $form ) ) {
			return array( 'type' => $type, 'country' => $sample['country'], 'fields' => array() );
		}

		foreach ( $form['fields'] as &$field ) {
			$name = substr( $field['key'], strlen( $type ) + 1 );

			if ( isset( $sample[ $name ] ) && ( empty( $field['options'] ) || in_array( $sample[ $name ], array_column( $field['options'], 'value' ), true ) ) ) {
				$field['value'] = $sample[ $name ];
			}
		}

		unset( $field );

		return $form;
	}

	/**
	 * Date some days ago (negative: in the future), in the site time zone.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $days_ago Days.
	 * @return WC_DateTime
	 */
	private function date( int $days_ago ): WC_DateTime {
		$date = new WC_DateTime( 'now', new DateTimeZone( 'UTC' ) );

		$date->modify( sprintf( '%+d days', -$days_ago ) );
		$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

		return $date;
	}
}
