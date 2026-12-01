<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/sessions — the devices the customer is signed in on, the current one first.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Sessions_List extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/sessions';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'customer';

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-sessions', array(
			'sessions' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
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
	public function handle( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- no parameters.
		if ( false === $this->container->get( 'settings' )->get( 'general', 'show_sessions', true ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'This feature is disabled.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		return array( 'sessions' => $this->container->get( 'customer.security' )->sessions( get_current_user_id(), (string) wp_get_session_token() ) );
	}
}
