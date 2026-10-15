<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/updates/check — ask the MDS for a new Account Genius version now and refresh the plugin
 * update transient. Needs `update_plugins` on top of the Account Genius capability. Backs the "Check for
 * updates" link of the plugin row.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Updates_Check extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/updates/check';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Check for updates.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'You cannot update plugins.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		return $this->container->get( 'license' )->check_updates();
	}
}
