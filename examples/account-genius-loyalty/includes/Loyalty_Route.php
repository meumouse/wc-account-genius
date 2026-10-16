<?php
/**
 * GET /customer/loyalty route of the example add-on.
 *
 * @package Account_Genius_Loyalty
 */

defined( 'ABSPATH' ) || exit;

use MeuMouse\Account_Genius\Rest\Abstract_Route;

/**
 * The customer's points. The `customer` scope gives the route the panel's protections: logged-in
 * users only, no-store headers and rate limits.
 */
class Account_Genius_Loyalty_Route extends Abstract_Route {

	/**
	 * Route, under account-genius/v1.
	 *
	 * @var string
	 */
	protected string $route = '/customer/loyalty';

	/**
	 * Scope.
	 *
	 * @var string
	 */
	protected string $scope = 'customer';

	/**
	 * Answer the points of the current customer.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- no parameters.
		return account_genius_loyalty_points( get_current_user_id() );
	}
}
