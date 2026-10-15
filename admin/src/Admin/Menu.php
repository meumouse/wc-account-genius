<?php

namespace MeuMouse\Account_Genius\Admin;

use MeuMouse\Account_Genius\Admin\Views\App_View;
use MeuMouse\Account_Genius\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Account Genius screen under the WooCommerce menu and the plugin row link.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Admin
 * @author MeuMouse.com
 */
class Menu {

	/**
	 * Admin page slug.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SLUG = 'account-genius';

	/**
	 * Hook suffix of the screen, set once the page is registered.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private static string $hook_suffix = '';

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ), 60 );
		add_filter( 'plugin_action_links_' . ACCOUNT_GENIUS_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Whether a hook suffix is the Account Genius screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $hook_suffix Admin page hook suffix.
	 * @return bool
	 */
	public static function is_screen( string $hook_suffix ): bool {
		return '' !== self::$hook_suffix && self::$hook_suffix === $hook_suffix;
	}

	/**
	 * Admin URL of the screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Add the screen to the WooCommerce menu.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function add_page(): void {
		$view = new App_View( __( 'Account Genius settings', 'wc-account-genius' ) );
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Account Genius settings', 'wc-account-genius' ),
			__( 'Account Genius', 'wc-account-genius' ),
			Capabilities::manage(),
			self::SLUG,
			array( $view, 'render' )
		);

		if ( $hook ) {
			self::$hook_suffix = (string) $hook;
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
}
