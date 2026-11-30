<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/license/legacy — try the version 2 license key on MDS again now (the License screen's
 * "Try again"). Returns the license summary, whose `legacy` says what happened; `404
 * account_genius_not_found` when there is no version 2 key to carry over and `424
 * account_genius_integration_unavailable` when licensing is not configured.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class License_Legacy extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/license/legacy';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Activate the version 2 key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$license = $this->container->get( 'license' );

		if ( ! $license->is_available() ) {
			return new WP_Error( 'account_genius_integration_unavailable', __( 'Licensing is unavailable on this site.', 'wc-account-genius' ), array( 'status' => 424 ) );
		}

		if ( null === $license->activate_legacy_key( true ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'There is no version 2 license key to activate.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $license->summary();
	}
}
