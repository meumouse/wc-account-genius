<?php

namespace MeuMouse\Account_Genius\Ui;

defined( 'ABSPATH' ) || exit;

/**
 * The sections of one panel view, in order, as the `Account_Genius/Ui/View/{view}` filter receives
 * them. Native sections are Vue blocks of the view (`items` of the order view); a plugin hides them,
 * moves them to another area, changes their public props, wraps them in a node or replaces them, and
 * inserts nodes of its own. The panel renders the result (`AgViewSections`), so the view itself stays
 * Vue: only what it shows, where and with which texts comes from here.
 *
 *     add_filter( 'Account_Genius/Ui/View/order', function ( View_Manifest $view, array $context ) {
 *         $view->hide( 'downloads' )
 *              ->move( 'tracking', 'main', array( 'before' => 'items' ) )
 *              ->set_props( 'items', array( 'title' => __( 'Products', 'my-plugin' ) ) )
 *              ->insert( Ui::notice( array( 'text' => '…' ) ), array( 'after' => 'tracker' ) );
 *         return $view;
 *     }, 10, 2 );
 *
 * Section ids may be written with the view prefix (`order.items`). Unknown ids are ignored, so a
 * plugin written for another version never breaks the view.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
final class View_Manifest {

	/**
	 * Sections by id: `area`, `type` (native, node, component), `props`, `public` (prop names a
	 * native section accepts), `hidden`, `node`, `wrap`, `size`, `wide`.
	 *
	 * @since 3.0.0
	 * @var array<string, array>
	 */
	private array $sections = array();

	/**
	 * Section ids in order.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	private array $order = array();

	/**
	 * Table columns by key (`label`: only for added or renamed ones, the panel translates the
	 * native headers; `align`, `hidden`, `cell` callback for added ones).
	 *
	 * @since 3.0.0
	 * @var array<string, array>
	 */
	private array $columns = array();

	/**
	 * Inserted nodes so far (for their ids).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	private int $inserted = 0;

	/**
	 * Create the manifest of a view from its definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $view View id (`order`, `account`…).
	 * @param array  $areas Areas of the view, in order.
	 * @param array  $sections Native sections: id => `area`, `props` (public prop names), `size`.
	 * @param array  $columns Table columns: key => `align` (the panel has their headers).
	 */
	public function __construct( private string $view, private array $areas, array $sections = array(), array $columns = array() ) {
		foreach ( $sections as $id => $section ) {
			$this->sections[ $id ] = array(
				'area'   => in_array( $section['area'] ?? '', $areas, true ) ? $section['area'] : (string) reset( $areas ),
				'type'   => 'native',
				'public' => array_values( (array) ( $section['props'] ?? array() ) ),
				'props'  => array(),
				'hidden' => false,
				'size'   => (string) ( $section['size'] ?? '' ),
			);
			$this->order[]         = (string) $id;
		}

		foreach ( $columns as $key => $column ) {
			$this->columns[ $key ] = array(
				'label'  => '',
				'align'  => (string) ( $column['align'] ?? '' ),
				'hidden' => false,
				'native' => true,
			);
		}
	}

	/**
	 * View id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function view(): string {
		return $this->view;
	}

	/**
	 * Areas of the view.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function areas(): array {
		return $this->areas;
	}

	/**
	 * Whether a section exists (hidden or not).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->sections[ $this->id( $id ) ] );
	}

	/**
	 * Ids of the sections shown, in order, optionally of one area.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $area Area, or '' for every one.
	 * @return string[]
	 */
	public function ids( string $area = '' ): array {
		return array_values( array_filter( $this->order, fn( $id ) => ! $this->sections[ $id ]['hidden'] && ( '' === $area || $this->sections[ $id ]['area'] === $area ) ) );
	}

	/**
	 * Hide a section.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @return self
	 */
	public function hide( string $id ): self {
		$id = $this->id( $id );

		if ( isset( $this->sections[ $id ] ) ) {
			$this->sections[ $id ]['hidden'] = true;
		}

		return $this;
	}

	/**
	 * Show a hidden section again.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @return self
	 */
	public function show( string $id ): self {
		$id = $this->id( $id );

		if ( isset( $this->sections[ $id ] ) ) {
			$this->sections[ $id ]['hidden'] = false;
		}

		return $this;
	}

	/**
	 * Move a section to an area, at a position.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @param string $area Area ('' keeps its area).
	 * @param array  $position `before` or `after` a section id, or `at` (`start`, `end`: default).
	 * @return self
	 */
	public function move( string $id, string $area = '', array $position = array() ): self {
		$id = $this->id( $id );

		if ( ! isset( $this->sections[ $id ] ) ) {
			return $this;
		}

		if ( in_array( $area, $this->areas, true ) ) {
			$this->sections[ $id ]['area'] = $area;
		}

		$this->order = array_values( array_diff( $this->order, array( $id ) ) );
		$this->place( $id, $position );

		return $this;
	}

	/**
	 * Change public props of a native section (titles, labels), or props of an inserted node.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @param array  $props Props.
	 * @return self
	 */
	public function set_props( string $id, array $props ): self {
		$id = $this->id( $id );

		if ( ! isset( $this->sections[ $id ] ) ) {
			return $this;
		}

		$section = $this->sections[ $id ];

		if ( 'node' === $section['type'] ) {
			$node = $section['node'];

			foreach ( $props as $name => $value ) {
				$node = $node->prop( (string) $name, $value );
			}

			$this->sections[ $id ]['node'] = $node;

			return $this;
		}

		$allowed = 'component' === $section['type'] ? array_keys( $props ) : $section['public'];
		$ignored = array_diff( array_keys( $props ), $allowed );

		if ( array() !== $ignored && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Section "%s" of the "%s" view has no public props named %s.', $id, $this->view, implode( ', ', $ignored ) ) ), '3.0.0' );
		}

		$this->sections[ $id ]['props'] = array_merge( $section['props'], array_intersect_key( $props, array_flip( $allowed ) ) );

		return $this;
	}

	/**
	 * Insert a node.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Node|array $node Node.
	 * @param array      $position `before` or `after` a section id (its area), or `area` plus `at`
	 *                             (`start`, `end`); `size` (full, two_thirds, half, third) on the
	 *                             dashboard; `wide` (two columns) on the account cards.
	 * @param string     $id Id of the new section (to move or hide it later); generated when empty.
	 * @return self
	 */
	public function insert( Node|array $node, array $position = array(), string $id = '' ): self {
		$id = '' === $id ? $this->view . '-node-' . ( ++$this->inserted ) : sanitize_key( $id );

		if ( isset( $this->sections[ $id ] ) ) {
			return $this;
		}

		$this->sections[ $id ] = array(
			'area'   => $this->area_for( $position ),
			'type'   => 'node',
			'public' => array(),
			'props'  => array(),
			'hidden' => false,
			'node'   => is_array( $node ) ? new Node( (string) ( $node['component'] ?? '' ), (array) ( $node['props'] ?? array() ), (array) ( $node['children'] ?? array() ) ) : $node,
			'size'   => (string) ( $position['size'] ?? '' ),
			'wide'   => ! empty( $position['wide'] ),
		);

		$this->place( $id, $position );

		return $this;
	}

	/**
	 * Add a section drawn by a Vue component an add-on registers
	 * (`window.accountGenius.registerSectionComponent( view, id, component )`), which receives the
	 * view's data and these props.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @param array  $position Like `insert()`.
	 * @param array  $props Props.
	 * @return self
	 */
	public function add_section( string $id, array $position = array(), array $props = array() ): self {
		$id = sanitize_key( $id );

		if ( '' === $id || isset( $this->sections[ $id ] ) ) {
			return $this;
		}

		$this->sections[ $id ] = array(
			'area'   => $this->area_for( $position ),
			'type'   => 'component',
			'public' => array(),
			'props'  => $props,
			'hidden' => false,
			'size'   => (string) ( $position['size'] ?? '' ),
			'wide'   => ! empty( $position['wide'] ),
		);

		$this->place( $id, $position );

		return $this;
	}

	/**
	 * Wrap a section in a container node (card, section, stack, notice…): the section renders after
	 * the node's own children.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @param Node   $wrapper Container node.
	 * @return self
	 */
	public function wrap( string $id, Node $wrapper ): self {
		$id = $this->id( $id );

		if ( isset( $this->sections[ $id ] ) ) {
			$this->sections[ $id ]['wrap'] = $wrapper;
		}

		return $this;
	}

	/**
	 * Replace a section with a node, in its place.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id.
	 * @param Node   $node Node.
	 * @return self
	 */
	public function replace( string $id, Node $node ): self {
		$id = $this->id( $id );

		if ( ! isset( $this->sections[ $id ] ) ) {
			return $this;
		}

		$this->insert( $node, array( 'before' => $id ), $id . '-replacement' );

		return $this->hide( $id );
	}

	/**
	 * Add a table column (the orders table) whose cells are nodes built per row.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string   $key Column key.
	 * @param string   $label Header.
	 * @param callable $cell `fn( $row ): Node|array|null` (a `WC_Order` on the orders table).
	 * @param array    $args `before` or `after` a column key, `align` (right).
	 * @return self
	 */
	public function add_column( string $key, string $label, callable $cell, array $args = array() ): self {
		$key = sanitize_key( $key );

		if ( '' === $key || isset( $this->columns[ $key ] ) ) {
			return $this;
		}

		$column = array(
			'label'  => $label,
			'align'  => 'right' === ( $args['align'] ?? '' ) ? 'right' : '',
			'hidden' => false,
			'native' => false,
			'cell'   => $cell,
		);

		$keys   = array_keys( $this->columns );
		$anchor = (string) ( $args['before'] ?? $args['after'] ?? '' );
		$index  = array_search( $anchor, $keys, true );
		$index  = false === $index ? count( $keys ) - ( isset( $this->columns['actions'] ) ? 1 : 0 ) : $index + ( isset( $args['after'] ) ? 1 : 0 );

		$this->columns = array_slice( $this->columns, 0, max( 0, $index ), true ) + array( $key => $column ) + array_slice( $this->columns, max( 0, $index ), null, true );

		return $this;
	}

	/**
	 * Hide a table column.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Column key.
	 * @return self
	 */
	public function hide_column( string $key ): self {
		if ( isset( $this->columns[ $key ] ) ) {
			$this->columns[ $key ]['hidden'] = true;
		}

		return $this;
	}

	/**
	 * Rename a table column.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Column key.
	 * @param string $label Header.
	 * @return self
	 */
	public function set_column_label( string $key, string $label ): self {
		if ( isset( $this->columns[ $key ] ) ) {
			$this->columns[ $key ]['label'] = $label;
		}

		return $this;
	}

	/**
	 * Cells of the added columns for one row: column key => node.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $row Row (a `WC_Order` on the orders table).
	 * @return array<string, Node|array>
	 */
	public function cells( mixed $row ): array {
		$cells = array();

		foreach ( $this->columns as $key => $column ) {
			if ( $column['hidden'] || empty( $column['cell'] ) ) {
				continue;
			}

			$node = call_user_func( $column['cell'], $row );

			if ( $node instanceof Node || is_array( $node ) ) {
				$cells[ $key ] = $node;
			}
		}

		return $cells;
	}

	/**
	 * Sections shown and columns, with their nodes still as objects (`Views::payload()` validates
	 * them).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{sections: array[], columns: array[]}
	 */
	public function to_array(): array {
		$sections = array();

		foreach ( $this->ids() as $id ) {
			$section = $this->sections[ $id ];
			$entry   = array(
				'id'   => $id,
				'area' => $section['area'],
			);

			if ( 'node' === $section['type'] ) {
				$entry['node'] = $section['node'];
			} elseif ( 'component' === $section['type'] ) {
				$entry['component'] = true;
			}

			if ( array() !== $section['props'] ) {
				$entry['props'] = $section['props'];
			}

			if ( isset( $section['wrap'] ) ) {
				$entry['wrap'] = $section['wrap'];
			}

			if ( '' !== $section['size'] ) {
				$entry['size'] = $section['size'];
			}

			if ( ! empty( $section['wide'] ) ) {
				$entry['wide'] = true;
			}

			$sections[] = $entry;
		}

		$columns = array();

		foreach ( $this->columns as $key => $column ) {
			if ( ! $column['hidden'] ) {
				$columns[] = array_filter(
					array(
						'key'    => (string) $key,
						'label'  => $column['label'],
						'align'  => $column['align'],
						'custom' => ! $column['native'],
					)
				);
			}
		}

		return array(
			'sections' => $sections,
			'columns'  => $columns,
		);
	}

	/**
	 * Section id without the view prefix (`order.items` → `items`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Id.
	 * @return string
	 */
	private function id( string $id ): string {
		return str_starts_with( $id, $this->view . '.' ) ? substr( $id, strlen( $this->view ) + 1 ) : $id;
	}

	/**
	 * Area of a new section from its position.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $position Position.
	 * @return string
	 */
	private function area_for( array $position ): string {
		foreach ( array( 'before', 'after' ) as $key ) {
			$anchor = $this->id( (string) ( $position[ $key ] ?? '' ) );

			if ( isset( $this->sections[ $anchor ] ) ) {
				return $this->sections[ $anchor ]['area'];
			}
		}

		$area = (string) ( $position['area'] ?? '' );

		return in_array( $area, $this->areas, true ) ? $area : (string) end( $this->areas );
	}

	/**
	 * Put a section id in the order list.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Section id (not in the list yet).
	 * @param array  $position `before`, `after` or `at`.
	 * @return void
	 */
	private function place( string $id, array $position ): void {
		foreach ( array( 'before' => 0, 'after' => 1 ) as $key => $offset ) {
			$index = array_search( $this->id( (string) ( $position[ $key ] ?? '' ) ), $this->order, true );

			if ( false !== $index ) {
				array_splice( $this->order, $index + $offset, 0, array( $id ) );

				return;
			}
		}

		if ( 'start' === ( $position['at'] ?? '' ) ) {
			$area  = $this->sections[ $id ]['area'];
			$first = array_search( $area, array_map( fn( $other ) => $this->sections[ $other ]['area'], $this->order ), true );

			array_splice( $this->order, false === $first ? count( $this->order ) : $first, 0, array( $id ) );

			return;
		}

		$this->order[] = $id;
	}
}
