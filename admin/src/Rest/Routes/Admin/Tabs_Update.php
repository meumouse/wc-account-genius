<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * PUT /admin/tabs — replace the navigation tabs (order included). Body: `{ tabs: [...] }`. Native
 * WooCommerce tabs can be hidden but not removed (422); their `slug`, and the one of module tabs
 * (Subscriptions), is saved in the WooCommerce settings (Advanced → Account endpoints) and must be
 * unique among the endpoints and tabs (422).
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
		$endpoints = $this->container->get( 'endpoints' );
		$slugs     = array();
		$indexes   = array();
		$reserved  = array();

		foreach ( array_values( (array) $request['tabs'] ) as $index => $raw ) {
			$tab = $this->container->get( 'tabs' )->normalize( (array) $raw );

			if ( ( $tab['native'] || '' !== $tab['module'] ) && $endpoints->editable( $tab['endpoint'] ) && isset( $raw['slug'] ) ) {
				$slugs[ $tab['endpoint'] ]   = sanitize_title( (string) $raw['slug'] );
				$indexes[ $tab['endpoint'] ] = $index;
			} elseif ( in_array( $tab['type'], array( 'content', 'sections' ), true ) ) {
				$reserved[ $tab['id'] ] = $tab['id'];
			}
		}

		$errors = $endpoints->validate_slugs( $slugs, $reserved );

		if ( ! empty( $errors ) ) {
			$fields = array();

			foreach ( $errors as $key => $message ) {
				$fields[ "tabs.{$indexes[ $key ]}" ] = $message;
			}

			return new WP_Error( 'account_genius_validation_failed', __( 'Some tabs are invalid.', 'wc-account-genius' ), array(
				'status' => 422,
				'fields' => $fields,
			) );
		}

		$saved = $this->container->get( 'tabs' )->save( (array) $request['tabs'] );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		$endpoints->save_slugs( $slugs );

		// New content tabs and new slugs need their endpoint registered: refresh the rewrite rules on the next load.
		update_option( 'account_genius_flush_rewrites', 1, true );

		return Tabs_Get::payload( $saved, $this->container );
	}
}
