<?php

namespace MeuMouse\Account_Genius\Ui;

use MeuMouse\Account_Genius\Settings\Field;
use MeuMouse\Account_Genius\Settings\Field_Types;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks add-ons offer to the merchant's "sections" tabs, next to text, cards, FAQ, call to action
 * and links. The merchant fills their fields in the tab editor (settings field definitions, drawn like
 * module settings); the panel shows the nodes their callback builds from those values.
 *
 *     add_filter( 'Account_Genius/Tabs/Section_Types', function ( array $types ) {
 *         $types['coupon'] = array(
 *             'label'  => __( 'Coupon', 'my-plugin' ),
 *             'fields' => array( array( 'key' => 'code', 'type' => 'text', 'label' => __( 'Code', 'my-plugin' ) ) ),
 *             'render' => fn( array $values, WP_User $user ) => array( Ui::copy_field( $values['code'] ) ),
 *         );
 *         return $types;
 *     } );
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
class Section_Types {

	/**
	 * Block types of the core (Tab_Repository::BLOCKS), which add-ons can't replace.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	private const CORE = array( 'text', 'cards', 'faq', 'cta', 'links' );

	/**
	 * Types, once filtered.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $types = null;

	/**
	 * Every add-on block type: `label`, `fields` (normalized field definitions), `render`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function all(): array {
		if ( null !== $this->types ) {
			return $this->types;
		}

		/**
		 * Filter the blocks add-ons offer to "sections" tabs: type => `label`, `fields` (settings
		 * field definitions: text, textarea, number, toggle, select, url, email, color, icon…) and
		 * `render` (`fn( array $values, WP_User $user ): array` of nodes).
		 *
		 * @since 3.0.0
		 * @param array $types Block types.
		 */
		$types       = (array) apply_filters( 'Account_Genius/Tabs/Section_Types', array() );
		$this->types = array();

		foreach ( $types as $type => $definition ) {
			$type = sanitize_key( (string) $type );

			if ( '' === $type || in_array( $type, self::CORE, true ) || ! is_array( $definition ) || ! is_callable( $definition['render'] ?? null ) ) {
				continue;
			}

			$this->types[ $type ] = array(
				'label'  => (string) ( $definition['label'] ?? $type ),
				'fields' => array_map( array( Field::class, 'normalize' ), array_values( array_filter( (array) ( $definition['fields'] ?? array() ), 'is_array' ) ) ),
				'render' => $definition['render'],
			);
		}

		return $this->types;
	}

	/**
	 * Whether a block type comes from an add-on.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type Block type.
	 * @return bool
	 */
	public function has( string $type ): bool {
		return isset( $this->all()[ $type ] );
	}

	/**
	 * Values of a block, sanitized by its field definitions (missing ones take their default).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type Block type.
	 * @param mixed  $values Values.
	 * @return array
	 */
	public function sanitize( string $type, mixed $values ): array {
		$values = (array) $values;
		$clean  = array();

		foreach ( $this->all()[ $type ]['fields'] ?? array() as $field ) {
			$clean[ $field['key'] ] = array_key_exists( $field['key'], $values ) ? Field_Types::sanitize( $field, $values[ $field['key'] ] ) : $field['default'];
		}

		return $clean;
	}

	/**
	 * What the tab editor needs: type, label and the fields as the admin panel draws them.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function for_admin(): array {
		$types = array();

		foreach ( $this->all() as $type => $definition ) {
			$types[] = array(
				'type'   => $type,
				'label'  => $definition['label'],
				'fields' => array_map( array( Field::class, 'for_client' ), $definition['fields'] ),
			);
		}

		return $types;
	}

	/**
	 * Nodes of a block for a customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array   $block Block (`type`, `values`).
	 * @param WP_User $user Customer.
	 * @return array Payload (`nodes`, `icons`).
	 */
	public function payload( array $block, WP_User $user ): array {
		$definition = $this->all()[ $block['type'] ] ?? null;

		if ( null === $definition ) {
			return Ui::payload( array() );
		}

		return Ui::payload( (array) call_user_func( $definition['render'], $this->sanitize( $block['type'], $block['values'] ?? array() ), $user ) );
	}
}
