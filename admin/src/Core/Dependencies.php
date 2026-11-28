<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runtime checks for the plugins Account Genius depends on or integrates with.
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

	/**
	 * Known integration keys with their detection and label.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{label: string, check: callable}>
	 */
	private static function known(): array {
		$known = array(
			'woocommerce'               => array(
				'label' => 'WooCommerce',
				'check' => array( self::class, 'has_woocommerce' ),
			),
			'woocommerce-subscriptions' => array(
				'label' => 'WooCommerce Subscriptions',
				'check' => fn() => class_exists( 'WC_Subscriptions' ) || function_exists( 'wcs_get_users_subscriptions' ),
			),
			'woocommerce-memberships'   => array(
				'label' => 'WooCommerce Memberships',
				'check' => fn() => function_exists( 'wc_memberships' ),
			),
			'joinotify'                 => array(
				'label' => 'Joinotify',
				'check' => fn() => class_exists( '\MeuMouse\Joinotify\Otp_Login\Otp_Code' ),
			),
			'wpml'                      => array(
				'label' => 'WPML',
				'check' => fn() => defined( 'ICL_SITEPRESS_VERSION' ),
			),
			'polylang'                  => array(
				'label' => 'Polylang',
				'check' => fn() => function_exists( 'pll_current_language' ),
			),
		);

		/**
		 * Filter the integration keys modules may require.
		 *
		 * @since 3.0.0
		 * @param array $known Keys with a `label` and a `check` callable.
		 */
		return (array) apply_filters( 'Account_Genius/Dependencies', $known );
	}

	/**
	 * Whether an integration key is active.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Integration key.
	 * @return bool
	 */
	public static function is_active( string $key ): bool {
		$check = self::known()[ $key ]['check'] ?? null;

		return is_callable( $check ) && (bool) call_user_func( $check );
	}

	/**
	 * Human label of an integration key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Integration key.
	 * @return string
	 */
	public static function label( string $key ): string {
		return (string) ( self::known()[ $key ]['label'] ?? $key );
	}
}
