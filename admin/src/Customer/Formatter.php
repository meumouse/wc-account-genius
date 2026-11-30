<?php

namespace MeuMouse\Account_Genius\Customer;

use WC_DateTime;
use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Shapes shared by the customer routes: money, dates and order statuses, each with the raw value
 * and the text WooCommerce would show (store currency format, site date format).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Formatter {

	/**
	 * Badge tone of each order status (AgBadge tones).
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const STATUS_TONES = array(
		'pending'        => 'warning',
		'on-hold'        => 'warning',
		'processing'     => 'info',
		'completed'      => 'success',
		'cancelled'      => 'danger',
		'refunded'       => 'neutral',
		'failed'         => 'danger',
		'checkout-draft' => 'neutral',
	);

	/**
	 * Money: amount and plain text in the currency.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param float|int|string $amount Amount.
	 * @param string           $currency Currency code ('' for the store currency).
	 * @return array{amount: float, formatted: string}
	 */
	public static function money( $amount, string $currency = '' ): array {
		return array(
			'amount'    => (float) $amount,
			'formatted' => self::text( wc_price( (float) $amount, array( 'currency' => $currency ) ) ),
		);
	}

	/**
	 * Date: ISO 8601 and the site date format.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_DateTime|null $date Date.
	 * @return array{iso: string, formatted: string}|null
	 */
	public static function date( ?WC_DateTime $date ): ?array {
		if ( ! $date ) {
			return null;
		}

		return array(
			'iso'       => $date->format( DATE_ATOM ),
			'formatted' => wc_format_datetime( $date ),
		);
	}

	/**
	 * Order status: key, translated label, badge tone and icon, as `Order_Statuses` presents it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return array{key: string, label: string, tone: string, icon: array}
	 */
	public static function status( WC_Order $order ): array {
		$key    = $order->get_status();
		$status = account_genius() ? account_genius()->container()->get( 'customer.statuses' )->get( $key ) : null;

		/**
		 * Filter the badge tone of an order status (neutral, success, info, warning, danger).
		 *
		 * @since 3.0.0
		 * @param string   $tone Tone.
		 * @param string   $key Status without the "wc-" prefix.
		 * @param WC_Order $order Order.
		 */
		$tone = (string) apply_filters( 'Account_Genius/Customer/Status_Tone', $status['tone'] ?? self::STATUS_TONES[ $key ] ?? 'neutral', $key, $order );

		return array(
			'key'   => $key,
			'label' => wc_get_order_status_name( $key ),
			'tone'  => $tone,
			'icon'  => $status['icon'] ?? array(),
		);
	}

	/**
	 * Plain text of WooCommerce HTML (prices, totals): tags removed, entities decoded, spaces normalized.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $html HTML.
	 * @return string
	 */
	public static function text( string $html ): string {
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
	}
}
