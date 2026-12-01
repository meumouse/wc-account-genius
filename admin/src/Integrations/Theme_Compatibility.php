<?php

namespace MeuMouse\Account_Genius\Integrations;

use MeuMouse\Account_Genius\Frontend\Render_Mode;
use MeuMouse\Account_Genius\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Theme adjustments for the Classic mode. With "full width" on, the theme sidebar of the My Account
 * page is turned off through each theme's own layout filter, so the panel (which has its own
 * navigation) gets the whole content area. Unknown themes are left untouched.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Integrations
 * @author MeuMouse.com
 */
class Theme_Compatibility {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Render_Mode $mode Render mode.
	 */
	public function __construct( private Render_Mode $mode ) {}

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'apply' ), 20 );
	}

	/**
	 * Apply the layout filters on panel pages.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function apply(): void {
		if ( ! Renderer::is_panel_request() || $this->mode->is_canvas() || ! $this->mode->is_full_width() ) {
			return;
		}

		$no_sidebar = fn() => 'no-sidebar';

		// Astra, GeneratePress, Neve, Blocksy.
		add_filter( 'astra_page_layout', $no_sidebar, 99 );
		add_filter( 'generate_sidebar_layout', $no_sidebar, 99 );
		add_filter( 'neve_sidebar_position', fn() => 'full-width', 99 );
		add_filter( 'blocksy:general:sidebar-position', fn() => 'none', 99 );

		// OceanWP.
		add_filter( 'ocean_post_layout_class', fn() => 'full-width', 99 );

		// Kadence.
		add_filter( 'kadence_post_layout', function( $layout ) {
			return array_merge( (array) $layout, array( 'layout' => 'fullwidth', 'sidebar' => 'none' ) );
		}, 99 );

		// Storefront and themes that read body classes.
		add_filter( 'body_class', function( $classes ) {
			$classes   = (array) $classes;
			$classes[] = 'storefront-full-width-content';
			$classes[] = 'ag-full-width-page';

			return $classes;
		} );

		/**
		 * Fires when Account Genius asks the theme for a full-width My Account page (Classic mode).
		 * Themes and add-ons hook their own layout adjustments here.
		 *
		 * @since 3.0.0
		 */
		do_action( 'Account_Genius/Integrations/Full_Width_Page' );
	}
}
