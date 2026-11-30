<?php

namespace MeuMouse\Account_Genius\Site_Menu;

use MeuMouse\Account_Genius\Appearance\Layout_Schema;
use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Frontend\Assets;
use MeuMouse\Account_Genius\Icons\Icon_Ref;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Account menu for the site header (shortcode [account_genius_menu] and the Elementor widget): the
 * customer's avatar and name opening the account menu (the items of the `user_menu` layout option,
 * "Log out" last), or a sign-in button for visitors.
 *
 * Rendered by PHP, not the Vue panel: it sits on every page of the store, so it must paint with the
 * page (no layout shift in the header) and cost a few kilobytes. A small script (`src/site-menu`)
 * opens it as a popover (a bottom sheet on phones), handles the keyboard and loads the counters
 * after the first render, like the panel navigation. Styles come from the Tailwind entry
 * `styles/site-menu.css`, scoped to `.ag-site-menu`, with the appearance tokens compiled for it.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Site_Menu
 * @author MeuMouse.com
 */
class Account_Menu {

	/**
	 * Shortcode tag.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SHORTCODE = 'account_genius_menu';

	/**
	 * Script and style handle.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const HANDLE = 'account-genius-site-menu';

	/**
	 * Vite entry key in the manifest.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ENTRY = 'src/site-menu/main.ts';

	/**
	 * Scope selector of the widget (tokens and reset).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SELECTOR = '.ag-site-menu';

	/**
	 * Instances rendered in this request (unique element ids).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	private static int $instances = 0;

	/**
	 * Stylesheet handles of the built entry, once registered.
	 *
	 * @since 3.0.0
	 * @var string[]|null
	 */
	private ?array $styles = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 */
	public function __construct( private Container $container ) {}

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', fn() => add_shortcode( self::SHORTCODE, array( $this, 'shortcode' ) ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor_widget' ) );
		add_filter( 'walker_nav_menu_start_el', array( $this, 'nav_menu_item' ), 10, 2 );
	}

	/**
	 * Classic menus (Appearance → Menus): a custom link labelled with the shortcode becomes the
	 * widget (menu item titles don't run shortcodes, and the widget can't sit inside the item link).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $item_output Item markup.
	 * @param object $menu_item Menu item.
	 * @return string
	 */
	public function nav_menu_item( $item_output, $menu_item ): string {
		$title = is_object( $menu_item ) ? (string) ( $menu_item->title ?? '' ) : '';

		if ( '' === $title || ! str_contains( $title, '[' . self::SHORTCODE ) || ! has_shortcode( $title, self::SHORTCODE ) ) {
			return (string) $item_output;
		}

		return do_shortcode( $title );
	}

	/**
	 * Attributes and their defaults (shortcode attributes, Elementor controls).
	 *
	 * - items:       navigation item ids separated by commas; empty: the account menu setting;
	 * - avatar:      show the avatar (yes/no);
	 * - name:        show the first name next to the avatar (yes/no);
	 * - greeting:    show "Hello," above the name (yes/no);
	 * - header:      name and e-mail at the top of the menu (yes/no);
	 * - icons:       item icons (yes/no);
	 * - counts:      item counters, e.g. orders (yes/no);
	 * - guest:       for visitors: menu (sign in and create account), link (straight to the sign-in
	 *                page) or hidden;
	 * - align:       menu edge aligned with the button: end or start;
	 * - theme:       light, dark or auto (follows the device);
	 * - avatar_size: avatar size in pixels (24 to 96);
	 * - class:       extra CSS classes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	public static function defaults(): array {
		return array(
			'items'       => '',
			'avatar'      => 'yes',
			'name'        => 'yes',
			'greeting'    => 'yes',
			'header'      => 'yes',
			'icons'       => 'yes',
			'counts'      => 'yes',
			'guest'       => 'menu',
			'align'       => 'end',
			'theme'       => 'light',
			'avatar_size' => '40',
			'class'       => '',
		);
	}

	/**
	 * Shortcode callback.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ): string {
		return $this->render( shortcode_atts( self::defaults(), (array) $atts, self::SHORTCODE ) );
	}

	/**
	 * Register the Elementor widget (Elementor loaded it, so its base class exists).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param object $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_elementor_widget( $widgets_manager ): void {
		if ( is_object( $widgets_manager ) && method_exists( $widgets_manager, 'register' ) && class_exists( '\Elementor\Widget_Base' ) ) {
			$widgets_manager->register( new Elementor_Widget() );
		}
	}

	/**
	 * Register the script and stylesheets (enqueued by the first widget on the page; Elementor
	 * enqueues them in its editor through the widget's dependencies).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_assets(): void {
		if ( null !== $this->styles ) {
			return;
		}

		$styles = $this->container->get( 'vite' )->register( self::ENTRY, self::HANDLE );

		if ( null === $styles ) {
			$this->styles = array();

			return;
		}

		// Design tokens, compiled for the widget scope, printed with the first stylesheet.
		$tokens = self::HANDLE . '-tokens';

		wp_register_style( $tokens, false, $styles, ACCOUNT_GENIUS_VERSION );
		wp_add_inline_style( $tokens, $this->container->get( 'appearance' )->scoped_css( self::SELECTOR ) );
		wp_add_inline_script( self::HANDLE, 'window.accountGeniusSiteMenu = ' . wp_json_encode( array(
			'restUrl' => esc_url_raw( rest_url( ACCOUNT_GENIUS_REST_NAMESPACE . '/' ) ),
			// Only signed-in customers load counters; visitors get no nonce.
			'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		) ) . ';', 'before' );

		$this->styles = array_merge( $styles, array( $tokens ) );
	}

	/**
	 * Handles of the stylesheets (Elementor widget dependencies).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function style_handles(): array {
		$this->register_assets();

		return (array) $this->styles;
	}

	/**
	 * Render the widget.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $atts Attributes (see defaults()).
	 * @param bool  $force_guest Render the visitor state (Elementor editor preview).
	 * @return string
	 */
	public function render( array $atts, bool $force_guest = false ): string {
		$atts = $this->normalize( $atts );
		$user = wp_get_current_user();

		if ( ! $user->exists() || $force_guest ) {
			$user = null;

			if ( 'hidden' === $atts['guest'] ) {
				return '';
			}
		}

		$items = $user ? $this->items( $user, $atts['items'] ) : array();
		$view  = array(
			'id'          => 'ag-site-menu-' . ( ++self::$instances ),
			'atts'        => $atts,
			'user'        => $user ? $this->container->get( 'boot_payload' )->user( $user ) : null,
			'items'       => $items,
			'icons'       => $this->icons( $items ),
			'account_url' => Assets::account_url(),
			'register'    => 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ),
		);

		/**
		 * Filter the data of the site account menu before it renders.
		 *
		 * @since 3.0.0
		 * @param array        $view Template data: id, atts, user, items, icons, account_url, register.
		 * @param WP_User|null $user Current user, null for visitors.
		 */
		$view = (array) apply_filters( 'Account_Genius/Site_Menu/View', $view, $user );

		$this->enqueue();

		ob_start();
		include __DIR__ . '/Views/account-menu.php';

		// No whitespace between tags: builders that run wpautop() after shortcodes would add <br>s.
		$html = trim( (string) preg_replace( '/>\s+</', '><', (string) ob_get_clean() ) );

		return $this->print_styles() . $html;
	}

	/**
	 * Menu items for a user: the chosen navigation items they may see, in order, "Log out" last.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_User  $user User.
	 * @param string[] $ids Navigation item ids; empty for the account menu setting.
	 * @return array[] Items: id, label, url, new_tab, icon (reference), count (source), danger.
	 */
	public function items( WP_User $user, array $ids = array() ): array {
		if ( empty( $ids ) ) {
			$ids = (array) ( $this->container->get( 'appearance' )->layout()['user_menu'] ?? Layout_Schema::USER_MENU );
		}

		$navigation = $this->container->get( 'boot_payload' )->navigation( $user );
		$account    = Assets::account_url();
		$lookup     = array();

		foreach ( $navigation as $item ) {
			$lookup[ $item['id'] ] = $item;

			if ( ! empty( $item['endpoint'] ) && ! isset( $lookup[ $item['endpoint'] ] ) ) {
				$lookup[ $item['endpoint'] ] = $item;
			}
		}

		$items  = array();
		$logout = null;

		foreach ( $ids as $id ) {
			$item = $lookup[ $id ] ?? null;

			if ( null === $item || isset( $items[ $item['id'] ] ) ) {
				continue;
			}

			$is_logout = 'customer-logout' === ( $item['endpoint'] ?? '' );

			if ( 'link' === $item['renderer'] ) {
				$url = $item['url'];
			} elseif ( $is_logout ) {
				$url = wc_logout_url();
			} else {
				$url = '' === $item['path'] ? $account : $account . trim( (string) $item['path'], '/' ) . '/';
			}

			$entry = array(
				'id'      => $item['id'],
				'label'   => $item['label'],
				'url'     => $url,
				'new_tab' => ! empty( $item['new_tab'] ),
				'icon'    => array() !== $item['icon'] ? $item['icon'] : Icon_Ref::boxicons( 'extension' ),
				'count'   => (string) ( $item['count'] ?? '' ),
				'danger'  => $is_logout,
			);

			if ( $is_logout ) {
				$logout = $entry;
			} else {
				$items[ $item['id'] ] = $entry;
			}
		}

		$items = array_values( $items );

		if ( $logout ) {
			$items[] = $logout;
		}

		/**
		 * Filter the items of the site account menu for a user.
		 *
		 * @since 3.0.0
		 * @param array[] $items Items: id, label, url, new_tab, icon, count, danger.
		 * @param WP_User $user User.
		 */
		return (array) apply_filters( 'Account_Genius/Site_Menu/Items', $items, $user );
	}

	/**
	 * Normalize attributes (from the shortcode or the Elementor controls).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $atts Raw attributes.
	 * @return array Booleans for the yes/no attributes, a list for items.
	 */
	public function normalize( array $atts ): array {
		$atts  = array_merge( self::defaults(), array_filter( $atts, fn( $value ) => null !== $value ) );
		$yes   = fn( $value ) => in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'on' ), true ) || true === $value;
		$items = is_array( $atts['items'] ) ? $atts['items'] : explode( ',', (string) $atts['items'] );

		return array(
			'items'       => Layout_Schema::sanitize_menu_items( array_map( 'trim', $items ) ),
			'avatar'      => $yes( $atts['avatar'] ),
			'name'        => $yes( $atts['name'] ),
			'greeting'    => $yes( $atts['greeting'] ),
			'header'      => $yes( $atts['header'] ),
			'icons'       => $yes( $atts['icons'] ),
			'counts'      => $yes( $atts['counts'] ),
			'guest'       => in_array( $atts['guest'], array( 'menu', 'link', 'hidden' ), true ) ? $atts['guest'] : 'menu',
			'align'       => 'start' === $atts['align'] ? 'start' : 'end',
			'theme'       => in_array( $atts['theme'], array( 'light', 'dark', 'auto' ), true ) ? $atts['theme'] : 'light',
			'avatar_size' => max( 24, min( 96, (int) $atts['avatar_size'] ) ),
			'class'       => implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( (string) $atts['class'] ) ) ?: array() ) ),
		);
	}

	/**
	 * SVG data of the icons the widget shows, keyed like Icon_Ref::key().
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[] $items Menu items.
	 * @return array<string, array>
	 */
	private function icons( array $items ): array {
		$refs = array_column( $items, 'icon' );

		foreach ( array( 'chevron-down', 'user', 'user-plus', 'arrow-in-right-square-half' ) as $name ) {
			$refs[] = Icon_Ref::boxicons( $name );
		}

		return $this->container->get( 'icons.resolver' )->resolve( $refs );
	}

	/**
	 * Markup of an icon: inline SVG (Boxicons catalog or a sanitized upload) or an image.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $icons Resolved icon data.
	 * @param array  $ref Icon reference.
	 * @param int    $size Size in pixels.
	 * @param string $classes CSS classes.
	 * @return string
	 */
	public static function icon( array $icons, array $ref, int $size, string $classes = '' ): string {
		$data = $icons[ Icon_Ref::key( Icon_Ref::sanitize( $ref ) ) ] ?? null;

		if ( isset( $data['url'] ) ) {
			return sprintf( '<img src="%s" width="%2$d" height="%2$d" alt="" class="%3$s" aria-hidden="true">', esc_url( $data['url'] ), $size, esc_attr( $classes ) );
		}

		if ( ! is_array( $data ) || 2 !== count( $data ) ) {
			return '';
		}

		// The body comes from the bundled Boxicons catalog or from an upload sanitized when saved
		// (Icons\Svg_Sanitizer), the same data AgIcon renders in the panel.
		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="%1$s" width="%2$d" height="%2$d" fill="currentColor" class="%3$s" aria-hidden="true" focusable="false">%4$s</svg>',
			esc_attr( (string) $data[0] ),
			$size,
			esc_attr( 'ag:shrink-0 ' . $classes ),
			(string) $data[1]
		);
	}

	/**
	 * Enqueue the script and stylesheets.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	private function enqueue(): void {
		$this->register_assets();

		if ( empty( $this->styles ) ) {
			return;
		}

		wp_enqueue_script( self::HANDLE );

		foreach ( $this->styles as $handle ) {
			wp_enqueue_style( $handle );
		}
	}

	/**
	 * Stylesheets printed next to the widget when the head was already printed (a widget in the
	 * header of a classic theme renders after wp_head(): enqueued styles would only print in the
	 * footer and the menu would flash unstyled). Printed once per page.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function print_styles(): string {
		if ( empty( $this->styles ) || ! did_action( 'wp_head' ) || wp_style_is( self::HANDLE . '-tokens', 'done' ) ) {
			return '';
		}

		ob_start();
		wp_print_styles( $this->styles );

		return (string) ob_get_clean();
	}
}
