<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Admin\Plugin_Row;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/updates/check — ask the MDS for a new Account Genius version now and refresh the plugin
 * update transient. Needs `update_plugins` on top of the Account Genius capability. Backs the
 * "Check for updates" button of the License screen and the link of the plugin row (Admin\Plugin_Row),
 * whose script shows `outcome` below the row.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Updates_Check extends Abstract_Route {

	/**
	 * Route path, also printed on the plugin row link for its script.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const PATH = '/admin/updates/check';

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = self::PATH;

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
	 * @return array|WP_Error The License::check_updates() answer plus `outcome`
	 *                        `{ result, type, message, action }` (Plugin_Row::outcome()).
	 */
	public function handle( WP_REST_Request $request ) {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'You cannot update plugins.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		$license = $this->container->get( 'license' );
		$check   = $license->check_updates();

		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$check['outcome'] = Plugin_Row::outcome( Plugin_Row::result( $check ), $license );

		return $check;
	}
}
