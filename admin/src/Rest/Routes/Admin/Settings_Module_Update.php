<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * PUT /admin/settings/{module} — partial update. The body is a JSON object of field values.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Settings_Module_Update extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/settings/(?P<module>[a-z][a-z0-9_]*)';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'PUT, PATCH';

	/**
	 * Validate and save the values.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$values = $request->get_json_params();

		if ( ! is_array( $values ) ) {
			return new WP_Error( 'account_genius_invalid_param', __( 'The request body must be a JSON object.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		return $this->container->get( 'settings' )->save( (string) $request['module'], $values );
	}
}
