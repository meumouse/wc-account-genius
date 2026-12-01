<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Layout options of the customer panel (structure rather than style): color scheme, navigation
 * placement, the Canvas shell (sidebar, top bar, footer), the Classic shell, container width, list
 * layouts, toasts and dashboard widgets. Each option belongs to a group of the layout editor.
 *
 * @since 3.0.0
 * @version 3.0.2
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
	public const WIDGETS = array( 'welcome', 'stats', 'attention', 'spending', 'status_breakdown', 'recent_orders', 'next_renewal', 'buy_again', 'shortcuts' );

	/**
	 * Default width of each dashboard widget in the grid.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const WIDGET_SIZES = array(
		'welcome'          => 'full',
		'stats'            => 'full',
		'attention'        => 'full',
		'spending'         => 'two_thirds',
		'status_breakdown' => 'third',
		'recent_orders'    => 'two_thirds',
		'next_renewal'     => 'third',
		'buy_again'        => 'full',
		'shortcuts'        => 'full',
	);

	/**
	 * Widths a dashboard widget can take.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const SIZES = array( 'full', 'two_thirds', 'half', 'third' );

	/**
	 * Navigation items of the account menu (the avatar menu of the Canvas top bar and the site menu
	 * widget), in order. "Log out" always shows last.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const USER_MENU = array( 'edit-account', 'edit-address', 'payment-methods', 'customer-logout' );

	/**
	 * Most items the account menu takes.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const USER_MENU_MAX = 30;

	/**
	 * Most screens the phone tab bar takes (the fifth place is "More").
	 *
	 * @since 3.0.2
	 * @var int
	 */
	public const TAB_BAR_MAX = 4;

	/**
	 * Groups the layout editor shows the options in.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Group id => label.
	 */
	public function groups(): array {
		return array(
			'general'    => __( 'General', 'wc-account-genius' ),
			'navigation' => __( 'Navigation', 'wc-account-genius' ),
			'canvas'     => __( 'Canvas mode', 'wc-account-genius' ),
			'classic'    => __( 'Classic mode', 'wc-account-genius' ),
			'lists'      => __( 'Lists', 'wc-account-genius' ),
			'notices'    => __( 'Notices', 'wc-account-genius' ),
		);
	}

	/**
	 * Every option, keyed by key.
	 *
	 * @since 3.0.0
	 * @version 3.0.2
	 * @return array<string, array{key: string, type: string, label: string, default: mixed, options: array, group: string}>
	 */
	public function options(): array {
		$options = array(
			// General.
			$this->select( 'color_scheme', __( 'Color scheme', 'wc-account-genius' ), 'light', array(
				'light' => __( 'Light', 'wc-account-genius' ),
				'dark'  => __( 'Dark', 'wc-account-genius' ),
				'auto'  => __( 'Follow the device', 'wc-account-genius' ),
			), 'general' ),
			$this->option( 'container_width', 'length', __( 'Maximum width', 'wc-account-genius' ), '96rem', 'general' ),
			$this->option( 'show_breadcrumb', 'toggle', __( 'Show the breadcrumb above the page titles', 'wc-account-genius' ), true, 'general' ),

			// Navigation.
			$this->select( 'nav_position', __( 'Navigation position', 'wc-account-genius' ), 'left', array(
				'left'  => __( 'Left sidebar', 'wc-account-genius' ),
				'right' => __( 'Right sidebar', 'wc-account-genius' ),
				'top'   => __( 'Top tabs', 'wc-account-genius' ),
			), 'navigation' ),
			$this->select( 'nav_style', __( 'Navigation style', 'wc-account-genius' ), 'divided', array(
				'divided' => __( 'Rows with dividers', 'wc-account-genius' ),
				'list'    => __( 'List', 'wc-account-genius' ),
				'pills'   => __( 'Pills', 'wc-account-genius' ),
				'icons'   => __( 'Icons only', 'wc-account-genius' ),
			), 'navigation' ),
			$this->select( 'mobile_nav', __( 'Navigation on phones', 'wc-account-genius' ), 'drawer', array(
				'drawer'     => __( 'Menu button', 'wc-account-genius' ),
				'bottom_bar' => __( 'Bottom bar', 'wc-account-genius' ),
				'scroll'     => __( 'Scrolling tabs', 'wc-account-genius' ),
			), 'navigation' ),
			$this->option( 'show_user_card', 'toggle', __( 'Show the customer card in the navigation', 'wc-account-genius' ), true, 'navigation' ),
			// Edited on the Navigation screen (ids of navigation items, which the layout editor doesn't list).
			$this->option( 'user_menu', 'menu_items', __( 'Account menu', 'wc-account-genius' ), self::USER_MENU, 'navigation' ),
			// Buttons of the phone tab bar, in order ("More" always last); empty: the first screens of the navigation.
			array_merge( $this->option( 'tab_bar', 'menu_items', __( 'Bottom bar buttons', 'wc-account-genius' ), array(), 'navigation' ), array( 'max' => self::TAB_BAR_MAX ) ),

			// Canvas mode.
			$this->select( 'canvas_shell', __( 'Canvas layout', 'wc-account-genius' ), 'app', array(
				'app'    => __( 'Dashboard: sidebar and top bar', 'wc-account-genius' ),
				'simple' => __( 'Simple: header and centered panel', 'wc-account-genius' ),
			), 'canvas' ),
			$this->select( 'canvas_mobile_nav', __( 'Navigation on phones (dashboard layout)', 'wc-account-genius' ), 'app', array(
				'app'    => __( 'App: tab bar at the bottom', 'wc-account-genius' ),
				'drawer' => __( 'Menu button in the top bar', 'wc-account-genius' ),
			), 'canvas' ),
			$this->option( 'topbar_sticky_mobile', 'toggle', __( 'Keep the top bar fixed while scrolling on phones', 'wc-account-genius' ), true, 'canvas' ),
			$this->option( 'canvas_logo', 'media', __( 'Canvas logo', 'wc-account-genius' ), 0, 'canvas' ),
			$this->select( 'sidebar_default', __( 'Sidebar on large screens', 'wc-account-genius' ), 'expanded', array(
				'expanded'  => __( 'Expanded', 'wc-account-genius' ),
				'collapsed' => __( 'Collapsed to icons', 'wc-account-genius' ),
			), 'canvas' ),
			$this->option( 'sidebar_hover_expand', 'toggle', __( 'Expand the collapsed sidebar on hover', 'wc-account-genius' ), true, 'canvas' ),
			$this->option( 'show_store_link', 'toggle', __( 'Show a "Back to store" link', 'wc-account-genius' ), true, 'canvas' ),
			$this->option( 'topbar_theme_toggle', 'toggle', __( 'Let customers switch between light and dark', 'wc-account-genius' ), true, 'canvas' ),
			$this->option( 'topbar_cart', 'toggle', __( 'Show the cart in the top bar', 'wc-account-genius' ), true, 'canvas' ),
			$this->option( 'sidebar_card_title', 'text', __( 'Sidebar card: title', 'wc-account-genius' ), '', 'canvas' ),
			$this->option( 'sidebar_card_text', 'text', __( 'Sidebar card: text', 'wc-account-genius' ), '', 'canvas' ),
			$this->option( 'sidebar_card_label', 'text', __( 'Sidebar card: button label', 'wc-account-genius' ), '', 'canvas' ),
			$this->option( 'sidebar_card_url', 'url', __( 'Sidebar card: button link', 'wc-account-genius' ), '', 'canvas' ),
			$this->option( 'canvas_footer_text', 'text', __( 'Footer text (empty: no footer)', 'wc-account-genius' ), '', 'canvas' ),
			$this->select( 'auth_layout', __( 'Sign-in screen', 'wc-account-genius' ), 'split', array(
				'split'    => __( 'Split: form and a brand panel', 'wc-account-genius' ),
				'centered' => __( 'Centered card', 'wc-account-genius' ),
			), 'canvas' ),
			$this->option( 'auth_title', 'text', __( 'Sign-in brand panel: title', 'wc-account-genius' ), '', 'canvas' ),
			$this->option( 'auth_text', 'text', __( 'Sign-in brand panel: text', 'wc-account-genius' ), '', 'canvas' ),
			$this->option( 'auth_image', 'media', __( 'Sign-in brand panel: image', 'wc-account-genius' ), 0, 'canvas' ),
			$this->select( 'canvas_background', __( 'Background of the simple layout', 'wc-account-genius' ), 'plain', array(
				'plain'    => __( 'Plain', 'wc-account-genius' ),
				'slanted'  => __( 'Slanted band', 'wc-account-genius' ),
				'gradient' => __( 'Gradient', 'wc-account-genius' ),
			), 'canvas' ),

			// Classic mode.
			$this->select( 'classic_shell', __( 'Classic layout', 'wc-account-genius' ), 'cards', array(
				'cards' => __( 'Cards: customer and navigation card next to the page card', 'wc-account-genius' ),
				'flat'  => __( 'Flat: navigation and content straight on the theme page', 'wc-account-genius' ),
			), 'classic' ),
			$this->select( 'classic_band', __( 'Band behind the panel', 'wc-account-genius' ), 'none', array(
				'none'     => __( 'None', 'wc-account-genius' ),
				'slanted'  => __( 'Slanted band', 'wc-account-genius' ),
				'gradient' => __( 'Gradient', 'wc-account-genius' ),
				'solid'    => __( 'Solid band', 'wc-account-genius' ),
			), 'classic' ),
			$this->option( 'classic_band_height', 'length', __( 'Band height', 'wc-account-genius' ), '22rem', 'classic' ),

			// Lists.
			$this->select( 'orders_layout', __( 'Orders list', 'wc-account-genius' ), 'rows', array(
				'rows'  => __( 'Rows', 'wc-account-genius' ),
				'table' => __( 'Table', 'wc-account-genius' ),
				'cards' => __( 'Cards', 'wc-account-genius' ),
			), 'lists' ),
			$this->select( 'list_pagination', __( 'Long lists', 'wc-account-genius' ), 'load_more', array(
				'load_more' => __( '"Load more" button', 'wc-account-genius' ),
				'pages'     => __( 'Page numbers', 'wc-account-genius' ),
			), 'lists' ),

			// Notices.
			$this->select( 'toast_position', __( 'Notice position', 'wc-account-genius' ), 'top-right', array(
				'top-right'     => __( 'Top right', 'wc-account-genius' ),
				'top-center'    => __( 'Top center', 'wc-account-genius' ),
				'top-left'      => __( 'Top left', 'wc-account-genius' ),
				'bottom-right'  => __( 'Bottom right', 'wc-account-genius' ),
				'bottom-center' => __( 'Bottom center', 'wc-account-genius' ),
				'bottom-left'   => __( 'Bottom left', 'wc-account-genius' ),
			), 'notices' ),
			$this->select( 'toast_style', __( 'Notice style', 'wc-account-genius' ), 'header', array(
				'header'  => __( 'Colored header', 'wc-account-genius' ),
				'minimal' => __( 'Minimal', 'wc-account-genius' ),
			), 'notices' ),
			$this->select( 'toast_duration', __( 'Notices close after', 'wc-account-genius' ), '5000', array(
				'3000' => __( '3 seconds', 'wc-account-genius' ),
				'5000' => __( '5 seconds', 'wc-account-genius' ),
				'8000' => __( '8 seconds', 'wc-account-genius' ),
				'0'    => __( 'Only when closed', 'wc-account-genius' ),
			), 'notices' ),

			// Dashboard (own screen).
			array(
				'key'     => 'dashboard_widgets',
				'type'    => 'widgets',
				'label'   => __( 'Dashboard widgets', 'wc-account-genius' ),
				'default' => self::WIDGETS,
				'group'   => 'dashboard',
				'options' => array(
					'welcome'          => __( 'Welcome message', 'wc-account-genius' ),
					'stats'            => __( 'Statistics', 'wc-account-genius' ),
					'attention'        => __( 'Needs your attention', 'wc-account-genius' ),
					'spending'         => __( 'Spending per month', 'wc-account-genius' ),
					'status_breakdown' => __( 'Orders by status', 'wc-account-genius' ),
					'recent_orders'    => __( 'Recent orders', 'wc-account-genius' ),
					'next_renewal'     => __( 'Next renewal (subscriptions)', 'wc-account-genius' ),
					'buy_again'        => __( 'Buy again', 'wc-account-genius' ),
					'shortcuts'        => __( 'Shortcuts', 'wc-account-genius' ),
				),
			),
			array(
				'key'     => 'dashboard_sizes',
				'type'    => 'sizes',
				'label'   => __( 'Widget widths', 'wc-account-genius' ),
				'default' => self::WIDGET_SIZES,
				'group'   => 'dashboard',
				'options' => array(
					'full'       => __( 'Full width', 'wc-account-genius' ),
					'two_thirds' => __( 'Two thirds', 'wc-account-genius' ),
					'half'       => __( 'Half', 'wc-account-genius' ),
					'third'      => __( 'One third', 'wc-account-genius' ),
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
		$keyed = (array) apply_filters( 'Account_Genius/Appearance/Layout', $keyed );

		// Options added without a group (add-ons) show under "General".
		return array_map( fn( $option ) => array_merge( array( 'group' => 'general', 'options' => array() ), (array) $option ), $keyed );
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

			if ( 'sizes' === $option['type'] && is_array( $values[ $key ] ) ) {
				$values[ $key ] = array_merge( (array) $option['default'], $values[ $key ] );
			}
		}

		return $values;
	}

	/**
	 * Validate and normalize a value; null when invalid.
	 *
	 * @since 3.0.0
	 * @version 3.0.2
	 * @param array $option Option definition.
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public static function sanitize_value( array $option, mixed $value ): mixed {
		return match ( $option['type'] ) {
			'select'     => ( is_scalar( $value ) && array_key_exists( (string) $value, $option['options'] ) ? (string) $value : null ),
			'toggle'     => ( is_bool( $value ) || in_array( $value, array( 0, 1, '0', '1' ), true ) ? (bool) $value : null ),
			'media'      => ( is_numeric( $value ) && (int) $value >= 0 ? (int) $value : null ),
			'length'     => Token_Schema::sanitize_value( array( 'type' => 'length' ), $value ),
			'text'       => ( is_scalar( $value ) ? mb_substr( sanitize_text_field( (string) $value ), 0, 300 ) : null ),
			'url'        => ( is_scalar( $value ) ? esc_url_raw( trim( (string) $value ) ) : null ),
			'widgets'    => ( is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'strval', $value ), fn( $id ) => array_key_exists( $id, $option['options'] ) ) ) ) : null ),
			'sizes'      => ( is_array( $value ) ? self::sanitize_sizes( $value ) : null ),
			'menu_items' => ( is_array( $value ) ? self::sanitize_menu_items( $value, (int) ( $option['max'] ?? self::USER_MENU_MAX ) ) : null ),
			default      => null,
		};
	}

	/**
	 * Account menu items: navigation item ids (tab ids or endpoint keys), unique, in order. Ids are
	 * not checked against the navigation: a tab may come back with its plugin.
	 *
	 * @since 3.0.0
	 * @version 3.0.2
	 * @param array $value Raw list.
	 * @param int   $max Most items kept.
	 * @return string[]
	 */
	public static function sanitize_menu_items( array $value, int $max = self::USER_MENU_MAX ): array {
		$ids = array_filter( array_map( fn( $id ) => is_scalar( $id ) ? sanitize_title( (string) $id ) : '', $value ) );

		return array_slice( array_values( array_unique( $ids ) ), 0, $max );
	}

	/**
	 * Widget widths: widget id (a slug) => one of SIZES. Unknown widths are dropped.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $value Raw map.
	 * @return array<string, string>
	 */
	private static function sanitize_sizes( array $value ): array {
		$sizes = array();

		foreach ( $value as $id => $size ) {
			$id = sanitize_key( (string) $id );

			if ( '' !== $id && is_string( $size ) && in_array( $size, self::SIZES, true ) ) {
				$sizes[ $id ] = $size;
			}
		}

		return $sizes;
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
	 * @param string $group Editor group.
	 * @return array
	 */
	private function select( string $key, string $label, string $fallback, array $options, string $group = 'general' ): array {
		return $this->option( $key, 'select', $label, $fallback, $group, $options );
	}

	/**
	 * Option definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Key.
	 * @param string $type Type: select, toggle, length, media, text, url, widgets, sizes, menu_items.
	 * @param string $label Label.
	 * @param mixed  $fallback Default.
	 * @param string $group Editor group.
	 * @param array  $options Select options.
	 * @return array
	 */
	private function option( string $key, string $type, string $label, mixed $fallback, string $group, array $options = array() ): array {
		return array(
			'key'     => $key,
			'type'    => $type,
			'label'   => $label,
			'default' => $fallback,
			'group'   => $group,
			'options' => $options,
		);
	}
}
