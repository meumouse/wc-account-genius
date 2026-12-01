<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use MeuMouse\Account_Genius\Core\Capabilities;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Admin scope: requires the manage_account_genius capability. WordPress cookie auth validates the
 * REST nonce (a request without it runs as a visitor).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
class Capability extends Abstract_Middleware {

	/**
	 * Require the capability.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function before( WP_REST_Request $request ): bool|WP_Error {
		if ( Capabilities::current_user_can_manage() ) {
			return true;
		}

		return is_user_logged_in()
			? new WP_Error( 'account_genius_forbidden', __( 'You are not allowed to manage Account Genius.', 'wc-account-genius' ), array( 'status' => 403 ) )
			: new WP_Error( 'account_genius_unauthorized', __( 'Authentication required.', 'wc-account-genius' ), array( 'status' => 401 ) );
	}

	/**
	 * Admin responses are never cached.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request  $request Request.
	 * @param WP_REST_Response $response Response.
	 * @return WP_REST_Response
	 */
	public function after( WP_REST_Request $request, WP_REST_Response $response ): WP_REST_Response {
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}
}
