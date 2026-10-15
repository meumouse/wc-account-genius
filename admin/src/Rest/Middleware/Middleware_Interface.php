<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Route middleware: "before" runs in the permission callback, "after" decorates the response.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
interface Middleware_Interface {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @param Container      $container Service container.
	 * @param Abstract_Route $route Route being served.
	 */
	public function __construct( Container $container, Abstract_Route $route );

	/**
	 * Authorize or reject the request.
	 *
	 * @since 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error True to continue.
	 */
	public function before( WP_REST_Request $request ): bool|WP_Error;

	/**
	 * Decorate the response.
	 *
	 * @since 3.0.0
	 * @param WP_REST_Request  $request Request.
	 * @param WP_REST_Response $response Response.
	 * @return WP_REST_Response
	 */
	public function after( WP_REST_Request $request, WP_REST_Response $response ): WP_REST_Response;
}
