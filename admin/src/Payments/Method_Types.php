<?php

namespace MeuMouse\Account_Genius\Payments;

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use WC_Payment_Gateway;
use WC_Payment_Token;

defined( 'ABSPATH' ) || exit;

/**
 * How the panel shows saved payment methods and offers new ones:
 *
 * - token types (`WC_Payment_Token::get_type()`: CC, eCheck, and the types of gateways: a PayPal
 *   billing agreement, an automatic Pix authorization): name, icon and the lines describing a saved one;
 * - card brands: the colors of the card face, as appearance properties of the "Payment cards" component
 *   (`--ag-payment-card-<brand>-from` / `-to`), so the merchant changes them in the appearance editor;
 * - the ways to add a method: per gateway, the "add payment method" page (`server`, its scripts load
 *   there), another page (`redirect`) or a Vue component the gateway registers (`component`).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Payments
 * @author MeuMouse.com
 */
class Method_Types {

	/**
	 * Wire the brand colors to the appearance editor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'Account_Genius/Appearance/Components', array( $this, 'appearance' ) );
	}

	/**
	 * Token types: type => `label`, `icon` (icon reference), `details` (`fn( WC_Payment_Token ): string[]`),
	 * `card` (drawn as a card face).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function types(): array {
		$types = array(
			'CC'     => array(
				'label'   => __( 'Card', 'wc-account-genius' ),
				'icon'    => 'credit-card',
				'card'    => true,
				'details' => null,
			),
			'eCheck' => array(
				'label'   => __( 'Bank account', 'wc-account-genius' ),
				'icon'    => 'bank',
				'card'    => false,
				'details' => fn( WC_Payment_Token $token ) => array_filter( array( isset( $token->get_data()['last4'] ) ? '•••• ' . $token->get_data()['last4'] : '' ) ),
			),
		);

		/**
		 * Filter how saved payment methods of each token type show in the panel: type (the token's
		 * `get_type()`) => `label`, `icon` (Boxicons name or icon reference), `card` (draw a card face
		 * with brand and last digits) and `details` (`fn( WC_Payment_Token $token ): string[]`, lines under
		 * the name: the PayPal e-mail, the bank).
		 *
		 * @since 3.0.0
		 * @param array $types Types.
		 */
		$types = (array) apply_filters( 'Account_Genius/Payment_Methods/Types', $types );

