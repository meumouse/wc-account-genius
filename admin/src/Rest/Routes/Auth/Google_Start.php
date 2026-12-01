<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Auth;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /auth/google/start — start a sign in with Google: answers the URL of Google's consent screen,
 * which the client opens in the same tab. 503 while the module is not configured.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Auth
 * @author MeuMouse.com
 */
class Google_Start extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/auth/google/start';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'auth';

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'remember' => array( 'type' => 'boolean', 'default' => false ),
		);
	}

	/**
	 * Rate limits (per IP).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'google_start', 10, 5 * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'auth-google-start', array( 'url' => array( 'type' => 'string', 'format' => 'uri', 'description' => 'Google consent screen to send the browser to.' ) ) );
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		if ( is_user_logged_in() ) {
			return new WP_Error( 'account_genius_forbidden', __( 'You are already signed in.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		return $this->container->get( 'google_login' )->start( 'login', (bool) $request['remember'] );
	}
}
