<?php

namespace MeuMouse\Account_Genius\Settings;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Normalizes settings field definitions. A field is declared once and drives defaults, validation,
 * sanitization, the admin UI and the customer boot payload (public fields only).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Settings
 * @author MeuMouse.com
 */
class Field {

	/**
	 * Supported field types.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const TYPES = array( 'text', 'textarea', 'number', 'toggle', 'select', 'multiselect', 'color', 'url', 'email', 'icon', 'list', 'repeater', 'object', 'secret', 'copy' );

	/**
	 * Types whose value is never stored from the client as is: `secret` (write only: the admin client
	 * gets an empty value and whether one is set) and `copy` (read only: the value comes from
	 * `value_callback`, e.g. a URL to paste into another service).
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const PROTECTED_TYPES = array( 'secret', 'copy' );

	/**
	 * Supported visibilities: public values reach the customer panel, private ones stay in the admin.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const VISIBILITIES = array( 'public', 'private' );

	/**
	 * Normalize a field definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $definition Raw definition.
	 * @return array Normalized definition.
	 * @throws InvalidArgumentException When the definition is invalid.
	 */
	public static function normalize( array $definition ): array {
		$field = array_merge( array(
			'key'              => '',
			'type'             => 'text',
			'label'            => '',
			'description'      => '',
			'default'          => null,
			'visibility'       => 'private',
			'required'         => false,
			'pattern'          => '',
			'placeholder'      => '',
			'options'          => array(),
			// Callable returning the options, resolved when needed (e.g. data another plugin loads on init).
			'options_callback' => null,
			// Short tag shown next to an option (value => text), e.g. "Recommended".
			'option_badges'    => array(),
			'fields'           => array(),
			'section'          => 'general',
			'depends_on'       => array(),
			'min'              => null,
			'max'              => null,
			'step'             => null,
			'integer'          => false,
			'max_items'        => null,
			'item_label'       => '',
			'sanitize'         => null,
			'validate'         => null,
			// `copy` fields: callable returning the value shown (computed when read, never stored).
			'value_callback'   => null,
			// WordPress option that holds the value instead of `account_genius_settings` (settings another
			// plugin owns, such as WooCommerce's). Toggles are stored as "yes" / "no", like WooCommerce does.
			'option'           => '',
		), $definition );

		if ( ! is_string( $field['key'] ) || ! preg_match( '/^[a-z][a-z0-9_]{0,63}$/', $field['key'] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'Invalid settings field key "%s".', is_string( $field['key'] ) ? $field['key'] : gettype( $field['key'] ) ) ) );
		}

		if ( ! in_array( $field['type'], self::TYPES, true ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'Unknown settings field type "%s" for "%s".', $field['type'], $field['key'] ) ) );
		}

		// Secrets never reach the customer panel.
		if ( ! in_array( $field['visibility'], self::VISIBILITIES, true ) || 'secret' === $field['type'] ) {
			$field['visibility'] = 'private';
		}

		if ( ! is_callable( $field['value_callback'] ) ) {
			$field['value_callback'] = null;
		}

		if ( ! is_string( $field['option'] ) || ! preg_match( '/^[a-z][a-z0-9_]{0,190}$/', $field['option'] ) || in_array( $field['type'], self::PROTECTED_TYPES, true ) ) {
			$field['option'] = '';
		}

		if ( in_array( $field['type'], array( 'repeater', 'object' ), true ) ) {
			$field['fields'] = array_map( fn( $child ) => self::normalize( (array) $child ), array_values( (array) $field['fields'] ) );
		}

		$field['options']       = (array) $field['options'];
		$field['option_badges'] = array_filter( array_map( 'strval', (array) $field['option_badges'] ), 'strlen' );

		if ( ! is_callable( $field['options_callback'] ) ) {
			$field['options_callback'] = null;
		}

		$field['required'] = (bool) $field['required'];
		$field['integer']  = (bool) $field['integer'];

		if ( null === $field['default'] ) {
			$field['default'] = Field_Types::empty_value( $field );
		}

		return $field;
	}

	/**
	 * Options of a select or multiselect: the static list, or the result of `options_callback`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Normalized field.
	 * @return array<string|int, string> Value => label.
	 */
	public static function options( array $field ): array {
		if ( isset( $field['options_callback'] ) && is_callable( $field['options_callback'] ) ) {
			return (array) call_user_func( $field['options_callback'], $field );
		}

		return (array) ( $field['options'] ?? array() );
	}

	/**
	 * Strip server-only keys (callables) for the admin client.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Normalized field.
	 * @return array
	 */
	public static function for_client( array $field ): array {
		$options = self::options( $field );
		$badges  = (array) ( $field['option_badges'] ?? array() );

		unset( $field['sanitize'], $field['validate'], $field['options_callback'], $field['value_callback'], $field['option_badges'] );

		if ( ! empty( $field['fields'] ) ) {
			$field['fields'] = array_map( array( self::class, 'for_client' ), $field['fields'] );
		}

		// A list keeps option order in JSON; an object keyed by value would not.
		$field['options'] = array_map(
			fn( $value, $label ) => array( 'value' => (string) $value, 'label' => (string) $label ) + ( isset( $badges[ $value ] ) ? array( 'badge' => (string) $badges[ $value ] ) : array() ),
			array_keys( $options ),
			array_values( $options )
		);

		return $field;
	}
}
