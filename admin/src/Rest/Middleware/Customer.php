<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Customer scope: requires a logged-in user (cookie + REST nonce). Responses are private and never
 * cached. Routes still check that every object they return belongs to the current user.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
class Customer extends Abstract_Middleware {

	/**
	 * Require a logged-in user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function before( WP_REST_Request $request ): bool|WP_Error {
		return is_user_logged_in()
			? true
			: new WP_Error( 'account_genius_unauthorized', __( 'Log in to continue.', 'wc-account-genius' ), array( 'status' => 401 ) );
	}

	/**
	 * Private responses.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request  $request Request.
	 * @param WP_REST_Response $response Response.
	 * @return WP_REST_Response
	 */
	public function after( WP_REST_Request $request, WP_REST_Response $response ): WP_REST_Response {
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}
