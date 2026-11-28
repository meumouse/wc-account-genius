<?php

namespace MeuMouse\Account_Genius\Customer;

use MeuMouse\Account_Genius\Settings\Repository;
use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Notifications of the customer panel (the bell in the top bar): order status changes, notes the
 * store sends about an order, and whatever add-ons push through `Account_Genius/Notifications/Push`.
 *
 * Stored in user meta, newest first, capped at LIMIT per customer: no table to create or migrate.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Notifications_Service {

	/**
	 * User meta key.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const META_KEY = 'account_genius_notifications';

	/**
	 * Notifications kept per customer.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const LIMIT = 50;

	/**
	 * Tones a notification may have.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const TONES = array( 'neutral', 'info', 'success', 'warning', 'danger' );

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository $settings Settings.
	 */
	public function __construct( private Repository $settings ) {}

	/**
	 * Record notifications from WooCommerce events and add-ons.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 10, 4 );
		add_action( 'woocommerce_new_customer_note', array( $this, 'on_customer_note' ) );

		/**
		 * Push a notification to a customer: `do_action( 'Account_Genius/Notifications/Push', $user_id,
		 * array( 'title' => …, 'text' => …, 'url' => …, 'icon' => 'gift', 'tone' => 'success' ) )`.
		 *
		 * @since 3.0.0
		 * @param int   $user_id Customer.
		 * @param array $notification Title, text, url, icon (Boxicons name) and tone.
		 */
		add_action( 'Account_Genius/Notifications/Push', fn( $user_id, $notification = array() ) => $this->push( (int) $user_id, (array) $notification ), 10, 2 );
	}

	/**
	 * Whether notifications are recorded (General setting).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function enabled(): bool {
		return false !== $this->settings->get( 'general', 'notifications', true );
	}

	/**
	 * Add a notification for a customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id Customer.
	 * @param array $data Title (required), text, url, icon, tone, type.
	 * @return array|null The notification, or null when disabled or invalid.
	 */
	public function push( int $user_id, array $data ): ?array {
		$title = sanitize_text_field( (string) ( $data['title'] ?? '' ) );

		if ( $user_id <= 0 || '' === $title || ! $this->enabled() ) {
			return null;
		}

		$notification = array(
			'id'    => strtolower( wp_generate_password( 12, false ) ),
			'type'  => sanitize_key( (string) ( $data['type'] ?? 'custom' ) ),
			'title' => mb_substr( $title, 0, 200 ),
			'text'  => mb_substr( sanitize_textarea_field( (string) ( $data['text'] ?? '' ) ), 0, 500 ),
			'url'   => esc_url_raw( (string) ( $data['url'] ?? '' ) ),
			'icon'  => sanitize_key( (string) ( $data['icon'] ?? 'bell' ) ),
			'tone'  => in_array( $data['tone'] ?? '', self::TONES, true ) ? (string) $data['tone'] : 'info',
			'time'  => time(),
			'read'  => false,
		);

		$items = array_slice( array_merge( array( $notification ), $this->stored( $user_id ) ), 0, self::LIMIT );

		update_user_meta( $user_id, self::META_KEY, $items );

		return $notification;
	}

	/**
	 * Notifications of a customer, newest first, with their dates, and the unread count.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array{items: array[], unread: int}
	 */
	public function list( int $user_id ): array {
		$items = array_map( function( $item ) {
			$time = (int) $item['time'];

			unset( $item['time'] );

			return array_merge( $item, array(
				'date' => array(
					'iso'       => gmdate( DATE_ATOM, $time ),
					'formatted' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ),
					/* translators: %s: time difference, e.g. "5 mins" */
					'relative'  => sprintf( __( '%s ago', 'wc-account-genius' ), human_time_diff( $time ) ),
				),
			) );
		}, $this->stored( $user_id ) );

		return array(
			'items'  => $items,
			'unread' => count( array_filter( $items, fn( $item ) => ! $item['read'] ) ),
		);
	}

	/**
	 * Mark one notification (or all of them, with an empty id) as read.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $id Notification id; '' for all.
	 * @return bool Whether something changed.
	 */
	public function mark_read( int $user_id, string $id = '' ): bool {
		$items   = $this->stored( $user_id );
		$changed = false;

		foreach ( $items as $index => $item ) {
			if ( ( '' === $id || $item['id'] === $id ) && ! $item['read'] ) {
				$items[ $index ]['read'] = true;
				$changed                 = true;
			}
		}

		if ( $changed ) {
			update_user_meta( $user_id, self::META_KEY, $items );
		}

		return $changed;
	}

	/**
	 * An order changed status: tell its customer (not for drafts and new unpaid orders).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int|mixed $order_id Order ID.
	 * @param string    $from Previous status.
	 * @param string    $to New status.
	 * @param mixed     $order Order.
	 * @return void
	 */
	public function on_status_changed( $order_id, $from, $to, $order = null ): void {
		$order = $order instanceof WC_Order ? $order : wc_get_order( (int) $order_id );

		if ( ! $order instanceof WC_Order || in_array( (string) $to, array( 'pending', 'checkout-draft' ), true ) ) {
			return;
		}

		$tones = array(
			'completed'  => 'success',
			'processing' => 'info',
			'on-hold'    => 'warning',
			'cancelled'  => 'danger',
			'refunded'   => 'warning',
			'failed'     => 'danger',
		);

		$this->push( (int) $order->get_customer_id(), array(
			'type'  => 'order_status',
			/* translators: 1: order number, 2: status */
			'title' => sprintf( __( 'Order #%1$s is now %2$s', 'wc-account-genius' ), $order->get_order_number(), mb_strtolower( wc_get_order_status_name( (string) $to ) ) ),
			'url'   => $order->get_view_order_url(),
			'icon'  => 'package',
			'tone'  => $tones[ (string) $to ] ?? 'info',
		) );
	}

	/**
	 * The store added a note for the customer to an order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|mixed $args Order ID and note (woocommerce_new_customer_note).
	 * @return void
	 */
	public function on_customer_note( $args ): void {
		$order = wc_get_order( (int) ( ( (array) $args )['order_id'] ?? 0 ) );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$notification = array(
			'type'  => 'order_note',
			/* translators: %s: order number */
			'title' => sprintf( __( 'New update on order #%s', 'wc-account-genius' ), $order->get_order_number() ),
			'text'  => wp_strip_all_tags( (string) ( ( (array) $args )['customer_note'] ?? '' ) ),
			'url'   => $order->get_view_order_url(),
			'icon'  => 'message',
			'tone'  => 'info',
		);

		/**
		 * Filter the notification of a note the store sent the customer. The order may be another
		 * order type (a subscription): modules adjust the title for theirs.
		 *
		 * @since 3.0.0
		 * @param array    $notification Title, text, url, icon, tone and type.
		 * @param WC_Order $order Order (or another order type).
		 */
		$notification = (array) apply_filters( 'Account_Genius/Notifications/Customer_Note', $notification, $order );

		$this->push( (int) $order->get_customer_id(), $notification );
	}

	/**
	 * Stored notifications (valid entries only).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array[]
	 */
	private function stored( int $user_id ): array {
		$items = get_user_meta( $user_id, self::META_KEY, true );

		return array_values( array_filter( is_array( $items ) ? $items : array(), fn( $item ) => is_array( $item ) && isset( $item['id'], $item['title'], $item['time'] ) ) );
	}
}
