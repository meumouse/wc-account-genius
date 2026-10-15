<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /admin/settings/{module} — settings of one module.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Settings_Module_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/settings/(?P<module>[a-z][a-z0-9_]*)';

	/**
	 * Return the module settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$module = (string) $request['module'];

		if ( ! $this->container->get( 'settings.schema' )->has_module( $module ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Unknown settings module.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $this->container->get( 'settings' )->for_client( $module );
	}
}
