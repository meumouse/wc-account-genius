<?php

namespace MeuMouse\Account_Genius\Ui;

use JsonSerializable;

defined( 'ABSPATH' ) || exit;

/**
 * A component of the customer panel described in PHP: a catalog name, its props, child nodes and an
 * optional action. The Vue panel renders it with the same `shared/ui` component it uses itself
 * (`shared/nodes/UiNodeRenderer.vue`). Build nodes with the `Ui` factory and send them through
 * `Ui::payload()`, which validates them against the `Catalog`.
 *
 * Nodes are immutable: every `with`-style method returns a copy.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
final class Node implements JsonSerializable {

	/**
	 * Create a node.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string      $component Catalog name (`card`, `button`, or an add-on component).
	 * @param array       $props Props, snake_case (`icon_end`, `trend_label`).
	 * @param array       $children Child nodes (Node or array).
	 * @param Action|null $action What pressing the node does.
	 * @param string      $key Stable key among its siblings.
	 */
	public function __construct(
		private string $component,
		private array $props = array(),
		private array $children = array(),
		private ?Action $action = null,
		private string $key = ''
	) {}

	/**
	 * Copy with an action (buttons, links, metrics).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Action $action Action.
	 * @return self
	 */
	public function action( Action $action ): self {
		$copy         = clone $this;
		$copy->action = $action;

		return $copy;
	}

	/**
	 * Copy with other child nodes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $children Child nodes.
	 * @return self
	 */
	public function children( array $children ): self {
		$copy           = clone $this;
		$copy->children = $children;

		return $copy;
	}

	/**
	 * Copy with one prop changed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Prop name.
	 * @param mixed  $value Value.
	 * @return self
	 */
	public function prop( string $name, mixed $value ): self {
		$copy                 = clone $this;
		$copy->props[ $name ] = $value;

		return $copy;
	}

	/**
	 * Copy with a key, so the panel keeps the node's state when its siblings change.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Key.
	 * @return self
	 */
	public function key( string $key ): self {
		$copy      = clone $this;
		$copy->key = $key;

		return $copy;
	}

	/**
	 * Plain array (not validated: send nodes through `Ui::payload()`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function to_array(): array {
		$node = array(
			'component' => $this->component,
			'props'     => self::plain( $this->props ),
		);

		if ( array() !== $this->children ) {
			$node['children'] = self::plain( array_values( $this->children ) );
		}

		if ( null !== $this->action ) {
			$node['action'] = $this->action->to_array();
		}

		if ( '' !== $this->key ) {
			$node['key'] = $this->key;
		}

		return $node;
	}

	/**
	 * JSON shape.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function jsonSerialize(): array {
		return $this->to_array();
	}

	/**
	 * Turn nodes and actions nested in a value (props of type `nodes`, children) into arrays.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public static function plain( mixed $value ): mixed {
		if ( $value instanceof self || $value instanceof Action ) {
			return $value->to_array();
		}

		if ( is_array( $value ) ) {
			return array_map( array( self::class, 'plain' ), $value );
		}

		return $value;
	}
}
