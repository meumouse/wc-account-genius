<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /customer/whatsapp/confirm — confirm a WhatsApp number of the signed-in customer with the code
 * it received: the number is saved (`billing_phone`, `joinotify_user_phone`) and marked verified.
 * Answers the number's state; 422 on a wrong or expired code or a number another account uses.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Whatsapp_Number_Confirm extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/whatsapp/confirm';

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
			'code'  => array( 'type' => 'string', 'required' => true, 'maxLength' => 12 ),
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
		return Schemas::object( 'customer-whatsapp-confirm', array(
			'number'      => array( 'type' => 'string' ),
			'verified'    => array( 'type' => 'boolean' ),
			'verified_at' => array( 'type' => array( 'string', 'null' ) ),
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
		return $this->container->get( 'whatsapp_login' )->confirm_account_number( get_current_user_id(), (string) $request['phone'], (string) $request['code'] );
	}
}
