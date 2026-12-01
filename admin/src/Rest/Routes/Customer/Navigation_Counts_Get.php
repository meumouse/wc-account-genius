<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/navigation/counts — values of the counters shown next to the navigation tabs, keyed
 * by counter source. Only the sources the user's navigation uses are computed.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Navigation_Counts_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/navigation/counts';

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
		return Schemas::object( 'customer-navigation-counts', array(
			'counts' => array(
				'type'                 => 'object',
				'additionalProperties' => array( 'type' => 'integer' ),
			),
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
		$user  = wp_get_current_user();
		$items = $this->container->get( 'boot_payload' )->navigation( $user );
		$keys  = array_values( array_filter( array_map( fn( $item ) => (string) ( $item['count'] ?? '' ), $items ) ) );

		return array( 'counts' => (object) $this->container->get( 'navigation.counts' )->counts( $user->ID, $keys ) );
	}
}
