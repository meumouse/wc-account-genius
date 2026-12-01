<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/downloads — files the customer may download.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Downloads_List extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/downloads';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'customer';

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return array(
			'$schema' => 'http://json-schema.org/draft-04/schema#',
			'title'   => 'customer-downloads',
			'type'    => 'array',
			'items'   => array( 'type' => 'object', 'properties' => Schemas::download() ),
		);
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- no parameters.
		$downloads = $this->container->get( 'customer.downloads' )->list( get_current_user_id() );

		if ( ! has_filter( 'Account_Genius/Ui/Region/downloads.item.actions' ) ) {
			return $downloads;
		}

		$views = $this->container->get( 'ui.views' );

		foreach ( $downloads as $index => $download ) {
			$actions = $views->item_region( 'downloads.item.actions', array( 'user_id' => get_current_user_id(), 'download' => $download ) );

			if ( null !== $actions ) {
				$downloads[ $index ]['ui'] = array( 'actions' => $actions );
			}
		}

		return $downloads;
	}
}
