<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /customer/whatsapp/code — send a code to confirm a WhatsApp number of the signed-in customer:
 * their current one or a new one (module `whatsapp_login`, delivered by Joinotify). 422 when the
 * number is invalid or another account uses it, 429 while waiting to resend, 503 when Joinotify
 * can't deliver.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Whatsapp_Code_Send extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/whatsapp/code';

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
	protected string $scope = 'customer';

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
	 * Rate limits (per IP; the service also limits each customer and number).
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
		return Schemas::object( 'customer-whatsapp-code', array(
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
		return $this->container->get( 'whatsapp_login' )->request_account_code( get_current_user_id(), (string) $request['phone'] );
	}
}
