<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/plugins/install — install from WordPress.org (when missing) and activate a plugin a
 * module depends on. Only integration keys with a WordPress.org slug (Core\Dependencies).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Plugins_Install extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/plugins/install';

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
			'key' => array(
				'type'     => 'string',
				'pattern'  => '^[a-z0-9_-]+$',
				'required' => true,
			),
		);
	}

	/**
	 * Install and activate.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		return $this->container->get( 'plugin_installer' )->install( (string) $request['key'] );
	}
}
