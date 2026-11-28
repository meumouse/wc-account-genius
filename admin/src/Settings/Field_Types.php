<?php

namespace MeuMouse\Account_Genius\Settings;

use MeuMouse\Account_Genius\Icons\Icon_Ref;

defined( 'ABSPATH' ) || exit;

/**
 * Per-type behavior of settings fields: empty values, validation, sanitization and JSON Schema.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Settings
 * @author MeuMouse.com
 */
class Field_Types {

	/**
	 * Empty value of a field type.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field definition (at least "type", and "fields" for objects).
	 * @return mixed
	 */
	public static function empty_value( array $field ): mixed {
		return match ( $field['type'] ) {
			'number'                          => 0,
			'toggle'                          => false,
			'multiselect', 'list', 'repeater', 'icon' => array(),
			'object'                          => self::object_defaults( $field['fields'] ?? array() ),
			default                           => '',
		};
	}

	/**
	 * Validate a raw value. Returns error messages keyed by field path; empty when valid.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $field Normalized field.
	 * @param mixed  $value Raw value.
	 * @param string $path Field path used as the error key.
	 * @return array<string, string>
	 */
	public static function validate( array $field, mixed $value, string $path ): array {
		if ( self::is_empty( $value ) ) {
			return $field['required'] ? array( $path => __( 'This field is required.', 'wc-account-genius' ) ) : array();
		}

		$error = match ( $field['type'] ) {
			'number'      => is_numeric( $value ) ? self::validate_range( $field, (float) $value ) : __( 'Enter a number.', 'wc-account-genius' ),
			'toggle'      => self::is_boolish( $value ) ? '' : __( 'Enter true or false.', 'wc-account-genius' ),
			'select'      => is_scalar( $value ) && array_key_exists( (string) $value, self::option_keys( $field ) ) ? '' : __( 'Choose one of the available options.', 'wc-account-genius' ),
			'multiselect' => self::validate_multiselect( $field, $value ),
			'color'       => self::is_hex_color( $value ) ? '' : __( 'Enter a hex color such as #008aff.', 'wc-account-genius' ),
			'url'         => is_string( $value ) && self::is_http_url( $value ) ? '' : __( 'Enter a valid URL, including https://.', 'wc-account-genius' ),
			'email'       => is_string( $value ) && is_email( $value ) ? '' : __( 'Enter a valid email address.', 'wc-account-genius' ),
			'list'        => is_array( $value ) ? '' : __( 'Enter a list of values.', 'wc-account-genius' ),
			'repeater'    => is_array( $value ) ? self::validate_repeater_size( $field, $value ) : __( 'Enter a list of items.', 'wc-account-genius' ),
			'icon'        => Icon_Ref::is_valid( $value ) ? '' : __( 'Choose a valid icon.', 'wc-account-genius' ),
			'object'      => is_array( $value ) ? '' : __( 'Enter an object.', 'wc-account-genius' ),
			default       => is_scalar( $value ) ? '' : __( 'Enter text.', 'wc-account-genius' ),
		};

		if ( '' !== $error ) {
			return array( $path => $error );
		}

		if ( '' !== $field['pattern'] && is_string( $value ) && ! preg_match( '~' . str_replace( '~', '\~', $field['pattern'] ) . '~u', $value ) ) {
			return array( $path => __( 'The value does not have the expected format.', 'wc-account-genius' ) );
		}

		if ( 'repeater' === $field['type'] ) {
			return self::validate_children_rows( $field, $value, $path );
		}

		if ( 'object' === $field['type'] ) {
			return self::validate_children( $field['fields'], $value, $path );
		}

		return array();
	}

