<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /customer/privacy/{export|erase} — ask for a copy or the erasure of the personal data (WordPress
 * privacy tools; the customer confirms by e-mail, the store completes the request).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Privacy_Request extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/privacy/(?P<type>export|erase)';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'customer';

	/**
	 * Rate limits.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'privacy', 3, HOUR_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-privacy-request', array(
			'sent' => array( 'type' => 'boolean' ),
			'type' => array( 'type' => 'string' ),
		) );
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$type    = (string) $request['type'];
		$setting = 'export' === $type ? 'privacy_export' : 'privacy_erasure';

		if ( ! $this->container->get( 'settings' )->get( 'general', $setting, 'export' === $type ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'This feature is disabled.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		return $this->container->get( 'customer.security' )->request( wp_get_current_user(), $type );
	}
}
