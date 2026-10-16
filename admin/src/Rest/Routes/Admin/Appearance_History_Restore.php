<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/appearance/history/{id}/restore — make a saved version the current appearance.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Appearance_History_Restore extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/appearance/history/(?P<id>[a-z0-9]+)/restore';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Restore the version.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error The editor payload.
	 */
	public function handle( WP_REST_Request $request ) {
		if ( ! $this->container->get( 'appearance.history' )->restore( (string) $request['id'] ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Version not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $this->container->get( 'appearance' )->for_client();
	}
}
