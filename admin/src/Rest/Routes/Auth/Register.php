<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Auth;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /auth/register — create a customer account (WooCommerce registration settings apply) and sign
 * it in. 403 when registration is closed, 422 on invalid data.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Auth
 * @author MeuMouse.com
 */
class Register extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/auth/register';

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
		$args = array(
			'email'    => array( 'type' => 'string', 'required' => true, 'maxLength' => 100 ),
			'username' => array( 'type' => 'string', 'maxLength' => 60 ),
			'password' => array( 'type' => 'string', 'maxLength' => 500 ),
		);

		/**
		 * Filter the fields POST /auth/register accepts (modules add theirs, read back through the
		 * `Account_Genius/Auth/Register_*` hooks).
		 *
		 * @since 3.0.0
		 * @param array $args REST argument schema.
		 */
		return array_merge( (array) apply_filters( 'Account_Genius/Auth/Register_Args', array() ), $args );
	}

	/**
	 * Rate limits.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'register', 5, HOUR_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'auth-register', array( 'user_id' => array( 'type' => 'integer' ) ) );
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
			return new WP_Error( 'account_genius_conflict', __( 'You are already signed in.', 'wc-account-genius' ), array( 'status' => 409 ) );
		}

		return $this->container->get( 'auth' )->register( (array) $request->get_params() );
	}
}
