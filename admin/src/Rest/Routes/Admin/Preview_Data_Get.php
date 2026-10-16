<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /admin/preview-data — sample customer data of the appearance preview: the sample user and the
 * answer of each customer route, keyed by route path.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Preview_Data_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/preview-data';

	/**
	 * Build the data.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- no parameters.
		return $this->container->get( 'preview.data' )->get();
	}
}
