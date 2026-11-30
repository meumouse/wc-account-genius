<?php

namespace MeuMouse\Account_Genius\Customer;

use MeuMouse\Account_Genius\Payments\Method_Types;
use WC_Payment_Token;
use WC_Payment_Tokens;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Saved payment methods (WooCommerce payment tokens) of the current customer.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Payment_Methods_Service {

	/**
	 * Saved methods plus whether a new one can be added (some gateway supports tokenization).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array{methods: array[], can_add: bool, add_url: string, add_options: array[], ui: array|null}
	 */
	public function list( int $user_id ): array {
		$methods = array();

		$views = function_exists( 'account_genius' ) && account_genius() ? account_genius()->container()->get( 'ui.views' ) : null;

		foreach ( WC_Payment_Tokens::get_customer_tokens( $user_id ) as $token ) {
			$method  = $this->shape( $token );
			$actions = $views ? $views->item_region( 'payment_methods.method.actions', array( 'user_id' => $user_id, 'token' => $token ) ) : null;

			if ( null !== $actions ) {
				$method['ui'] = array( 'actions' => $actions );
			}

			$methods[] = $method;
		}

		// Ways to add a method, one per gateway (Payments\Method_Types): a page or a component.
		$add_url = (string) wc_get_endpoint_url( 'add-payment-method', '', wc_get_page_permalink( 'myaccount' ) );
		$options = $this->types() ? $this->types()->add_options( $add_url ) : array();
		$can_add = array() !== $options;

		return array(
			'methods'     => $methods,
			'can_add'     => $can_add,
			'add_url'     => $can_add ? $add_url : '',
			'add_options' => $options,
			'ui'          => $views ? $views->payload( 'payment_methods', array( 'user_id' => $user_id ) ) : null,
		);
	}

	/**
	 * The payment method registry (null outside the plugin's container).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Method_Types|null
	 */
	private function types(): ?Method_Types {
		return function_exists( 'account_genius' ) && account_genius() ? account_genius()->container()->get( 'payments.types' ) : null;
	}

	/**
	 * Delete a method of the customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $token_id Token id.
	 * @return array|WP_Error The remaining methods (with `notices`), or the error a module returned.
	 */
	public function delete( int $user_id, int $token_id ): array|WP_Error {
		$token = $this->owned( $user_id, $token_id );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		/**
		 * Filter whether a saved payment method may be deleted: return a WP_Error to refuse (the
		 * Subscriptions module refuses a card that renews a subscription when there is no other).
		 *
		 * @since 3.0.0
		 * @param true|WP_Error    $allowed True to delete.
		 * @param WC_Payment_Token $token Token.
		 * @param int              $user_id Customer.
		 */
		$allowed = apply_filters( 'Account_Genius/Payment_Methods/Can_Delete', true, $token, $user_id );

		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		WC_Payment_Tokens::delete( $token_id );

		/**
		 * A saved payment method was deleted from the panel. Modules add WooCommerce notices here to
		 * tell the customer what else changed; the response carries them.
		 *
		 * @since 3.0.0
		 * @param WC_Payment_Token $token The deleted token.
		 * @param int              $user_id Customer.
		 */
		do_action( 'Account_Genius/Payment_Methods/Deleted', $token, $user_id );

		return array_merge( $this->list( $user_id ), array( 'notices' => Notices::take_all() ) );
	}

	/**
	 * Make a method the default one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $token_id Token id.
	 * @return array|WP_Error The methods.
	 */
	public function set_default( int $user_id, int $token_id ): array|WP_Error {
		$token = $this->owned( $user_id, $token_id );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		WC_Payment_Tokens::set_users_default( $user_id, $token_id );

		return array_merge( $this->list( $user_id ), array( 'notices' => Notices::take_all() ) );
	}

	/**
	 * The token when it belongs to the user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $token_id Token id.
	 * @return WC_Payment_Token|WP_Error
	 */
	private function owned( int $user_id, int $token_id ): WC_Payment_Token|WP_Error {
		$token = WC_Payment_Tokens::get( $token_id );

		if ( ! $token instanceof WC_Payment_Token || $token->get_user_id() !== $user_id ) {
			return new WP_Error( 'account_genius_not_found', __( 'Payment method not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $token;
	}

	/**
	 * Panel shape of a token.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Payment_Token $token Token.
	 * @return array
	 */
	private function shape( WC_Payment_Token $token ): array {
		$data    = $token->get_data();
		$gateway = WC()->payment_gateways()->payment_gateways()[ $token->get_gateway_id() ] ?? null;
		$expires = isset( $data['expiry_month'], $data['expiry_year'] ) && $data['expiry_year'] ? sprintf( '%02d/%s', (int) $data['expiry_month'], substr( (string) $data['expiry_year'], -2 ) ) : '';

		$method = array(
			'id'         => $token->get_id(),
			'type'       => $token->get_type(),
			'gateway'    => $gateway ? Formatter::text( (string) $gateway->get_title() ) : $token->get_gateway_id(),
			'label'      => Formatter::text( (string) $token->get_display_name() ),
			'brand'      => isset( $data['card_type'] ) ? (string) $data['card_type'] : '',
			'last4'      => isset( $data['last4'] ) ? (string) $data['last4'] : '',
			'expires'    => $expires,
			'is_default' => $token->is_default(),
		);

		// How the token type shows (card face or icon, details lines): Payments\Method_Types.
		if ( $this->types() ) {
			$method = array_merge( $method, $this->types()->describe( $token ) );
		}

		/**
		 * Filter a saved payment method in the panel. The Subscriptions module adds `subscriptions`
		 * (how many renew with it), `subscriptions_elsewhere` (how many renew with another card of the
		 * same gateway), `can_delete` and `delete_warning`.
		 *
		 * @since 3.0.0
		 * @param array            $method Payment method.
		 * @param WC_Payment_Token $token Token.
		 */
		return (array) apply_filters( 'Account_Genius/Payment_Methods/Method', $method, $token );
	}
}
