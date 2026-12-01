<?php

namespace MeuMouse\Account_Genius\Customer;

use WC_Customer;
use WC_Validation;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Billing and shipping addresses of the current customer.
 *
 * Fields come from WooCommerce (`WC_Countries::get_address_fields()`), so country locales and fields
 * added by plugins (`woocommerce_billing_fields`, Brazilian market CPF/CNPJ…) reach the panel.
 * Saving follows `WC_Form_Handler::save_address()`: same validation, same setters, same hooks.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Address_Service {

	/**
	 * Address types.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const TYPES = array( 'billing', 'shipping' );

	/**
	 * Both addresses as formatted lines (overview).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array<string, array{type: string, title: string, lines: string[]}>
	 */
	public function overview( int $user_id ): array {
		$overview = array();

		foreach ( $this->enabled_types() as $type ) {
			$formatted = (string) wc_get_account_formatted_address( $type, $user_id );

			$overview[ $type ] = array(
				'type'  => $type,
				'title' => 'billing' === $type ? __( 'Billing address', 'wc-account-genius' ) : __( 'Shipping address', 'wc-account-genius' ),
				'lines' => array_values( array_filter( array_map( array( Formatter::class, 'text' ), preg_split( '/<br\s*\/?>/i', $formatted ) ) ) ),
			);
		}

		return $overview;
	}

	/**
	 * Address types the store uses (shipping only when it ships to an address).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function enabled_types(): array {
		return wc_shipping_enabled() && ! wc_ship_to_billing_address_only() ? self::TYPES : array( 'billing' );
	}

	/**
	 * Fields of an address with the customer's values.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User id.
	 * @param string $type billing or shipping.
	 * @param string $country Country to build the fields for ('' for the saved one).
	 * @param array  $context Where the form was opened from (the page's query, e.g. `subscription`),
	 *                        for modules (see self::context()).
	 * @return array|WP_Error
	 */
	public function get( int $user_id, string $type, string $country = '', array $context = array() ): array|WP_Error {
		if ( ! in_array( $type, $this->enabled_types(), true ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Unknown address type.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		$customer  = new WC_Customer( $user_id );
		$countries = $this->countries( $type );
		$saved     = (string) call_user_func( array( $customer, "get_{$type}_country" ) );
		$country   = '' !== $country && isset( $countries[ $country ] ) ? $country : ( '' !== $saved ? $saved : (string) WC()->countries->get_base_country() );
		$fields    = array();

		foreach ( $this->raw_fields( $type, $country ) as $key => $field ) {
			$fields[] = $this->shape_field( (string) $key, (array) $field, $this->value( $customer, (string) $key ), $country, $countries );
		}

		$address = array(
			'type'      => $type,
			'country'   => $country,
			'fields'    => $fields,
			'notice'    => '',
			'options'   => array(),
			'return_to' => null,
		);

		/**
		 * Filter an address form of the panel. Modules prefill values (`fields[].value`), explain what
		 * saving does (`notice`), add checkboxes shown under the fields (`options`: key, label and
		 * default; their state comes back to `Account_Genius/Address/Saved`) and send the customer
		 * back somewhere else than the addresses page, on leaving and after saving (`return_to`: an
		 * endpoint and its value, e.g. `array( 'endpoint' => 'view-subscription', 'value' => '123' )`).
		 * After a save the context has `saved`.
		 *
		 * @since 3.0.0
		 * @param array  $address Address form.
		 * @param int    $user_id Customer.
		 * @param string $type billing or shipping.
		 * @param array  $context Context (self::context()).
		 */
		return (array) apply_filters( 'Account_Genius/Address/Response', $address, $user_id, $type, $context );
	}

	/**
	 * Context of an address form: up to ten `key => text` pairs (the query of the page the form was
	 * opened on), sanitized.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $context Raw context.
	 * @return array<string, string>
	 */
	public static function context( $context ): array {
		$clean = array();

		foreach ( is_array( $context ) ? array_slice( $context, 0, 10, true ) : array() as $key => $value ) {
			$key = sanitize_key( (string) $key );

			if ( '' !== $key && is_scalar( $value ) ) {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		return $clean;
	}

	/**
	 * Validate and save an address.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User id.
	 * @param string $type billing or shipping.
	 * @param array  $input Values keyed by field key (e.g. billing_first_name).
	 * @param array  $context Context of the form (self::context()).
	 * @param array  $options Checked state of the form's options (key => bool).
	 * @return array|WP_Error The saved address, or 422 with the invalid fields.
	 */
	public function save( int $user_id, string $type, array $input, array $context = array(), array $options = array() ): array|WP_Error {
		if ( ! in_array( $type, $this->enabled_types(), true ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Unknown address type.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		$countries = $this->countries( $type );
		$country   = wc_clean( wp_unslash( (string) ( $input[ $type . '_country' ] ?? '' ) ) );
		$fields    = $this->raw_fields( $type, $country );
		$errors    = array();
		$values    = array();

		foreach ( $fields as $key => $field ) {
			$key   = (string) $key;
			$value = $this->sanitize( $field, $input[ $key ] ?? '' );
			$label = Formatter::text( (string) ( $field['label'] ?? $key ) );

			if ( ! empty( $field['required'] ) && '' === $value ) {
				/* translators: %s: field label */
				$errors[ $key ] = sprintf( __( '%s is a required field.', 'wc-account-genius' ), $label );
			} elseif ( '' !== $value ) {
				$error = $this->validate( (array) ( $field['validate'] ?? array() ), $value, $label, $country, $key, $countries );

				if ( '' !== $error ) {
					$errors[ $key ] = $error;
				}

				if ( in_array( 'postcode', (array) ( $field['validate'] ?? array() ), true ) ) {
					$value = wc_format_postcode( $value, $country );
				}
			}

			$values[ $key ] = $value;
		}

		$customer = new WC_Customer( $user_id );

		/** Plugins validate the address here and add errors as WooCommerce notices. */
		do_action( 'woocommerce_after_save_address_validation', $user_id, $type, $values, $customer ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		$errors = array_merge( $errors, Notices::take_errors() );

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Some fields are invalid.', 'wc-account-genius' ), array(
				'status' => 422,
				'fields' => $errors,
			) );
		}

		foreach ( $values as $key => $value ) {
			if ( is_callable( array( $customer, "set_{$key}" ) ) ) {
				call_user_func( array( $customer, "set_{$key}" ), $value );
			} else {
				$customer->update_meta_data( $key, $value );
			}
		}

		$customer->save();

		do_action( 'woocommerce_customer_save_address', $user_id, $type, $values, $customer ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		/**
		 * An address was saved from the panel. Modules act on the form's context and options here
		 * (the Subscriptions module updates the addresses of the customer's subscriptions).
		 *
		 * @since 3.0.0
		 * @param int    $user_id Customer.
		 * @param string $type billing or shipping.
		 * @param array  $values Saved values keyed by field key.
		 * @param array  $context Context of the form.
		 * @param array  $options Checked state of the form's options (key => bool).
		 */
		do_action( 'Account_Genius/Address/Saved', $user_id, $type, $values, $context, $options );

		return $this->get( $user_id, $type, '', array_merge( $context, array( 'saved' => '1' ) ) );
	}

	/**
	 * WooCommerce field definitions of an address for a country.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type billing or shipping.
	 * @param string $country Country code.
	 * @return array<string, array>
	 */
	private function raw_fields( string $type, string $country ): array {
		$fields = (array) WC()->countries->get_address_fields( $country, $type . '_' );

		uasort( $fields, fn( $a, $b ) => (int) ( $a['priority'] ?? 0 ) <=> (int) ( $b['priority'] ?? 0 ) );

		return $fields;
	}

	/**
	 * Countries allowed for an address type.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type billing or shipping.
	 * @return array<string, string>
	 */
	private function countries( string $type ): array {
		return 'shipping' === $type ? (array) WC()->countries->get_shipping_countries() : (array) WC()->countries->get_allowed_countries();
	}

	/**
	 * Saved value of a field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Customer $customer Customer.
	 * @param string      $key Field key.
	 * @return string
	 */
	private function value( WC_Customer $customer, string $key ): string {
		if ( is_callable( array( $customer, "get_{$key}" ) ) ) {
			return (string) call_user_func( array( $customer, "get_{$key}" ) );
		}

		return (string) $customer->get_meta( $key );
	}

	/**
	 * Autocomplete token of an address field scoped to its address ("billing address-line1"), so the
	 * browser fills each address from the matching saved one. Tokens already scoped, "off" and fields
	 * outside the billing and shipping groups are left as they are.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Field key (billing_address_1, shipping_city…).
	 * @param string $autocomplete WooCommerce autocomplete token.
	 * @return string
	 */
	private function scoped_autocomplete( string $key, string $autocomplete ): string {
		$autocomplete = trim( $autocomplete );
		$section      = strtok( $key, '_' );

		if ( '' === $autocomplete || 'off' === $autocomplete || 'on' === $autocomplete || ! in_array( $section, array( 'billing', 'shipping' ), true ) ) {
			return $autocomplete;
		}

		if ( preg_match( '/(^|\s)(billing|shipping|section-\S+)(\s|$)/', $autocomplete ) ) {
			return $autocomplete;
		}

		return $section . ' ' . $autocomplete;
	}

	/**
	 * Panel shape of a field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Field key.
	 * @param array  $field WooCommerce field.
	 * @param string $value Current value.
	 * @param string $country Country of the address.
	 * @param array  $countries Allowed countries.
	 * @return array
	 */
	private function shape_field( string $key, array $field, string $value, string $country, array $countries ): array {
		$type    = (string) ( $field['type'] ?? 'text' );
		$options = array();

		if ( 'country' === $type ) {
			$options = $countries;
			$type    = 'select';
		} elseif ( 'state' === $type ) {
			$states  = (array) WC()->countries->get_states( $country );
			$options = $states;
			$type    = empty( $states ) ? 'text' : 'select';
		} elseif ( in_array( $type, array( 'select', 'radio' ), true ) ) {
			$options = (array) ( $field['options'] ?? array() );
		}

		$classes = (array) ( $field['class'] ?? array() );

		return array(
			'key'          => $key,
			'label'        => Formatter::text( (string) ( $field['label'] ?? '' ) ),
			'type'         => in_array( $type, array( 'text', 'email', 'tel', 'select', 'radio', 'textarea', 'checkbox', 'hidden', 'number', 'date' ), true ) ? $type : 'text',
			'required'     => ! empty( $field['required'] ),
			'placeholder'  => (string) ( $field['placeholder'] ?? '' ),
			'autocomplete' => $this->scoped_autocomplete( $key, (string) ( $field['autocomplete'] ?? '' ) ),
			'width'        => array_intersect( $classes, array( 'form-row-first', 'form-row-last' ) ) ? 'half' : 'full',
			'options'      => array_map( fn( $option_value, $label ) => array( 'value' => (string) $option_value, 'label' => Formatter::text( (string) $label ) ), array_keys( $options ), array_values( $options ) ),
			'value'        => $value,
			'reload'       => 'country' === ( $field['type'] ?? '' ),
		);
	}

	/**
	 * Clean a submitted value the way WooCommerce does.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field.
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function sanitize( array $field, mixed $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';

		return match ( (string) ( $field['type'] ?? 'text' ) ) {
			'checkbox' => in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ? '1' : '',
			'email'    => sanitize_email( $value ),
			'textarea' => sanitize_textarea_field( $value ),
			default    => (string) wc_clean( wp_unslash( $value ) ),
		};
	}

	/**
	 * Validate a value against the WooCommerce rules of the field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $rules Validation rules (postcode, phone, email, state…).
	 * @param string $value Value.
	 * @param string $label Field label.
	 * @param string $country Country of the address.
	 * @param string $key Field key.
	 * @param array  $countries Allowed countries.
	 * @return string Error, or '' when valid.
	 */
	private function validate( array $rules, string $value, string $label, string $country, string $key, array $countries ): string {
		if ( str_ends_with( $key, '_country' ) && ! isset( $countries[ $value ] ) ) {
			/* translators: %s: field label */
			return sprintf( __( '%s is not valid.', 'wc-account-genius' ), $label );
		}

		foreach ( $rules as $rule ) {
			$invalid = match ( $rule ) {
				'postcode' => ! WC_Validation::is_postcode( $value, $country ),
				'phone'    => ! WC_Validation::is_phone( $value ),
				'email'    => ! is_email( $value ),
				'state'    => ! empty( WC()->countries->get_states( $country ) ) && ! array_key_exists( strtoupper( $value ), (array) WC()->countries->get_states( $country ) ),
				default    => false,
			};

			if ( $invalid ) {
				/* translators: %s: field label */
				return sprintf( __( '%s is not valid.', 'wc-account-genius' ), $label );
			}
		}

		return '';
	}
}
