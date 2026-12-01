<?php

namespace MeuMouse\Account_Genius\Frontend;

use MeuMouse\Account_Genius\Core\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Preview mode of the customer panel, loaded by the appearance editor in an iframe: the real My
 * Account page (theme, render mode, navigation) with sample customer data, no admin bar, changes
 * disabled and live appearance updates over postMessage.
 *
 * Only users who manage Account Genius get it, with a nonce in the URL (`?ag_preview=<nonce>`).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Preview {

	/**
	 * Query argument carrying the nonce.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const QUERY_ARG = 'ag_preview';

	/**
	 * Nonce action.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const NONCE_ACTION = 'account_genius_preview';

	/**
	 * Whether this request is a preview, once checked.
	 *
	 * @since 3.0.0
	 * @var bool|null
	 */
	private ?bool $active = null;

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'setup' ), 0 );
		add_filter( 'show_admin_bar', array( $this, 'hide_admin_bar' ) );
	}

	/**
	 * Hide the admin bar in the preview. Done through the filter, not `show_admin_bar( false )` in
	 * setup(): WordPress initializes the bar on `template_redirect` at the same priority, before setup(),
	 * and would already have enqueued its stylesheet and the `html { margin-top: 32px }` bump, which
	 * left a gap above the sticky top bar of the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param bool $show Whether the admin bar shows.
	 * @return bool
	 */
	public function hide_admin_bar( $show ): bool {
		// The user (and so the nonce) is known from `init` on: never remember an earlier answer.
		if ( ! did_action( 'init' ) ) {
			return (bool) $show;
		}

		$this->active ??= self::is_active();

		return $this->active ? false : (bool) $show;
	}

	/**
	 * URL of the preview (the My Account page with a fresh nonce).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function url(): string {
		return add_query_arg( self::QUERY_ARG, wp_create_nonce( self::NONCE_ACTION ), Assets::account_url() );
	}

	/**
	 * Whether the current request is a preview.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public static function is_active(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the value is the nonce, verified below.
		$nonce = isset( $_GET[ self::QUERY_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) : '';

		return '' !== $nonce
			&& is_user_logged_in()
			&& current_user_can( Capabilities::manage() )
			&& false !== wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/**
	 * Prepare a preview request: no caching, no indexing (the admin bar is hidden by hide_admin_bar()).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function setup(): void {
		if ( ! self::is_active() ) {
			return;
		}

		nocache_headers();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}
}
