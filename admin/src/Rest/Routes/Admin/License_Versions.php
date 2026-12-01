<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /admin/license/versions — published versions this site may install, newest first
 * (`refresh=true` bypasses the cached list). `403 account_genius_license_required` without download
 * rights. No download token is minted.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class License_Versions extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/license/versions';

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'refresh' => array(
				'type'    => 'boolean',
				'default' => false,
			),
		);
	}

	/**
	 * List the versions.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		return $this->container->get( 'license' )->versions( (bool) $request['refresh'] );
	}
}
