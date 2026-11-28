<?php

namespace MeuMouse\Account_Genius\Customer;

use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Account details of the current customer (names, display name, e-mail, phone and password), saved
 * the way `WC_Form_Handler::save_account_details()` does, with its hooks. The phone is the account's
 * own international number (`Phone`, user meta `user_phone`), not the billing address phone.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Account_Service {

	/**
	 * Account details.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array
	 */
	public function get( int $user_id ): array {
		$user = get_user_by( 'id', $user_id );

		if ( ! $user instanceof WP_User ) {
			return array();
		}

		$registered = strtotime( (string) $user->user_registered . ' UTC' );

		/**
		 * Filter the account details GET /customer/account answers (modules add theirs).
		 *
		 * @since 3.0.0
		 * @param array $details Details.
		 * @param int   $user_id User id.
		 */
		return (array) apply_filters( 'Account_Genius/Account/Details', array(
			'first_name'   => (string) $user->first_name,
			'last_name'    => (string) $user->last_name,
			'display_name' => (string) $user->display_name,
			'email'        => (string) $user->user_email,
			'phone'        => Phone::get( $user->ID ),
			'registered'   => $registered ? array(
				'iso'       => gmdate( DATE_ATOM, $registered ),
				'formatted' => wp_date( (string) get_option( 'date_format' ), $registered ),
			) : null,
		), $user->ID );
	}

	/**
	 * Validate and save the account details. Changing the password needs the current one; the phone
	 * (international, `user_phone`) changes only when the input carries `phone`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id User id.
	 * @param array $input first_name, last_name, display_name, email, phone, current_password, new_password.
	 * @return array|WP_Error The saved details plus `password_changed`, or 422 with the invalid fields.
	 */
	public function save( int $user_id, array $input ): array|WP_Error {
		$user = get_user_by( 'id', $user_id );

		if ( ! $user instanceof WP_User ) {
			return new WP_Error( 'account_genius_not_found', __( 'Account not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		$first_name   = sanitize_text_field( (string) ( $input['first_name'] ?? '' ) );
		$last_name    = sanitize_text_field( (string) ( $input['last_name'] ?? '' ) );
		$display_name = sanitize_text_field( (string) ( $input['display_name'] ?? '' ) );
		$email        = sanitize_email( (string) ( $input['email'] ?? '' ) );
		$current      = (string) ( $input['current_password'] ?? '' );
		$new_password = (string) ( $input['new_password'] ?? '' );
		$has_phone    = array_key_exists( 'phone', $input ) && null !== $input['phone'];
		$raw_phone    = $has_phone ? trim( (string) $input['phone'] ) : '';
		$phone        = Phone::normalize( $raw_phone );
		$errors       = array();

		/** WooCommerce's list of required account fields (filterable by plugins). */
		$required = (array) apply_filters( 'woocommerce_save_account_details_required_fields', array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			'account_first_name'   => __( 'First name', 'wc-account-genius' ),
			'account_last_name'    => __( 'Last name', 'wc-account-genius' ),
			'account_display_name' => __( 'Display name', 'wc-account-genius' ),
			'account_email'        => __( 'Email address', 'wc-account-genius' ),
		) );

		$values = array(
			'account_first_name'   => $first_name,
			'account_last_name'    => $last_name,
			'account_display_name' => $display_name,
			'account_email'        => $email,
		);

		foreach ( $required as $key => $label ) {
			if ( isset( $values[ $key ] ) && '' === $values[ $key ] ) {
				/* translators: %s: field label */
				$errors[ str_replace( 'account_', '', $key ) ] = sprintf( __( '%s is a required field.', 'wc-account-genius' ), $label );
			}
		}

		if ( '' !== $email && ! is_email( $email ) ) {
			$errors['email'] = __( 'Please provide a valid email address.', 'wc-account-genius' );
		} elseif ( '' !== $email && email_exists( $email ) && email_exists( $email ) !== $user_id ) {
			$errors['email'] = __( 'This email address is already registered.', 'wc-account-genius' );
		}

		if ( '' !== $display_name && is_email( $display_name ) && $display_name !== $user->user_email ) {
			$errors['display_name'] = __( 'Display name cannot be changed to email address due to privacy concern.', 'wc-account-genius' );
		}

		if ( '' !== $raw_phone && '' === $phone ) {
			$errors['phone'] = __( 'Enter a valid phone number, with the country code.', 'wc-account-genius' );
		}

		if ( '' !== $new_password ) {
			if ( '' === $current ) {
				$errors['current_password'] = __( 'Please enter your current password.', 'wc-account-genius' );
			} elseif ( ! wp_check_password( $current, $user->user_pass, $user_id ) ) {
				$errors['current_password'] = __( 'Your current password is incorrect.', 'wc-account-genius' );
			}
		}

		$update = (object) array(
			'ID'           => $user_id,
			'first_name'   => $first_name,
			'last_name'    => $last_name,
			'display_name' => $display_name,
			'user_email'   => $email,
		);

		if ( '' !== $new_password && empty( $errors['current_password'] ) ) {
			$update->user_pass = $new_password;
		}

		$wp_errors = new WP_Error();

		/** Plugins validate the account details here (WooCommerce hook). */
		do_action_ref_array( 'woocommerce_save_account_details_errors', array( &$wp_errors, &$update ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		foreach ( $wp_errors->get_error_codes() as $code ) {
			$errors[ (string) $code ] = Formatter::text( (string) $wp_errors->get_error_message( $code ) );
		}

		$errors = array_merge( $errors, Notices::take_errors() );

		/**
		 * Filter the errors of the account details, keyed by field (`phone`: the number, international).
		 *
		 * @since 3.0.0
		 * @param array<string, string> $errors  Field => message.
		 * @param array                 $input   Submitted fields; `phone` is normalized, and absent when not sent.
		 * @param int                   $user_id User id.
		 */
		$errors = (array) apply_filters( 'Account_Genius/Account/Save_Errors', $errors, array_merge( $input, $has_phone ? array( 'phone' => $phone ) : array() ), $user_id );

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Some fields are invalid.', 'wc-account-genius' ), array(
				'status' => 422,
				'fields' => $errors,
			) );
		}

		$result = wp_update_user( $update );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'account_genius_validation_failed', $result->get_error_message(), array( 'status' => 422 ) );
		}

		$customer = new \WC_Customer( $user_id );

		if ( $customer->get_id() ) {
			$customer->set_first_name( $first_name );
			$customer->set_last_name( $last_name );
			$customer->set_display_name( $display_name );
			$customer->save();
		}

		if ( $has_phone ) {
			Phone::set( $user_id, $phone );
		}

		do_action( 'woocommerce_save_account_details', $user_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		return array_merge( $this->get( $user_id ), array( 'password_changed' => isset( $update->user_pass ) ) );
	}
}
