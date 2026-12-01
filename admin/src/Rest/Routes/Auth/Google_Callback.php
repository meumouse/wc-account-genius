<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Auth;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use MeuMouse\Account_Genius\Rest\Middleware\No_Cache;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * GET /auth/google/callback — the redirect URI registered in Google Cloud. Google sends the browser
 * here with `code` and `state` (or `error`); the route finishes the sign in (or the link) and
 * redirects to My Account with a notice code. Public: the browser arrives without a REST nonce, so
 * the state and its cookie protect the flow, and the service limits the attempts.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Auth
 * @author MeuMouse.com
 */
class Google_Callback extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/auth/google/callback';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'GET';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'public';

	/**
	 * Middleware.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	protected array $middleware = array( No_Cache::class );

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'state' => array( 'type' => 'string', 'default' => '', 'maxLength' => 128 ),
			'code'  => array( 'type' => 'string', 'default' => '', 'maxLength' => 2048 ),
			'error' => array( 'type' => 'string', 'default' => '', 'maxLength' => 64 ),
		);
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function handle( WP_REST_Request $request ) {
		$url = $this->container->get( 'google_login' )->callback( array(
			'state' => (string) $request['state'],
			'code'  => (string) $request['code'],
			'error' => sanitize_key( (string) $request['error'] ),
		) );

		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', wp_validate_redirect( $url, home_url( '/' ) ) );

		return $response;
	}
}
