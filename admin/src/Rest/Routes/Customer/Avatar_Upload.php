<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /customer/avatar — upload a profile picture (multipart `file`: JPG, PNG, GIF, WebP or AVIF),
 * stored as a 512 px AVIF or WebP square.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Avatar_Upload extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/avatar';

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
		return array( array( 'avatar', 10, HOUR_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-avatar', array( 'url' => array( 'type' => 'string', 'format' => 'uri' ) ) );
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
		if ( ! $this->container->get( 'modules' )->is_active( 'avatar' ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'Profile pictures are disabled.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		$file = $request->get_file_params()['file'] ?? null;

		if ( ! is_array( $file ) ) {
			return new WP_Error( 'account_genius_invalid_param', __( 'Choose an image to upload.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		return $this->container->get( 'avatar' )->upload( get_current_user_id(), $file );
	}
}
