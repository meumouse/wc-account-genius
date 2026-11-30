<?php

namespace MeuMouse\Account_Genius\Modules;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Core\Dependencies;
use MeuMouse\Account_Genius\Modules\Avatar\Avatar_Module;
use MeuMouse\Account_Genius\Modules\Card_Vault\Card_Vault_Module;
use MeuMouse\Account_Genius\Modules\Google_Login\Google_Login_Module;
use MeuMouse\Account_Genius\Modules\Order_Statuses\Order_Statuses_Module;
use MeuMouse\Account_Genius\Modules\Reviews\Reviews_Module;
use MeuMouse\Account_Genius\Modules\Subscriptions\Subscriptions_Module;
use MeuMouse\Account_Genius\Modules\Whatsapp_Login\Whatsapp_Login_Module;
use MeuMouse\Account_Genius\Modules\Dashboard\Dashboard_Module;
use MeuMouse\Account_Genius\Modules\General\General_Module;
use Throwable;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Holds every registered module, their enabled state, and boots the active ones.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules
 * @author MeuMouse.com
 */
class Module_Registry {

	/**
	 * Option storing the enabled state: array( module_id => bool ).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const OPTION = 'account_genius_modules';

	/**
	 * Registered modules keyed by id.
	 *
	 * @since 3.0.0
	 * @var array<string, Module_Interface>
	 */
	private array $modules = array();

	/**
	 * Boot errors keyed by module id.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	private array $errors = array();

	/**
	 * Whether load() already ran.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	private bool $loaded = false;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 */
	public function __construct( private Container $container ) {}

	/**
	 * Register a module.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Module_Interface $module Module instance.
	 * @return bool False when the id is invalid or already taken.
	 */
	public function add( Module_Interface $module ): bool {
		$id = $module->id();

		if ( ! preg_match( '/^[a-z][a-z0-9_]{1,39}$/', $id ) ) {
			$this->container->get( 'logger' )->error( 'Rejected module with an invalid id.', array( 'id' => $id ) );

			return false;
		}

		if ( isset( $this->modules[ $id ] ) ) {
			$this->container->get( 'logger' )->error( 'Rejected module with a duplicate id.', array( 'id' => $id ) );

			return false;
		}

		$this->modules[ $id ] = $module;

		return true;
	}

