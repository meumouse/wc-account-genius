<?php

namespace MeuMouse\Account_Genius\Tools;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Frontend\Assets;
use MeuMouse\Account_Genius\Migration\V2_Migrator;
use MeuMouse\Account_Genius\Modules\Module_Registry;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Export, import and reset of the whole configuration, and the system status report.
 *
 * Export format (JSON): `{ plugin, version, exported_at, settings, modules, tabs, appearance }`.
 * Uploaded icons are not exported (tabs keep their reference; a missing icon shows the fallback).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Tools
 * @author MeuMouse.com
 */
class Tools_Service {

	/**
	 * Export marker.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const FORMAT = 'account-genius';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 */
	public function __construct( private Container $container ) {}

	/**
	 * Everything that makes the configuration.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function export(): array {
		return array(
			'plugin'      => self::FORMAT,
			'version'     => ACCOUNT_GENIUS_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => $this->container->get( 'settings' )->export(),
			'modules'     => (array) get_option( Module_Registry::OPTION, array() ),
			'tabs'        => $this->container->get( 'tabs' )->all(),
			'appearance'  => $this->container->get( 'appearance' )->get(),
		);
	}

	/**
	 * Import an export. Every section is validated with the same rules as the panel; invalid sections
	 * are skipped and reported, valid ones are applied.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $data Decoded export.
	 * @return array|WP_Error Report: imported sections and errors per section.
	 */
	public function import( array $data ): array|WP_Error {
		if ( self::FORMAT !== ( $data['plugin'] ?? '' ) ) {
			return new WP_Error( 'account_genius_invalid_param', __( 'This file is not an Account Genius export.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		$report   = array( 'imported' => array(), 'errors' => array() );
		$settings = $this->container->get( 'settings' );
		$schema   = $this->container->get( 'settings.schema' );

		foreach ( (array) ( $data['settings'] ?? array() ) as $module => $values ) {
			if ( ! $schema->has_module( (string) $module ) ) {
				continue;
			}

			$result = $settings->save( (string) $module, (array) $values );

			if ( is_wp_error( $result ) ) {
				$report['errors'][ "settings.{$module}" ] = $result->get_error_data()['fields'] ?? $result->get_error_message();
			} else {
				$report['imported'][] = "settings.{$module}";
			}
		}

		$modules = $this->container->get( 'modules' );

		foreach ( (array) ( $data['modules'] ?? array() ) as $id => $enabled ) {
			$module = $modules->get( (string) $id );

			if ( $module && ! $module->is_core() && ( ! $enabled || $module->is_available() ) ) {
				$modules->set_enabled( (string) $id, (bool) $enabled );
			}
		}

		$report['imported'][] = 'modules';

		if ( isset( $data['tabs'] ) ) {
			$tabs = $this->container->get( 'tabs' )->save( (array) $data['tabs'] );

			if ( is_wp_error( $tabs ) ) {
				$report['errors']['tabs'] = $tabs->get_error_data()['fields'] ?? $tabs->get_error_message();
			} else {
				$report['imported'][] = 'tabs';
			}
		}

		if ( isset( $data['appearance'] ) ) {
			$appearance = $this->container->get( 'appearance' )->save( (array) $data['appearance'] );

			if ( is_wp_error( $appearance ) ) {
				$report['errors']['appearance'] = $appearance->get_error_data()['fields'] ?? $appearance->get_error_message();
			} else {
				$report['imported'][] = 'appearance';
			}
		}

		return $report;
	}

	/**
	 * Reset a part of the configuration, or all of it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $scope all, settings, modules, tabs or appearance.
	 * @return void
	 */
	public function reset( string $scope ): void {
		if ( in_array( $scope, array( 'all', 'settings' ), true ) ) {
			$this->container->get( 'settings' )->reset();
		}

		if ( in_array( $scope, array( 'all', 'modules' ), true ) ) {
			delete_option( Module_Registry::OPTION );
		}

		if ( in_array( $scope, array( 'all', 'tabs' ), true ) ) {
			delete_option( 'account_genius_tabs' );
		}

		if ( in_array( $scope, array( 'all', 'appearance' ), true ) ) {
			$this->container->get( 'appearance' )->reset();
		}
	}

	/**
	 * System status for support: versions, environment and plugin health.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<int, array{label: string, value: string, status: string}>
	 */
	public function status(): array {
		$theme     = wp_get_theme();
		$mode      = $this->container->get( 'frontend.mode' );
		$license   = $this->container->get( 'license' );
		$migration = get_option( V2_Migrator::REPORT_OPTION, null );
		$hpos      = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$built     = $this->container->get( 'vite' )->is_built( 'src/customer/main.ts' );
		$migrated  = __( 'Not needed', 'wc-account-genius' );

		if ( is_array( $migration ) ) {
			/* translators: %s: date */
			$migrated = sprintf( __( 'Done on %s', 'wc-account-genius' ), (string) ( $migration['migrated_at'] ?? '' ) );
		}

		$rows = array(
			array( __( 'Account Genius', 'wc-account-genius' ), ACCOUNT_GENIUS_VERSION, 'ok' ),
			array( __( 'WordPress', 'wc-account-genius' ), get_bloginfo( 'version' ), 'ok' ),
			array( __( 'WooCommerce', 'wc-account-genius' ), defined( 'WC_VERSION' ) ? WC_VERSION : __( 'Not active', 'wc-account-genius' ), defined( 'WC_VERSION' ) ? 'ok' : 'error' ),
			array( __( 'PHP', 'wc-account-genius' ), PHP_VERSION, 'ok' ),
			array( __( 'Theme', 'wc-account-genius' ), $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( wp_is_block_theme() ? ' (' . __( 'block theme', 'wc-account-genius' ) . ')' : '' ), 'ok' ),
			array( __( 'Customer panel', 'wc-account-genius' ), $mode->is_panel_enabled() ? ucfirst( $mode->current() ) : __( 'Disabled', 'wc-account-genius' ), $mode->is_panel_enabled() ? 'ok' : 'warning' ),
			array( __( 'My Account page', 'wc-account-genius' ), '' !== Assets::account_url() ? Assets::account_url() : __( 'Not set', 'wc-account-genius' ), '' !== Assets::account_url() ? 'ok' : 'error' ),
			array( __( 'Order storage', 'wc-account-genius' ), $hpos ? __( 'High-performance order storage', 'wc-account-genius' ) : __( 'Posts', 'wc-account-genius' ), 'ok' ),
			array( __( 'App build', 'wc-account-genius' ), $built ? __( 'Present', 'wc-account-genius' ) : __( 'Missing', 'wc-account-genius' ), $built ? 'ok' : 'error' ),
			array( __( 'Licensing', 'wc-account-genius' ), $license->is_configured() ? ( $license->is_active() ? __( 'Active', 'wc-account-genius' ) : __( 'Not active', 'wc-account-genius' ) ) : __( 'Not configured', 'wc-account-genius' ), $license->is_active() ? 'ok' : 'warning' ),
			array( __( 'Version 2 migration', 'wc-account-genius' ), $migrated, 'ok' ),
		);

		return array_map( fn( $row ) => array( 'label' => $row[0], 'value' => $row[1], 'status' => $row[2] ), $rows );
	}
}
