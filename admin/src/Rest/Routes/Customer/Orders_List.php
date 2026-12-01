<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/orders — a page of the customer's orders (`X-WP-Total` and `X-WP-TotalPages` headers).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Orders_List extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/orders';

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
			'page'     => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
			'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10 ),
			'status'   => array( 'type' => 'string', 'pattern' => '^[a-z0-9,-]*$', 'default' => '' ),
			'search'   => array( 'type' => 'string', 'maxLength' => 100, 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
			'period'   => array( 'type' => 'string', 'enum' => array( '', '30d', '90d', '1y' ), 'default' => '' ),
			'order'    => array( 'type' => 'string', 'enum' => array( 'desc', 'asc' ), 'default' => 'desc' ),
		);
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return array(
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'title'   => 'customer-orders',
			'type'    => 'array',
			'items'   => array( 'type' => 'object', 'properties' => Schemas::order_summary() ),
		);
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function handle( WP_REST_Request $request ) {
		$page     = $this->container->get( 'customer.orders' )->list(
			get_current_user_id(),
			(int) $request['page'],
			(int) $request['per_page'],
			(string) $request['status'],
			array(
				'search' => (string) $request['search'],
				'period' => (string) $request['period'],
				'order'  => (string) $request['order'],
			)
		);
		$response = new WP_REST_Response( $this->with_ui( $page['items'] ) );

		$response->header( 'X-WP-Total', (string) $page['total'] );
		$response->header( 'X-WP-TotalPages', (string) max( 1, $page['pages'] ) );

		return $response;
	}

	/**
	 * Add the cells of the columns plugins added to the orders table and the nodes of the
	 * `orders.row.meta` region to each order (`ui.cells`, `ui.meta`), when a plugin uses them.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $items Orders.
	 * @return array
	 */
	private function with_ui( array $items ): array {
		if ( ! has_filter( 'Account_Genius/Ui/View/orders' ) && ! has_filter( 'Account_Genius/Ui/Region/orders.row.meta' ) ) {
			return $items;
		}

		$views    = $this->container->get( 'ui.views' );
		$context  = array( 'user_id' => get_current_user_id() );
		$manifest = $views->manifest( 'orders', $context );

		foreach ( $items as $index => $item ) {
			$order = wc_get_order( (int) $item['id'] );

			if ( ! $order ) {
				continue;
			}

			$cells = $manifest ? $views->cells( $manifest, $order ) : array();
			$meta  = $views->item_region( 'orders.row.meta', $context + array( 'order' => $order ) );

			if ( array() !== $cells || null !== $meta ) {
				$items[ $index ]['ui'] = array_filter( array( 'cells' => array() === $cells ? null : (object) $cells, 'meta' => $meta ) );
			}
		}

		return $items;
	}
}
