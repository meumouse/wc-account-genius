<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Auth;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /auth/whatsapp/verify — sign in with the code received on WhatsApp. The client reloads on
 * success (new cookie, new nonce). 422 on a wrong or expired code, 429 when rate limited.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Auth
 * @author MeuMouse.com
 */
class Whatsapp_Verify_Code extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/auth/whatsapp/verify';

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
			'phone'    => array( 'type' => 'string', 'required' => true, 'maxLength' => 40 ),
			'code'     => array( 'type' => 'string', 'required' => true, 'maxLength' => 12 ),
			'remember' => array( 'type' => 'boolean', 'default' => false ),
		);
	}

	/**
	 * Rate limits (per IP; Joinotify also drops a code after too many wrong attempts).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'whatsapp_verify', 10, 5 * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'auth-whatsapp-verify', array( 'user_id' => array( 'type' => 'integer' ) ) );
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
			return array( 'user_id' => get_current_user_id() );
		}

		return $this->container->get( 'whatsapp_login' )->verify_code( (string) $request['phone'], (string) $request['code'], (bool) $request['remember'] );
	}
}
