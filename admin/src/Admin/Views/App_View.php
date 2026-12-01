<?php

namespace MeuMouse\Account_Genius\Admin\Views;

use MeuMouse\Account_Genius\Admin\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Mount point of the Vue admin app. Everything else is rendered by the app from REST data.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Admin\Views
 * @author MeuMouse.com
 */
class App_View {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $page Screen id rendered by the app (settings, tools or license).
	 * @param string $title Screen title for assistive technology.
	 */
	public function __construct( private string $page, private string $title ) {}

	/**
	 * Print the mount point.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function render(): void {
		echo '<div class="wrap account-genius-wrap">';

		// WordPress moves admin notices after ".wp-header-end" (or the first ".wrap h1"). Both live
		// here, outside the app mount point, so notices never land inside the DOM that Vue manages.
		echo '<h1 class="screen-reader-text">' . esc_html( $this->title ) . '</h1>';
		echo '<hr class="wp-header-end" />';

		if ( ! account_genius()?->container()->get( 'vite' )->is_built( Assets::ENTRY ) ) {
			printf(
				'<div class="notice notice-error inline"><p>%s</p></div>',
				esc_html__( 'The Account Genius admin app has not been built. Run "npm run build:app" in the plugin directory, or install a release package.', 'wc-account-genius' )
			);
		}

		echo '<div id="ag-admin" data-page="' . esc_attr( $this->page ) . '" data-ag-theme="light" aria-busy="true"><span class="screen-reader-text">' . esc_html__( 'Loading Account Genius…', 'wc-account-genius' ) . '</span></div>';
		echo '</div>';
	}
}
