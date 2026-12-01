<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/screens/{id} — a screen an add-on described in PHP (`Ui\Screens`): its title and the
 * nodes its callback builds for the customer, as a view plugins may change (`screen-{id}`).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Screen_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/screens/(?P<id>[a-z0-9_-]+)';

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
			'value' => array(
				'type'              => 'string',
				'default'           => '',
				'description'       => 'Endpoint value (/loyalty/42/ → 42).',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-screen', array(
			'id'          => array( 'type' => 'string' ),
			'title'       => array( 'type' => 'string' ),
			'description' => array( 'type' => 'string' ),
			'ui'          => Schemas::ui(),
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
		$screens = $this->container->get( 'ui.screens' );
		$screen  = $screens->get( (string) $request['id'] );
		$user    = wp_get_current_user();

		if ( null === $screen || ! $screens->visible( $screen, $user ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Page not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		return $screens->payload( $screen, $user, array( 'value' => (string) $request['value'] ) );
	}
}
