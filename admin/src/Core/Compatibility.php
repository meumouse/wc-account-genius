<?php

namespace MeuMouse\Account_Genius\Core;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

/**
 * Declares compatibility with WooCommerce features.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Compatibility {

	/**
	 * Register the declarations. Safe to call when WooCommerce is not installed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function register(): void {
		add_action( 'before_woocommerce_init', function() {
			if ( ! class_exists( FeaturesUtil::class ) ) {
				return;
			}

			FeaturesUtil::declare_compatibility( 'custom_order_tables', ACCOUNT_GENIUS_FILE, true );
			FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ACCOUNT_GENIUS_FILE, true );
		} );
	}
}
