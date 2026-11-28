<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Address_Service;
use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * PUT /customer/addresses/{type} — save an address. Body: values keyed by field key
 * (`billing_first_name`…). 422 with `data.fields` when invalid.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Address_Update extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/addresses/(?P<type>billing|shipping)';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'PUT';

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
		return array( array( 'address', 30, 10 * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-address', Schemas::address() );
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
		$body = $request->get_json_params();

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'account_genius_invalid_param', __( 'The request body must be a JSON object.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		$options = array();

		foreach ( (array) ( $body['options'] ?? array() ) as $key => $checked ) {
			$options[ sanitize_key( (string) $key ) ] = (bool) $checked;
		}

		$context = Address_Service::context( $body['context'] ?? array() );

		unset( $body['options'], $body['context'] );

		return $this->container->get( 'customer.addresses' )->save( get_current_user_id(), (string) $request['type'], $body, $context, $options );
	}
}
