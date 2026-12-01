<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Requires a valid REST nonce even for visitors. WordPress only checks the nonce when an auth cookie
 * is present, so without this a third-party page could sign a visitor into another account
 * (login CSRF) or trigger registration and password e-mails.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
class Nonce extends Abstract_Middleware {

	/**
	 * Check the nonce.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function before( WP_REST_Request $request ): bool|WP_Error {
		$nonce = (string) $request->get_header( 'X-WP-Nonce' );

		if ( '' !== $nonce && false !== wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return true;
		}

		return new WP_Error( 'account_genius_invalid_nonce', __( 'Your session expired. Reload the page and try again.', 'wc-account-genius' ), array( 'status' => 403 ) );
	}
}
