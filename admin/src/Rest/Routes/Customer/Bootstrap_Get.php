<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use MeuMouse\Account_Genius\Rest\Middleware\No_Cache;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/bootstrap — the boot payload of the customer panel for the current visitor or customer
 * (the same data the page prints inline).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Bootstrap_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/bootstrap';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'public';

	/**
	 * Extra middleware.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	protected array $middleware = array( No_Cache::class );

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-bootstrap', array(
			'user'       => array( 'type' => array( 'object', 'null' ) ),
			'navigation' => array( 'type' => 'array' ),
			'endpoints'  => array( 'type' => 'object' ),
			'modules'    => array( 'type' => 'object' ),
			'layout'     => array( 'type' => 'object' ),
			'icons'      => array( 'type' => 'object' ),
			'auth'       => array( 'type' => array( 'object', 'null' ) ),
			'notices'    => array( 'type' => 'array' ),
			'store'      => array( 'type' => 'object' ),
			'urls'       => array( 'type' => 'object' ),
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
		return $this->container->get( 'boot_payload' )->build();
	}
}
