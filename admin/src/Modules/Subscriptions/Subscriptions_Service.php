<?php

namespace MeuMouse\Account_Genius\Modules\Subscriptions;

use DateTimeZone;
use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Orders_Service;
use WC_DateTime;
use WC_Order;
use WC_Order_Item_Product;
use WC_Subscription;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Subscriptions of a customer in the panel shape. Only called while WooCommerce Subscriptions is
 * active (the module requires it).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Subscriptions
 * @author MeuMouse.com
 */
class Subscriptions_Service {

	/**
	 * Badge tone of each subscription status.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const STATUS_TONES = array(
		'active'         => 'success',
		'pending'        => 'warning',
		'on-hold'        => 'warning',
		'pending-cancel' => 'warning',
		'cancelled'      => 'danger',
		'expired'        => 'neutral',
		'switched'       => 'neutral',
	);

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Orders_Service $orders Orders (related orders use the order list shape).
	 */
	public function __construct( private Orders_Service $orders ) {}

	/**
	 * Every subscription of a user, newest first.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array[]
	 */
	public function list( int $user_id ): array {
		$subscriptions = function_exists( 'wcs_get_users_subscriptions' ) ? (array) wcs_get_users_subscriptions( $user_id ) : array();

		return array_values( array_map( array( $this, 'summary' ), array_filter( $subscriptions, fn( $item ) => $item instanceof WC_Subscription ) ) );
	}

