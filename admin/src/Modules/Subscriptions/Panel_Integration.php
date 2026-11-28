<?php

namespace MeuMouse\Account_Genius\Modules\Subscriptions;

use MeuMouse\Account_Genius\Customer\Payment_Methods_Service;
use WC_Order;
use WC_Payment_Token;
use WC_Payment_Tokens;
use WC_Subscription;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Subscriptions in the rest of the panel: the subscriptions of an order, addresses that
 * update the subscriptions, saved cards that renew them, notifications and search.
 *
 * WooCommerce Subscriptions does the same on the classic My Account pages, but reads the posted form
 * and the query of the page (`_wcsnonce`, `update_all_subscriptions_addresses`,
 * `delete_subscription_token`…), which the panel's REST requests don't carry: its handlers return
 * early there, and this class does their work through the panel's hooks, with the same rules and
 * the same filters.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Subscriptions
 * @author MeuMouse.com
 */
class Panel_Integration {

	/**
	 * Option key of the address forms that updates every subscription.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const UPDATE_ALL_OPTION = 'update_all_subscriptions';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Subscriptions_Service   $subscriptions Subscriptions.
	 * @param Payment_Methods_Service $payment_methods Saved payment methods.
	 */
	public function __construct( private Subscriptions_Service $subscriptions, private Payment_Methods_Service $payment_methods ) {}

	/**
	 * Hook into the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'Account_Genius/Orders/Detail', array( $this, 'order_subscriptions' ), 10, 2 );

		add_filter( 'Account_Genius/Address/Response', array( $this, 'address_form' ), 10, 4 );
		add_action( 'Account_Genius/Address/Saved', array( $this, 'address_saved' ), 10, 5 );

		add_filter( 'Account_Genius/Payment_Methods/Method', array( $this, 'payment_method' ), 10, 2 );
		add_filter( 'Account_Genius/Payment_Methods/Can_Delete', array( $this, 'can_delete_payment_method' ), 10, 3 );
		add_action( 'Account_Genius/Payment_Methods/Deleted', array( $this, 'payment_method_deleted' ), 10, 2 );

		add_action( 'woocommerce_subscription_status_updated', array( $this, 'notify_status' ), 10, 3 );
		add_action( 'woocommerce_subscription_renewal_payment_failed', array( $this, 'notify_failed_renewal' ), 10, 2 );
		add_filter( 'Account_Genius/Notifications/Customer_Note', array( $this, 'note_notification' ), 10, 2 );

		add_filter( 'Account_Genius/Search/Results', array( $this, 'search' ), 10, 3 );
	}

	/**
	 * The subscriptions an order created, renewed or changed, in the order detail.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|mixed $detail Order detail.
	 * @param WC_Order    $order Order.
	 * @return array
	 */
	public function order_subscriptions( $detail, $order ): array {
		$detail = (array) $detail;

		$detail['subscriptions'] = array();

		if ( ! $order instanceof WC_Order || ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return $detail;
		}

		$user_id = get_current_user_id();

		foreach ( (array) wcs_get_subscriptions_for_order( $order, array( 'order_type' => 'any' ) ) as $subscription ) {
			if ( $subscription instanceof WC_Subscription && ! is_wp_error( $this->subscriptions->owned( $user_id, $subscription->get_id() ) ) ) {
				$detail['subscriptions'][] = $this->subscriptions->summary( $subscription );
			}
		}

		return $detail;
	}

