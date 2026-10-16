<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * DELETE /admin/icons/{id} — delete an uploaded icon. Tabs that used it show the fallback icon.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Icons_Delete extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/icons/(?P<id>\d+)';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'DELETE';

	/**
	 * Delete the icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		if ( ! $this->container->get( 'icons.custom' )->delete( (int) $request['id'] ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Icon not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( null, 204 );
	}
}
