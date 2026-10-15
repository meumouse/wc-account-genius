<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * PUT /admin/modules/{id} — enable or disable a module. Takes effect on the next request.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Modules_Update extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/modules/(?P<id>[a-z][a-z0-9_]*)';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'PUT, PATCH';

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'enabled' => array(
				'type'     => 'boolean',
				'required' => true,
			),
		);
	}

	/**
	 * Toggle the module.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$registry = $this->container->get( 'modules' );
		$id       = (string) $request['id'];
		$result   = $registry->set_enabled( $id, (bool) $request['enabled'] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $registry->describe( $registry->get( $id ) );
	}
}
