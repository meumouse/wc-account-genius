<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /admin/tabs — the navigation tabs, the available endpoints and the render data of their icons.
 * WooCommerce and module tabs (Subscriptions) with a URL slug carry it (`slug`, read from the
 * WooCommerce settings).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Tabs_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/tabs';

	/**
	 * Build the payload.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) {
		return self::payload( $this->container->get( 'tabs' )->all(), $this->container );
	}

	/**
	 * Tabs with endpoints and icon data (shared with Tabs_Update).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[]                                   $tabs Tabs.
	 * @param \MeuMouse\Account_Genius\Core\Container $container Service container.
	 * @return array
	 */
	public static function payload( array $tabs, $container ): array {
		$endpoints = $container->get( 'endpoints' );

		foreach ( $tabs as $index => $tab ) {
			if ( ( $tab['native'] || '' !== $tab['module'] ) && $endpoints->editable( $tab['endpoint'] ) ) {
				$tabs[ $index ]['slug'] = $endpoints->slug( $tab['endpoint'] );
			}
		}

		return array(
			'tabs'      => $tabs,
			'endpoints' => array_values( $endpoints->all() ),
			'icons'     => (object) $container->get( 'icons.resolver' )->resolve( array_column( $tabs, 'icon' ) ),
		) + $container->get( 'navigation.counts' )->options();
	}
}
