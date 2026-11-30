<?php

namespace MeuMouse\Account_Genius\Modules;

use MeuMouse\Account_Genius\Core\Container;

defined( 'ABSPATH' ) || exit;

/**
 * Contract every Account Genius module implements, core and add-on alike.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules
 * @author MeuMouse.com
 */
interface Module_Interface {

	/**
	 * Stable module id (snake_case). Part of the public contract; never rename it.
	 *
	 * @since 3.0.0
	 * @return string
	 */
	public function id(): string;

	/**
	 * Translated module name.
	 *
	 * @since 3.0.0
	 * @return string
	 */
	public function label(): string;

	/**
	 * Translated one-sentence description.
	 *
	 * @since 3.0.0
	 * @return string
	 */
	public function description(): string;

	/**
	 * Boxicons name shown by the admin panel.
	 *
	 * @since 3.0.0
	 * @return string
	 */
	public function icon(): string;

	/**
	 * Notice the admin panel shows on the module card (what it depends on, what is missing).
	 *
	 * @since 3.0.0
	 * @return array{tone: string, message: string}|array{} Tone `info` or `warning`; empty for none.
	 */
	public function notice(): array;

	/**
	 * Integration keys (see Core\Dependencies). A nested array means "any of".
	 *
	 * @since 3.0.0
	 * @return array Example: array( 'woocommerce-subscriptions' ).
	 */
	public function requirements(): array;

	/**
	 * Whether the requirements are met at runtime.
	 *
	 * @since 3.0.0
	 * @return bool
	 */
	public function is_available(): bool;

	/**
	 * Translated reason shown when the module is unavailable.
	 *
	 * @since 3.0.0
	 * @return string
	 */
	public function unavailable_reason(): string;

	/**
	 * Core modules are always enabled and cannot be toggled.
	 *
	 * @since 3.0.0
	 * @return bool
	 */
	public function is_core(): bool;

	/**
	 * Enabled state before the site owner toggles the module.
	 *
	 * @since 3.0.0
	 * @return bool
	 */
	public function default_enabled(): bool;

	/**
	 * Settings sections: array( 'id' => array( 'label' => '', 'description' => '' ) ).
	 *
	 * @since 3.0.0
	 * @return array
	 */
	public function sections(): array;

	/**
	 * Settings field definitions (see Settings\Field).
	 *
	 * @since 3.0.0
	 * @return array
	 */
	public function settings(): array;

	/**
	 * Register services in the container. Runs for every registered module.
	 *
	 * @since 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void;

	/**
	 * Add hooks. Runs only when the module is available and enabled.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function boot(): void;

	/**
	 * Route class names registered under account-genius/v1 while the module is active.
	 *
	 * @since 3.0.0
	 * @return string[]
	 */
	public function routes(): array;

	/**
	 * Computed values added to the customer panel boot payload under `modules.<id>`, next to the
	 * public settings.
	 *
	 * @since 3.0.0
	 * @param array $settings Module settings (defaults applied).
	 * @return array
	 */
	public function customer_config( array $settings ): array;
}
