<?php

namespace MeuMouse\Account_Genius\Settings;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and saves module settings.
 *
 * Values are stored in native JSON types in `account_genius_settings` as
 * array( module_id => array( key => value ) ).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Settings
 * @author MeuMouse.com
 */
class Repository {

	/**
	 * Option name.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const OPTION = 'account_genius_settings';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Schema_Registry $schema Settings schema.
	 */
	public function __construct( private Schema_Registry $schema ) {}

	/**
	 * Every setting of a module with defaults applied.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array
	 */
	public function all( string $module ): array {
		return $this->values( $module );
	}

	/**
	 * Get one setting.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param string $key Field key.
	 * @param mixed  $fallback Returned when the field does not exist.
	 * @return mixed
	 */
	public function get( string $module, string $key, mixed $fallback = null ): mixed {
		if ( ! $this->schema->field( $module, $key ) ) {
			return $fallback;
		}

		return $this->values( $module )[ $key ] ?? $fallback;
	}

	/**
	 * Values of the public fields only (sent to the customer panel).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array
	 */
	public function public_values( string $module ): array {
		return array_filter(
			$this->values( $module ),
			fn( $key ) => 'public' === ( $this->schema->field( $module, (string) $key )['visibility'] ?? '' ),
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Settings of a module for the admin client.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array
	 */
	public function for_client( string $module ): array {
		$values  = $this->values( $module );
		$secrets = array();

		// Secrets are write only: the client learns whether one is saved, never the value.
		foreach ( $this->schema->fields( $module ) as $key => $field ) {
			if ( 'secret' === $field['type'] ) {
				$secrets[ $key ] = '' !== (string) ( $values[ $key ] ?? '' );
				$values[ $key ]  = '';
			}
		}

		return array(
			'module'  => $module,
			'values'  => (object) $values,
			'secrets' => (object) $secrets,
		);
	}

	/**
	 * Validate and save a partial update. Keys not present keep their value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param array  $input Values keyed by field key.
	 * @return array|WP_Error Settings for the client, or a validation error.
	 */
	public function save( string $module, array $input ): array|WP_Error {
		$input = $this->merge_objects( $module, $this->protect( $module, $input ) );
		$error = $this->validate( $module, $input );

		if ( $error ) {
			return $error;
		}

		$fields  = $this->schema->fields( $module );
		$old     = $this->values( $module );
		$new     = $old;
		$changed = array();

		foreach ( $input as $key => $value ) {
			if ( ! isset( $fields[ $key ] ) ) {
				continue;
			}

			$new[ $key ] = Field_Types::sanitize( $fields[ $key ], $value );

			if ( $new[ $key ] !== $old[ $key ] ) {
				$changed[] = $key;

				// Only changed values reach the other plugin's option: an untouched one keeps its own default.
				if ( '' !== $fields[ $key ]['option'] ) {
					update_option( $fields[ $key ]['option'], self::to_option( $fields[ $key ], $new[ $key ] ) );
				}
			}
		}

		$stored            = $this->stored();
		$stored[ $module ] = $this->storable( $module, $new );

		update_option( self::OPTION, $stored, true );

		if ( ! empty( $changed ) ) {
			/**
			 * Fires after module settings changed.
			 *
			 * @since 3.0.0
			 * @param string   $module Module id.
			 * @param array    $new New values.
			 * @param array    $old Previous values.
			 * @param string[] $changed Changed keys.
			 */
			do_action( 'Account_Genius/Settings/Saved', $module, $new, $old, $changed );
		}

		return $this->for_client( $module );
	}

	/**
	 * Validate a partial update without saving it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param array  $input Values keyed by field key.
	 * @return WP_Error|null Null when valid.
	 */
	public function validate( string $module, array $input ): ?WP_Error {
		if ( ! $this->schema->has_module( $module ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Unknown settings module.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		$input  = $this->merge_objects( $module, $this->protect( $module, $input ) );
		$fields = $this->schema->fields( $module );
		$errors = array();

		foreach ( $input as $key => $value ) {
			if ( ! isset( $fields[ $key ] ) ) {
				continue;
			}

			$field  = $fields[ $key ];
			$errors = array_merge( $errors, Field_Types::validate( $field, $value, $key ) );

			if ( ! isset( $errors[ $key ] ) && is_callable( $field['validate'] ) ) {
				$result = call_user_func( $field['validate'], $value, $field, $input );

				if ( is_wp_error( $result ) ) {
					$errors[ $key ] = $result->get_error_message();
				} elseif ( is_string( $result ) && '' !== $result ) {
					$errors[ $key ] = $result;
				}
			}
		}

		if ( empty( $errors ) ) {
			return null;
		}

		return new WP_Error(
			'account_genius_validation_failed',
			__( 'Some settings are invalid.', 'wc-account-genius' ),
			array(
				'status' => 422,
				'fields' => $errors,
			)
		);
	}

	/**
	 * Reset one module, or every module, to the defaults.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string|null $module Module id, or null for all.
	 * @return void
	 */
	public function reset( ?string $module = null ): void {
		$stored = $this->stored();

		if ( null === $module ) {
			$stored = array();
		} else {
			unset( $stored[ $module ] );
		}

		update_option( self::OPTION, $stored, true );

		/**
		 * Fires after settings were reset.
		 *
		 * @since 3.0.0
		 * @param string|null $module Module id, or null for every module.
		 */
		do_action( 'Account_Genius/Settings/Reset', $module );
	}

	/**
	 * Export every setting of the registered modules. Secrets and computed `copy` values stay out
	 * (an export file is shared and moved between sites), and so do the values another plugin keeps in
	 * its own options (`option` fields: WooCommerce's account settings).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function export(): array {
		$settings = array();

		foreach ( $this->schema->modules() as $module ) {
			$settings[ $module ] = array_filter(
				$this->values( $module ),
				function ( $key ) use ( $module ) {
					$field = $this->schema->field( $module, (string) $key );

					return ! in_array( $field['type'] ?? '', Field::PROTECTED_TYPES, true ) && '' === ( $field['option'] ?? '' );
				},
				ARRAY_FILTER_USE_KEY
			);
		}

		return $settings;
	}

	/**
	 * Object fields accept partial updates: merge the incoming keys over the current value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param array  $input Incoming values.
	 * @return array
	 */
	private function merge_objects( string $module, array $input ): array {
		$current = $this->values( $module );

		foreach ( $input as $key => $value ) {
			$field = $this->schema->field( $module, (string) $key );

			if ( $field && 'object' === $field['type'] && is_array( $value ) && is_array( $current[ $key ] ?? null ) ) {
				$input[ $key ] = array_merge( $current[ $key ], $value );
			}
		}

		return $input;
	}

	/**
	 * Current values of a module with defaults applied (to the keys of objects too). Unknown stored
	 * keys are ignored; `option` fields read their WordPress option.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array
	 */
	private function values( string $module ): array {
		$stored   = $this->stored()[ $module ] ?? array();
		$defaults = $this->schema->defaults( $module );
		$values   = array_merge( $defaults, array_intersect_key( (array) $stored, $defaults ) );

		foreach ( $this->schema->fields( $module ) as $key => $field ) {
			if ( 'object' === $field['type'] && is_array( $defaults[ $key ] ?? null ) && is_array( $values[ $key ] ?? null ) ) {
				$values[ $key ] = array_merge( $defaults[ $key ], $values[ $key ] );
			}

			if ( 'copy' === $field['type'] ) {
				$values[ $key ] = is_callable( $field['value_callback'] ) ? (string) call_user_func( $field['value_callback'], $field ) : (string) $field['default'];
			}

			if ( '' !== $field['option'] ) {
				$values[ $key ] = self::from_option( $field, get_option( $field['option'], null ) );
			}
		}

		return $values;
	}

	/**
	 * Value of an `option` field from its WordPress option (null: the option is not saved yet, so the
	 * field default applies).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Normalized field.
	 * @param mixed $raw Option value.
	 * @return mixed
	 */
	private static function from_option( array $field, mixed $raw ): mixed {
		if ( null === $raw || false === $raw ) {
			return $field['default'];
		}

		return Field_Types::sanitize( $field, 'toggle' === $field['type'] ? ( 'yes' === $raw || true === $raw || '1' === $raw ) : $raw );
	}

	/**
	 * Value of an `option` field as its WordPress option stores it ("yes" / "no" for toggles).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $field Normalized field.
	 * @param mixed $value Sanitized value.
	 * @return mixed
	 */
	private static function to_option( array $field, mixed $value ): mixed {
		return 'toggle' === $field['type'] ? ( $value ? 'yes' : 'no' ) : $value;
	}

	/**
	 * Drop what the client may not write: `copy` values (computed) and empty `secret` values (the
	 * client never gets the saved secret back, so an empty value keeps it; `null` removes it).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param array  $input Incoming values.
	 * @return array
	 */
	private function protect( string $module, array $input ): array {
		foreach ( $input as $key => $value ) {
			$field = $this->schema->field( $module, (string) $key );

			if ( ! $field ) {
				continue;
			}

			if ( 'copy' === $field['type'] || ( 'secret' === $field['type'] && '' === $value ) ) {
				unset( $input[ $key ] );
			}
		}

		return $input;
	}

	/**
	 * Values as stored: without the computed `copy` fields and the `option` fields (kept in their own
	 * WordPress option).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param array  $values Values.
	 * @return array
	 */
	private function storable( string $module, array $values ): array {
		foreach ( $this->schema->fields( $module ) as $key => $field ) {
			if ( 'copy' === $field['type'] || '' !== $field['option'] ) {
				unset( $values[ $key ] );
			}
		}

		return $values;
	}

	/**
	 * Raw stored settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	private function stored(): array {
		return (array) get_option( self::OPTION, array() );
	}
}
