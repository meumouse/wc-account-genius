<?php

namespace MeuMouse\Account_Genius\Customer;

defined( 'ABSPATH' ) || exit;

/**
 * JSON Schemas of the customer routes' responses (the contract of the panel API, served at
 * OPTIONS /account-genius/v1/customer/…).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Schemas {

	/**
	 * Wrap properties in a titled object schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $title Title.
	 * @param array  $properties Properties.
	 * @return array
	 */
	public static function object( string $title, array $properties ): array {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => $title,
			'type'       => 'object',
			'properties' => $properties,
		);
	}

	/**
	 * Money value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function money(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'amount'    => array( 'type' => 'number' ),
				'formatted' => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * Date value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function date(): array {
		return array(
			'type'       => array( 'object', 'null' ),
			'properties' => array(
				'iso'       => array( 'type' => 'string', 'format' => 'date-time' ),
				'formatted' => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * Order summary (list item).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function order_summary(): array {
		return array(
			'id'         => array( 'type' => 'integer' ),
			'number'     => array( 'type' => 'string' ),
			'date'       => self::date(),
			'status'     => array(
				'type'       => 'object',
				'properties' => array(
					'key'   => array( 'type' => 'string' ),
					'label' => array( 'type' => 'string' ),
					'tone'  => array( 'type' => 'string', 'enum' => array( 'neutral', 'success', 'info', 'warning', 'danger' ) ),
				),
			),
			'total'      => self::money(),
			'item_count' => array( 'type' => 'integer' ),
			'actions'    => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'id'    => array( 'type' => 'string' ),
						'label' => array( 'type' => 'string' ),
						'url'   => array( 'type' => 'string', 'format' => 'uri' ),
					),
				),
			),
		);
	}

	/**
	 * Full order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function order(): array {
		$lines = array( 'type' => 'array', 'items' => array( 'type' => 'string' ) );

		return array_merge( self::order_summary(), array(
			'items'            => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'id'        => array( 'type' => 'integer' ),
						'name'      => array( 'type' => 'string' ),
						'quantity'  => array( 'type' => 'integer' ),
						'total'     => self::money(),
						'image'     => array( 'type' => 'string' ),
						'permalink' => array( 'type' => 'string' ),
						'meta'      => array( 'type' => 'array' ),
					),
				),
			),
			'totals'           => array( 'type' => 'array' ),
			'payment_method'   => array( 'type' => 'string' ),
			'customer_note'    => array( 'type' => 'string' ),
			'billing_address'  => $lines,
			'shipping_address' => $lines,
			'billing_email'    => array( 'type' => 'string' ),
			'billing_phone'    => array( 'type' => 'string' ),
			'notes'            => array( 'type' => 'array' ),
			'downloads'        => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => self::download() ) ),
			'invoices'         => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'id'          => array( 'type' => 'string' ),
						'title'       => array( 'type' => 'string' ),
						'description' => array( 'type' => 'string' ),
						'date'        => array( 'type' => array( 'object', 'null' ) ),
						'reference'   => array( 'type' => array( 'object', 'null' ) ),
						'documents'   => array( 'type' => 'array' ),
					),
				),
			),
		) );
	}

	/**
	 * Download.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function download(): array {
		return array(
			'id'        => array( 'type' => 'string' ),
			'product'   => array( 'type' => 'object' ),
			'name'      => array( 'type' => 'string' ),
			'url'       => array( 'type' => 'string', 'format' => 'uri' ),
			'order_id'  => array( 'type' => 'integer' ),
			'remaining' => array( 'type' => array( 'integer', 'null' ) ),
			'expires'   => self::date(),
		);
	}

	/**
	 * Address with its fields.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function address(): array {
		return array(
			'type'    => array( 'type' => 'string', 'enum' => array( 'billing', 'shipping' ) ),
			'country' => array( 'type' => 'string' ),
			'fields'  => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'key'          => array( 'type' => 'string' ),
						'label'        => array( 'type' => 'string' ),
						'type'         => array( 'type' => 'string' ),
						'required'     => array( 'type' => 'boolean' ),
						'placeholder'  => array( 'type' => 'string' ),
						'autocomplete' => array( 'type' => 'string' ),
						'width'        => array( 'type' => 'string', 'enum' => array( 'full', 'half' ) ),
						'options'      => array( 'type' => 'array' ),
						'value'        => array( 'type' => 'string' ),
						'reload'       => array( 'type' => 'boolean' ),
					),
				),
			),
		);
	}

	/**
	 * Account details.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function account(): array {
		return array(
			'first_name'       => array( 'type' => 'string' ),
			'last_name'        => array( 'type' => 'string' ),
			'display_name'     => array( 'type' => 'string' ),
			'email'            => array( 'type' => 'string', 'format' => 'email' ),
			'password_changed' => array( 'type' => 'boolean' ),
		);
	}

	/**
	 * Payment methods list.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function payment_methods(): array {
		return array(
			'methods' => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'id'         => array( 'type' => 'integer' ),
						'type'       => array( 'type' => 'string' ),
						'gateway'    => array( 'type' => 'string' ),
						'label'      => array( 'type' => 'string' ),
						'brand'      => array( 'type' => 'string' ),
						'last4'      => array( 'type' => 'string' ),
						'expires'    => array( 'type' => 'string' ),
						'is_default' => array( 'type' => 'boolean' ),
					),
				),
			),
			'can_add' => array( 'type' => 'boolean' ),
			'add_url' => array( 'type' => 'string' ),
		);
	}

	/**
	 * Subscription list shape (WooCommerce Subscriptions).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function subscription_summary(): array {
		$summary = self::order_summary();

		unset( $summary['date'] );

		return array_merge( $summary, array(
			'recurring'    => array( 'type' => 'string' ),
			'start'        => self::date(),
			'next_payment' => self::date(),
			'end'          => self::date(),
		) );
	}

	/**
	 * Subscription detail shape.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function subscription(): array {
		$order = self::order();

		return array_merge( self::subscription_summary(), array(
			'items'            => $order['items'],
			'totals'           => $order['totals'],
			'payment_method'   => $order['payment_method'],
			'billing_address'  => $order['billing_address'],
			'shipping_address' => $order['shipping_address'],
			'related_orders'   => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => self::order_summary() ) ),
		) );
	}
}
