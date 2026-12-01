<?php

namespace MeuMouse\Account_Genius\Ui;

defined( 'ABSPATH' ) || exit;

/**
 * Components a node may name, with the props each one accepts. It mirrors the node registry of the
 * panel (`app/src/shared/nodes/registry.ts`): a node or prop missing here never reaches the browser.
 *
 * Each component: `props` (name => spec), `children` (whether it renders child nodes) and `action`
 * (false, true for every action type, or the list of types it supports). Prop specs have a `type`:
 *
 * - `string`: one line of text; `text`: text that keeps its line breaks (both rendered as text);
 * - `int`, `number`, `bool`; `scalar`: a number or a string, as given (a metric value);
 * - `enum`: one of `values` (otherwise `default`, or nothing);
 * - `icon`: a Boxicons name (`gift`) or an icon reference (`Icons\Icon_Ref`);
 * - `url`: http, https, mailto or tel (`protocols` narrows it);
 * - `html`: markup allowed in posts (`wp_kses_post()`), rendered inside `.ag-raw`;
 * - `nodes`: more nodes, rendered in a named slot (a card's `actions`);
 * - `numbers`: a list of numbers (a sparkline);
 * - `items`: a list of objects, each validated with the specs in `fields`;
 * - `link`: `label` plus a `url` (and `new_tab`) or an `endpoint` (and `value`).
 *
 * `required` props drop the node (or the item) when they are missing or empty.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
class Catalog {

	/**
	 * Components, once filtered.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $components = null;

	/**
	 * Default props per component, once filtered.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $prop_defaults = null;

	/**
	 * Every component, add-on ones included.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{props: array, children: bool, action: bool|string[]}>
	 */
	public function all(): array {
		if ( null !== $this->components ) {
			return $this->components;
		}

		/**
		 * Filter the components nodes may use. Add-ons that register a Vue component for nodes
		 * (`window.accountGenius.registerNodeComponent( name, component )`) declare it here with the
		 * props it accepts, e.g. `'my-plugin/points' => array( 'props' => array( 'balance' =>
		 * array( 'type' => 'int', 'required' => true ) ) )`.
		 *
		 * @since 3.0.0
		 * @param array $components Name => `props`, `children`, `action`.
		 */
		$components = (array) apply_filters( 'Account_Genius/Ui/Catalog', $this->defaults() );
		$clean      = array();

		foreach ( $components as $name => $component ) {
			if ( ! is_string( $name ) || ! preg_match( '#^[a-z0-9][a-z0-9_/-]*$#', $name ) || ! is_array( $component ) ) {
				continue;
			}

			$action = $component['action'] ?? false;

			$clean[ $name ] = array(
				'props'    => is_array( $component['props'] ?? null ) ? $component['props'] : array(),
				'children' => (bool) ( $component['children'] ?? false ),
				'action'   => is_array( $action ) ? array_values( array_intersect( Action::TYPES, $action ) ) : (bool) $action,
			);
		}

		$this->components = $clean;

		return $clean;
	}

	/**
	 * Props every node of a component gets unless it sets them.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Component name.
	 * @return array
	 */
	public function defaults_for( string $name ): array {
		if ( null === $this->prop_defaults ) {
			/**
			 * Filter the props nodes get by default, per component: behavior and wording shared by
			 * every node of the panel, e.g. `array( 'button' => array( 'size' => 'sm' ) )`. Colors,
			 * radii and spacing belong to the appearance settings, not here.
			 *
			 * @since 3.0.0
			 * @param array $defaults Component name => props.
			 */
			$defaults            = (array) apply_filters( 'Account_Genius/Ui/Component_Defaults', array() );
			$this->prop_defaults = array_filter( $defaults, 'is_array' );
		}

		return $this->prop_defaults[ $name ] ?? array();
	}

	/**
	 * One component, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Component name.
	 * @return array|null
	 */
	public function get( string $name ): ?array {
		return $this->all()[ $name ] ?? null;
	}

	/**
	 * Forget the filtered list (tests, add-ons registered late).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function flush(): void {
		$this->components    = null;
		$this->prop_defaults = null;
	}

	/**
	 * Components of the core.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	private function defaults(): array {
		$tones      = array( 'neutral', 'success', 'info', 'warning', 'danger' );
		$string     = array( 'type' => 'string' );
		$required   = array( 'type' => 'string', 'required' => true );
		$icon       = array( 'type' => 'icon' );
		$gap        = array( 'type' => 'enum', 'values' => array( 'sm', 'md', 'lg' ) );
		$navigation = array( 'link', 'navigate' );

		return array(
			'stack'            => array(
				'props'    => array(
					'gap'       => $gap,
					'direction' => array( 'type' => 'enum', 'values' => array( 'column', 'row' ) ),
					'align'     => array( 'type' => 'enum', 'values' => array( 'start', 'center', 'end', 'stretch' ) ),
					'justify'   => array( 'type' => 'enum', 'values' => array( 'start', 'center', 'end', 'between' ) ),
					'wrap'      => array( 'type' => 'bool' ),
				),
				'children' => true,
			),
			'grid'             => array(
				'props'    => array(
					'columns' => array( 'type' => 'enum', 'values' => array( 1, 2, 3, 4 ) ),
					'gap'     => $gap,
				),
				'children' => true,
			),
			'card'             => array(
				'props'    => array(
					'title'       => $string,
					'description' => $string,
					'flush'       => array( 'type' => 'bool' ),
					'actions'     => array( 'type' => 'nodes' ),
					'footer'      => array( 'type' => 'nodes' ),
				),
				'children' => true,
			),
			'section'          => array(
				'props'    => array(
					'title'       => $string,
					'description' => $string,
					'actions'     => array( 'type' => 'nodes' ),
				),
				'children' => true,
			),
			'heading'          => array(
				'props' => array(
					'text'  => $required,
					'level' => array( 'type' => 'enum', 'values' => array( 2, 3, 4 ) ),
				),
			),
			'text'             => array(
				'props' => array(
					'text'  => array( 'type' => 'text', 'required' => true ),
					'muted' => array( 'type' => 'bool' ),
					'size'  => array( 'type' => 'enum', 'values' => array( 'sm', 'md' ) ),
				),
			),
			'notice'           => array(
				'props'    => array(
					'tone'  => array( 'type' => 'enum', 'values' => array( 'success', 'error', 'info', 'warning' ) ),
					'title' => $string,
					'text'  => array( 'type' => 'text' ),
				),
				'children' => true,
			),
			'badge'            => array(
				'props' => array(
					'text' => $required,
					'tone' => array( 'type' => 'enum', 'values' => $tones ),
					'icon' => $icon,
				),
			),
			'button'           => array(
				'props'  => array(
					'label'    => $required,
					'variant'  => array( 'type' => 'enum', 'values' => array( 'primary', 'secondary', 'outline', 'ghost', 'danger' ) ),
					'size'     => array( 'type' => 'enum', 'values' => array( 'sm', 'md', 'lg' ) ),
					'icon'     => $icon,
					'icon_end' => $icon,
					'block'    => array( 'type' => 'bool' ),
					'disabled' => array( 'type' => 'bool' ),
				),
				'action' => true,
			),
			'link'             => array(
				'props'  => array(
					'label' => $required,
					'muted' => array( 'type' => 'bool' ),
				),
				'action' => true,
			),
			'icon'             => array(
				'props' => array(
					'icon'  => array( 'type' => 'icon', 'required' => true ),
					'size'  => array( 'type' => 'int' ),
					'label' => $string,
				),
			),
			'description_list' => array(
				'props' => array(
					'items'   => array(
						'type'     => 'items',
						'required' => true,
						'fields'   => array(
							'label' => $required,
							'value' => array( 'type' => 'scalar' ),
						),
					),
					'columns' => array( 'type' => 'enum', 'values' => array( 1, 2 ) ),
				),
			),
			'list'             => array(
				'props' => array(
					'items'   => array(
						'type'     => 'items',
						'required' => true,
						'fields'   => array(
							'id'          => $string,
							'title'       => $required,
							'description' => $string,
							'icon'        => $icon,
							'tone'        => array( 'type' => 'enum', 'values' => $tones ),
							'meta'        => $string,
							'highlight'   => array( 'type' => 'bool' ),
							'link'        => array( 'type' => 'link' ),
						),
					),
					'divided' => array( 'type' => 'bool' ),
				),
			),
			'metric'           => array(
				'props'  => array(
					'label'       => $required,
					'value'       => array( 'type' => 'scalar', 'required' => true ),
					'icon'        => $icon,
					'trend'       => array( 'type' => 'number' ),
					'trend_label' => $string,
					'hint'        => $string,
					'sparkline'   => array( 'type' => 'numbers' ),
				),
				'action' => $navigation,
			),
			'stat_tile'        => array(
				'props' => array(
					'label' => $required,
					'value' => array( 'type' => 'scalar', 'required' => true ),
					'icon'  => $icon,
					'hint'  => $string,
				),
			),
			'progress'         => array(
				'props' => array(
					'value'   => array( 'type' => 'number', 'required' => true ),
					'label'   => $required,
					'variant' => array( 'type' => 'enum', 'values' => array( 'bar', 'ring' ) ),
					'tone'    => array( 'type' => 'enum', 'values' => array( 'primary', 'success', 'warning', 'danger' ) ),
					'size'    => array( 'type' => 'int' ),
					'display' => $string,
				),
			),
			'timeline'         => array(
				'props' => array(
					'items' => array(
						'type'     => 'items',
						'required' => true,
						'fields'   => array(
							'id'        => array( 'type' => 'scalar' ),
							'title'     => $required,
							'date'      => $string,
							'text'      => array( 'type' => 'text' ),
							'highlight' => array( 'type' => 'bool' ),
						),
					),
				),
			),
			'copy_field'       => array(
				'props' => array(
					'value' => $required,
					'label' => $string,
				),
			),
			'empty_state'      => array(
				'props'    => array(
					'icon'        => $icon,
					'title'       => $required,
					'description' => $string,
				),
				'children' => true,
			),
			'divider'          => array(
				'props' => array(
					'label' => $string,
				),
			),
			'image'            => array(
				'props' => array(
					'src'     => array( 'type' => 'url', 'required' => true, 'protocols' => array( 'http', 'https' ) ),
					'alt'     => $string,
					'width'   => array( 'type' => 'int' ),
					'height'  => array( 'type' => 'int' ),
					'rounded' => array( 'type' => 'bool' ),
				),
			),
			'html'             => array(
				'props' => array(
					'html' => array( 'type' => 'html', 'required' => true ),
				),
			),
			'form'             => array(
				'props'  => array(
					'fields'       => array(
						'type'     => 'items',
						'required' => true,
						'fields'   => array(
							'key'         => $required,
							'type'        => array( 'type' => 'enum', 'values' => array( 'text', 'email', 'number', 'tel', 'url', 'password', 'date', 'textarea', 'select', 'checkbox', 'toggle', 'hidden' ) ),
							'label'       => $string,
							'hint'        => $string,
							'placeholder' => $string,
							'required'    => array( 'type' => 'bool' ),
							'value'       => array( 'type' => 'scalar' ),
							'checked'     => array( 'type' => 'bool' ),
							'options'     => array(
								'type'   => 'items',
								'fields' => array(
									'value' => array( 'type' => 'scalar', 'required' => true ),
									'label' => $required,
								),
							),
						),
					),
					'submit_label' => $required,
					'submit_icon'  => $icon,
					'columns'      => array( 'type' => 'enum', 'values' => array( 1, 2 ) ),
				),
				'action' => array( 'request' ),
			),
		);
	}
}
