<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /admin/tools/export — the whole configuration as JSON (settings, modules, tabs, appearance).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Tools_Export extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/tools/export';

	/**
	 * Export.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) {
		return $this->container->get( 'tools' )->export();
	}
}
