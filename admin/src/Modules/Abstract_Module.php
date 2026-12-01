<?php

namespace MeuMouse\Account_Genius\Modules;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Core\Dependencies;

defined( 'ABSPATH' ) || exit;

/**
 * Base module with sensible defaults. Extend it and override what the module needs.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules
 * @author MeuMouse.com
 */
abstract class Abstract_Module implements Module_Interface {

	/**
	 * Default description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return '';
	}

	/**
	 * Default icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'extension';
	}

	/**
	 * No notice by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function notice(): array {
		return array();
	}

	/**
	 * No requirements by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function requirements(): array {
		return array();
	}

	/**
	 * Check every requirement; nested arrays pass when any of their keys is active.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_available(): bool {
		return empty( $this->missing_requirements() );
	}

	/**
	 * Describe the missing requirements.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function unavailable_reason(): string {
		$missing = $this->missing_requirements();

		if ( empty( $missing ) ) {
			return '';
		}

		$labels = array_map( function( $requirement ) {
			if ( is_array( $requirement ) ) {
				/* translators: separator between alternative plugin names, e.g. "WPML or Polylang". */
				return implode( __( ' or ', 'wc-account-genius' ), array_map( array( Dependencies::class, 'label' ), $requirement ) );
			}

			return Dependencies::label( $requirement );
		}, $missing );

		/* translators: %s: comma-separated list of required plugins. */
		return sprintf( __( 'Requires: %s.', 'wc-account-genius' ), implode( ', ', $labels ) );
	}

	/**
	 * Modules are optional unless they say otherwise.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_core(): bool {
		return false;
	}

	/**
	 * Optional modules start disabled unless they say otherwise.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function default_enabled(): bool {
		return false;
	}

	/**
	 * A single "general" section by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function sections(): array {
		return array(
			'general' => array(
				'label'       => __( 'General', 'wc-account-genius' ),
				'description' => '',
			),
		);
	}

	/**
	 * No settings by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array();
	}

	/**
	 * No services by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {}

	/**
	 * No hooks by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {}

	/**
	 * No routes by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function routes(): array {
		return array();
	}

	/**
	 * No computed values by default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $settings Module settings.
	 * @return array
	 */
	public function customer_config( array $settings ): array {
		return array();
	}

	/**
	 * List the requirements that are not met.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	protected function missing_requirements(): array {
		$missing = array();

		foreach ( $this->requirements() as $requirement ) {
			$met = false;

			foreach ( (array) $requirement as $key ) {
				if ( Dependencies::is_active( $key ) ) {
					$met = true;
					break;
				}
			}

			if ( ! $met ) {
				$missing[] = $requirement;
			}
		}

		return $missing;
	}
}
