<?php

namespace MeuMouse\Account_Genius\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Puts the customer panel mount point on the My Account page, in the current render mode.
 *
 * Classic short-circuits the `woocommerce_my_account` shortcode, so WooCommerce never renders its
 * templates. Canvas swaps the whole template for Views/canvas.php, which keeps wp_head() and
 * wp_footer() so gateways, analytics and cache plugins keep working.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Renderer {

	/**
	 * Id of the mount point element.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const MOUNT_ID = 'ag-customer';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Render_Mode $mode Render mode.
	 */
	public function __construct( private Render_Mode $mode ) {}

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		// Late, so it wins over themes and block template resolution.
		add_filter( 'template_include', array( $this, 'canvas_template' ), 99 );
		add_filter( 'pre_do_shortcode_tag', array( $this, 'replace_shortcode' ), 10, 2 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Whether the current request renders the customer panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public static function is_panel_request(): bool {
		$mode     = account_genius()?->container()->get( 'frontend.mode' );
		$is_panel = ! is_admin() && function_exists( 'is_account_page' ) && is_account_page() && $mode && $mode->is_panel_enabled();

		/**
		 * Filter whether the current request renders the customer panel.
		 *
		 * @since 3.0.0
		 * @param bool $is_panel True on the My Account page and its endpoints.
		 */
		return (bool) apply_filters( 'Account_Genius/Frontend/Is_Panel_Request', $is_panel );
	}

	/**
	 * Swap the template for the Canvas document.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $template Template path.
	 * @return string
	 */
	public function canvas_template( $template ): string {
		if ( ! $this->mode->is_canvas() || ! self::is_panel_request() ) {
			return (string) $template;
		}

		return ACCOUNT_GENIUS_SRC . 'Frontend/Views/canvas.php';
	}

	/**
	 * Replace the My Account shortcode output with the mount point (Classic mode).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param false|string $output Short-circuit output; false to let the shortcode run.
	 * @param string       $tag Shortcode tag.
	 * @return false|string
	 */
	public function replace_shortcode( $output, $tag ) {
		if ( 'woocommerce_my_account' !== $tag || ! $this->mode->is_panel_enabled() ) {
			return $output;
		}

		return self::mount_markup( $this->mode->is_full_width() );
	}

	/**
	 * Flag the panel pages on the body element.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function body_class( $classes ): array {
		$classes = (array) $classes;

		if ( self::is_panel_request() ) {
			$classes[] = 'ag-panel';
			$classes[] = 'ag-mode-' . $this->mode->current();
		}

		return $classes;
	}

	/**
	 * Color scheme the merchant chose for the panel (layout option `color_scheme`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string light, dark or auto.
	 */
	public static function color_scheme(): string {
		$appearance = account_genius()?->container()->get( 'appearance' );
		$scheme     = $appearance ? (string) ( $appearance->layout()['color_scheme'] ?? 'light' ) : 'light';

		return in_array( $scheme, array( 'light', 'dark', 'auto' ), true ) ? $scheme : 'light';
	}

	/**
	 * Head tags of the Canvas document that set the color scheme of the whole page (root scrollbars,
	 * the canvas behind the panel): `<meta name="color-scheme">` with the merchant's scheme and an
	 * inline script that applies the customer's stored choice (`ag-color-scheme`, set by the panel's
	 * switch) before the first paint. Classic pages belong to the theme, which owns the root element.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function print_color_scheme(): void {
		$scheme = self::color_scheme();

		printf( '<meta name="color-scheme" content="%s" data-ag-color-scheme />' . "\n", esc_attr( 'auto' === $scheme ? 'light dark' : $scheme ) );

		// The preview drives the scheme itself: the stored choice is ignored there.
		if ( Preview::is_active() ) {
			return;
		}

		// Classic and inline on purpose: a module or deferred script would run after the first paint.
		wp_print_inline_script_tag(
			'(function(){try{var v=localStorage.getItem("ag-color-scheme"),m=document.querySelector("meta[data-ag-color-scheme]");'
			. 'if(m&&(v==="light"||v==="dark"||v==="auto")){m.content=v==="auto"?"light dark":v;}}catch(e){}})();'
		);
	}

	/**
	 * Markup of the mount point.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param bool $full_width Break out of the theme content column (block themes use `alignfull`).
	 * @return string
	 */
	public static function mount_markup( bool $full_width = false ): string {
		$scheme = self::color_scheme();
		$server = self::server_content();

		$markup = sprintf(
			'<div id="%1$s" class="%2$s" data-ag-theme="%3$s" aria-busy="true"><noscript>%4$s</noscript></div>',
			esc_attr( self::MOUNT_ID ),
			esc_attr( $full_width ? 'ag-root ag-full-width alignfull' : 'ag-root' ),
			esc_attr( $scheme ),
			esc_html__( 'Enable JavaScript to use your account.', 'wc-account-genius' )
		);

		// Next to the mount point (Vue replaces its children); the server view moves it into the panel.
		if ( '' !== $server ) {
			$markup .= '<div id="ag-server-content" class="ag-raw" hidden>' . $server . '</div>';
		}

		return $markup;
	}

	/**
	 * Endpoint of the current request that PHP renders (endpoints added by other plugins, "add payment
	 * method"), or '' when the panel renders the request itself.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string Menu key / query var of the endpoint.
	 */
	public static function server_endpoint(): string {
		if ( ! self::is_panel_request() || ! function_exists( 'WC' ) || ! WC()->query ) {
			return '';
		}

		$current = (string) WC()->query->get_current_endpoint();

		if ( '' === $current || in_array( $current, array_merge( Boot_Payload::VUE_ENDPOINTS, array( 'view-order', 'lost-password' ) ), true ) ) {
			return '';
		}

		$tab = account_genius()?->container()->get( 'tabs' )->display_one( $current );

		/**
		 * Filter the endpoint rendered by PHP for the current request ('' lets the panel render it).
		 * Add-ons that render their endpoint with a panel view return ''.
		 *
		 * @since 3.0.0
		 * @param string $endpoint Endpoint key.
		 */
		return (string) apply_filters( 'Account_Genius/Frontend/Server_Endpoint', $tab && in_array( $tab['type'], array( 'content', 'sections' ), true ) ? '' : $current );
	}

	/**
	 * HTML WooCommerce renders for the current server endpoint (its `woocommerce_account_content`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function server_content(): string {
		static $html = null;

		if ( null !== $html ) {
			return $html;
		}

		$html = '';

		if ( '' === self::server_endpoint() ) {
			return $html;
		}

		ob_start();

		do_action( 'woocommerce_account_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce renders the endpoint.

		$html = (string) ob_get_clean();

		return $html;
	}
}
