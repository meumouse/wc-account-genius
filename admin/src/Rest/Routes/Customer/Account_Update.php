<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * PUT /customer/account — save the account details; `phone` (international, saved as `user_phone`)
 * changes only when sent; `new_password` needs `current_password`. After a
 * password change (`password_changed`) the client reloads: the session cookie was renewed.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Account_Update extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/account';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'PUT';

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
			'first_name'       => array( 'type' => 'string', 'maxLength' => 100 ),
			'last_name'        => array( 'type' => 'string', 'maxLength' => 100 ),
			'display_name'     => array( 'type' => 'string', 'maxLength' => 250 ),
			'email'            => array( 'type' => 'string', 'maxLength' => 100 ),
			'phone'            => array( 'type' => 'string', 'maxLength' => 40 ),
			'current_password' => array( 'type' => 'string' ),
			'new_password'     => array( 'type' => 'string' ),
		);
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
		return array( array( 'account', 10, 10 * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-account', Schemas::account() );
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
		return $this->container->get( 'customer.account' )->save( get_current_user_id(), (array) $request->get_params() );
	}
}
