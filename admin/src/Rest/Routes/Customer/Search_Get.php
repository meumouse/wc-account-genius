<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/search — orders (number or product) and downloads matching a term, for the
 * command palette (navigation items are searched in the browser).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Search_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/search';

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
			'q' => array( 'type' => 'string', 'minLength' => 2, 'maxLength' => 100, 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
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
		return array( array( 'search', 120, HOUR_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Schemas::object( 'customer-search', array(
			'orders'        => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => Schemas::order_summary() ) ),
			'downloads'     => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => Schemas::download() ) ),
			'subscriptions' => array(
				'type'        => 'array',
				'description' => 'Subscriptions module only.',
				'items'       => array( 'type' => 'object', 'properties' => Schemas::subscription_summary() ),
			),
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
		$term    = trim( (string) $request['q'] );
		$user_id = get_current_user_id();
		$needle  = mb_strtolower( $term );

		if ( mb_strlen( $term ) < 2 ) {
			return new WP_Error( 'account_genius_invalid_search', __( 'Type at least two characters.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		$downloads = array_values( array_filter(
			$this->container->get( 'customer.downloads' )->list( $user_id ),
			fn( $download ) => str_contains( mb_strtolower( $download['product']['name'] . ' ' . $download['name'] ), $needle )
		) );

		$results = array(
			'orders'    => $this->container->get( 'customer.orders' )->list( $user_id, 1, 5, '', array( 'search' => $term ) )['items'],
			'downloads' => array_slice( $downloads, 0, 5 ),
		);

		/**
		 * Filter the results of the panel search. Modules add their groups (the Subscriptions module
		 * adds `subscriptions`).
		 *
		 * @since 3.0.0
		 * @param array  $results Groups of results.
		 * @param string $term Search term.
		 * @param int    $user_id Customer.
		 */
		return (array) apply_filters( 'Account_Genius/Search/Results', $results, $term, $user_id );
	}
}
