<?php

namespace MeuMouse\Account_Genius\Customer;

defined( 'ABSPATH' ) || exit;

/**
 * Downloads available to the current customer (WooCommerce download permissions).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Downloads_Service {

	/**
	 * Every available download.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array[]
	 */
	public function list( int $user_id ): array {
		return array_map( array( self::class, 'shape' ), array_values( wc_get_customer_available_downloads( $user_id ) ) );
	}

	/**
	 * Panel shape of a WooCommerce download array.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $download Download (wc_get_customer_available_downloads() entry).
	 * @return array
	 */
	public static function shape( array $download ): array {
		$expires   = $download['access_expires'] ?? null;
		$remaining = $download['downloads_remaining'] ?? '';

		return array(
			'id'        => (string) ( $download['download_id'] ?? '' ),
			'product'   => array(
				'id'   => (int) ( $download['product_id'] ?? 0 ),
				'name' => (string) ( $download['product_name'] ?? '' ),
				'url'  => (string) ( $download['product_url'] ?? '' ),
			),
			'name'      => (string) ( $download['download_name'] ?? $download['file']['name'] ?? '' ),
			'url'       => (string) ( $download['download_url'] ?? '' ),
			'order_id'  => (int) ( $download['order_id'] ?? 0 ),
			'remaining' => '' === $remaining || null === $remaining ? null : (int) $remaining,
			'expires'   => $expires ? array(
				'iso'       => $expires instanceof \WC_DateTime ? $expires->format( DATE_ATOM ) : (string) $expires,
				'formatted' => $expires instanceof \WC_DateTime ? wc_format_datetime( $expires ) : date_i18n( (string) get_option( 'date_format' ), strtotime( (string) $expires ) ),
			) : null,
		);
	}
}
