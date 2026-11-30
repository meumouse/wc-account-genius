<?php

namespace MeuMouse\Account_Genius\Core;

use Plugin_Upgrader;
use WP_Ajax_Upgrader_Skin;
use WP_Error;
use WP_Filesystem_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Installs from WordPress.org and activates the plugins a module depends on (Joinotify for the sign
 * in with WhatsApp), only those listed with a `plugin` file and a `wporg` slug in Core\Dependencies.
 * Nothing is downloaded until an administrator asks for it.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Plugin_Installer {

	/**
	 * Install the plugin of an integration key when missing, then activate it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Integration key (see Dependencies).
	 * @return array|WP_Error `{ key, installed, activated }` (what this call did).
	 */
	public function install( string $key ): array|WP_Error {
		$target = Dependencies::installable( $key );

		if ( null === $target ) {
			return new WP_Error( 'account_genius_not_found', __( 'This plugin cannot be installed from here.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'You cannot activate plugins.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$installed = false;

		if ( ! file_exists( WP_PLUGIN_DIR . '/' . $target['plugin'] ) ) {
			$result = $this->download( $target['wporg'] );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			$installed = true;
		}

		if ( is_plugin_active( $target['plugin'] ) ) {
			return array(
				'key'       => $key,
				'installed' => $installed,
				'activated' => false,
			);
		}

		$result = activate_plugin( $target['plugin'] );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'account_genius_plugin_activation_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		return array(
			'key'       => $key,
			'installed' => $installed,
			'activated' => true,
		);
	}

	/**
	 * Download and unpack a plugin from WordPress.org, like the REST plugins endpoint of WordPress.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $slug WordPress.org slug.
	 * @return true|WP_Error
	 */
	private function download( string $slug ): bool|WP_Error {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'You cannot install plugins.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$api = plugins_api( 'plugin_information', array(
			'slug'   => $slug,
			'fields' => array( 'sections' => false ),
		) );

		if ( is_wp_error( $api ) ) {
			return new WP_Error( 'account_genius_plugin_install_failed', $api->get_error_message(), array( 'status' => 502 ) );
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'account_genius_plugin_install_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		if ( is_wp_error( $skin->result ) ) {
			return new WP_Error( 'account_genius_plugin_install_failed', $skin->result->get_error_message(), array( 'status' => 500 ) );
		}

		if ( $skin->get_errors()->has_errors() ) {
			return new WP_Error( 'account_genius_plugin_install_failed', $skin->get_error_messages(), array( 'status' => 500 ) );
		}

		if ( null === $result ) {
			global $wp_filesystem;

			// No direct file access: WordPress would ask for FTP credentials, which a REST call can't.
			$message = $wp_filesystem instanceof WP_Filesystem_Base && is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors()
				? $wp_filesystem->errors->get_error_message()
				: __( 'WordPress could not write to the plugins folder. Install the plugin from Plugins → Add New.', 'wc-account-genius' );

			return new WP_Error( 'account_genius_plugin_install_failed', $message, array( 'status' => 500 ) );
		}

		wp_clean_plugins_cache();

		return true;
	}
}
