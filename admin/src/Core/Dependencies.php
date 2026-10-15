<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runtime checks for the plugins Account Genius depends on.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Dependencies {

	/**
	 * Minimum supported WooCommerce version.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const MIN_WOOCOMMERCE = '9.0';

	/**
	 * Register the admin notice shown while WooCommerce is missing or outdated.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_notices', function() {
			if ( self::has_woocommerce() || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html( sprintf(
					/* translators: %s: minimum WooCommerce version */
					__( 'Account Genius requires WooCommerce %s or newer to be installed and active.', 'wc-account-genius' ),
					self::MIN_WOOCOMMERCE
				) )
			);
		} );
	}

	/**
	 * Whether a supported WooCommerce version is active. Reliable from plugins_loaded on.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public static function has_woocommerce(): bool {
		return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, self::MIN_WOOCOMMERCE, '>=' );
	}
}
