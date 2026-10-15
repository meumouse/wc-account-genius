<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/license/rollback — reinstall a published version. Needs `update_plugins` on top of
 * the Account Genius capability and download rights (`403 account_genius_license_required`). Returns
 * `{ version }` once installed.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class License_Rollback extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/license/rollback';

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
			'version' => array(
				'type'     => 'string',
				'pattern'  => '^\d+\.\d+(\.\d+)?([.+-][0-9A-Za-z.-]+)?$',
				'required' => true,
			),
		);
	}

	/**
	 * Install the version.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'You cannot install plugin versions.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		return $this->container->get( 'license' )->rollback( (string) $request['version'] );
	}
}
