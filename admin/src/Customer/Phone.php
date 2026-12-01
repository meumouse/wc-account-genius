<?php

namespace MeuMouse\Account_Genius\Customer;

defined( 'ABSPATH' ) || exit;

/**
 * The customer's phone: one international number (E.164, `+5511961234567`) in its own user meta,
 * `user_phone`, apart from the billing phone of the address (`billing_phone`), which stays the
 * address's. Accounts from before it read their billing phone until the customer saves a number.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Phone {

	/**
	 * User meta of the number.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const META = 'user_phone';

	/**
	 * The customer's number, international; their billing phone while they never saved one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return string `+` and digits; empty when none.
	 */
	public static function get( int $user_id ): string {
		if ( metadata_exists( 'user', $user_id, self::META ) ) {
			return self::normalize( (string) get_user_meta( $user_id, self::META, true ) );
		}

		return self::international( (string) get_user_meta( $user_id, 'billing_phone', true ) );
	}

	/**
	 * Save the customer's number (an empty one removes it, so the billing phone doesn't come back).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User id.
	 * @param string $phone Normalized number, or empty.
	 * @return void
	 */
	public static function set( int $user_id, string $phone ): void {
		$previous = self::get( $user_id );

		update_user_meta( $user_id, self::META, $phone );

		if ( $previous !== $phone ) {
			/**
			 * Fires when a customer's phone (`user_phone`) changed.
			 *
			 * @since 3.0.0
			 * @param int    $user_id  User id.
			 * @param string $phone    International number; empty when removed.
			 * @param string $previous The number before.
			 */
			do_action( 'Account_Genius/Account/Phone_Changed', $user_id, $phone, $previous );
		}
	}

	/**
	 * The number goes with the personal data WordPress exports and erases (Tools → Export / Erase
	 * Personal Data, and the panel's data requests).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function register_hooks(): void {
		add_filter( 'wp_privacy_personal_data_exporters', function( $exporters ) {
			$exporters['account-genius-phone'] = array(
				'exporter_friendly_name' => __( 'Account phone', 'wc-account-genius' ),
				'callback'               => array( self::class, 'export' ),
			);

			return $exporters;
		} );

		add_filter( 'wp_privacy_personal_data_erasers', function( $erasers ) {
			$erasers['account-genius-phone'] = array(
				'eraser_friendly_name' => __( 'Account phone', 'wc-account-genius' ),
				'callback'             => array( self::class, 'erase' ),
			);

			return $erasers;
		} );
	}

	/**
	 * Personal data exporter: the account's phone.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail of the request.
	 * @return array{data: array, done: bool}
	 */
	public static function export( string $email ): array {
		$user  = get_user_by( 'email', $email );
		$phone = $user ? (string) get_user_meta( $user->ID, self::META, true ) : '';

		if ( '' === $phone ) {
			return array( 'data' => array(), 'done' => true );
		}

		return array(
			'data' => array(
				array(
					'group_id'    => 'user',
					'group_label' => __( 'User', 'wc-account-genius' ),
					'item_id'     => 'user-' . $user->ID,
					'data'        => array( array( 'name' => __( 'Phone', 'wc-account-genius' ), 'value' => $phone ) ),
				),
			),
			'done' => true,
		);
	}

	/**
	 * Personal data eraser: removes the account's phone.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail of the request.
	 * @return array{items_removed: bool, items_retained: bool, messages: array, done: bool}
	 */
	public static function erase( string $email ): array {
		$user    = get_user_by( 'email', $email );
		$removed = $user && '' !== (string) get_user_meta( $user->ID, self::META, true );

		if ( $removed ) {
			self::set( $user->ID, '' );
		}

		return array( 'items_removed' => $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	/**
	 * `+` followed by the digits of an international number; empty when it can't be one (E.164: 8 to
	 * 15 digits).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Number as typed.
	 * @return string
	 */
	public static function normalize( string $phone ): string {
		$digits = (string) preg_replace( '/\D+/', '', $phone );
		$length = strlen( $digits );

		return $length >= 8 && $length <= 15 ? '+' . $digits : '';
	}

	/**
	 * A stored number in international form. Numbers saved without their calling code (a checkout
	 * phone like "(11) 96123-4567") are read as numbers of the store's country.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $stored Stored value, formatted any way.
	 * @return string `+` and digits; empty when it can't be a number.
	 */
	public static function international( string $stored ): string {
		$stored = trim( $stored );
		$digits = (string) preg_replace( '/\D+/', '', $stored );

		if ( '' === $digits ) {
			return '';
		}

		if ( str_starts_with( $stored, '+' ) || str_starts_with( $digits, '00' ) ) {
			return self::normalize( ltrim( $digits, '0' ) );
		}

		$dial = self::calling_code( self::store_country() );

		// Already with the calling code in front (and a full national number after it).
		if ( '' === $dial || ( str_starts_with( $digits, $dial ) && strlen( $digits ) - strlen( $dial ) >= 10 ) ) {
			return self::normalize( $digits );
		}

		return self::normalize( $dial . ltrim( $digits, '0' ) );
	}

	/**
	 * The store's country (ISO code), the number field's first country.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function store_country(): string {
		return function_exists( 'WC' ) && WC()->countries ? (string) WC()->countries->get_base_country() : '';
	}

	/**
	 * Calling code of a country, digits only (WooCommerce's list).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $country ISO code.
	 * @return string
	 */
	public static function calling_code( string $country ): string {
		if ( '' === $country || ! function_exists( 'WC' ) || ! WC()->countries ) {
			return '';
		}

		$dial = WC()->countries->get_country_calling_code( $country );

		return (string) preg_replace( '/\D+/', '', (string) ( is_array( $dial ) ? reset( $dial ) : $dial ) );
	}
}
