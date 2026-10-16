<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/tools/reset — reset part of the configuration (`scope`: all, settings, modules, tabs or
 * appearance).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Tools_Reset extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/tools/reset';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'scope' => array(
				'type'     => 'string',
				'enum'     => array( 'all', 'settings', 'modules', 'tabs', 'appearance' ),
				'required' => true,
			),
		);
	}

	/**
	 * Reset.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function handle( WP_REST_Request $request ) {
		$this->container->get( 'tools' )->reset( (string) $request['scope'] );

		return new WP_REST_Response( null, 204 );
	}
}
