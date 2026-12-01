<?php

namespace MeuMouse\Account_Genius\Account;

defined( 'ABSPATH' ) || exit;

/**
 * The My Account endpoints of the site: WooCommerce core ones and those added by other plugins
 * (`woocommerce_account_menu_items`), with their current URL slugs. The slugs of the WooCommerce
 * tabs, and of the module ones (Subscriptions), are edited here too and saved in the WooCommerce
 * settings (Advanced → Account endpoints).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Account
 * @author MeuMouse.com
 */
class Endpoints {

	/**
	 * WooCommerce options holding the slugs of the native tabs that have one (the dashboard has none).
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const SLUG_OPTIONS = array(
		'orders'          => 'woocommerce_myaccount_orders_endpoint',
		'downloads'       => 'woocommerce_myaccount_downloads_endpoint',
		'edit-address'    => 'woocommerce_myaccount_edit_address_endpoint',
		'payment-methods' => 'woocommerce_myaccount_payment_methods_endpoint',
		'edit-account'    => 'woocommerce_myaccount_edit_account_endpoint',
		'customer-logout' => 'woocommerce_logout_endpoint',
	);

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Tab_Repository $tabs Tabs (content tabs are endpoints too).
	 */
	public function __construct( private Tab_Repository $tabs ) {}

	/**
	 * Endpoints keyed by menu key: label, slug, whether WooCommerce core provides it and the module
	 * that brings it to the navigation (empty for none).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{key: string, label: string, slug: string, native: bool, module: string}>
	 */
	public function all(): array {
		$natives = Tab_Repository::native_endpoints();
		$modules = Tab_Repository::module_endpoints();
		$items   = function_exists( 'wc_get_account_menu_items' ) ? (array) wc_get_account_menu_items() : array();
		$all     = array();

		foreach ( $natives as $key => $native ) {
			$all[ $key ] = array(
				'key'    => $key,
				'label'  => $native['label'],
				'slug'   => $this->slug( $key ),
				'native' => true,
				'module' => '',
			);
		}

		foreach ( $items as $key => $label ) {
			$key = (string) $key;

			if ( isset( $all[ $key ] ) ) {
				continue;
			}

			$all[ $key ] = array(
				'key'    => $key,
				'label'  => wp_strip_all_tags( (string) $label ),
				'slug'   => $this->slug( $key ),
				'native' => false,
				'module' => $modules[ $key ]['module'] ?? '',
			);
		}

		return $all;
	}

	/**
	 * URL slug of a menu key: WooCommerce query vars map core keys to their configured slugs; keys
	 * added by other plugins are their own slug.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Menu key.
	 * @return string Empty for the dashboard.
	 */
	public function slug( string $key ): string {
		if ( 'dashboard' === $key ) {
			return '';
		}

		// Module endpoints read their option like their plugin does when it registers the query var.
		$option = Tab_Repository::module_endpoints()[ $key ]['slug_option'] ?? '';

		if ( '' !== $option ) {
			return (string) get_option( $option, $key );
		}

		$vars = function_exists( 'WC' ) && WC()->query ? (array) WC()->query->get_query_vars() : array();

		return (string) ( $vars[ $key ] ?? $key );
	}

	/**
	 * Options holding the editable slugs: the WooCommerce core tabs and the module endpoints.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Menu key => option name.
	 */
	public function slug_options(): array {
		$options = self::SLUG_OPTIONS;

		foreach ( Tab_Repository::module_endpoints() as $key => $endpoint ) {
			if ( '' !== $endpoint['slug_option'] ) {
				$options[ $key ] = $endpoint['slug_option'];
			}
		}

		return $options;
	}

	/**
	 * Whether the slug of a menu key can be edited (WooCommerce core tabs and module endpoints with a
	 * slug option).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Menu key.
	 * @return bool
	 */
	public function editable( string $key ): bool {
		return isset( $this->slug_options()[ $key ] );
	}

	/**
	 * Check new slugs for the native tabs: not empty and not used by another endpoint or tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array<string, string> $slugs Menu key => new slug (sanitized).
	 * @param array<string, string> $reserved Slugs of the other tabs (content and sections tabs), keyed by tab id.
	 * @return array<string, string> Menu key => error message, empty when valid.
	 */
	public function validate_slugs( array $slugs, array $reserved = array() ): array {
		$vars = function_exists( 'WC' ) && WC()->query ? (array) WC()->query->get_query_vars() : array();

		// Content tabs are listed as query vars too: the request decides which ones exist.
		$vars   = array_diff_key( $vars, $this->content_vars() );
		$final  = array_merge( $vars, $slugs, $reserved );
		$errors = array();

		foreach ( $slugs as $key => $slug ) {
			if ( '' === $slug ) {
				$errors[ $key ] = __( 'Enter a URL slug.', 'wc-account-genius' );
				continue;
			}

			// An unchanged slug is only checked against the tabs of the request: a clash WooCommerce
			// already had must not block saving the navigation.
			$others = $this->slug( (string) $key ) === $slug ? $reserved : $final;

			foreach ( $others as $other => $used ) {
				if ( (string) $other !== (string) $key && (string) $used === $slug ) {
					/* translators: %s: URL slug */
					$errors[ $key ] = sprintf( __( 'The URL slug "%s" is already used by another endpoint or tab.', 'wc-account-genius' ), $slug );
					break;
				}
			}
		}

		return $errors;
	}

	/**
	 * Save the slugs of native and module tabs in the WooCommerce settings. Unknown keys are ignored.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array<string, string> $slugs Menu key => slug (validated).
	 * @return bool Whether a slug changed (the rewrite rules need a flush).
	 */
	public function save_slugs( array $slugs ): bool {
		$changed = false;

		foreach ( $slugs as $key => $slug ) {
			if ( ! $this->editable( (string) $key ) || '' === $slug || $this->slug( (string) $key ) === $slug ) {
				continue;
			}

			update_option( $this->slug_options()[ $key ], $slug );

			// WooCommerce read its query vars on init: keep this request in step.
			if ( function_exists( 'WC' ) && WC()->query ) {
				WC()->query->query_vars[ $key ] = $slug;
			}

			$changed = true;

			/**
			 * Fires after the URL slug of a WooCommerce tab changed.
			 *
			 * @since 3.0.0
			 * @param string $key Menu key.
			 * @param string $slug New slug.
			 */
			do_action( 'Account_Genius/Endpoints/Slug_Changed', (string) $key, $slug );
		}

		return $changed;
	}

	/**
	 * Query vars added for the saved content tabs (`Tab_Endpoints::query_vars()`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	private function content_vars(): array {
		$vars = array();

		foreach ( $this->tabs->all() as $tab ) {
			if ( in_array( $tab['type'], array( 'content', 'sections' ), true ) ) {
				$vars[ $tab['id'] ] = $tab['id'];
			}
		}

		return $vars;
	}
}
