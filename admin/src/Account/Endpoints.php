<?php

namespace MeuMouse\Account_Genius\Account;

defined( 'ABSPATH' ) || exit;

/**
 * The My Account endpoints of the site: WooCommerce core ones and those added by other plugins
 * (`woocommerce_account_menu_items`), with their current URL slugs.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Account
 * @author MeuMouse.com
 */
class Endpoints {

	/**
	 * Endpoints keyed by menu key: label, slug and whether WooCommerce core provides it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{key: string, label: string, slug: string, native: bool}>
	 */
	public function all(): array {
		$natives = Tab_Repository::native_endpoints();
		$items   = function_exists( 'wc_get_account_menu_items' ) ? (array) wc_get_account_menu_items() : array();
		$all     = array();

		foreach ( $natives as $key => $native ) {
			$all[ $key ] = array(
				'key'    => $key,
				'label'  => $native['label'],
				'slug'   => $this->slug( $key ),
				'native' => true,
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

		$vars = function_exists( 'WC' ) && WC()->query ? (array) WC()->query->get_query_vars() : array();

		return (string) ( $vars[ $key ] ?? $key );
	}
}
