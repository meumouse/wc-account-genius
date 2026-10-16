<?php

namespace MeuMouse\Account_Genius\Customer;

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
	 * @return array{methods: array[], can_add: bool, add_url: string}
	 */
	public function list( int $user_id ): array {
		$methods = array();

		foreach ( WC_Payment_Tokens::get_customer_tokens( $user_id ) as $token ) {
			$methods[] = $this->shape( $token );
		}

		$can_add = false;

		foreach ( WC()->payment_gateways()->get_available_payment_gateways() as $gateway ) {
			if ( $gateway->supports( 'add_payment_method' ) || $gateway->supports( 'tokenization' ) ) {
				$can_add = true;
				break;
			}
		}

		return array(
			'methods' => $methods,
			'can_add' => $can_add,
			'add_url' => $can_add ? (string) wc_get_endpoint_url( 'add-payment-method', '', wc_get_page_permalink( 'myaccount' ) ) : '',
		);
	}

	/**
	 * Delete a method of the customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $token_id Token id.
	 * @return array|WP_Error The remaining methods.
	 */
	public function delete( int $user_id, int $token_id ): array|WP_Error {
		$token = $this->owned( $user_id, $token_id );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		WC_Payment_Tokens::delete( $token_id );

		return $this->list( $user_id );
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

		return $this->list( $user_id );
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

		return array(
			'id'         => $token->get_id(),
			'type'       => $token->get_type(),
			'gateway'    => $gateway ? Formatter::text( (string) $gateway->get_title() ) : $token->get_gateway_id(),
			'label'      => Formatter::text( (string) $token->get_display_name() ),
			'brand'      => isset( $data['card_type'] ) ? (string) $data['card_type'] : '',
			'last4'      => isset( $data['last4'] ) ? (string) $data['last4'] : '',
			'expires'    => $expires,
			'is_default' => $token->is_default(),
		);
	}
}