	/**
	 * Sanitize a validated value into its native JSON type.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Normalized field.
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public static function sanitize( array $field, mixed $value ): mixed {
		if ( is_callable( $field['sanitize'] ) ) {
			return call_user_func( $field['sanitize'], $value, $field );
		}

		return match ( $field['type'] ) {
			'textarea'    => sanitize_textarea_field( (string) $value ),
			'number'      => self::sanitize_number( $field, $value ),
			'toggle'      => in_array( $value, array( true, 1, '1', 'true' ), true ),
			'select'      => is_scalar( $value ) && array_key_exists( (string) $value, self::option_keys( $field ) ) ? (string) $value : $field['default'],
			'multiselect' => array_values( array_unique( array_filter( array_map( 'strval', (array) $value ), fn( $item ) => array_key_exists( $item, self::option_keys( $field ) ) ) ) ),
			'color'       => (string) sanitize_hex_color( (string) $value ),
			'url'         => esc_url_raw( trim( (string) $value ) ),
			'email'       => sanitize_email( (string) $value ),
			'icon'        => Icon_Ref::sanitize( $value ),
			'list'        => array_values( array_filter( array_map( fn( $item ) => sanitize_text_field( (string) $item ), (array) $value ), 'strlen' ) ),
			'repeater'    => array_values( array_map( fn( $row ) => self::sanitize_children( $field['fields'], (array) $row ), array_filter( (array) $value, 'is_array' ) ) ),
			'object'      => self::sanitize_children( $field['fields'], (array) $value ),
			// Keys and passwords keep their characters (sanitize_text_field() would drop "%xx" and tags).
			'secret'      => trim( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', (string) $value ) ),
			'copy'        => '',
			default       => sanitize_text_field( (string) $value ),
		};
	}

	/**
	 * JSON Schema of a field value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Normalized field.
	 * @return array
	 */
	public static function json_schema( array $field ): array {
		$schema = match ( $field['type'] ) {
			'number'      => array_filter( array(
				'type'    => $field['integer'] ? 'integer' : 'number',
				'minimum' => $field['min'],
				'maximum' => $field['max'],
			), fn( $value ) => null !== $value ),
			'toggle'      => array( 'type' => 'boolean' ),
			'select'      => array( 'type' => 'string', 'enum' => array_map( 'strval', array_keys( Field::options( $field ) ) ) ),
			'multiselect' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array_map( 'strval', array_keys( Field::options( $field ) ) ) ) ),
			'color'       => array( 'type' => 'string', 'pattern' => '^(#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}))?$' ),
			'url'         => array( 'type' => 'string', 'format' => 'uri' ),
			'email'       => array( 'type' => 'string', 'format' => 'email' ),
			'icon'        => array( 'type' => 'object' ),
			'list'        => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
			'repeater'    => array( 'type' => 'array', 'items' => self::object_schema( $field['fields'] ) ),
			'object'      => self::object_schema( $field['fields'] ),
			default       => array( 'type' => 'string' ),
		};

		// Optional fields are stored as "" until filled in; validation skips empty values, so must the schema.
		if ( '' !== $field['pattern'] && 'string' === ( $schema['type'] ?? '' ) ) {
			$schema['pattern'] = $field['required'] ? $field['pattern'] : '^$|' . $field['pattern'];
		}

		$description = trim( $field['label'] . ( '' !== $field['description'] ? '. ' . $field['description'] : '' ) );

		if ( '' !== $description ) {
			$schema['description'] = $description;
		}

		return $schema;
	}

	/**
	 * Object schema for a list of child fields.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $fields Normalized child fields.
	 * @return array
	 */
	public static function object_schema( array $fields ): array {
		$properties = array();

		foreach ( $fields as $child ) {
			$properties[ $child['key'] ] = self::json_schema( $child );
		}

		$schema = array(
			'type'                 => 'object',
			'properties'           => (object) $properties,
			'additionalProperties' => false,
		);

		if ( ! empty( $properties ) ) {
			$schema['required'] = array_keys( $properties );
		}

		return $schema;
	}

	/**
	 * Whether a string is an absolute http(s) URL. Unlike wp_http_validate_url() it does not
	 * resolve DNS, so local and local development URLs (http://localhost:8080) are accepted.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Value.
	 * @return bool
	 */
	public static function is_http_url( string $value ): bool {
		$parts = wp_parse_url( trim( $value ) );

		return false !== filter_var( trim( $value ), FILTER_VALIDATE_URL )
			&& ! empty( $parts['host'] )
			&& in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true );
	}

	/**
	 * Whether a value can be read as a boolean.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_boolish( mixed $value ): bool {
		return is_bool( $value ) || in_array( $value, array( 0, 1, '0', '1', 'true', 'false' ), true );
	}

	/**
	 * Whether a value is a #rgb or #rrggbb color.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_hex_color( mixed $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value );
	}

	/**
	 * Whether a value counts as empty for the "required" rule.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_empty( mixed $value ): bool {
		return null === $value || '' === $value || array() === $value;
	}

	/**
	 * Option keys as strings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field.
	 * @return array<string, true>
	 */
	private static function option_keys( array $field ): array {
		return array_fill_keys( array_map( 'strval', array_keys( Field::options( $field ) ) ), true );
	}

	/**
	 * Validate a number against min/max.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field.
	 * @param float $number Number.
	 * @return string Error or empty string.
	 */
	private static function validate_range( array $field, float $number ): string {
		if ( null !== $field['min'] && $number < $field['min'] ) {
			/* translators: %s: minimum value. */
			return sprintf( __( 'Enter a number greater than or equal to %s.', 'wc-account-genius' ), $field['min'] );
		}

		if ( null !== $field['max'] && $number > $field['max'] ) {
			/* translators: %s: maximum value. */
			return sprintf( __( 'Enter a number less than or equal to %s.', 'wc-account-genius' ), $field['max'] );
		}

		return '';
	}

	/**
	 * Validate a multiselect value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return string Error or empty string.
	 */
	private static function validate_multiselect( array $field, mixed $value ): string {
		if ( ! is_array( $value ) ) {
			return __( 'Choose from the available options.', 'wc-account-genius' );
		}

		$keys = self::option_keys( $field );

		foreach ( $value as $item ) {
			if ( ! is_scalar( $item ) || ! isset( $keys[ (string) $item ] ) ) {
				return __( 'Choose from the available options.', 'wc-account-genius' );
			}
		}

		return '';
	}

	/**
	 * Validate the number of repeater rows.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field.
	 * @param array $rows Rows.
	 * @return string Error or empty string.
	 */
	private static function validate_repeater_size( array $field, array $rows ): string {
		if ( null !== $field['max_items'] && count( $rows ) > (int) $field['max_items'] ) {
			/* translators: %d: maximum number of items. */
			return sprintf( __( 'Add at most %d items.', 'wc-account-genius' ), (int) $field['max_items'] );
		}

		return '';
	}

	/**
	 * Validate every repeater row.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $field Repeater field.
	 * @param array  $rows Rows.
	 * @param string $path Field path.
	 * @return array<string, string>
	 */
	private static function validate_children_rows( array $field, array $rows, string $path ): array {
		$errors = array();

		foreach ( array_values( $rows ) as $index => $row ) {
			if ( ! is_array( $row ) ) {
				$errors[ $path . '.' . $index ] = __( 'Each item must be an object.', 'wc-account-genius' );
				continue;
			}

			$errors = array_merge( $errors, self::validate_children( $field['fields'], $row, $path . '.' . $index ) );
		}

		return $errors;
	}

	/**
	 * Validate the child fields of an object value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $fields Child fields.
	 * @param array  $value Object value.
	 * @param string $path Field path.
	 * @return array<string, string>
	 */
	private static function validate_children( array $fields, array $value, string $path ): array {
		$errors = array();

		foreach ( $fields as $child ) {
			$errors = array_merge( $errors, self::validate( $child, $value[ $child['key'] ] ?? null, $path . '.' . $child['key'] ) );
		}

		return $errors;
	}

	/**
	 * Sanitize the child fields of an object value. Unknown keys are dropped.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $fields Child fields.
	 * @param array $value Object value.
	 * @return array
	 */
	private static function sanitize_children( array $fields, array $value ): array {
		$clean = array();

		foreach ( $fields as $child ) {
			$clean[ $child['key'] ] = array_key_exists( $child['key'], $value ) ? self::sanitize( $child, $value[ $child['key'] ] ) : $child['default'];
		}

		return $clean;
	}

	/**
	 * Default value of an object field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $fields Child fields.
	 * @return array
	 */
	private static function object_defaults( array $fields ): array {
		$defaults = array();

		foreach ( $fields as $child ) {
			$defaults[ $child['key'] ] = $child['default'] ?? self::empty_value( $child );
		}

		return $defaults;
	}

	/**
	 * Sanitize a number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return int|float
	 */
	private static function sanitize_number( array $field, mixed $value ): int|float {
		if ( ! is_numeric( $value ) ) {
			return $field['default'];
		}

		$number = $field['integer'] ? (int) $value : (float) $value;

		if ( null !== $field['min'] ) {
			$number = max( $field['min'], $number );
		}

		if ( null !== $field['max'] ) {
			$number = min( $field['max'], $number );
		}

		return $number;
	}
}
