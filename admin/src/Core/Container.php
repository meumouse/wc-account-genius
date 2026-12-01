<?php

namespace MeuMouse\Account_Genius\Core;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal service container with lazily built, shared instances.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Container {

	/**
	 * Service factories keyed by id.
	 *
	 * @since 3.0.0
	 * @var array<string, callable>
	 */
	private array $factories = array();

	/**
	 * Built service instances keyed by id.
	 *
	 * @since 3.0.0
	 * @var array<string, mixed>
	 */
	private array $instances = array();

	/**
	 * Register a service factory. The factory receives the container and runs once.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string   $id Service id.
	 * @param callable $factory Factory returning the service.
	 * @return void
	 */
	public function set( string $id, callable $factory ): void {
		$this->factories[ $id ] = $factory;

		unset( $this->instances[ $id ] );
	}

	/**
	 * Check whether a service is registered.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Service id.
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->factories[ $id ] ) || array_key_exists( $id, $this->instances );
	}

	/**
	 * Resolve a service.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Service id.
	 * @return mixed
	 * @throws InvalidArgumentException When the service is not registered.
	 */
	public function get( string $id ): mixed {
		if ( array_key_exists( $id, $this->instances ) ) {
			return $this->instances[ $id ];
		}

		if ( ! isset( $this->factories[ $id ] ) ) {
			throw new InvalidArgumentException( esc_html( sprintf( 'Account Genius service "%s" is not registered.', $id ) ) );
		}

		$this->instances[ $id ] = ( $this->factories[ $id ] )( $this );

		return $this->instances[ $id ];
	}
}
