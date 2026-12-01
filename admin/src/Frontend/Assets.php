<?php

namespace MeuMouse\Account_Genius\Frontend;

use MeuMouse\Account_Genius\Core\Vite_Manifest;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the Vue customer panel on the My Account page.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Assets {

	/**
	 * Script handle.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const HANDLE = 'account-genius-customer';

	/**
	 * Vite entry key in the manifest.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ENTRY = 'src/customer/main.ts';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Vite_Manifest $vite Build manifest.
	 * @param Render_Mode   $mode Render mode.
	 */
	public function __construct( private Vite_Manifest $vite, private Render_Mode $mode ) {}

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue the panel on the My Account page only.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function enqueue(): void {
		if ( ! Renderer::is_panel_request() || ! $this->vite->enqueue( self::ENTRY, self::HANDLE, array( 'wp-i18n' ) ) ) {
			return;
		}

		wp_set_script_translations( self::HANDLE, 'wc-account-genius', ACCOUNT_GENIUS_DIR . 'languages' );

		// Design tokens inline in the head: no flash of unstyled components, no extra request.
		wp_register_style( self::HANDLE . '-tokens', false, array(), ACCOUNT_GENIUS_VERSION );
		wp_add_inline_style( self::HANDLE . '-tokens', account_genius()->container()->get( 'appearance' )->customer_css() );
		wp_enqueue_style( self::HANDLE . '-tokens' );

		// The whole boot payload inline: the first screen renders without waiting for a request.
		// wp_json_encode() keeps the JSON types (wp_localize_script() would turn booleans into strings).
		$config = array(
			'restUrl'       => esc_url_raw( rest_url( ACCOUNT_GENIUS_REST_NAMESPACE . '/' ) ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'baseUrl'       => self::base_path(),
			'mode'          => $this->mode->current(),
			'version'       => ACCOUNT_GENIUS_VERSION,
			'serverContent' => Renderer::server_endpoint() !== '',
			'boot'          => account_genius()->container()->get( 'boot_payload' )->build(),
		);

		// Appearance editor preview: sample data answers the customer routes, changes are disabled.
		if ( Preview::is_active() ) {
			$config['preview'] = array(
				'data' => account_genius()->container()->get( 'preview.data' )->get(),
			);
		}

		wp_add_inline_script( self::HANDLE, 'window.accountGeniusCustomer = ' . wp_json_encode( $config ) . ';', 'before' );

		/**
		 * Fires after the customer panel was enqueued. Add-ons enqueue their scripts here.
		 *
		 * @since 3.0.0
		 * @param string $handle Customer panel script handle.
		 */
		do_action( 'Account_Genius/Frontend/Enqueue_Scripts', self::HANDLE );
	}

	/**
	 * URL of the My Account page on this site (not filtered by link rewriters, see base_path()).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string Empty when the page is not set.
	 */
	public static function account_url(): string {
		$page_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;

		return $page_id > 0 ? trailingslashit( home_url( get_page_uri( $page_id ) ) ) : '';
	}

	/**
	 * Path of the My Account page on this site, the base of the panel router.
	 *
	 * Built from the page URI instead of get_permalink(): link rewriters (headless setups, CDNs) filter
	 * permalinks to other hosts, while the router needs the path this request was served under.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string Path with leading and trailing slashes, e.g. "/my-account/".
	 */
	public static function base_path(): string {
		$page_id = wc_get_page_id( 'myaccount' );
		$path    = $page_id > 0 ? (string) wp_parse_url( home_url( get_page_uri( $page_id ) ), PHP_URL_PATH ) : '/';

		/**
		 * Filter the path the customer panel router is mounted on.
		 *
		 * @since 3.0.0
		 * @param string $path Path of the My Account page.
		 */
		$path = (string) apply_filters( 'Account_Genius/Frontend/Base_Path', $path );

		return '/' . trim( $path, '/' ) . ( '' === trim( $path, '/' ) ? '' : '/' );
	}
}
