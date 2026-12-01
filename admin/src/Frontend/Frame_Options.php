<?php

namespace MeuMouse\Account_Genius\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Clickjacking protection for the customer panel: the My Account pages (passwords, the card vault,
 * payment methods) may only be framed by the site itself. WordPress sends these headers in the admin
 * and on the login screen only.
 *
 * Sends `Content-Security-Policy: frame-ancestors` (added as its own policy, so a policy the site
 * already sends keeps applying) and, while only the site may frame the page, `X-Frame-Options:
 * SAMEORIGIN` for browsers without CSP. The appearance preview is framed by wp-admin, whose origin
 * is allowed when it differs from the site's (domain-mapped admin).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Frame_Options {

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'template_redirect', array( $this, 'send' ), 1 );
	}

	/**
	 * Send the headers on panel requests.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function send(): void {
		if ( headers_sent() || ! Renderer::is_panel_request() ) {
			return;
		}

		$ancestors = $this->ancestors();

		if ( empty( $ancestors ) ) {
			return;
		}

		header( 'Content-Security-Policy: frame-ancestors ' . implode( ' ', $ancestors ), false );

		if ( array( "'self'" ) === $ancestors && ! $this->has_header( 'x-frame-options' ) ) {
			header( 'X-Frame-Options: SAMEORIGIN' );
		}
	}

	/**
	 * Sources allowed to frame the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[] CSP sources; empty sends no header.
	 */
	public function ancestors(): array {
		$ancestors = array( "'self'" );
		$admin     = self::origin( admin_url() );

		if ( Preview::is_active() && '' !== $admin && self::origin( home_url() ) !== $admin ) {
			$ancestors[] = $admin;
		}

		/**
		 * Filter the sources allowed to frame the customer panel (CSP frame-ancestors). Add the origin
		 * of an app that embeds My Account; return an empty array to send no framing headers.
		 *
		 * @since 3.0.0
		 * @param string[] $ancestors CSP sources, "'self'" first.
		 */
		$ancestors = (array) apply_filters( 'Account_Genius/Frontend/Frame_Ancestors', $ancestors );

		// A header value can't carry line breaks or separators of another directive.
		$ancestors = array_filter( array_map( fn( $source ) => trim( (string) preg_replace( '/[\r\n;,]+/', '', (string) $source ) ), $ancestors ) );

		return array_values( array_unique( $ancestors ) );
	}

	/**
	 * Origin (scheme, host, port) of a URL, or an empty string.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $url URL.
	 * @return string
	 */
	private static function origin( string $url ): string {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		return $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}

	/**
	 * Whether a header is already queued (another plugin or the server config through PHP).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Lowercase header name.
	 * @return bool
	 */
	private function has_header( string $name ): bool {
		foreach ( headers_list() as $header ) {
			if ( str_starts_with( strtolower( $header ), $name . ':' ) ) {
				return true;
			}
		}

		return false;
	}
}
