<?php

namespace MeuMouse\Account_Genius\Admin;

use MeuMouse\Account_Genius\Admin\Views\App_View;
use MeuMouse\Account_Genius\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Account Genius admin menu (a top-level item with the Settings, Tools and License
 * screens) and the plugin row link.
 *
 * Every screen mounts the same admin app; the mount point tells the app which screen to render.
 *
 * @since 3.0.0
 * @version 3.0.2
 * @package MeuMouse\Account_Genius\Admin
 * @author MeuMouse.com
 */
class Menu {

	/**
	 * Slug of the top-level page (the Settings screen).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SLUG = 'account-genius';

	/**
	 * Screen ids keyed by admin page hook suffix, filled when the pages are registered.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	private static array $screens = array();

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_pages' ) );
		add_filter( 'plugin_action_links_' . ACCOUNT_GENIUS_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Screens of the Account Genius menu, in menu order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{slug: string, title: string, page_title: string}>
	 */
	public static function pages(): array {
		return array(
			'settings' => array(
				'slug'       => self::SLUG,
				'title'      => __( 'Settings', 'wc-account-genius' ),
				'page_title' => __( 'Account Genius settings', 'wc-account-genius' ),
			),
			'tools'    => array(
				'slug'       => self::SLUG . '-tools',
				'title'      => __( 'Tools', 'wc-account-genius' ),
				'page_title' => __( 'Account Genius tools', 'wc-account-genius' ),
			),
			'license'  => array(
				'slug'       => self::SLUG . '-license',
				'title'      => __( 'License', 'wc-account-genius' ),
				'page_title' => __( 'Account Genius license', 'wc-account-genius' ),
			),
		);
	}

	/**
	 * Screen id of an admin hook suffix, or null when it is not an Account Genius screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $hook_suffix Admin page hook suffix.
	 * @return string|null
	 */
	public static function screen( string $hook_suffix ): ?string {
		return self::$screens[ $hook_suffix ] ?? null;
	}

	/**
	 * Whether a hook suffix is one of the Account Genius screens.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $hook_suffix Admin page hook suffix.
	 * @return bool
	 */
	public static function is_screen( string $hook_suffix ): bool {
		return null !== self::screen( $hook_suffix );
	}

	/**
	 * Admin URL of a screen, optionally pointing at a state of the app: `tab` opens a section of the
	 * Settings screen (features, navigation, dashboard, appearance, icons) and the other arguments
	 * open what that section offers, e.g. `array( 'tab' => 'features', 'module' => 'google_login' )`
	 * for a feature's settings dialog or `'field' => 'render_mode'` to jump to a setting.
	 *
	 * @since 3.0.0
	 * @version 3.0.2
	 * @param string                $screen Screen id (settings, tools or license).
	 * @param array<string, string> $args   Query arguments read by the admin app.
	 * @return string
	 */
	public static function url( string $screen = 'settings', array $args = array() ): string {
		$pages = self::pages();
		$url   = admin_url( 'admin.php?page=' . ( $pages[ $screen ]['slug'] ?? self::SLUG ) );

		unset( $args['page'] );

		return $args ? add_query_arg( rawurlencode_deep( $args ), $url ) : $url;
	}

	/**
	 * Title and URL of every screen, for the links between them in the app.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{title: string, url: string}>
	 */
	public static function client_pages(): array {
		$pages = array();

		foreach ( self::pages() as $id => $page ) {
			$pages[ $id ] = array(
				'title' => $page['title'],
				'url'   => esc_url_raw( self::url( $id ) ),
			);
		}

		return $pages;
	}

	/**
	 * Add the top-level page and its screens.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function add_pages(): void {
		$capability = Capabilities::manage();
		$pages      = self::pages();
		$settings   = new App_View( 'settings', $pages['settings']['page_title'] );

		/**
		 * Filter the position of the Account Genius top-level admin menu item.
		 *
		 * @since 3.0.0
		 * @param int|float $position Menu position (WooCommerce sits at 55.5 to 56).
		 */
		$position = apply_filters( 'Account_Genius/Admin/Menu_Position', 56.5 );

		self::$screens[ (string) add_menu_page(
			__( 'Account Genius', 'wc-account-genius' ),
			__( 'Account Genius', 'wc-account-genius' ),
			$capability,
			self::SLUG,
			array( $settings, 'render' ),
			self::menu_icon(),
			$position
		) ] = 'settings';

		foreach ( $pages as $id => $page ) {
			// The Settings submenu shares the top-level hook: reusing its view keeps one callback on it.
			$view = 'settings' === $id ? $settings : new App_View( $id, $page['page_title'] );
			$hook = add_submenu_page( self::SLUG, $page['page_title'], $page['title'], $capability, $page['slug'], array( $view, 'render' ) );

			if ( $hook ) {
				self::$screens[ (string) $hook ] = $id;
			}
		}
	}

	/**
	 * Add a "Settings" link to the plugin row.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $links Action links.
	 * @return array
	 */
	public function action_links( $links ): array {
		$settings = sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'wc-account-genius' ) );

		return array_merge( array( $settings ), (array) $links );
	}

	/**
	 * Account Genius logo for the admin menu, as an SVG data URI (brand/logo-account-genius.svg in one
	 * color). WordPress repaints the paths with the current admin color scheme.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private static function menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 826.56 823.37"><path fill="black" d="M411.5.5C184.27.5.07,184.71.07,411.94s184.21,411.44,411.44,411.44V.5Z"/><path fill="black" d="M826.56,823.37h-415.06C184.21,822.38.07,639.75.07,411.94h-.07s411.51-.01,411.51-.01h0s.69,0,.69,0h20.81c102.63,2.63,200.74,44.29,274.04,116.95,74.86,74.2,117.6,174.57,119.51,279.56v14.95Z"/><path fill="black" d="M676.76,0s13.11,140.48,147.92,147.92c0,0-121.98,10.69-148.8,148.8,0,0-11.6-126.33-148.91-148.91,0,0,124.78-2.78,149.79-147.81Z"/></svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI.
	}
}
