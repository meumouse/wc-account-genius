<?php

namespace MeuMouse\Account_Genius\Settings;

use InvalidArgumentException;
use MeuMouse\Account_Genius\Modules\Module_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the normalized settings fields and sections of every module.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Settings
 * @author MeuMouse.com
 */
class Schema_Registry {

	/**
	 * Normalized fields: array( module_id => array( key => field ) ).
	 *
	 * @since 3.0.0
	 * @var array<string, array<string, array>>
	 */
	private array $fields = array();

	/**
	 * Sections: array( module_id => array( section_id => array( label, description ) ) ).
	 *
	 * @since 3.0.0
	 * @var array<string, array>
	 */
	private array $sections = array();

	/**
	 * Register the settings of a module.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Module_Interface $module Module.
	 * @return void
	 * @throws InvalidArgumentException When a field is invalid or duplicated.
	 */
	public function register_module( Module_Interface $module ): void {
		$id = $module->id();

		/**
		 * Filter the settings fields of a module. Add-ons use it to extend an existing module.
		 *
		 * @since 3.0.0
		 * @param array            $fields Field definitions.
		 * @param Module_Interface $module Module.
		 */
		$definitions = (array) apply_filters( "Account_Genius/Settings/Fields/{$id}", $module->settings(), $module );
		$fields      = array();

		foreach ( $definitions as $definition ) {
			$field = Field::normalize( (array) $definition );

			if ( isset( $fields[ $field['key'] ] ) ) {
				throw new InvalidArgumentException( esc_html( sprintf( 'Duplicate settings field "%s" in module "%s".', $field['key'], $id ) ) );
			}

			$fields[ $field['key'] ] = $field;
		}

		$this->fields[ $id ]   = $fields;
		$this->sections[ $id ] = $module->sections();
	}

	/**
	 * Get the fields of a module.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array<string, array>
	 */
	public function fields( string $module ): array {
		return $this->fields[ $module ] ?? array();
	}

	/**
	 * Get one field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @param string $key Field key.
	 * @return array|null
	 */
	public function field( string $module, string $key ): ?array {
		return $this->fields[ $module ][ $key ] ?? null;
	}

	/**
	 * Whether a module registered settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return bool
	 */
	public function has_module( string $module ): bool {
		return isset( $this->fields[ $module ] );
	}

	/**
	 * Default values of the fields.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array
	 */
	public function defaults( string $module ): array {
		return array_map( fn( $field ) => $field['default'], $this->fields( $module ) );
	}

	/**
	 * Ids of the modules with registered settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function modules(): array {
		return array_keys( $this->fields );
	}

	/**
	 * Sections and fields of a module for the admin client.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $module Module id.
	 * @return array
	 */
	public function for_client( string $module ): array {
		$sections = array();

		foreach ( $this->sections[ $module ] ?? array() as $id => $section ) {
			$sections[] = array(
				'id'          => (string) $id,
				'label'       => (string) ( $section['label'] ?? '' ),
				'description' => (string) ( $section['description'] ?? '' ),
			);
		}

		return array(
			'sections' => $sections,
			'fields'   => array_values( array_map( array( Field::class, 'for_client' ), $this->fields( $module ) ) ),
		);
	}
}