		return array_map(
			fn( $type ) => array(
				'label'   => (string) ( $type['label'] ?? '' ),
				'icon'    => is_string( $type['icon'] ?? null ) ? Icon_Ref::boxicons( $type['icon'] ) : Icon_Ref::sanitize( $type['icon'] ?? array() ),
				'card'    => (bool) ( $type['card'] ?? false ),
				'details' => is_callable( $type['details'] ?? null ) ? $type['details'] : null,
			),
			array_filter( $types, 'is_array' )
		);
	}

	/**
	 * What the panel adds to a saved method: `kind` (card or other), `type_label`, `icon`, `details`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Payment_Token $token Token.
	 * @return array
	 */
	public function describe( WC_Payment_Token $token ): array {
		$type = $this->types()[ $token->get_type() ] ?? null;

		if ( null === $type ) {
			return array( 'kind' => 'other', 'type_label' => '', 'icon' => Icon_Ref::boxicons( 'wallet' ), 'details' => array() );
		}

		return array(
			'kind'       => $type['card'] ? 'card' : 'other',
			'type_label' => $type['label'],
			'icon'       => $type['icon'],
			'details'    => null === $type['details'] ? array() : array_values( array_map( 'strval', (array) call_user_func( $type['details'], $token ) ) ),
		);
	}

	/**
	 * Card brands: slug => `label`, `from` and `to` (the two colors of the card face).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function brands(): array {
		$brands = array(
			'visa'             => array( 'label' => 'Visa', 'from' => '#1a1f71', 'to' => '#2b4bc4' ),
			'mastercard'       => array( 'label' => 'Mastercard', 'from' => '#1f1f1f', 'to' => '#4a4a4a' ),
			'amex'             => array( 'label' => 'American Express', 'from' => '#0a6fb7', 'to' => '#2ba3d9' ),
			'american-express' => array( 'label' => 'American Express', 'from' => '#0a6fb7', 'to' => '#2ba3d9' ),
			'elo'              => array( 'label' => 'Elo', 'from' => '#111111', 'to' => '#3b3b3b' ),
			'hipercard'        => array( 'label' => 'Hipercard', 'from' => '#a3141a', 'to' => '#d9262e' ),
			'discover'         => array( 'label' => 'Discover', 'from' => '#e65c00', 'to' => '#f9a03c' ),
		);

		/**
		 * Filter the card brands drawn with their own colors (others use the primary color): slug of the
		 * token's `card_type` (lowercase, spaces as "-") => `label`, `from`, `to`. The colors are the
		 * defaults of the "Payment cards" component of the appearance editor.
		 *
		 * @since 3.0.0
		 * @param array $brands Brands.
		 */
		$brands = (array) apply_filters( 'Account_Genius/Payment_Methods/Brands', $brands );
		$clean  = array();

		foreach ( $brands as $slug => $brand ) {
			$slug = self::brand_slug( (string) $slug );

			if ( '' !== $slug && is_array( $brand ) ) {
				$clean[ $slug ] = array(
					'label' => (string) ( $brand['label'] ?? $slug ),
					'from'  => (string) ( sanitize_hex_color( (string) ( $brand['from'] ?? '' ) ) ?: '{color.primary}' ), // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- a fallback color.
					'to'    => (string) ( sanitize_hex_color( (string) ( $brand['to'] ?? '' ) ) ?: '{color.primary-hover}' ), // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- a fallback color.
				);
			}
		}

		return $clean;
	}

	/**
	 * The brand colors as properties of the "Payment cards" component of the appearance editor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $components Components.
	 * @return array
	 */
	public function appearance( $components ): array {
		$components = (array) $components;
		$properties = array();

		foreach ( $this->brands() as $slug => $brand ) {
			/* translators: %s: card brand */
			$properties[] = array( 'key' => $slug . '-from', 'type' => 'color', 'label' => sprintf( __( '%s (start)', 'wc-account-genius' ), $brand['label'] ), 'default' => $brand['from'], 'options' => array() );
			/* translators: %s: card brand */
			$properties[] = array( 'key' => $slug . '-to', 'type' => 'color', 'label' => sprintf( __( '%s (end)', 'wc-account-genius' ), $brand['label'] ), 'default' => $brand['to'], 'options' => array() );
		}

		$components['payment-card'] = array(
			'label'      => __( 'Payment cards', 'wc-account-genius' ),
			'targets'    => array( 'payment-card-face' ),
			'properties' => $properties,
		);

		return $components;
	}

	/**
	 * Ways to add a payment method: one per gateway that supports it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $add_url The "add payment method" page.
	 * @return array<int, array{gateway: string, label: string, mode: string, url: string}>
	 */
	public function add_options( string $add_url ): array {
		$options = array();

		foreach ( WC()->payment_gateways()->get_available_payment_gateways() as $gateway ) {
			if ( $gateway instanceof WC_Payment_Gateway && ( $gateway->supports( 'add_payment_method' ) || $gateway->supports( 'tokenization' ) ) ) {
				$options[] = array(
					'gateway' => (string) $gateway->id,
					'label'   => wp_strip_all_tags( (string) $gateway->get_title() ),
					'mode'    => 'server',
					'url'     => $add_url,
				);
			}
		}

		/**
		 * Filter the ways to add a payment method, one per gateway: `gateway`, `label`, `mode`
		 * (`server`: the "add payment method" page, where the gateway's scripts load; `redirect`: `url`
		 * of another page; `component`: the Vue component the gateway registers with
		 * `window.accountGenius.registerPaymentAddComponent( gateway, component )`, opened in a dialog)
		 * and `url`.
		 *
		 * @since 3.0.0
		 * @param array $options Options.
		 */
		$options = (array) apply_filters( 'Account_Genius/Payment_Methods/Add', $options );

		return array_values( array_filter( array_map(
			fn( $option ) => is_array( $option ) && ! empty( $option['gateway'] ) ? array(
				'gateway' => sanitize_key( (string) $option['gateway'] ),
				'label'   => (string) ( $option['label'] ?? $option['gateway'] ),
				'mode'    => in_array( $option['mode'] ?? '', array( 'server', 'redirect', 'component' ), true ) ? $option['mode'] : 'server',
				'url'     => esc_url_raw( (string) ( $option['url'] ?? $add_url ) ),
			) : null,
			$options
		) ) );
	}

	/**
	 * Slug of a brand name (`American Express` → `american-express`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $brand Brand.
	 * @return string
	 */
	public static function brand_slug( string $brand ): string {
		return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $brand ) ), '-' );
	}
}
