<?php

namespace MeuMouse\Account_Genius\Admin;

use MeuMouse\Account_Genius\Core\Vite_Manifest;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the Vue admin app on the Account Genius screen.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Admin
 * @author MeuMouse.com
 */
class Assets {

	/**
	 * Script handle.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const HANDLE = 'account-genius-admin';

	/**
	 * Vite entry key in the manifest.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ENTRY = 'src/admin/main.ts';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Vite_Manifest $vite Build manifest.
	 */
	public function __construct( private Vite_Manifest $vite ) {}

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue the app on the Account Genius screens only.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ): void {
		$screen = Menu::screen( (string) $hook_suffix );

		if ( null === $screen || ! $this->vite->enqueue( self::ENTRY, self::HANDLE, array( 'wp-i18n' ) ) ) {
			return;
		}

		wp_set_script_translations( self::HANDLE, 'wc-account-genius', ACCOUNT_GENIUS_DIR . 'languages' );

		// The admin uses its own fixed theme (Appearance\Admin_Theme), never the merchant's appearance.
		wp_register_style( self::HANDLE . '-tokens', false, array(), ACCOUNT_GENIUS_VERSION );
		wp_add_inline_style( self::HANDLE . '-tokens', account_genius()->container()->get( 'appearance' )->admin_css() );
		wp_enqueue_style( self::HANDLE . '-tokens' );

		// The media library modal (logo and image pickers).
		wp_enqueue_media();

		// Deliberately minimal: everything else comes from GET /admin/bootstrap.
		wp_localize_script( self::HANDLE, 'accountGeniusAdmin', array(
			'restUrl'         => esc_url_raw( rest_url( ACCOUNT_GENIUS_REST_NAMESPACE . '/' ) ),
			'wpRestUrl'       => esc_url_raw( rest_url() ),
			'nonce'           => wp_create_nonce( 'wp_rest' ),
			'adminUrl'        => esc_url_raw( admin_url() ),
			'version'         => ACCOUNT_GENIUS_VERSION,
			'iconsCatalogUrl' => esc_url_raw( ACCOUNT_GENIUS_URL . 'app/dist/icons/boxicons.json' ),
			'page'            => $screen,
			'pages'           => Menu::client_pages(),
		) );

		/**
		 * Fires after the admin app was enqueued. Add-ons enqueue their panel scripts here.
		 *
		 * @since 3.0.0
		 * @param string $handle Admin app script handle.
		 */
		do_action( 'Account_Genius/Admin/Enqueue_Scripts', self::HANDLE );
	}
}
