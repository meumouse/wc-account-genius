<?php

namespace MeuMouse\Account_Genius\Integrations;

use MeuMouse\Account_Genius\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Cache and optimization plugins: the My Account page is personal, so it is never cached, and the
 * panel scripts (ES modules plus the inline boot payload) are kept out of JavaScript combining,
 * deferring and delaying, which would break them.
 *
 * Covers the plugins that read the DONOTCACHEPAGE constant (WP Super Cache, W3 Total Cache, WP
 * Fastest Cache, Cache Enabler…), LiteSpeed Cache, WP Rocket, Autoptimize and SiteGround Optimizer.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Integrations
 * @author MeuMouse.com
 */
class Cache {

	/**
	 * Script markers kept out of optimizations: the build folder and the inline config.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const SCRIPT_MARKERS = array( 'wc-account-genius/app/dist/', 'accountGeniusCustomer', 'accountGeniusAddons' );

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'prevent_page_cache' ), 0 );

		// WP Rocket.
		add_filter( 'rocket_cache_reject_uri', array( $this, 'reject_uris' ) );
		add_filter( 'rocket_exclude_js', array( $this, 'exclude_scripts' ) );
		add_filter( 'rocket_exclude_defer_js', array( $this, 'exclude_scripts' ) );
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'exclude_scripts' ) );

		// LiteSpeed Cache.
		add_filter( 'litespeed_optimize_js_excludes', array( $this, 'exclude_scripts' ) );
		add_filter( 'litespeed_optm_js_defer_exc', array( $this, 'exclude_scripts' ) );

		// SiteGround Optimizer.
		add_filter( 'sgo_javascript_combine_exclude', array( $this, 'exclude_handles' ) );
		add_filter( 'sgo_js_async_exclude', array( $this, 'exclude_handles' ) );
		add_filter( 'sgo_js_minify_exclude', array( $this, 'exclude_handles' ) );

		// Autoptimize.
		add_filter( 'autoptimize_filter_js_exclude', array( $this, 'exclude_scripts_csv' ) );
	}

	/**
	 * Mark the panel pages as uncacheable.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function prevent_page_cache(): void {
		if ( ! Renderer::is_panel_request() ) {
			return;
		}

		foreach ( array( 'DONOTCACHEPAGE', 'DONOTCACHEOBJECT', 'DONOTCACHEDB' ) as $constant ) {
			if ( ! defined( $constant ) ) {
				define( $constant, true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- constants read by cache plugins.
			}
		}

		nocache_headers();

		// LiteSpeed Cache.
		do_action( 'litespeed_control_set_nocache', 'Account Genius customer panel' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed hook.
	}

	/**
	 * URIs WP Rocket never caches: the My Account page and its endpoints.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $uris URI patterns.
	 * @return array
	 */
	public function reject_uris( $uris ): array {
		$uris = (array) $uris;
		$path = function_exists( 'wc_get_page_permalink' ) ? (string) wp_parse_url( (string) wc_get_page_permalink( 'myaccount' ), PHP_URL_PATH ) : '';

		if ( '' !== $path && '/' !== $path ) {
			$uris[] = rtrim( $path, '/' ) . '/(.*)';
		}

		return $uris;
	}

	/**
	 * Add the script markers to a list of exclusions.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $excluded Exclusions.
	 * @return array
	 */
	public function exclude_scripts( $excluded ): array {
		return array_values( array_unique( array_merge( (array) $excluded, self::SCRIPT_MARKERS ) ) );
	}

	/**
	 * Add the panel script handles to a list of excluded handles.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $handles Handles.
	 * @return array
	 */
	public function exclude_handles( $handles ): array {
		return array_values( array_unique( array_merge( (array) $handles, array( 'account-genius-customer', 'account-genius-admin' ) ) ) );
	}

	/**
	 * Add the script markers to a comma-separated exclusion list (Autoptimize).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $excluded Comma-separated exclusions.
	 * @return string
	 */
	public function exclude_scripts_csv( $excluded ): string {
		$list = array_filter( array_map( 'trim', explode( ',', (string) $excluded ) ) );

		return implode( ', ', array_unique( array_merge( $list, self::SCRIPT_MARKERS ) ) );
	}
}
