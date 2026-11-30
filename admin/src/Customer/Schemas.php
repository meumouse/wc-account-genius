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
	 * View manifest added to the answers of the panel views (`Ui\Views::payload()`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function ui(): array {
		return array(
			'type'        => array( 'object', 'null' ),
			'description' => 'Sections of the view after the changes of plugins (Ui\Views): sections, columns, icons.',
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
			'ui'               => self::ui(),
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
			'type'      => array( 'type' => 'string', 'enum' => array( 'billing', 'shipping' ) ),
			'country'   => array( 'type' => 'string' ),
			'fields'    => array(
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
			'notice'    => array( 'type' => 'string' ),
			'options'   => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'key'     => array( 'type' => 'string' ),
						'label'   => array( 'type' => 'string' ),
						'default' => array( 'type' => 'boolean' ),
					),
				),
			),
			'return_to' => array(
				'type'       => array( 'object', 'null' ),
				'properties' => array(
					'endpoint' => array( 'type' => 'string' ),
					'value'    => array( 'type' => 'string' ),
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
			'ui'               => self::ui(),
			'first_name'       => array( 'type' => 'string' ),
			'last_name'        => array( 'type' => 'string' ),
			'display_name'     => array( 'type' => 'string' ),
			'email'            => array( 'type' => 'string', 'format' => 'email' ),
			'phone'            => array( 'type' => 'string' ),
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
			'ui'      => self::ui(),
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
			'notices' => array(
				'type'        => 'array',
				'description' => 'After a change: what else changed (tone and message).',
				'items'       => array(
					'type'       => 'object',
					'properties' => array(
						'tone'    => array( 'type' => 'string' ),
						'message' => array( 'type' => 'string' ),
					),
				),
			),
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

		$summary['actions']['items']['properties']['confirm'] = array( 'type' => 'string', 'description' => 'Asked before following the link ("" for none).' );

		return array_merge( $summary, array(
			'ui'                   => self::ui(),
			'name'         => array( 'type' => 'string', 'description' => 'First product, "and N more" when there are others.' ),
			'current'      => array( 'type' => 'boolean', 'description' => 'Still runs (active, pending, on hold, pending cancellation).' ),
			'recurring'    => array( 'type' => 'string' ),
			'start'        => self::date(),
			'next_payment' => self::date(),
			'end'          => self::date(),
			'trial_end'    => self::date(),
			'manual'       => array( 'type' => 'boolean', 'description' => 'Renews manually (the customer pays each renewal).' ),
			'gift'         => array(
				'type'       => array( 'object', 'null' ),
				'properties' => array(
					'role' => array( 'type' => 'string', 'enum' => array( 'purchaser', 'recipient' ) ),
					'name' => array( 'type' => 'string', 'description' => 'The other side: the recipient for the purchaser, the purchaser for the recipient.' ),
				),
			),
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
		$order   = self::order();
		$summary = self::subscription_summary();
		$items   = $order['items'];
		$related = self::order_summary();

		$items['items']['properties']['line']    = array( 'type' => 'string', 'description' => 'Line total with the billing period.' );
		$items['items']['properties']['actions'] = $summary['actions'];
		$related['relation']                     = array(
			'type'       => 'object',
			'properties' => array(
				'key'   => array( 'type' => 'string', 'enum' => array( 'parent', 'renewal', 'early_renewal', 'switch', 'resubscribe' ) ),
				'label' => array( 'type' => 'string' ),
			),
		);

		return array_merge( $summary, array(
			'dates'                => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'key'   => array( 'type' => 'string' ),
						'label' => array( 'type' => 'string' ),
						'date'  => self::date(),
					),
				),
			),
			'auto_renew'           => array(
				'type'       => array( 'object', 'null' ),
				'properties' => array(
					'enabled'    => array( 'type' => 'boolean' ),
					'can_toggle' => array( 'type' => 'boolean' ),
					'staging'    => array( 'type' => 'boolean' ),
				),
			),
			'items'                => $items,
			'totals'               => $order['totals'],
			'payment_method'       => $order['payment_method'],
			'billing_address'      => $order['billing_address'],
			'shipping_address'     => $order['shipping_address'],
			'billing_email'        => $order['billing_email'],
			'billing_phone'        => $order['billing_phone'],
			'notes'                => $order['notes'],
			'downloads'            => $order['downloads'],
			'downloads_more'       => array( 'type' => 'boolean' ),
			'related_orders'       => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => $related ) ),
			'related_orders_total' => array( 'type' => 'integer' ),
			'early_renewal'        => array(
				'type'       => array( 'object', 'null' ),
				'properties' => array(
					'pay_url'      => array( 'type' => 'string', 'format' => 'uri' ),
					'checkout_url' => array( 'type' => 'string', 'format' => 'uri' ),
					'totals'       => array( 'type' => 'array' ),
					'next_payment' => self::date(),
					'payment'      => array( 'type' => 'string' ),
				),
			),
		) );
	}

	/**
	 * Reviews tab (Reviews module): products to review, the customer's reviews and the rating options.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function reviews(): array {
		$product = array(
			'type'       => 'object',
			'properties' => array(
				'id'    => array( 'type' => 'integer' ),
				'name'  => array( 'type' => 'string' ),
				'image' => array( 'type' => 'string' ),
				'url'   => array( 'type' => 'string' ),
			),
		);
		$review  = array(
			'type'       => array( 'object', 'null' ),
			'properties' => array(
				'id'       => array( 'type' => 'integer' ),
				'product'  => $product,
				'rating'   => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 5 ),
				'content'  => array( 'type' => 'string' ),
				'date'     => self::date(),
				'status'   => array( 'type' => 'string', 'enum' => array( 'approved', 'pending' ) ),
				'verified' => array( 'type' => 'boolean' ),
				'reply'    => array(
					'type'       => array( 'object', 'null' ),
					'properties' => array(
						'author'  => array( 'type' => 'string' ),
						'content' => array( 'type' => 'string' ),
						'date'    => self::date(),
					),
				),
			),
		);

		return array(
			'pending' => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'product_id' => array( 'type' => 'integer' ),
						'name'       => array( 'type' => 'string' ),
						'image'      => array( 'type' => 'string' ),
						'url'        => array( 'type' => 'string' ),
						'order'      => array(
							'type'       => 'object',
							'properties' => array(
								'id'     => array( 'type' => 'integer' ),
								'number' => array( 'type' => 'string' ),
							),
						),
						'date'       => self::date(),
					),
				),
			),
			'reviews' => array( 'type' => 'array', 'items' => $review ),
			'rating'  => array(
				'type'       => 'object',
				'properties' => array(
					'enabled'  => array( 'type' => 'boolean' ),
					'required' => array( 'type' => 'boolean' ),
				),
			),
			'created' => $review,
		);
	}
}
