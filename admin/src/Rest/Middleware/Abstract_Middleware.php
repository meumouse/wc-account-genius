<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Middleware base with pass-through steps.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
abstract class Abstract_Middleware implements Middleware_Interface {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container      $container Service container.
	 * @param Abstract_Route $route Route being served.
	 */
	public function __construct( protected Container $container, protected Abstract_Route $route ) {}

	/**
	 * Pass through.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function before( WP_REST_Request $request ): bool|WP_Error {
		return true;
	}

	/**
	 * Pass through.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request  $request Request.
	 * @param WP_REST_Response $response Response.
	 * @return WP_REST_Response
	 */
	public function after( WP_REST_Request $request, WP_REST_Response $response ): WP_REST_Response {
		return $response;
	}
}
