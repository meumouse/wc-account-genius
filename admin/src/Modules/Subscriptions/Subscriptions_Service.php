<?php

namespace MeuMouse\Account_Genius\Modules\Subscriptions;

use DateTimeZone;
use MeuMouse\Account_Genius\Customer\Downloads_Service;
use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Orders_Service;
use WC_DateTime;
use WC_Order;
use WC_Order_Item_Product;
use WC_Subscription;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Subscriptions of a customer in the panel shape, and the changes the customer can make to them.
 * Only called while WooCommerce Subscriptions is active (the module requires it).
 *
 * Everything WooCommerce Subscriptions decides stays its decision: which actions a customer may take
 * (`wcs_get_all_user_actions_for_subscription()`, which plugins filter), whether an item can be
 * switched or removed, whether renewal can be turned on or off, whether a subscription can be renewed
 * early. Actions that Subscriptions processes on a page load (status changes, item removal,
 * switching, early renewal) are its own nonce URLs; only the auto-renew toggle, which Subscriptions
 * runs over admin-ajax, has a REST route here.
 *
 * Gift recipients (Subscriptions' gifting) see the subscriptions gifted to them: access follows the
 * `view_order` capability, which Subscriptions grants them.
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
	 * Statuses of a subscription that still runs (the "Active" tab of the list); the rest have ended.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const CURRENT_STATUSES = array( 'active', 'pending', 'on-hold', 'pending-cancel' );

	/**
	 * Related orders shown on a subscription, newest first.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const RELATED_ORDERS_LIMIT = 20;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Orders_Service $orders Orders (related orders use the order list shape).
	 */
	public function __construct( private Orders_Service $orders ) {}

	/**
	 * Every subscription of a user (gifts they received included), newest first.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array[]
	 */
	public function list( int $user_id ): array {
		return array_values( array_map( array( $this, 'summary' ), $this->subscriptions( $user_id ) ) );
	}

	/**
	 * Subscription objects of a user, newest first.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return WC_Subscription[]
	 */
	public function subscriptions( int $user_id ): array {
		if ( $user_id <= 0 || ! function_exists( 'wcs_get_users_subscriptions' ) ) {
			return array();
		}

		$subscriptions = array_values( array_filter( (array) wcs_get_users_subscriptions( $user_id ), fn( $item ) => $item instanceof WC_Subscription ) );

		usort( $subscriptions, fn( WC_Subscription $a, WC_Subscription $b ) => $b->get_id() <=> $a->get_id() );

		return $subscriptions;
	}

	/**
	 * One subscription of a user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $id Subscription id.
	 * @return array|WP_Error 404 when it does not exist or the user can't see it.
	 */
	public function get( int $user_id, int $id ): array|WP_Error {
		$subscription = $this->owned( $user_id, $id );

		return $subscription instanceof WC_Subscription ? $this->detail( $subscription ) : $subscription;
	}

	/**
	 * The subscription when the user may see it: its subscriber, or the recipient of a gift (404
	 * otherwise, never 403: no hint that it exists).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $id Subscription id.
	 * @return WC_Subscription|WP_Error
	 */
	public function owned( int $user_id, int $id ): WC_Subscription|WP_Error {
		$subscription = function_exists( 'wcs_get_subscription' ) ? wcs_get_subscription( $id ) : null;

		if ( ! $subscription instanceof WC_Subscription || $user_id <= 0 || ( (int) $subscription->get_user_id() !== $user_id && ! user_can( $user_id, 'view_order', $id ) ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Subscription not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $subscription;
	}

	/**
	 * Turn automatic renewal on or off, as the toggle of the Subscriptions page does.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int  $user_id User id (the current user).
	 * @param int  $id Subscription id.
	 * @param bool $enabled Renew automatically.
	 * @return array|WP_Error The subscription, 409 when it can't be changed.
	 */
	public function set_auto_renew( int $user_id, int $id, bool $enabled ): array|WP_Error {
		$subscription = $this->owned( $user_id, $id );

		if ( is_wp_error( $subscription ) ) {
			return $subscription;
		}

		if ( ! $this->can_toggle_auto_renew( $subscription, $user_id ) ) {
			return new WP_Error( 'account_genius_subscription_auto_renew', __( 'Automatic renewal can\'t be changed for this subscription.', 'wc-account-genius' ), array( 'status' => 409 ) );
		}

		if ( ! $subscription->is_manual() === $enabled ) {
			return $this->detail( $subscription );
		}

		if ( $enabled ) {
			if ( $this->is_staging() ) {
				return new WP_Error( 'account_genius_subscription_staging', __( 'Automatic renewal can\'t be turned on while the store is in staging mode.', 'wc-account-genius' ), array( 'status' => 409 ) );
			}

			if ( ! wc_get_payment_gateway_by_order( $subscription ) ) {
				return new WP_Error( 'account_genius_subscription_payment_method', __( 'This subscription has no payment method that can renew it automatically. Change the payment method first.', 'wc-account-genius' ), array( 'status' => 409 ) );
			}
		}

		$subscription->set_requires_manual_renewal( ! $enabled );
		$subscription->add_order_note(
			$enabled
				? __( 'Customer turned on automatic renewals via their My Account page.', 'wc-account-genius' )
				: __( 'Customer turned off automatic renewals via their My Account page.', 'wc-account-genius' )
		);
		$subscription->save();

		/**
		 * Automatic renewal of a subscription was turned on or off from the panel.
		 *
		 * @since 3.0.0
		 * @param WC_Subscription $subscription Subscription.
		 * @param bool            $enabled Renews automatically now.
		 * @param int             $user_id Customer.
		 */
		do_action( 'Account_Genius/Subscriptions/Auto_Renew_Changed', $subscription, $enabled, $user_id );

		return $this->detail( wcs_get_subscription( $subscription->get_id() ) );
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
		$items  = array_values( array_filter( $subscription->get_items(), fn( $item ) => $item instanceof WC_Order_Item_Product ) );
		$name   = $items ? $items[0]->get_name() : '';

		if ( count( $items ) > 1 ) {
			/* translators: 1: first product name, 2: number of other products */
			$name = sprintf( _n( '%1$s and %2$d more', '%1$s and %2$d more', count( $items ) - 1, 'wc-account-genius' ), $name, count( $items ) - 1 );
		}

		return array(
			'id'           => $subscription->get_id(),
			'number'       => (string) $subscription->get_order_number(),
			'name'         => $name,
			'status'       => array(
				'key'   => $status,
				'label' => function_exists( 'wcs_get_subscription_status_name' ) ? (string) wcs_get_subscription_status_name( $status ) : $status,
				'tone'  => self::STATUS_TONES[ $status ] ?? 'neutral',
			),
			'current'      => in_array( $status, self::CURRENT_STATUSES, true ),
			'total'        => Formatter::money( $subscription->get_total(), $subscription->get_currency() ),
			'recurring'    => Formatter::text( (string) $subscription->get_formatted_order_total() ),
			'start'        => $this->date( $subscription, 'start' ),
			'next_payment' => $this->date( $subscription, 'next_payment' ),
			'end'          => $this->date( $subscription, 'end' ),
			'trial_end'    => $subscription->get_time( 'trial_end' ) > time() ? $this->date( $subscription, 'trial_end' ) : null,
			'manual'       => $subscription->is_manual(),
			'item_count'   => (int) $subscription->get_item_count(),
			'gift'         => $this->gift( $subscription ),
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
		$removal  = function_exists( 'wcs_can_items_be_removed' ) && wcs_can_items_be_removed( $subscription );

		foreach ( $subscription->get_items() as $item_id => $item ) {
			if ( ! $item instanceof WC_Order_Item_Product || ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook, as in the Subscriptions template.
				continue;
			}

			$product = $item->get_product();
			$image   = $product ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ) : false;

			$items[] = array(
				'id'        => $item->get_id(),
				'name'      => $item->get_name(),
				'quantity'  => (int) $item->get_quantity(),
				'total'     => Formatter::money( (float) $subscription->get_line_subtotal( $item, $subscription->get_prices_include_tax() ), $currency ),
				'line'      => Formatter::text( (string) $subscription->get_formatted_line_subtotal( $item ) ),
				'image'     => $image ? (string) $image : '',
				'permalink' => $product && $product->is_visible() ? (string) $product->get_permalink() : '',
				'meta'      => $this->orders->item_meta( $item ),
				'actions'   => $this->item_actions( $subscription, (int) $item_id, $item, $removal ),
			);
		}

		$item_totals = $subscription->get_order_item_totals();

		// The payment method has its own row in the details, as on the Subscriptions page.
		unset( $item_totals['payment_method'] );

		foreach ( $item_totals as $key => $total ) {
			$totals[] = array(
				'key'   => (string) $key,
				'label' => Formatter::text( (string) $total['label'] ),
				'value' => Formatter::text( (string) $total['value'] ),
			);
		}

		[ $related, $related_total ]    = $this->related_orders( $subscription );
		[ $downloads, $downloads_more ] = $this->downloads( $subscription );

		$detail = array_merge( $this->summary( $subscription ), array(
			'dates'                => $this->dates( $subscription ),
			'auto_renew'           => $this->auto_renew( $subscription ),
			'items'                => $items,
			'totals'               => $totals,
			'payment_method'       => $subscription->get_time( 'next_payment' ) > 0 ? Formatter::text( (string) $subscription->get_payment_method_to_display( 'customer' ) ) : '',
			'billing_address'      => $this->address_lines( (string) $subscription->get_formatted_billing_address() ),
			'shipping_address'     => $subscription->needs_shipping_address() ? $this->address_lines( (string) $subscription->get_formatted_shipping_address() ) : array(),
			'billing_email'        => (string) $subscription->get_billing_email(),
			'billing_phone'        => (string) $subscription->get_billing_phone(),
			'notes'                => $this->notes( $subscription ),
			'downloads'            => $downloads,
			'downloads_more'       => $downloads_more,
			'related_orders'       => $related,
			'related_orders_total' => $related_total,
			'early_renewal'        => $this->early_renewal( $subscription ),
		) );

		/**
		 * Filter the detail of a subscription in the panel (GET /customer/subscriptions/{id}).
		 *
		 * @since 3.0.0
		 * @param array           $detail Subscription detail.
		 * @param WC_Subscription $subscription Subscription.
		 */
		return (array) apply_filters( 'Account_Genius/Subscriptions/Detail', $detail, $subscription );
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

		/* translators: %s: price */
		$monthly = sprintf( __( '%s / month', 'wc-account-genius' ), Formatter::money( 49.9 )['formatted'] );
		/* translators: %s: price */
		$yearly = sprintf( __( '%s / year', 'wc-account-genius' ), Formatter::money( 199 )['formatted'] );

		$subscription = array(
			'id'           => 2001,
			'number'       => '2001',
			'name'         => __( 'Coffee club', 'wc-account-genius' ),
			'status'       => array( 'key' => 'active', 'label' => __( 'Active', 'wc-account-genius' ), 'tone' => 'success' ),
			'current'      => true,
			'total'        => Formatter::money( 49.9 ),
			'recurring'    => $monthly,
			'start'        => $date( -90 ),
			'next_payment' => $date( 12 ),
			'end'          => null,
			'trial_end'    => null,
			'manual'       => false,
			'item_count'   => 1,
			'gift'         => null,
			'actions'      => array(
				array( 'id' => 'subscription_renewal_early', 'label' => __( 'Renew now', 'wc-account-genius' ), 'url' => '#', 'confirm' => '' ),
				array( 'id' => 'suspend', 'label' => __( 'Suspend', 'wc-account-genius' ), 'url' => '#', 'confirm' => self::confirmations()['suspend'] ),
				array( 'id' => 'cancel', 'label' => __( 'Cancel', 'wc-account-genius' ), 'url' => '#', 'confirm' => self::confirmations()['cancel'] ),
			),
		);

		$ended = array_merge( $subscription, array(
			'id'           => 1987,
			'number'       => '1987',
			'name'         => __( 'Reading box', 'wc-account-genius' ),
			'status'       => array( 'key' => 'cancelled', 'label' => __( 'Cancelled', 'wc-account-genius' ), 'tone' => 'danger' ),
			'current'      => false,
			'total'        => Formatter::money( 199 ),
			'recurring'    => $yearly,
			'start'        => $date( -420 ),
			'next_payment' => null,
			'end'          => $date( -55 ),
			'actions'      => array(
				array( 'id' => 'resubscribe', 'label' => __( 'Resubscribe', 'wc-account-genius' ), 'url' => '#', 'confirm' => '' ),
			),
		) );

		$related = array_map(
			fn( $order, $index ) => array_merge( (array) $order, array( 'relation' => 0 === $index ? array( 'key' => 'renewal', 'label' => __( 'Renewal', 'wc-account-genius' ) ) : array( 'key' => 'parent', 'label' => __( 'Initial order', 'wc-account-genius' ) ) ) ),
			array_slice( $orders, 0, 2 ),
			array_keys( array_slice( $orders, 0, 2 ) )
		);

		// Order details carry their subscriptions (Panel_Integration::order_subscriptions()).
		foreach ( array_keys( (array) ( $data['routes'] ?? array() ) ) as $route ) {
			if ( preg_match( '#^customer/orders/\d+$#', (string) $route ) && is_array( $data['routes'][ $route ] ) ) {
				$data['routes'][ $route ]['subscriptions'] = 'customer/orders/1042' === $route ? array( $subscription ) : array();
			}
		}

		$data['routes']['customer/subscriptions']      = array( $subscription, $ended );
		$data['routes']['customer/subscriptions/2001'] = array_merge( $subscription, array(
			'dates'                => array(
				array( 'key' => 'start_date', 'label' => __( 'Start date', 'wc-account-genius' ), 'date' => $subscription['start'] ),
				array( 'key' => 'last_order_date_created', 'label' => __( 'Last order date', 'wc-account-genius' ), 'date' => $date( -18 ) ),
				array( 'key' => 'next_payment', 'label' => __( 'Next payment date', 'wc-account-genius' ), 'date' => $subscription['next_payment'] ),
			),
			'auto_renew'           => array( 'enabled' => true, 'can_toggle' => true, 'staging' => false ),
			'items'                => array(
				array(
					'id'        => 20010,
					'name'      => __( 'Coffee club', 'wc-account-genius' ),
					'quantity'  => 1,
					'total'     => Formatter::money( 49.9 ),
					'line'      => $monthly,
					'image'     => function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'thumbnail' ) : '',
					'permalink' => '',
					'meta'      => array( array( 'label' => __( 'Roast', 'wc-account-genius' ), 'value' => __( 'Medium', 'wc-account-genius' ) ) ),
					'actions'   => array( array( 'id' => 'switch', 'label' => __( 'Upgrade or downgrade', 'wc-account-genius' ), 'url' => '#', 'confirm' => '' ) ),
				),
			),
			'totals'               => array(
				array( 'key' => 'cart_subtotal', 'label' => __( 'Subtotal:', 'wc-account-genius' ), 'value' => $monthly ),
				array( 'key' => 'order_total', 'label' => __( 'Total:', 'wc-account-genius' ), 'value' => $monthly ),
			),
			'payment_method'       => __( 'Visa ending in 4242', 'wc-account-genius' ),
			'billing_address'      => (array) ( $data['routes']['customer/orders/1042']['billing_address'] ?? array() ),
			'shipping_address'     => (array) ( $data['routes']['customer/orders/1042']['shipping_address'] ?? array() ),
			'billing_email'        => '',
			'billing_phone'        => '',
			'notes'                => array(
				array( 'id' => 1, 'date' => $date( -18 ), 'content' => __( 'Your next box ships with a new seasonal blend.', 'wc-account-genius' ) ),
			),
			'downloads'            => array(),
			'downloads_more'       => false,
			'related_orders'       => $related,
			'related_orders_total' => count( $related ),
			'early_renewal'        => array(
				'pay_url'      => '#',
				'checkout_url' => '#',
				'totals'       => array( array( 'key' => 'order_total', 'label' => __( 'Total:', 'wc-account-genius' ), 'value' => $monthly ) ),
				'next_payment' => $date( 42 ),
				'payment'      => __( 'Visa ending in 4242', 'wc-account-genius' ),
			),
		) );

		return $data;
	}

	/**
	 * Confirmation messages of the actions that end or pause a subscription.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	public static function confirmations(): array {
		/**
		 * Filter the confirmation asked before a subscription action (action id => message; an empty
		 * message skips the confirmation).
		 *
		 * @since 3.0.0
		 * @param array<string, string> $confirmations Messages.
		 */
		return (array) apply_filters( 'Account_Genius/Subscriptions/Confirmations', array(
			'cancel'  => __( 'Your subscription will stop renewing. Depending on the store, you may keep access until the end of the current period.', 'wc-account-genius' ),
			'suspend' => __( 'Your subscription will be paused and no payments will be taken until you reactivate it.', 'wc-account-genius' ),
		) );
	}

	/**
	 * Whether the store offers the auto-renew toggle for a subscription to this user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @param int             $user_id User id.
	 * @return bool
	 */
	private function can_toggle_auto_renew( WC_Subscription $subscription, int $user_id ): bool {
		return class_exists( 'WCS_My_Account_Auto_Renew_Toggle' ) && \WCS_My_Account_Auto_Renew_Toggle::can_user_toggle_auto_renewal( $subscription, $user_id );
	}

	/**
	 * Whether this site is a staging copy (Subscriptions doesn't take automatic payments there).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	private function is_staging(): bool {
		return class_exists( 'WCS_Staging' ) && \WCS_Staging::is_duplicate_site();
	}

	/**
	 * The auto-renew toggle: its state and whether it can be used, or null when Subscriptions doesn't
	 * offer it for this subscription.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array{enabled: bool, can_toggle: bool, staging: bool}|null
	 */
	private function auto_renew( WC_Subscription $subscription ): ?array {
		if ( ! $this->can_toggle_auto_renew( $subscription, get_current_user_id() ) ) {
			return null;
		}

		$enabled = ! $subscription->is_manual();
		$staging = ! $enabled && $this->is_staging();

		return array(
			'enabled'    => $enabled,
			'can_toggle' => ! $staging,
			'staging'    => $staging,
		);
	}

	/**
	 * Dates of the details table: start, last order, next payment, end and trial end (filterable by
	 * plugins through the Subscriptions filter), the ones that are set.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array<int, array{key: string, label: string, date: array}>
	 */
	private function dates( WC_Subscription $subscription ): array {
		/** This filter is documented in woocommerce-subscriptions/templates/myaccount/subscription-details.php. */
		$types = (array) apply_filters( 'wcs_subscription_details_table_dates_to_display', array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook, so its customizations apply to the panel too.
			'start_date'              => __( 'Start date', 'wc-account-genius' ),
			'last_order_date_created' => __( 'Last order date', 'wc-account-genius' ),
			'next_payment'            => __( 'Next payment date', 'wc-account-genius' ),
			'end'                     => __( 'End date', 'wc-account-genius' ),
			'trial_end'               => __( 'Trial end date', 'wc-account-genius' ),
		), $subscription );

		$dates = array();

		foreach ( $types as $type => $label ) {
			$date = $subscription->get_date( (string) $type ) ? $this->date( $subscription, (string) $type ) : null;

			if ( null !== $date ) {
				$dates[] = array(
					'key'   => (string) $type,
					'label' => Formatter::text( (string) $label ),
					'date'  => $date,
				);
			}
		}

		return $dates;
	}

	/**
	 * Actions on an item: switch it (upgrade or downgrade) and remove it, when Subscriptions allows.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription       $subscription Subscription.
	 * @param int                   $item_id Item id.
	 * @param WC_Order_Item_Product $item Item.
	 * @param bool                  $removal Whether items of this subscription can be removed.
	 * @return array<int, array{id: string, label: string, url: string, confirm: string}>
	 */
	private function item_actions( WC_Subscription $subscription, int $item_id, WC_Order_Item_Product $item, bool $removal ): array {
		$actions = array();

		if ( class_exists( 'WC_Subscriptions_Switcher' ) && \WC_Subscriptions_Switcher::can_item_be_switched_by_user( $item, $subscription ) ) {
			/** This filter is documented in woocommerce-subscriptions/includes/switching/class-wc-subscriptions-switcher.php. */
			$label = apply_filters( 'woocommerce_subscriptions_switch_link_text', get_option( 'woocommerce_subscriptions_switch_button_text', __( 'Upgrade or downgrade', 'wc-account-genius' ) ), $item_id, $item, $subscription ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook.

			$actions[] = array(
				'id'      => 'switch',
				'label'   => Formatter::text( (string) $label ),
				'url'     => $this->link( (string) \WC_Subscriptions_Switcher::get_switch_url( $item_id, $item, $subscription ), $subscription ),
				'confirm' => '',
			);
		}

		if ( $removal && function_exists( 'wcs_can_item_be_removed' ) && wcs_can_item_be_removed( $item, $subscription ) && class_exists( 'WCS_Remove_Item' ) ) {
			$product = $item->get_product();

			/** This filter is documented in woocommerce-subscriptions/templates/myaccount/subscription-totals-table.php. */
			$confirm = apply_filters( 'woocommerce_subscriptions_order_item_remove_confirmation_text', __( 'Are you sure you want to remove this item from your subscription?', 'wc-account-genius' ), $item, $product, $subscription ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook.

			$actions[] = array(
				'id'      => 'remove',
				'label'   => __( 'Remove', 'wc-account-genius' ),
				'url'     => $this->link( (string) \WCS_Remove_Item::get_remove_url( $subscription->get_id(), $item_id ), $subscription ),
				'confirm' => Formatter::text( (string) $confirm ),
			);
		}

		return $actions;
	}

	/**
	 * Notes the store sent the customer about the subscription, newest first.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array<int, array{id: int, date: array, content: string}>
	 */
	private function notes( WC_Subscription $subscription ): array {
		$notes = array();

		foreach ( (array) $subscription->get_customer_order_notes() as $note ) {
			$notes[] = array(
				'id'      => (int) $note->comment_ID,
				'date'    => array(
					'iso'       => mysql2date( DATE_ATOM, $note->comment_date_gmt . ' +0000' ),
					'formatted' => date_i18n( (string) get_option( 'date_format' ), strtotime( $note->comment_date ) ),
				),
				'content' => wp_strip_all_tags( wptexturize( $note->comment_content ) ),
			);
		}

		return $notes;
	}

	/**
	 * Downloadable files of the subscription: its items' files and, with Subscriptions' downloads
	 * feature, the products linked to it, as on the Subscriptions page.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array{0: array[], 1: bool} Downloads, and whether there are more than shown.
	 */
	private function downloads( WC_Subscription $subscription ): array {
		if ( ! $subscription->is_download_permitted() ) {
			return array( array(), false );
		}

		$downloads = array_values( (array) $subscription->get_downloadable_items() );
		$total     = 0;

		if ( class_exists( 'WC_Subscription_Downloads_Settings' ) && class_exists( 'WC_Subscription_Downloads' ) && \WC_Subscription_Downloads_Settings::is_enabled() ) {
			/** This filter is documented in woocommerce-subscriptions/includes/core/class-wcs-template-loader.php. */
			$limit  = apply_filters( 'woocommerce_subscriptions_downloads_display_limit', 10, $subscription ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook.
			$linked = (array) \WC_Subscription_Downloads::get_subscription_linked_downloads( $subscription, is_int( $limit ) ? $limit : 10 );
			$total  = (int) ( $linked['total_products'] ?? 0 );
			$seen   = array_map( fn( $download ) => $download['product_id'] . '_' . $download['download_id'], $downloads );

			foreach ( (array) ( $linked['downloads'] ?? array() ) as $download ) {
				$key = $download['product_id'] . '_' . $download['download_id'];

				if ( ! in_array( $key, $seen, true ) ) {
					$downloads[] = $download;
					$seen[]      = $key;
				}
			}
		}

		return array( array_map( array( Downloads_Service::class, 'shape' ), $downloads ), $total > count( $downloads ) );
	}

	/**
	 * Orders of the subscription (initial order, renewals and plan changes), newest first, each with
	 * how it relates to the subscription.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array{0: array[], 1: int} Orders shown, and how many there are.
	 */
	private function related_orders( WC_Subscription $subscription ): array {
		$ids = array_map( 'intval', (array) $subscription->get_related_orders( 'ids', array( 'parent', 'renewal', 'switch' ) ) );

		rsort( $ids );

		$related = array();

		foreach ( array_slice( $ids, 0, self::RELATED_ORDERS_LIMIT ) as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( $order instanceof WC_Order ) {
				$related[] = array_merge( $this->orders->summary( $order ), array( 'relation' => $this->relation( $subscription, $order ) ) );
			}
		}

		return array( $related, count( $ids ) );
	}

	/**
	 * How an order relates to a subscription.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @param WC_Order        $order Order.
	 * @return array{key: string, label: string}
	 */
	private function relation( WC_Subscription $subscription, WC_Order $order ): array {
		if ( $order->get_id() === (int) $subscription->get_parent_id() ) {
			return array( 'key' => 'parent', 'label' => __( 'Initial order', 'wc-account-genius' ) );
		}

		if ( function_exists( 'wcs_order_contains_switch' ) && wcs_order_contains_switch( $order ) ) {
			return array( 'key' => 'switch', 'label' => __( 'Plan change', 'wc-account-genius' ) );
		}

		if ( function_exists( 'wcs_order_contains_resubscribe' ) && wcs_order_contains_resubscribe( $order ) ) {
			return array( 'key' => 'resubscribe', 'label' => __( 'Resubscription', 'wc-account-genius' ) );
		}

		if ( $order->get_meta( '_subscription_renewal_early' ) ) {
			return array( 'key' => 'early_renewal', 'label' => __( 'Early renewal', 'wc-account-genius' ) );
		}

		return array( 'key' => 'renewal', 'label' => __( 'Renewal', 'wc-account-genius' ) );
	}

	/**
	 * What renewing early through the panel dialog would charge, and the links that do it: `pay_url`
	 * pays now with the payment method on file (Subscriptions processes it with its own lock and
	 * nonce, then returns to the subscription), `checkout_url` renews through the checkout. Null when
	 * the store doesn't offer early renewal in a dialog for this subscription; the "Renew now" action
	 * then goes to the checkout.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array|null
	 */
	private function early_renewal( WC_Subscription $subscription ): ?array {
		if (
			! class_exists( 'WCS_Early_Renewal_Modal_Handler' )
			|| ! class_exists( 'WCS_Early_Renewal_Manager' )
			|| ! function_exists( 'wcs_get_early_renewal_url' )
			|| 'recipient' === ( $this->gift( $subscription )['role'] ?? '' )
			|| ! \WCS_Early_Renewal_Modal_Handler::can_user_renew_early_via_modal( $subscription )
		) {
			return null;
		}

		$totals = array();

		foreach ( $subscription->get_order_item_totals() as $key => $total ) {
			$totals[] = array(
				'key'   => (string) $key,
				'label' => 'payment_method' === $key ? __( 'Payment:', 'wc-account-genius' ) : Formatter::text( (string) $total['label'] ),
				'value' => Formatter::text( (string) $total['value'] ),
			);
		}

		$changes = (array) \WCS_Early_Renewal_Manager::get_dates_to_update( $subscription );
		$next    = null;

		if ( ! empty( $changes['next_payment'] ) ) {
			$date = new WC_DateTime( (string) $changes['next_payment'], new DateTimeZone( 'UTC' ) );

			$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

			$next = Formatter::date( $date );
		}

		return array(
			'pay_url'      => add_query_arg( array(
				'subscription_id'       => $subscription->get_id(),
				'process_early_renewal' => true,
				'wcs_nonce'             => wp_create_nonce( \WCS_Early_Renewal_Modal_Handler::get_nonce_action( $subscription ) ),
			), $this->view_url( $subscription ) ),
			'checkout_url' => (string) wcs_get_early_renewal_url( $subscription ),
			'totals'       => $totals,
			'next_payment' => $next,
			'payment'      => Formatter::text( (string) $subscription->get_payment_method_to_display( 'customer' ) ),
		);
	}

	/**
	 * The other side of a gifted subscription: the recipient for the purchaser, the purchaser for the
	 * recipient. Null when it isn't a gift.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array{role: string, name: string}|null
	 */
	private function gift( WC_Subscription $subscription ): ?array {
		if ( ! class_exists( 'WCS_Gifting' ) || ! \WCS_Gifting::is_gifted_subscription( $subscription ) ) {
			return null;
		}

		$recipient = (int) \WCS_Gifting::get_recipient_user( $subscription );
		$customer  = (int) $subscription->get_user_id();
		$current   = get_current_user_id();

		if ( $current === $recipient && $current !== $customer ) {
			return array( 'role' => 'recipient', 'name' => Formatter::text( (string) \WCS_Gifting::get_user_display_name( $customer, true ) ) );
		}

		return array( 'role' => 'purchaser', 'name' => Formatter::text( (string) \WCS_Gifting::get_user_display_name( $recipient, true ) ) );
	}

	/**
	 * Actions Subscriptions offers to the customer (each a link it processes and redirects back from),
	 * with the confirmation the panel asks before the ones that end or pause the subscription.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return array<int, array{id: string, label: string, url: string, confirm: string}>
	 */
	private function actions( WC_Subscription $subscription ): array {
		if ( ! function_exists( 'wcs_get_all_user_actions_for_subscription' ) ) {
			return array();
		}

		$confirmations = self::confirmations();
		$actions       = array();

		foreach ( (array) wcs_get_all_user_actions_for_subscription( $subscription, get_current_user_id() ) as $id => $action ) {
			if ( empty( $action['url'] ) ) {
				continue;
			}

			$actions[] = array(
				'id'      => (string) $id,
				'label'   => Formatter::text( (string) ( $action['name'] ?? $id ) ),
				'url'     => $this->link( (string) $action['url'], $subscription ),
				'confirm' => (string) ( $confirmations[ $id ] ?? '' ),
			);
		}

		return $actions;
	}

	/**
	 * An action link as the browser should follow it. Subscriptions escapes its links for HTML
	 * (`wp_nonce_url()`), and builds some on the current URL, which during a REST request is the API
	 * route (or nothing at all, from the command line): those get the subscription page as their
	 * base instead (Subscriptions processes them on any front-end URL and redirects back to the
	 * subscription).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string          $url Link from Subscriptions.
	 * @param WC_Subscription $subscription Subscription.
	 * @return string
	 */
	private function link( string $url, WC_Subscription $subscription ): string {
		$url   = html_entity_decode( $url, ENT_QUOTES, 'UTF-8' );
		$parts = wp_parse_url( $url );
		$path  = (string) ( $parts['path'] ?? '' );
		$query = array();

		wp_parse_str( (string) ( $parts['query'] ?? '' ), $query );

		$rest_path = (string) wp_parse_url( rest_url(), PHP_URL_PATH );
		$on_rest   = isset( $query['rest_route'] ) || ( '' !== $rest_path && '/' !== $rest_path && str_starts_with( trailingslashit( $path ), trailingslashit( $rest_path ) ) );

		if ( ! $on_rest && ( isset( $parts['host'] ) || str_starts_with( $path, '/' ) ) ) {
			return $url;
		}

		unset( $query['rest_route'] );

		return add_query_arg( array_map( fn( $value ) => is_array( $value ) ? $value : rawurlencode( (string) $value ), $query ), $this->view_url( $subscription ) );
	}

	/**
	 * The subscription's page in My Account on this site, built like Subscriptions builds its early
	 * renewal link. Not `get_view_order_url()`: headless setups point that at another front end, and
	 * the links built on it must reach the site that processes them.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @return string
	 */
	private function view_url( WC_Subscription $subscription ): string {
		return (string) wc_get_endpoint_url( 'view-subscription', (string) $subscription->get_id(), (string) get_permalink( wc_get_page_id( 'myaccount' ) ) );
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
