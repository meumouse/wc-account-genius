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
		$is_panel = ! is_admin() && function_exists( 'is_account_page' ) && is_account_page();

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
		if ( 'woocommerce_my_account' !== $tag ) {
			return $output;
		}

		return self::mount_markup();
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
	 * Markup of the mount point.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function mount_markup(): string {
		return sprintf(
			'<div id="%1$s" class="ag-root" aria-busy="true"><noscript>%2$s</noscript></div>',
			esc_attr( self::MOUNT_ID ),
			esc_html__( 'Enable JavaScript to use your account.', 'wc-account-genius' )
		);
	}
}