	/**
	 * Register the built-in modules, collect add-on modules, register their settings and boot the
	 * active ones. A module that throws is marked as failed without taking the site down.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function load(): void {
		if ( $this->loaded ) {
			return;
		}

		$this->loaded = true;

		foreach ( $this->builtin_modules() as $class ) {
			try {
				$this->add( new $class() );
			} catch ( Throwable $e ) {
				$this->container->get( 'logger' )->error( 'Built-in module failed to load.', array( 'class' => $class, 'error' => $e->getMessage() ) );
			}
		}

		try {
			/**
			 * Register Account Genius modules.
			 *
			 * @since 3.0.0
			 * @param Module_Registry $registry Module registry; call $registry->add( $module ).
			 */
			do_action( 'Account_Genius/Modules/Register', $this );
		} catch ( Throwable $e ) {
			$this->container->get( 'logger' )->error( 'A module registration callback failed.', array( 'error' => $e->getMessage() ) );
		}

		$schema = $this->container->get( 'settings.schema' );

		foreach ( $this->modules as $id => $module ) {
			try {
				$schema->register_module( $module );
				$module->register( $this->container );
			} catch ( Throwable $e ) {
				$this->fail( $id, $e );
			}
		}

		// Compile the schemas again now that every module registered: filters added in register()
		// must also reach the modules compiled before.
		foreach ( $this->modules as $id => $module ) {
			if ( isset( $this->errors[ $id ] ) ) {
				continue;
			}

			try {
				$schema->register_module( $module );
			} catch ( Throwable $e ) {
				$this->fail( $id, $e );
			}
		}

		foreach ( $this->modules as $id => $module ) {
			if ( ! $this->is_active( $id ) ) {
				continue;
			}

			try {
				$module->boot();
			} catch ( Throwable $e ) {
				$this->fail( $id, $e );
			}
		}

		/**
		 * Fires after every module was registered and the active ones booted.
		 *
		 * @since 3.0.0
		 * @param Module_Registry $registry Module registry.
		 */
		do_action( 'Account_Genius/Modules/Loaded', $this );
	}

	/**
	 * Whether load() ran.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_loaded(): bool {
		return $this->loaded;
	}

	/**
	 * Modules shipped with Account Genius.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[] Class names.
	 */
	private function builtin_modules(): array {
		return array(
			General_Module::class,
			Dashboard_Module::class,
			Avatar_Module::class,
			Subscriptions_Module::class,
			Whatsapp_Login_Module::class,
			Google_Login_Module::class,
			Card_Vault_Module::class,
			Order_Statuses_Module::class,
			Reviews_Module::class,
		);
	}

	/**
	 * Get every registered module.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, Module_Interface>
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * Get a module by id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Module id.
	 * @return Module_Interface|null
	 */
	public function get( string $id ): ?Module_Interface {
		return $this->modules[ $id ] ?? null;
	}

	/**
	 * Whether the owner enabled the module (core modules always are).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Module id.
	 * @return bool
	 */
	public function is_enabled( string $id ): bool {
		$module = $this->get( $id );

		if ( ! $module ) {
			return false;
		}

		if ( $module->is_core() ) {
			return true;
		}

		$stored = (array) get_option( self::OPTION, array() );

		return array_key_exists( $id, $stored ) ? (bool) $stored[ $id ] : $module->default_enabled();
	}

	/**
	 * Whether the module is registered, available, enabled and booted without errors.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Module id.
	 * @return bool
	 */
	public function is_active( string $id ): bool {
		$module = $this->get( $id );

		return $module && ! isset( $this->errors[ $id ] ) && $this->is_enabled( $id ) && $module->is_available();
	}

	/**
	 * Get the active modules.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, Module_Interface>
	 */
	public function active(): array {
		return array_filter( $this->modules, fn( $module ) => $this->is_active( $module->id() ) );
	}

	/**
	 * Enable or disable a module.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Module id.
	 * @param bool   $enabled New state.
	 * @return bool|WP_Error True on success.
	 */
	public function set_enabled( string $id, bool $enabled ): bool|WP_Error {
		$module = $this->get( $id );

		if ( ! $module ) {
			return new WP_Error( 'account_genius_not_found', __( 'Module not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		if ( $module->is_core() ) {
			return new WP_Error( 'account_genius_conflict', __( 'Core modules cannot be disabled.', 'wc-account-genius' ), array( 'status' => 409 ) );
		}

		if ( $enabled && ! $module->is_available() ) {
			return new WP_Error( 'account_genius_integration_unavailable', $module->unavailable_reason(), array( 'status' => 424 ) );
		}

		/**
		 * Filter whether a module may be turned on or off now. Return a `WP_Error` (with a `status`
		 * and a translated message) to refuse the change.
		 *
		 * @since 3.0.0
		 * @param WP_Error|null $error Null to allow the change.
		 * @param string        $id Module id.
		 * @param bool          $enabled Requested state.
		 */
		$error = apply_filters( 'Account_Genius/Modules/Validate_Toggle', null, $id, $enabled );

		if ( is_wp_error( $error ) ) {
			return $error;
		}

		$stored        = (array) get_option( self::OPTION, array() );
		$stored[ $id ] = $enabled;

		update_option( self::OPTION, $stored, true );

		/**
		 * Fires after a module was turned on or off.
		 *
		 * @since 3.0.0
		 * @param string $id Module id.
		 * @param bool   $enabled New state.
		 */
		do_action( 'Account_Genius/Modules/Toggled', $id, $enabled );

		return true;
	}

	/**
	 * Status label: active, inactive, unavailable or error.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Module id.
	 * @return string
	 */
	public function status( string $id ): string {
		$module = $this->get( $id );

		if ( ! $module ) {
			return 'unavailable';
		}

		if ( isset( $this->errors[ $id ] ) ) {
			return 'error';
		}

		if ( ! $module->is_available() ) {
			return 'unavailable';
		}

		return $this->is_enabled( $id ) ? 'active' : 'inactive';
	}

	/**
	 * Describe a module for the admin API.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Module_Interface $module Module.
	 * @return array
	 */
	public function describe( Module_Interface $module ): array {
		$id     = $module->id();
		$notice = $module->notice();

		return array(
			'id'                 => $id,
			'label'              => $module->label(),
			'description'        => $module->description(),
			'icon'               => $module->icon(),
			'is_core'            => $module->is_core(),
			'available'          => $module->is_available(),
			'enabled'            => $this->is_enabled( $id ),
			'status'             => $this->status( $id ),
			'unavailable_reason' => $module->unavailable_reason(),
			'error'              => $this->errors[ $id ] ?? null,
			'has_settings'       => ! empty( $this->container->get( 'settings.schema' )->fields( $id ) ),
			'notice'             => $notice ? $notice : null,
			'requirements'       => $this->requirement_states( $module ),
		);
	}

	/**
	 * State of each plugin a module requires (alternatives included), for the admin panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Module_Interface $module Module.
	 * @return array
	 */
	private function requirement_states( Module_Interface $module ): array {
		$keys = array();

		foreach ( $module->requirements() as $requirement ) {
			foreach ( (array) $requirement as $key ) {
				$keys[ (string) $key ] = true;
			}
		}

		return array_map( array( Dependencies::class, 'state' ), array_keys( $keys ) );
	}

	/**
	 * Record a module failure without taking the site down.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string    $id Module id.
	 * @param Throwable $e Error.
	 * @return void
	 */
	private function fail( string $id, Throwable $e ): void {
		$this->errors[ $id ] = $e->getMessage();

		$this->container->get( 'logger' )->error( 'Module failed to load.', array(
			'module' => $id,
			'error'  => $e->getMessage(),
			'file'   => $e->getFile() . ':' . $e->getLine(),
		) );
	}
}
