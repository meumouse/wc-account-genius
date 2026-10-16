<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * PUT /admin/tabs — replace the navigation tabs (order included). Body: `{ tabs: [...] }`. Native
 * WooCommerce tabs can be hidden but not removed (422).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Tabs_Update extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/tabs';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'PUT';

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'tabs' => array(
				'type'     => 'array',
				'required' => true,
				'maxItems' => 50,
				'items'    => array( 'type' => 'object' ),
			),
		);
	}

	/**
	 * Save the tabs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$saved = $this->container->get( 'tabs' )->save( (array) $request['tabs'] );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		// New content tabs need their endpoint registered: refresh the rewrite rules on the next load.
		update_option( 'account_genius_flush_rewrites', 1, true );

		return Tabs_Get::payload( $saved, $this->container );
	}
}