	/**
	 * One subscription of a user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $id Subscription id.
	 * @return array|WP_Error 404 when it does not exist or belongs to someone else.
	 */
	public function get( int $user_id, int $id ): array|WP_Error {
		$subscription = function_exists( 'wcs_get_subscription' ) ? wcs_get_subscription( $id ) : null;

		if ( ! $subscription instanceof WC_Subscription || (int) $subscription->get_user_id() !== $user_id ) {
			return new WP_Error( 'account_genius_not_found', __( 'Subscription not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $this->detail( $subscription );
	}

	/**
	 * List shape.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array
	 */
	public function summary( WC_Subscription $subscription ): array {
		$status = $subscription->get_status();

		return array(
			'id'           => $subscription->get_id(),
			'number'       => (string) $subscription->get_order_number(),
			'status'       => array(
				'key'   => $status,
				'label' => function_exists( 'wcs_get_subscription_status_name' ) ? (string) wcs_get_subscription_status_name( $status ) : $status,
				'tone'  => self::STATUS_TONES[ $status ] ?? 'neutral',
			),
			'total'        => Formatter::money( $subscription->get_total(), $subscription->get_currency() ),
			'recurring'    => Formatter::text( (string) $subscription->get_formatted_order_total() ),
			'start'        => $this->date( $subscription, 'start' ),
			'next_payment' => $this->date( $subscription, 'next_payment' ),
			'end'          => $this->date( $subscription, 'end' ),
			'item_count'   => (int) $subscription->get_item_count(),
			'actions'      => $this->actions( $subscription ),
		);
	}

	/**
	 * Detail shape.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array
	 */
	public function detail( WC_Subscription $subscription ): array {
		$currency = $subscription->get_currency();
		$items    = array();
		$totals   = array();
		$related  = array();

		foreach ( $subscription->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product = $item->get_product();
			$image   = $product ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ) : false;

			$items[] = array(
				'id'        => $item->get_id(),
				'name'      => $item->get_name(),
				'quantity'  => (int) $item->get_quantity(),
				'total'     => Formatter::money( (float) $subscription->get_line_subtotal( $item, $subscription->get_prices_include_tax() ), $currency ),
				'image'     => $image ? (string) $image : '',
				'permalink' => $product && $product->is_visible() ? (string) $product->get_permalink() : '',
				'meta'      => array(),
			);
		}

		foreach ( $subscription->get_order_item_totals() as $key => $total ) {
			$totals[] = array(
				'key'   => (string) $key,
				'label' => Formatter::text( (string) $total['label'] ),
				'value' => Formatter::text( (string) $total['value'] ),
			);
		}

		foreach ( (array) $subscription->get_related_orders( 'all' ) as $order ) {
			$order = $order instanceof WC_Order ? $order : wc_get_order( $order );

			if ( $order instanceof WC_Order ) {
				$related[] = $this->orders->summary( $order );
			}
		}

		return array_merge( $this->summary( $subscription ), array(
			'items'            => $items,
			'totals'           => $totals,
			'payment_method'   => Formatter::text( (string) $subscription->get_payment_method_to_display( 'customer' ) ),
			'billing_address'  => $this->address_lines( (string) $subscription->get_formatted_billing_address() ),
			'shipping_address' => $subscription->needs_shipping_address() ? $this->address_lines( (string) $subscription->get_formatted_shipping_address() ) : array(),
			'related_orders'   => $related,
		) );
	}

	/**
	 * Sample subscriptions for the appearance preview.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $data Preview data.
	 * @return array
	 */
	public static function preview_data( $data ): array {
		$data   = (array) $data;
		$orders = (array) ( $data['routes']['customer/orders'] ?? array() );
		$date   = function( int $days ) {
			$date = new WC_DateTime( 'now', new DateTimeZone( 'UTC' ) );

			$date->modify( sprintf( '%+d days', $days ) );
			$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

			return Formatter::date( $date );
		};

		$subscription = array(
			'id'           => 2001,
			'number'       => '2001',
			'status'       => array( 'key' => 'active', 'label' => __( 'Active', 'wc-account-genius' ), 'tone' => 'success' ),
			'total'        => Formatter::money( 49.9 ),
			/* translators: %s: price */
			'recurring'    => sprintf( __( '%s / month', 'wc-account-genius' ), Formatter::money( 49.9 )['formatted'] ),
			'start'        => $date( -90 ),
			'next_payment' => $date( 12 ),
			'end'          => null,
			'item_count'   => 1,
			'actions'      => array(
				array( 'id' => 'suspend', 'label' => __( 'Suspend', 'wc-account-genius' ), 'url' => '#' ),
				array( 'id' => 'cancel', 'label' => __( 'Cancel', 'wc-account-genius' ), 'url' => '#' ),
			),
		);

		$data['routes']['customer/subscriptions']      = array( $subscription );
		$data['routes']['customer/subscriptions/2001'] = array_merge( $subscription, array(
			'items'            => array(
				array(
					'id'        => 20010,
					'name'      => __( 'Coffee club', 'wc-account-genius' ),
					'quantity'  => 1,
					'total'     => Formatter::money( 49.9 ),
					'image'     => function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'thumbnail' ) : '',
					'permalink' => '',
					'meta'      => array(),
				),
			),
			'totals'           => array(
				array( 'key' => 'order_total', 'label' => __( 'Total:', 'wc-account-genius' ), 'value' => $subscription['recurring'] ),
			),
			'payment_method'   => __( 'Credit card', 'wc-account-genius' ),
			'billing_address'  => (array) ( $data['routes']['customer/orders/1042']['billing_address'] ?? array() ),
			'shipping_address' => (array) ( $data['routes']['customer/orders/1042']['shipping_address'] ?? array() ),
			'related_orders'   => array_slice( $orders, 0, 2 ),
		) );

		return $data;
	}

	/**
	 * Actions Subscriptions offers to the customer (each a link it processes and redirects back from).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array<int, array{id: string, label: string, url: string}>
	 */
	private function actions( WC_Subscription $subscription ): array {
		if ( ! function_exists( 'wcs_get_all_user_actions_for_subscription' ) ) {
			return array();
		}

		$actions = array();

		foreach ( (array) wcs_get_all_user_actions_for_subscription( $subscription, get_current_user_id() ) as $id => $action ) {
			if ( empty( $action['url'] ) ) {
				continue;
			}

			$actions[] = array(
				'id'    => (string) $id,
				'label' => (string) ( $action['name'] ?? $id ),
				'url'   => (string) $action['url'],
			);
		}

		return $actions;
	}

	/**
	 * A date of the subscription (start, next_payment, end…), null when not set.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @param string          $type Date type.
	 * @return array{iso: string, formatted: string}|null
	 */
	private function date( WC_Subscription $subscription, string $type ): ?array {
		$timestamp = (int) $subscription->get_time( $type, 'gmt' );

		if ( $timestamp <= 0 ) {
			return null;
		}

		$date = new WC_DateTime( '@' . $timestamp );

		$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

		return Formatter::date( $date );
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
		return array_values( array_filter( array_map( array( Formatter::class, 'text' ), preg_split( '/<br\s*\/?>/i', $formatted ) ) ) );
	}
}