	/**
	 * Address forms: opened from a subscription ("Change address"), the form shows the subscription's
	 * address and saving updates it and the default address; opened from the addresses page by a
	 * subscriber, it offers to update every active subscription too.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|mixed $address Address form.
	 * @param int         $user_id Customer.
	 * @param string      $type billing or shipping.
	 * @param array       $context Context of the form.
	 * @return array
	 */
	public function address_form( $address, $user_id, $type, $context ): array {
		$address = (array) $address;
		$user_id = (int) $user_id;
		$type    = (string) $type;
		$context = (array) $context;

		if ( ! function_exists( 'wcs_user_has_subscription' ) || ! wcs_user_has_subscription( $user_id ) ) {
			return $address;
		}

		$subscription = $this->editable_subscription( (int) ( $context['subscription'] ?? 0 ), $user_id, $type );

		if ( $subscription instanceof WC_Subscription ) {
			$address['return_to'] = array( 'endpoint' => 'view-subscription', 'value' => (string) $subscription->get_id() );

			if ( ! empty( $context['saved'] ) ) {
				return $address;
			}

			foreach ( (array) ( $address['fields'] ?? array() ) as $index => $field ) {
				$getter = 'get_' . ( $field['key'] ?? '' );

				if ( is_callable( array( $subscription, $getter ) ) ) {
					$address['fields'][ $index ]['value'] = (string) $subscription->$getter();
				}
			}

			$address['notice'] = 'billing' === $type
				/* translators: %s: subscription number */
				? sprintf( __( 'Both the billing address of subscription #%s and your default billing address for future purchases will be updated.', 'wc-account-genius' ), $subscription->get_order_number() )
				/* translators: %s: subscription number */
				: sprintf( __( 'Both the shipping address of subscription #%s and your default shipping address for future purchases will be updated.', 'wc-account-genius' ), $subscription->get_order_number() );

			return $address;
		}

		/** This filter is documented in woocommerce-subscriptions/includes/core/class-wc-subscriptions-addresses.php. */
		$checked = (bool) apply_filters( 'wcs_update_all_subscriptions_addresses_checked', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook.

		$address['options'][] = array(
			'key'     => self::UPDATE_ALL_OPTION,
			'label'   => 'billing' === $type
				? __( 'Update the billing address used for all future renewals of my active subscriptions', 'wc-account-genius' )
				: __( 'Update the shipping address used for all future renewals of my active subscriptions', 'wc-account-genius' ),
			'default' => $checked,
		);

		return $address;
	}

	/**
	 * After an address was saved: update the subscription the form was opened from, or every active
	 * subscription when the customer asked for it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $type billing or shipping.
	 * @param array  $values Saved values keyed by field key.
	 * @param array  $context Context of the form.
	 * @param array  $options Checked options.
	 * @return void
	 */
	public function address_saved( $user_id, $type, $values, $context = array(), $options = array() ): void {
		$user_id = (int) $user_id;
		$type    = (string) $type;

		if ( ! in_array( $type, array( 'billing', 'shipping' ), true ) || ! function_exists( 'wcs_set_order_address' ) || ! function_exists( 'wcs_user_has_subscription' ) || ! wcs_user_has_subscription( $user_id ) ) {
			return;
		}

		$address = array();

		foreach ( (array) $values as $key => $value ) {
			if ( str_starts_with( (string) $key, $type . '_' ) ) {
				$address[ substr( (string) $key, strlen( $type ) + 1 ) ] = (string) $value;
			}
		}

		$note = 'billing' === $type
			? __( 'Billing address updated by the subscriber from their account page.', 'wc-account-genius' )
			: __( 'Shipping address updated by the subscriber from their account page.', 'wc-account-genius' );

		$single  = $this->editable_subscription( (int) ( ( (array) $context )['subscription'] ?? 0 ), $user_id, $type );
		$targets = array();

		if ( $single instanceof WC_Subscription ) {
			$targets = array( $single );
		} elseif ( ! empty( ( (array) $options )[ self::UPDATE_ALL_OPTION ] ) ) {
			$targets = array_filter(
				$this->subscriptions->subscriptions( $user_id ),
				fn( WC_Subscription $subscription ) => $subscription->has_status( array( 'active', 'on-hold' ) ) && $this->can_edit_address( $subscription, $user_id, $type )
			);
		}

		foreach ( $targets as $subscription ) {
			wcs_set_order_address( $subscription, $address, $type );
			$subscription->add_order_note( $note );
			$subscription->save();
		}
	}

	/**
	 * A saved card in the panel: how many subscriptions renew with it and with the customer's other
	 * cards of its gateway, and whether it can be deleted.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|mixed      $method Payment method.
	 * @param WC_Payment_Token $token Token.
	 * @return array
	 */
	public function payment_method( $method, $token ): array {
		$method = (array) $method;

		if ( ! $token instanceof WC_Payment_Token || ! class_exists( 'WCS_Payment_Tokens' ) ) {
			return $method;
		}

		$count     = count( \WCS_Payment_Tokens::get_subscriptions_from_token( $token ) );
		$elsewhere = 0;

		foreach ( \WCS_Payment_Tokens::get_customer_tokens( $token->get_user_id(), $token->get_gateway_id() ) as $other ) {
			if ( $other instanceof WC_Payment_Token && $other->get_id() !== $token->get_id() ) {
				$elsewhere += count( \WCS_Payment_Tokens::get_subscriptions_from_token( $other ) );
			}
		}

		$refusal = $this->deletion_refusal( $token, $count );
		$warning = '';

		if ( $count > 0 && null === $refusal ) {
			$alternative = \WCS_Payment_Tokens::get_customers_alternative_token( $token );

			$warning = $alternative instanceof WC_Payment_Token
				/* translators: 1: number of subscriptions, 2: the other payment method (e.g. "Visa ending in 4242") */
				? sprintf( _n( '%1$d subscription renews with this payment method. It will renew with your %2$s from now on.', '%1$d subscriptions renew with this payment method. They will renew with your %2$s from now on.', $count, 'wc-account-genius' ), $count, $alternative->get_display_name() )
				/* translators: %d: number of subscriptions */
				: sprintf( _n( '%d subscription renews with this payment method and will need a new one.', '%d subscriptions renew with this payment method and will need a new one.', $count, 'wc-account-genius' ), $count );
		}

		$method['subscriptions']           = $count;
		$method['subscriptions_elsewhere'] = $elsewhere;
		$method['can_delete']              = null === $refusal;
		$method['delete_warning']          = null === $refusal ? $warning : $refusal->get_error_message();

		return $method;
	}

	/**
	 * Refuse to delete a card that renews subscriptions when the customer has no other card of its
	 * gateway to renew them with (as Subscriptions does on the classic page).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param true|WP_Error    $allowed Whether deleting is allowed so far.
	 * @param WC_Payment_Token $token Token.
	 * @param int              $user_id Customer.
	 * @return true|WP_Error
	 */
	public function can_delete_payment_method( $allowed, $token, $user_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- filter signature.
		if ( is_wp_error( $allowed ) || ! $token instanceof WC_Payment_Token || ! class_exists( 'WCS_Payment_Tokens' ) ) {
			return $allowed;
		}

		return $this->deletion_refusal( $token, count( \WCS_Payment_Tokens::get_subscriptions_from_token( $token ) ) ) ?? $allowed;
	}

	/**
	 * A card that renewed subscriptions was deleted: move them to the customer's other card of the
	 * gateway and say so.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Payment_Token $token The deleted token.
	 * @param int              $user_id Customer.
	 * @return void
	 */
	public function payment_method_deleted( $token, $user_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- action signature.
		if ( ! $token instanceof WC_Payment_Token || ! class_exists( 'WCS_Payment_Tokens' ) ) {
			return;
		}

		$subscriptions = array_filter( (array) \WCS_Payment_Tokens::get_subscriptions_from_token( $token ) );

		if ( empty( $subscriptions ) ) {
			return;
		}

		WC()->payment_gateways();

		$new_token = \WCS_Payment_Tokens::get_customers_alternative_token( $token );

		if ( ! $new_token instanceof WC_Payment_Token ) {
			wc_add_notice( __( 'The deleted payment method was used for automatic subscription payments, and there is no other saved payment method to renew them with. Change the payment method of your subscriptions to avoid failed renewals.', 'wc-account-genius' ), 'error' );

			return;
		}

		foreach ( $subscriptions as $subscription ) {
			if ( $subscription instanceof WC_Subscription && \WCS_Payment_Tokens::update_subscription_token( $subscription, $new_token, $token ) ) {
				/* translators: 1: deleted token, 2: new token */
				$subscription->add_order_note( sprintf( __( 'Payment method meta updated after customer deleted a token from their My Account page. Payment meta changed from %1$s to %2$s', 'wc-account-genius' ), $token->get_token(), $new_token->get_token() ) );
			}
		}

		/* translators: %s: the payment method now used (e.g. "Visa ending in 4242") */
		wc_add_notice( sprintf( __( 'The deleted payment method was used for automatic subscription payments. Your subscriptions now renew with your %s.', 'wc-account-genius' ), $new_token->get_display_name() ), 'notice' );
	}

	/**
	 * Move the subscriptions that renew with the customer's other cards of a gateway to one card (the
	 * "update my subscriptions" offer after a card becomes the default).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @param int $token_id Card to renew with.
	 * @return array|WP_Error The payment methods with a notice.
	 */
	public function use_for_subscriptions( int $user_id, int $token_id ): array|WP_Error {
		$token = WC_Payment_Tokens::get( $token_id );

		if ( ! $token instanceof WC_Payment_Token || $token->get_user_id() !== $user_id || ! class_exists( 'WCS_Payment_Tokens' ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Payment method not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		WC()->payment_gateways();

		$updated = 0;
		$tokens  = \WCS_Payment_Tokens::get_customer_tokens( $user_id, $token->get_gateway_id() );

		unset( $tokens[ $token_id ] );

		foreach ( $tokens as $old_token ) {
			foreach ( (array) \WCS_Payment_Tokens::get_subscriptions_from_token( $old_token ) as $subscription ) {
				if ( $subscription instanceof WC_Subscription && \WCS_Payment_Tokens::update_subscription_token( $subscription, $token, $old_token ) ) {
					/* translators: 1: previous token, 2: new token */
					$subscription->add_order_note( sprintf( __( 'Payment method meta updated after customer changed their default token and opted to update their subscriptions. Payment meta changed from %1$s to %2$s', 'wc-account-genius' ), $old_token->get_token(), $token->get_token() ) );
					++$updated;
				}
			}
		}

		$list = $this->payment_methods->list( $user_id );

		$list['notices'] = array(
			array(
				'tone'    => 'success',
				/* translators: 1: number of subscriptions, 2: payment method (e.g. "Visa ending in 4242") */
				'message' => sprintf( _n( '%1$d subscription now renews with your %2$s.', '%1$d subscriptions now renew with your %2$s.', $updated, 'wc-account-genius' ), $updated, $token->get_display_name() ),
			),
		);

		return $list;
	}

	/**
	 * Notify the customer when a subscription changes status (not while it is being created).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription|mixed $subscription Subscription.
	 * @param string                $to New status.
	 * @param string                $from Previous status.
	 * @return void
	 */
	public function notify_status( $subscription, $to, $from ): void {
		if ( ! $subscription instanceof WC_Subscription || in_array( (string) $from, array( '', 'pending', 'draft', 'auto-draft' ), true ) || in_array( (string) $to, array( 'pending', 'switched', 'trash' ), true ) ) {
			return;
		}

		$tones = array(
			'active'         => 'success',
			'on-hold'        => 'warning',
			'pending-cancel' => 'warning',
			'cancelled'      => 'danger',
			'expired'        => 'neutral',
		);

		do_action( 'Account_Genius/Notifications/Push', (int) $subscription->get_user_id(), array(
			'type'  => 'subscription_status',
			/* translators: 1: subscription number, 2: status */
			'title' => sprintf( __( 'Subscription #%1$s is now %2$s', 'wc-account-genius' ), $subscription->get_order_number(), mb_strtolower( (string) wcs_get_subscription_status_name( (string) $to ) ) ),
			'url'   => $subscription->get_view_order_url(),
			'icon'  => 'repeat',
			'tone'  => $tones[ (string) $to ] ?? 'info',
		) );
	}

	/**
	 * Notify the customer when a renewal payment fails, with the link to pay it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription|mixed $subscription Subscription.
	 * @param WC_Order|mixed        $order Renewal order.
	 * @return void
	 */
	public function notify_failed_renewal( $subscription, $order ): void {
		if ( ! $subscription instanceof WC_Subscription ) {
			return;
		}

		$pay = $order instanceof WC_Order && $order->needs_payment() ? $order->get_checkout_payment_url() : '';

		do_action( 'Account_Genius/Notifications/Push', (int) $subscription->get_user_id(), array(
			'type'  => 'subscription_renewal_failed',
			/* translators: %s: subscription number */
			'title' => sprintf( __( 'The renewal payment of subscription #%s failed', 'wc-account-genius' ), $subscription->get_order_number() ),
			'text'  => '' !== $pay ? __( 'Pay the renewal order to keep your subscription active.', 'wc-account-genius' ) : '',
			'url'   => '' !== $pay ? $pay : $subscription->get_view_order_url(),
			'icon'  => 'credit-card',
			'tone'  => 'danger',
		) );
	}

	/**
	 * A note the store sent about a subscription says "subscription", not "order".
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|mixed $notification Notification.
	 * @param WC_Order    $order Order or subscription.
	 * @return array
	 */
	public function note_notification( $notification, $order ): array {
		$notification = (array) $notification;

		if ( $order instanceof WC_Subscription ) {
			$notification['type'] = 'subscription_note';
			/* translators: %s: subscription number */
			$notification['title'] = sprintf( __( 'New update on subscription #%s', 'wc-account-genius' ), $order->get_order_number() );
			$notification['icon']  = 'repeat';
		}

		return $notification;
	}

	/**
	 * Subscriptions whose number or products match the search.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|mixed $results Search results.
	 * @param string      $term Search term.
	 * @param int         $user_id Customer.
	 * @return array
	 */
	public function search( $results, $term, $user_id ): array {
		$results = (array) $results;
		$needle  = mb_strtolower( ltrim( trim( (string) $term ), '#' ) );
		$found   = array();

		foreach ( $this->subscriptions->subscriptions( (int) $user_id ) as $subscription ) {
			$haystack = (string) $subscription->get_order_number();

			foreach ( $subscription->get_items() as $item ) {
				$haystack .= ' ' . $item->get_name();
			}

			if ( '' !== $needle && str_contains( mb_strtolower( $haystack ), $needle ) ) {
				$found[] = $this->subscriptions->summary( $subscription );
			}

			if ( count( $found ) >= 5 ) {
				break;
			}
		}

		$results['subscriptions'] = $found;

		return $results;
	}

	/**
	 * Why a card can't be deleted (it renews subscriptions and the customer has no other card of its
	 * gateway), or null when it can.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Payment_Token $token Token.
	 * @param int              $count Subscriptions that renew with it.
	 * @return WP_Error|null
	 */
	private function deletion_refusal( WC_Payment_Token $token, int $count ): ?WP_Error {
		/** This filter is documented in woocommerce-subscriptions/includes/core/class-wcs-my-account-payment-methods.php. */
		if ( 0 === $count || \WCS_Payment_Tokens::customer_has_alternative_token( $token ) || apply_filters( 'wc_subscriptions_allow_subscription_token_deletion', false, $token ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook.
			return null;
		}

		$message = count( \WCS_Payment_Tokens::get_customer_tokens( $token->get_user_id(), $token->get_gateway_id() ) ) > 2
			? __( 'This payment method can\'t be deleted because it renews a subscription automatically. Make another payment method the default first.', 'wc-account-genius' )
			: __( 'This payment method can\'t be deleted because it renews a subscription automatically. Add another payment method first.', 'wc-account-genius' );

		return new WP_Error( 'account_genius_payment_method_in_use', $message, array( 'status' => 409 ) );
	}

	/**
	 * The subscription an address form was opened from, when the customer may edit its address.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $id Subscription id (0 for none).
	 * @param int    $user_id Customer.
	 * @param string $type billing or shipping.
	 * @return WC_Subscription|null
	 */
	private function editable_subscription( int $id, int $user_id, string $type ): ?WC_Subscription {
		$subscription = $id > 0 && function_exists( 'wcs_get_subscription' ) ? wcs_get_subscription( $id ) : null;

		return $subscription instanceof WC_Subscription && $this->can_edit_address( $subscription, $user_id, $type ) ? $subscription : null;
	}

	/**
	 * Whether a customer may edit an address of a subscription: the subscriber for both, a gift
	 * recipient for the shipping address (Subscriptions' rule and filter).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Subscription $subscription Subscription.
	 * @param int             $user_id Customer.
	 * @param string          $type billing or shipping.
	 * @return bool
	 */
	private function can_edit_address( WC_Subscription $subscription, int $user_id, string $type ): bool {
		if ( $user_id <= 0 || ( 'shipping' !== $type && (int) $subscription->get_user_id() !== $user_id ) ) {
			return false;
		}

		/** This filter is documented in woocommerce-subscriptions/includes/core/class-wc-subscriptions-addresses.php. */
		return (bool) apply_filters( 'woocommerce_subscriptions_can_user_edit_subscription_address', user_can( $user_id, 'view_order', $subscription->get_id() ), $subscription, $user_id, $type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Subscriptions hook.
	}
}
