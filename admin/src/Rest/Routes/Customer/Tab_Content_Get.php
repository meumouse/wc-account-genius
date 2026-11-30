<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Account\Tab_Endpoints;
use MeuMouse\Account_Genius\Customer\Schemas;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /customer/tabs/{id} — rendered HTML of a content tab the customer may see (shortcodes run).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Tab_Content_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/tabs/(?P<id>[a-z0-9_-]+)';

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
		return Schemas::object( 'customer-tab-content', array(
			'id'       => array( 'type' => 'string' ),
			'label'    => array( 'type' => 'string' ),
			'html'     => array( 'type' => 'string' ),
			'type'     => array( 'type' => 'string' ),
			'sections' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
			'icons'    => array( 'type' => 'object' ),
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
		$tab  = $this->container->get( 'tabs' )->display_one( (string) $request['id'] );
		$user = wp_get_current_user();

		if ( ! $tab || ! in_array( $tab['type'], array( 'content', 'sections' ), true ) || ! $tab['enabled'] || ( ! empty( $tab['roles'] ) && ! array_intersect( $tab['roles'], (array) $user->roles ) ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Page not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		if ( 'sections' === $tab['type'] ) {
			return $this->sections( $tab );
		}

		return array(
			'id'       => $tab['id'],
			'label'    => $tab['label'],
			'html'     => Tab_Endpoints::render_content( $tab ),
			'type'     => 'content',
			'sections' => array(),
			'icons'    => (object) array(),
		);
	}

	/**
	 * A "sections" tab: its blocks (text blocks rendered like content tabs) and the render data of the
	 * icons they use.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Tab.
	 * @return array
	 */
	private function sections( array $tab ): array {
		$sections = array();
		$icons    = array();

		$types = $this->container->get( 'ui.section_types' );

		foreach ( (array) $tab['sections'] as $block ) {
			// Blocks add-ons offer (Ui\Section_Types) come as nodes; their values stay on the server.
			if ( $types->has( $block['type'] ) ) {
				$block['ui'] = $types->payload( $block, wp_get_current_user() );
				unset( $block['values'] );
			}

			if ( 'text' === $block['type'] ) {
				$block['html'] = Tab_Endpoints::render_content( array_merge( $tab, array( 'content' => (string) $block['content'] ) ) );
				unset( $block['content'] );
			}

			foreach ( (array) ( $block['items'] ?? array() ) as $item ) {
				if ( ! empty( $item['icon'] ) ) {
					$icons[] = $item['icon'];
				}
			}

			$sections[] = $block;
		}

		return array(
			'id'       => $tab['id'],
			'label'    => $tab['label'],
			'html'     => '',
			'type'     => 'sections',
			'sections' => $sections,
			'icons'    => (object) $this->container->get( 'icons.resolver' )->resolve( $icons ),
		);
	}
}
