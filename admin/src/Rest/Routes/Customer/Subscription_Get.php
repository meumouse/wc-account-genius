<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/subscriptions/{id} — one of the customer's subscriptions, 404 for anyone else's.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Subscription_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/subscriptions/(?P<id>\d+)';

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
		return Schemas::object( 'customer-subscription', Schemas::subscription() );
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
		$detail = $this->container->get( 'customer.subscriptions' )->get( get_current_user_id(), (int) $request['id'] );

		if ( is_wp_error( $detail ) ) {
			return $detail;
		}

		$detail['ui'] = $this->container->get( 'ui.views' )->payload( 'subscription', array( 'user_id' => get_current_user_id(), 'subscription' => wcs_get_subscription( (int) $request['id'] ) ) );

		return $detail;
	}
}
