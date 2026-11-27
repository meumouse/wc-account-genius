<?php

namespace MeuMouse\Account_Genius\Customer;

use MeuMouse\Account_Genius\Modules\Dashboard\Dashboard_Module;
use MeuMouse\Account_Genius\Settings\Repository;
use WC_Order;
use WC_Payment_Token_CC;
use WC_Payment_Tokens;

defined( 'ABSPATH' ) || exit;

/**
 * Data of the dashboard widgets: statistics with their trend, spending per month, orders per status,
 * what needs the customer's attention, the next subscription renewal and the recent orders.
 *
 * The aggregates read up to ORDER_LIMIT orders of the customer and are cached per user until an order
 * of theirs changes (status, creation) or a payment method is added or removed.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Dashboard_Service {

	/**
	 * Orders read for the aggregates (the newest ones).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const ORDER_LIMIT = 500;

	/**
	 * Months in the spending chart.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MONTHS = 12;

	/**
	 * Cache key prefix (transient per user).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CACHE_PREFIX = 'account_genius_dashboard_';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Orders_Service $orders Orders.
	 * @param Repository     $settings Settings.
	 */
	public function __construct( private Orders_Service $orders, private Repository $settings ) {}

	/**
	 * Clear the cached aggregates when the data behind them changes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_order_status_changed', array( $this, 'flush_order' ) );
		add_action( 'woocommerce_new_order', array( $this, 'flush_order' ) );
		add_action( 'woocommerce_update_order', array( $this, 'flush_order' ) );
		add_action( 'woocommerce_new_payment_token', array( $this, 'flush_token' ) );
		add_action( 'woocommerce_payment_token_deleted', array( $this, 'flush_token' ) );
	}

	/**
	 * Widget data.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array{stats: array, spending: array[], status_breakdown: array[], attention: array[], next_renewal: array|null, recent_orders: array[]}
	 */
	public function get( int $user_id ): array {
		$recent     = (int) $this->settings->get( Dashboard_Module::ID, 'recent_orders', 3 );
		$aggregates = get_transient( self::CACHE_PREFIX . $user_id );

		if ( ! is_array( $aggregates ) ) {
			$aggregates = $this->aggregates( $user_id );
			set_transient( self::CACHE_PREFIX . $user_id, $aggregates, 12 * HOUR_IN_SECONDS );
		}

		$data = array_merge( $aggregates, array(
			'recent_orders' => $this->orders->list( $user_id, 1, max( 1, $recent ) )['items'],
		) );

		/**
		 * Filter the dashboard data of a customer (add the data of your widgets here).
		 *
		 * @since 3.0.0
		 * @param array $data Widget data.
		 * @param int   $user_id User ID.
		 */
		return (array) apply_filters( 'Account_Genius/Customer/Dashboard', $data, $user_id );
	}

	/**
	 * Forget the cached aggregates of a user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function flush( int $user_id ): void {
		if ( $user_id > 0 ) {
			delete_transient( self::CACHE_PREFIX . $user_id );
		}
	}

	/**
	 * Flush the customer of an order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int|mixed $order_id Order ID.
	 * @return void
	 */
	public function flush_order( $order_id ): void {
		$order = wc_get_order( (int) $order_id );

		if ( $order instanceof WC_Order ) {
			$this->flush( (int) $order->get_customer_id() );
		}
	}

	/**
	 * Flush the owner of a payment token.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int|mixed $token_id Token ID.
	 * @param mixed     $token Token (deleted tokens).
	 * @return void
	 */
	public function flush_token( $token_id, $token = null ): void {
		$token = is_object( $token ) ? $token : WC_Payment_Tokens::get( (int) $token_id );

		if ( is_object( $token ) && method_exists( $token, 'get_user_id' ) ) {
			$this->flush( (int) $token->get_user_id() );
		}
	}

	/**
	 * Statistics, spending, statuses, attention items and the next renewal.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return array
	 */
	public function aggregates( int $user_id ): array {
		$orders = wc_get_orders( array(
			'customer_id' => $user_id,
			'limit'       => self::ORDER_LIMIT,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'type'        => 'shop_order',
		) );
		$orders = array_values( array_filter( (array) $orders, fn( $order ) => $order instanceof WC_Order ) );
		$paid   = (array) wc_get_is_paid_statuses();
		$now    = time();

		$recent_count    = 0;
		$previous_count  = 0;
		$recent_spent    = 0.0;
		$previous_spent  = 0.0;
		$statuses        = array();
		$months          = $this->empty_months();
		$attention       = array();
		$pending_payment = 0;

		foreach ( $orders as $order ) {
			$created = $order->get_date_created();
			$time    = $created ? $created->getTimestamp() : 0;
			$age     = $now - $time;
			$is_paid = $order->has_status( $paid );
			$total   = (float) $order->get_total();
			$key     = $order->get_status();

			if ( ! isset( $statuses[ $key ] ) ) {
				$statuses[ $key ] = array_merge( Formatter::status( $order ), array( 'count' => 0 ) );
			}

			++$statuses[ $key ]['count'];

			if ( $age <= 30 * DAY_IN_SECONDS ) {
				++$recent_count;
				$recent_spent += $is_paid ? $total : 0;
			} elseif ( $age <= 60 * DAY_IN_SECONDS ) {
				++$previous_count;
				$previous_spent += $is_paid ? $total : 0;
			}

			$month = $created ? $created->date( 'Y-m' ) : '';

			if ( $is_paid && isset( $months[ $month ] ) ) {
				$months[ $month ]['total'] += $total;
				++$months[ $month ]['orders'];
			}

			if ( $order->needs_payment() && $order->has_status( array( 'pending', 'failed' ) ) ) {
				++$pending_payment;

				if ( count( $attention ) < 5 ) {
					$attention[] = array(
						'id'     => 'pay-order-' . $order->get_id(),
						'type'   => 'pay_order',
						'tone'   => $order->has_status( 'failed' ) ? 'danger' : 'warning',
						/* translators: %s: order number */
						'title'  => sprintf( __( 'Order #%s is waiting for payment', 'wc-account-genius' ), $order->get_order_number() ),
						'text'   => Formatter::money( $total, $order->get_currency() )['formatted'],
						'action' => array( 'label' => __( 'Pay now', 'wc-account-genius' ), 'url' => $order->get_checkout_payment_url() ),
					);
				}
			}
		}

		$attention = array_merge( $attention, $this->card_alerts( $user_id ), $this->address_alerts( $user_id ) );
		$buy_again = $this->buy_again( array_filter( $orders, fn( $order ) => $order->has_status( $paid ) ) );

		$spending = array_values( array_map( function( $month ) {
			return array(
				'month'     => $month['month'],
				'label'     => $month['label'],
				'total'     => round( $month['total'], 2 ),
				'formatted' => Formatter::money( $month['total'] )['formatted'],
				'orders'    => $month['orders'],
			);
		}, $months ) );

		usort( $statuses, fn( $a, $b ) => $b['count'] <=> $a['count'] );

		$stats = array(
			'orders'          => (int) wc_get_customer_order_count( $user_id ),
			'total_spent'     => Formatter::money( (float) wc_get_customer_total_spent( $user_id ) ),
			'downloads'       => count( wc_get_customer_available_downloads( $user_id ) ),
			'pending_payment' => $pending_payment,
			'trends'          => array(
				'orders' => $this->trend( $recent_count, $previous_count ),
				'spent'  => $this->trend( $recent_spent, $previous_spent ),
			),
		);

		$subscriptions = $this->subscriptions( $user_id );

		if ( null !== $subscriptions ) {
			$stats['subscriptions'] = $subscriptions['active'];
		}

		return array(
			'stats'            => $stats,
			'spending'         => $spending,
			'spending_total'   => Formatter::money( array_sum( array_column( $spending, 'total' ) ) ),
			'status_breakdown' => array_values( $statuses ),
			'attention'        => array_merge( $attention, $subscriptions['attention'] ?? array() ),
			'next_renewal'     => $subscriptions['next'] ?? null,
			'buy_again'        => $buy_again,
		);
	}

	/**
	 * Products of the customer's paid orders that can be bought again (newest purchase first, 8 at most).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order[] $orders Paid orders, newest first.
	 * @return array<int, array{id: int, name: string, url: string, image: string, price: string, add_to_cart_url: string}>
	 */
	private function buy_again( array $orders ): array {
		$products = array();

		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( count( $products ) >= 8 || ! $item instanceof \WC_Order_Item_Product ) {
					continue;
				}

				$product = $item->get_product();
				$id      = $product ? $product->get_id() : 0;

				if ( ! $product || isset( $products[ $id ] ) || ! $product->is_visible() || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
					continue;
				}

				$image = wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_thumbnail' );

				$products[ $id ] = array(
					'id'              => $id,
					'name'            => $product->get_name(),
					'url'             => (string) $product->get_permalink(),
					'image'           => $image ? (string) $image : (string) wc_placeholder_img_src( 'woocommerce_thumbnail' ),
					'price'           => Formatter::text( (string) $product->get_price_html() ),
					'add_to_cart_url' => $product->is_type( 'simple' ) ? (string) $product->add_to_cart_url() : '',
				);
			}
		}

		return array_values( $products );
	}

	/**
	 * The last MONTHS months, oldest first, with no spending yet.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{month: string, label: string, total: float, orders: int}>
	 */
	private function empty_months(): array {
		$months = array();
		$first  = strtotime( gmdate( 'Y-m-01', current_time( 'timestamp' ) ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site's local month.

		for ( $index = self::MONTHS - 1; $index >= 0; $index-- ) {
			$time  = strtotime( "-{$index} months", $first );
			$month = gmdate( 'Y-m', $time );

			$months[ $month ] = array(
				'month'  => $month,
				'label'  => date_i18n( 'M', $time ),
				'total'  => 0.0,
				'orders' => 0,
			);
		}

		return $months;
	}

	/**
	 * Change between the last 30 days and the 30 before, in percent (null without a base).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param float|int $current Last 30 days.
	 * @param float|int $previous The 30 days before.
	 * @return array{current: float, previous: float, change: float|null}
	 */
	private function trend( float|int $current, float|int $previous ): array {
		return array(
			'current'  => round( (float) $current, 2 ),
			'previous' => round( (float) $previous, 2 ),
			'change'   => $previous > 0 ? round( ( $current - $previous ) / $previous * 100, 1 ) : null,
		);
	}

	/**
	 * Saved cards that expired or expire within 60 days.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return array[]
	 */
	private function card_alerts( int $user_id ): array {
		$alerts = array();
		$limit  = strtotime( '+60 days' );

		foreach ( WC_Payment_Tokens::get_customer_tokens( $user_id ) as $token ) {
			if ( ! $token instanceof WC_Payment_Token_CC ) {
				continue;
			}

			$expires = mktime( 0, 0, 0, (int) $token->get_expiry_month() + 1, 1, (int) $token->get_expiry_year() );

			if ( ! $expires || $expires > $limit ) {
				continue;
			}

			$alerts[] = array(
				'id'     => 'card-' . $token->get_id(),
				'type'   => 'card_expiring',
				'tone'   => $expires < time() ? 'danger' : 'warning',
				'title'  => $expires < time()
					/* translators: 1: card brand, 2: last 4 digits */
					? sprintf( __( 'Your %1$s ending in %2$s has expired', 'wc-account-genius' ), wc_get_credit_card_type_label( $token->get_card_type() ), $token->get_last4() )
					/* translators: 1: card brand, 2: last 4 digits */
					: sprintf( __( 'Your %1$s ending in %2$s expires soon', 'wc-account-genius' ), wc_get_credit_card_type_label( $token->get_card_type() ), $token->get_last4() ),
				/* translators: %s: expiry date (MM/YY) */
				'text'   => sprintf( __( 'Valid until %s', 'wc-account-genius' ), $token->get_expiry_month() . '/' . substr( (string) $token->get_expiry_year(), -2 ) ),
				'action' => array( 'label' => __( 'Payment methods', 'wc-account-genius' ), 'url' => wc_get_account_endpoint_url( 'payment-methods' ) ),
			);
		}

		return $alerts;
	}

	/**
	 * A billing address the customer never filled in.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return array[]
	 */
	private function address_alerts( int $user_id ): array {
		$customer = new \WC_Customer( $user_id );

		if ( '' !== (string) $customer->get_billing_address_1() || '' !== (string) $customer->get_billing_postcode() ) {
			return array();
		}

		return array(
			array(
				'id'     => 'billing-address',
				'type'   => 'address_missing',
				'tone'   => 'info',
				'title'  => __( 'Add your billing address', 'wc-account-genius' ),
				'text'   => __( 'Checkout gets faster when your address is saved.', 'wc-account-genius' ),
				'action' => array( 'label' => __( 'Add address', 'wc-account-genius' ), 'url' => wc_get_account_endpoint_url( 'edit-address' ) . 'billing/' ),
			),
		);
	}

	/**
	 * Active subscriptions, the next renewal and subscriptions on hold (WooCommerce Subscriptions).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return array{active: int, next: array|null, attention: array[]}|null Null without WooCommerce Subscriptions.
	 */
	private function subscriptions( int $user_id ): ?array {
		if ( ! function_exists( 'wcs_get_users_subscriptions' ) ) {
			return null;
		}

		$active    = 0;
		$next      = null;
		$attention = array();

		foreach ( (array) wcs_get_users_subscriptions( $user_id ) as $subscription ) {
			if ( ! is_object( $subscription ) ) {
				continue;
			}

			if ( $subscription->has_status( 'on-hold' ) ) {
				$attention[] = array(
					'id'     => 'subscription-' . $subscription->get_id(),
					'type'   => 'subscription_on_hold',
					'tone'   => 'warning',
					/* translators: %s: subscription number */
					'title'  => sprintf( __( 'Subscription #%s is on hold', 'wc-account-genius' ), $subscription->get_order_number() ),
					'text'   => __( 'Renew it to keep your benefits.', 'wc-account-genius' ),
					'action' => array( 'label' => __( 'View subscription', 'wc-account-genius' ), 'url' => $subscription->get_view_order_url() ),
				);
			}

			if ( ! $subscription->has_status( array( 'active', 'pending-cancel' ) ) ) {
				continue;
			}

			++$active;

			$time = (int) $subscription->get_time( 'next_payment' );

			if ( $time > 0 && ( null === $next || $time < $next['time'] ) ) {
				$items = $subscription->get_items();
				$first = reset( $items );

				$next = array(
					'time'   => $time,
					'id'     => $subscription->get_id(),
					'number' => (string) $subscription->get_order_number(),
					'name'   => $first ? (string) $first->get_name() : '',
					'date'   => array(
						'iso'       => gmdate( DATE_ATOM, $time ),
						'formatted' => date_i18n( (string) get_option( 'date_format' ), $time ),
					),
					'days'   => max( 0, (int) ceil( ( $time - time() ) / DAY_IN_SECONDS ) ),
					'total'  => Formatter::money( (float) $subscription->get_total(), $subscription->get_currency() ),
					'url'    => $subscription->get_view_order_url(),
				);
			}
		}

		if ( null !== $next ) {
			unset( $next['time'] );
		}

		return array(
			'active'    => $active,
			'next'      => $next,
			'attention' => $attention,
		);
	}
}
