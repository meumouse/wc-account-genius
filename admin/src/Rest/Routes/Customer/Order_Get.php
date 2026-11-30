<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/orders/{id} — one order of the customer (404 for orders of other customers).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Order_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/orders/(?P<id>\d+)';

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
		return Schemas::object( 'customer-order', Schemas::order() );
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
		$detail = $this->container->get( 'customer.orders' )->get( get_current_user_id(), (int) $request['id'] );

		if ( is_wp_error( $detail ) ) {
			return $detail;
		}

		// Sections of the view after the plugins' changes (Ui\Views).
		$detail['ui'] = $this->container->get( 'ui.views' )->payload( 'order', array( 'user_id' => get_current_user_id(), 'order' => wc_get_order( (int) $request['id'] ) ) );

		return $detail;
	}
}
