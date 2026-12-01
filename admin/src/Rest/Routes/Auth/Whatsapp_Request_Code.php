<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Auth;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /auth/whatsapp/request — send a sign in code to the WhatsApp of the account that owns a number
 * (module `whatsapp_login`, delivered by Joinotify). 404 when no single account has the number, 403
 * when the account can't sign in this way, 422 on an invalid number, 429 while waiting to resend,
 * 503 when Joinotify can't deliver.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Auth
 * @author MeuMouse.com
 */
class Whatsapp_Request_Code extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/auth/whatsapp/request';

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
			'phone' => array( 'type' => 'string', 'required' => true, 'maxLength' => 40 ),
		);
	}

	/**
	 * Rate limits (per IP; the service also limits each number).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'whatsapp_code', 10, 15 * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'auth-whatsapp-request', array(
			'phone'       => array( 'type' => 'string', 'description' => 'Masked number the code went to.' ),
			'expires_in'  => array( 'type' => 'integer' ),
			'resend_in'   => array( 'type' => 'integer' ),
			'code_length' => array( 'type' => 'integer' ),
		) );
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

		return $this->container->get( 'whatsapp_login' )->request_code( (string) $request['phone'] );
	}
}
