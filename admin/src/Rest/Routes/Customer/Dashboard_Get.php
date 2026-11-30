<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/dashboard — data of the dashboard widgets: statistics with trends, spending per month,
 * orders per status, items that need attention, the next renewal and the recent orders.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Dashboard_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/dashboard';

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
		return Schemas::object( 'customer-dashboard', array(
			'stats'            => array( 'type' => 'object' ),
			'spending'         => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
			'spending_total'   => array( 'type' => 'object', 'properties' => Schemas::money() ),
			'status_breakdown' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
			'attention'        => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
			'next_renewal'     => array( 'type' => array( 'object', 'null' ) ),
			'buy_again'        => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
			'recent_orders'    => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => Schemas::order_summary() ) ),
		) );
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- no parameters.
		$data   = $this->container->get( 'customer.dashboard' )->get( get_current_user_id() );
		$layout = $this->container->get( 'appearance' )->layout();

		// Nodes of the enabled widgets described in PHP (Ui\Widgets).
		$data['widgets'] = (object) $this->container->get( 'ui.widgets' )->payloads( get_current_user_id(), (array) ( $layout['dashboard_widgets'] ?? array() ) );

		return $data;
	}
}
