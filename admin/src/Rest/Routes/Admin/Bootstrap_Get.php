<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Frontend\Assets;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * GET /admin/bootstrap — everything the admin panel needs on load: modules, settings schemas and
 * values, the license summary and a few environment facts.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Bootstrap_Get extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/bootstrap';

	/**
	 * Build the payload.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function handle( WP_REST_Request $request ) {
		$modules  = $this->container->get( 'modules' );
		$schema   = $this->container->get( 'settings.schema' );
		$settings = $this->container->get( 'settings' );
		$payload  = array(
			'version'       => ACCOUNT_GENIUS_VERSION,
			'modules'       => array(),
			'schema'        => array(),
			'settings'      => array(),
			'license'       => $this->container->get( 'license' )->summary(),
			'roles'         => array_map(
				fn( $key, $name ) => array( 'value' => (string) $key, 'label' => translate_user_role( (string) $name ) ),
				array_keys( wp_roles()->get_names() ),
				array_values( wp_roles()->get_names() )
			),
			'icons'         => $this->container->get( 'icons.custom' )->all(),
			// Blocks add-ons offer to "sections" tabs (Ui\Section_Types), for the tab editor.
			'section_types' => $this->container->get( 'ui.section_types' )->for_admin(),
			'migration'     => get_option( 'account_genius_v2_migration', null ),
			'environment'   => array(
				'woocommerce_version'  => defined( 'WC_VERSION' ) ? WC_VERSION : null,
				'my_account_url'       => Assets::account_url(),
				'can_update_plugins'   => current_user_can( 'update_plugins' ),
				'can_install_plugins'  => current_user_can( 'install_plugins' ),
				'can_activate_plugins' => current_user_can( 'activate_plugins' ),
				'locale'               => determine_locale(),
			),
		);

		foreach ( $modules->all() as $id => $module ) {
			$payload['modules'][] = $modules->describe( $module );

			if ( $schema->has_module( $id ) ) {
				$payload['schema'][ $id ]   = $schema->for_client( $id );
				$payload['settings'][ $id ] = $settings->for_client( $id );
			}
		}

		$payload['schema']   = (object) $payload['schema'];
		$payload['settings'] = (object) $payload['settings'];

		/**
		 * Filter the admin bootstrap payload. Add-ons add their own data here.
		 *
		 * @since 3.0.0
		 * @param array $payload Payload.
		 */
		return (array) apply_filters( 'Account_Genius/Admin/Bootstrap', $payload );
	}
}
