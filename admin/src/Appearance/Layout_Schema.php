<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Layout options of the customer panel (structure rather than style): color scheme, navigation
 * placement, Canvas header and background, container width, list layouts, toasts and dashboard widgets.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Layout_Schema {

	/**
	 * Dashboard widgets the panel ships.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const WIDGETS = array( 'welcome', 'stats', 'recent_orders', 'shortcuts' );

	/**
	 * Every option, keyed by key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{key: string, type: string, label: string, default: mixed, options: array}>
	 */
	public function options(): array {
		$options = array(
			$this->select( 'color_scheme', __( 'Color scheme', 'wc-account-genius' ), 'light', array(
				'light' => __( 'Light', 'wc-account-genius' ),
				'dark'  => __( 'Dark', 'wc-account-genius' ),
				'auto'  => __( 'Follow the device', 'wc-account-genius' ),
			) ),
			$this->select( 'nav_position', __( 'Navigation position', 'wc-account-genius' ), 'left', array(
				'left'  => __( 'Left sidebar', 'wc-account-genius' ),
				'right' => __( 'Right sidebar', 'wc-account-genius' ),
				'top'   => __( 'Top tabs', 'wc-account-genius' ),
			) ),
			$this->select( 'nav_style', __( 'Navigation style', 'wc-account-genius' ), 'list', array(
				'list'  => __( 'List', 'wc-account-genius' ),
				'pills' => __( 'Pills', 'wc-account-genius' ),
				'icons' => __( 'Icons only', 'wc-account-genius' ),
			) ),
			$this->select( 'mobile_nav', __( 'Navigation on phones', 'wc-account-genius' ), 'drawer', array(
				'drawer'     => __( 'Menu button', 'wc-account-genius' ),
				'bottom_bar' => __( 'Bottom bar', 'wc-account-genius' ),
				'scroll'     => __( 'Scrolling tabs', 'wc-account-genius' ),
			) ),
			$this->select( 'canvas_background', __( 'Canvas background', 'wc-account-genius' ), 'plain', array(
				'plain'    => __( 'Plain', 'wc-account-genius' ),
				'slanted'  => __( 'Slanted band', 'wc-account-genius' ),
				'gradient' => __( 'Gradient', 'wc-account-genius' ),
			) ),
			$this->select( 'orders_layout', __( 'Orders list', 'wc-account-genius' ), 'table', array(
				'table' => __( 'Table', 'wc-account-genius' ),
				'cards' => __( 'Cards', 'wc-account-genius' ),
			) ),
			$this->select( 'toast_position', __( 'Notice position', 'wc-account-genius' ), 'top-right', array(
				'top-right'     => __( 'Top right', 'wc-account-genius' ),
				'top-center'    => __( 'Top center', 'wc-account-genius' ),
				'top-left'      => __( 'Top left', 'wc-account-genius' ),
				'bottom-right'  => __( 'Bottom right', 'wc-account-genius' ),
				'bottom-center' => __( 'Bottom center', 'wc-account-genius' ),
				'bottom-left'   => __( 'Bottom left', 'wc-account-genius' ),
			) ),
			$this->select( 'toast_style', __( 'Notice style', 'wc-account-genius' ), 'header', array(
				'header'  => __( 'Colored header', 'wc-account-genius' ),
				'minimal' => __( 'Minimal', 'wc-account-genius' ),
			) ),
			$this->select( 'toast_duration', __( 'Notices close after', 'wc-account-genius' ), '5000', array(
				'3000' => __( '3 seconds', 'wc-account-genius' ),
				'5000' => __( '5 seconds', 'wc-account-genius' ),
				'8000' => __( '8 seconds', 'wc-account-genius' ),
				'0'    => __( 'Only when closed', 'wc-account-genius' ),
			) ),
			array( 'key' => 'container_width', 'type' => 'length', 'label' => __( 'Maximum width', 'wc-account-genius' ), 'default' => '72rem', 'options' => array() ),
			array( 'key' => 'show_user_card', 'type' => 'toggle', 'label' => __( 'Show the customer card in the navigation', 'wc-account-genius' ), 'default' => true, 'options' => array() ),
			array( 'key' => 'canvas_logo', 'type' => 'media', 'label' => __( 'Canvas header logo', 'wc-account-genius' ), 'default' => 0, 'options' => array() ),
			array( 'key' => 'show_store_link', 'type' => 'toggle', 'label' => __( 'Show a "Back to store" link in Canvas mode', 'wc-account-genius' ), 'default' => true, 'options' => array() ),
			array(
				'key'     => 'dashboard_widgets',
				'type'    => 'widgets',
				'label'   => __( 'Dashboard widgets', 'wc-account-genius' ),
				'default' => self::WIDGETS,
				'options' => array(
					'welcome'       => __( 'Welcome message', 'wc-account-genius' ),
					'stats'         => __( 'Order statistics', 'wc-account-genius' ),
					'recent_orders' => __( 'Recent orders', 'wc-account-genius' ),
					'shortcuts'     => __( 'Shortcuts', 'wc-account-genius' ),
				),
			),
		);

		$keyed = array();

		foreach ( $options as $option ) {
			$keyed[ $option['key'] ] = $option;
		}

		/**
		 * Filter the layout options of the customer panel.
		 *
		 * @since 3.0.0
		 * @param array $keyed Options keyed by key.
		 */
		return (array) apply_filters( 'Account_Genius/Appearance/Layout', $keyed );
	}

	/**
	 * Layout values with defaults applied.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $stored Stored layout values.
	 * @return array
	 */
	public function values( array $stored ): array {
		$values = array();

		foreach ( $this->options() as $key => $option ) {
			$values[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : $option['default'];
		}

		return $values;
	}

	/**
	 * Validate and normalize a value; null when invalid.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $option Option definition.
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public static function sanitize_value( array $option, mixed $value ): mixed {
		return match ( $option['type'] ) {
			'select'  => ( is_scalar( $value ) && array_key_exists( (string) $value, $option['options'] ) ? (string) $value : null ),
			'toggle'  => ( is_bool( $value ) || in_array( $value, array( 0, 1, '0', '1' ), true ) ? (bool) $value : null ),
			'media'   => ( is_numeric( $value ) && (int) $value >= 0 ? (int) $value : null ),
			'length'  => Token_Schema::sanitize_value( array( 'type' => 'length' ), $value ),
			'widgets' => ( is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'strval', $value ), fn( $id ) => array_key_exists( $id, $option['options'] ) ) ) ) : null ),
			default   => null,
		};
	}

	/**
	 * Select option definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Key.
	 * @param string $label Label.
	 * @param string $fallback Default.
	 * @param array  $options Options.
	 * @return array
	 */
	private function select( string $key, string $label, string $fallback, array $options ): array {
		return array(
			'key'     => $key,
			'type'    => 'select',
			'label'   => $label,
			'default' => $fallback,
			'options' => $options,
		);
	}
}
