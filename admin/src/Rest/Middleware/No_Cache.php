<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Marks responses as private and never cached (auth routes, personalized data).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
class No_Cache extends Abstract_Middleware {

	/**
	 * Add the headers.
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
