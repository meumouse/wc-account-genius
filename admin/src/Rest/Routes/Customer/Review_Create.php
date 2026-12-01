<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use MeuMouse\Account_Genius\Modules\Reviews\Reviews_Service;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /customer/reviews — review a product the customer bought (Reviews module). Answers with the
 * reviews tab data and the new review (`created`), which may wait for the store's approval.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Review_Create extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/reviews';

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
	 * Request arguments.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'product_id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ),
			'rating'     => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0, 'maximum' => 5 ),
			'content'    => array(
				'type'              => 'string',
				'required'          => true,
				'maxLength'         => Reviews_Service::MAX_LENGTH,
				'sanitize_callback' => fn( $value ) => sanitize_textarea_field( (string) $value ),
			),
		);
	}

	/**
	 * Rate limits.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'reviews', 20, HOUR_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-reviews', Schemas::reviews() );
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
		return $this->container->get( 'reviews' )->create( get_current_user_id(), (int) $request['product_id'], (int) $request['rating'], (string) $request['content'] );
	}
}
