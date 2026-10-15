<?php

namespace MeuMouse\Account_Genius\Migration;

use MeuMouse\Account_Genius\Account\Tab_Repository;
use MeuMouse\Account_Genius\Appearance\Repository as Appearance;
use MeuMouse\Account_Genius\Core\Logger;
use MeuMouse\Account_Genius\Modules\Avatar\Avatar_Module;
use MeuMouse\Account_Genius\Modules\General\General_Module;
use MeuMouse\Account_Genius\Modules\Module_Registry;
use MeuMouse\Account_Genius\Settings\Repository as Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Moves the version 2 data to the version 3 storage: settings, module states, navigation tabs,
 * appearance and the license key.
 *
 * Idempotent: it runs once (the report in `account_genius_v2_migration` marks it done) and never
 * deletes the version 2 options, so a rollback to 2.x through MDS finds them untouched. They are
 * removed in 3.1.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Migration
 * @author MeuMouse.com
 */
class V2_Migrator {

	/**
	 * Option holding the migration report.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const REPORT_OPTION = 'account_genius_v2_migration';

	/**
	 * Version 2 settings option.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LEGACY_SETTINGS = 'wc-account-genius-setting';

	/**
	 * Version 2 tabs option (serialized twice by version 2).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LEGACY_TABS = 'account_genius_get_tabs_options';

	/**
	 * Version 2 license key option.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LEGACY_LICENSE_KEY = 'wc_account_genius_license_key';

	/**
	 * Version 2 license status option.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LEGACY_LICENSE_STATUS = 'wc_account_genius_license_status';

	/**
	 * Cron event that reactivates the version 2 key through MDS.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LICENSE_EVENT = 'account_genius_activate_legacy_license';

	/**
	 * Version 2 menu keys of the WooCommerce core endpoints.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	private const NATIVE_KEYS = array( 'orders', 'downloads', 'edit-address', 'edit-account', 'payment-methods', 'customer-logout' );

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Settings        $settings Settings repository.
	 * @param Module_Registry $modules Module registry.
	 * @param Tab_Repository  $tabs Tab repository.
	 * @param Appearance      $appearance Appearance repository.
	 * @param Legacy_Icon_Map $icons Icon map.
	 * @param Logger          $logger Logger.
	 */
	public function __construct(
		private Settings $settings,
		private Module_Registry $modules,
		private Tab_Repository $tabs,
		private Appearance $appearance,
		private Legacy_Icon_Map $icons,
		private Logger $logger
	) {}

	/**
	 * Whether the site has version 2 data.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function has_legacy_data(): bool {
		return false !== get_option( self::LEGACY_SETTINGS, false ) || false !== get_option( self::LEGACY_TABS, false );
	}

	/**
	 * Whether the migration already ran.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_done(): bool {
		return is_array( get_option( self::REPORT_OPTION, false ) );
	}

	/**
	 * Run the migration when there is version 2 data and it did not run yet.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array|null The report, or null when nothing ran.
	 */
	public function maybe_run(): ?array {
		if ( $this->is_done() || ! $this->has_legacy_data() ) {
			return null;
		}

		return $this->run();
	}

	/**
	 * Migrate everything and store the report.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array Report: migrated_at, settings, modules, tabs, unmapped_icons, appearance, license.
	 */
	public function run(): array {
		$legacy = $this->legacy_settings();
		$report = array(
			'migrated_at'    => gmdate( 'c' ),
			'settings'       => $this->migrate_settings( $legacy ),
			'modules'        => $this->migrate_modules( $legacy ),
			'tabs'           => 0,
			'unmapped_icons' => array(),
			'appearance'     => $this->migrate_appearance( $legacy ),
			'license'        => $this->migrate_license(),
		);

		$tabs                     = $this->migrate_tabs();
		$report['tabs']           = $tabs['count'];
		$report['unmapped_icons'] = $tabs['unmapped'];

		update_option( self::REPORT_OPTION, $report, false );

		$this->logger->info( 'Version 2 data migrated.', array(
			'tabs'           => $report['tabs'],
			'unmapped_icons' => count( $report['unmapped_icons'] ),
			'license'        => $report['license'],
		) );

		/**
		 * Fires after the version 2 data was migrated.
		 *
		 * @since 3.0.0
		 * @param array $report Migration report.
		 */
		do_action( 'Account_Genius/Migration/V2_Migrated', $report );

		return $report;
	}

	/**
	 * Version 2 settings with their defaults.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	private function legacy_settings(): array {
		$stored = maybe_unserialize( get_option( self::LEGACY_SETTINGS, array() ) );

		return array_merge( array(
			'replace_default_template_my_account' => 'yes',
			'replace_default_notices'             => 'yes',
			'primary_main_color'                  => '#008aff',
			'enable_icons'                        => 'yes',
			'display_background_slanted'          => 'yes',
			'enable_upload_avatar'                => 'yes',
		), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * General settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $legacy Version 2 settings.
	 * @return array Saved values.
	 */
	private function migrate_settings( array $legacy ): array {
		$values = array(
			'enable_panel'    => 'yes' === $legacy['replace_default_template_my_account'],
			'replace_notices' => 'yes' === $legacy['replace_default_notices'],
			'show_nav_icons'  => 'yes' === $legacy['enable_icons'],
		);

		$result = $this->settings->save( General_Module::ID, $values );

		if ( is_wp_error( $result ) ) {
			$this->logger->error( 'Version 2 settings could not be migrated.', array( 'error' => $result->get_error_message() ) );

			return array();
		}

		return $values;
	}

	/**
	 * Module states.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $legacy Version 2 settings.
	 * @return array Module id => enabled.
	 */
	private function migrate_modules( array $legacy ): array {
		$states = array( Avatar_Module::ID => 'yes' === $legacy['enable_upload_avatar'] );

		foreach ( $states as $id => $enabled ) {
			if ( $this->modules->get( $id ) ) {
				$this->modules->set_enabled( $id, $enabled );
			}
		}

		return $states;
	}

	/**
	 * Appearance: the primary color becomes the `color.primary` token and the slanted Canvas
	 * background a layout option.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $legacy Version 2 settings.
	 * @return array Stored tokens and layout.
	 */
	private function migrate_appearance( array $legacy ): array {
		$current = $this->appearance->get();
		$color   = sanitize_hex_color( (string) $legacy['primary_main_color'] );
		$tokens  = $current['tokens'];
		$layout  = $current['layout'];

		if ( $color ) {
			$tokens['color.primary'] = $color;
		}

		$layout['canvas_background'] = 'yes' === $legacy['display_background_slanted'] ? 'slanted' : 'plain';

		$this->appearance->put( array( 'tokens' => $tokens, 'layout' => $layout ) );

		return array( 'tokens' => $tokens, 'layout' => $layout );
	}

	/**
	 * Navigation tabs, in the version 2 priority order, after the dashboard.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{count: int, unmapped: string[]}
	 */
	private function migrate_tabs(): array {
		$legacy = get_option( self::LEGACY_TABS, array() );

		// Version 2 stored maybe_serialize( $tabs ) in an option, which serializes it a second time.
		$legacy = maybe_unserialize( $legacy );
		$legacy = is_string( $legacy ) ? maybe_unserialize( $legacy ) : $legacy;

		if ( ! is_array( $legacy ) || empty( $legacy ) ) {
			return array( 'count' => 0, 'unmapped' => array() );
		}

		uasort( $legacy, fn( $a, $b ) => (int) ( $a['priority'] ?? 0 ) <=> (int) ( $b['priority'] ?? 0 ) );

		$dashboard = $this->tabs->defaults()[0];
		$tabs      = array( $dashboard );
		$unmapped  = array();

		foreach ( $legacy as $key => $tab ) {
			if ( ! is_array( $tab ) ) {
				continue;
			}

			$icon = $this->icons->map( (string) ( $tab['icon'] ?? '' ) );
			$new  = $this->map_tab( (string) $key, $tab, $icon['ref'] );

			if ( ! $icon['exact'] ) {
				$new['legacy_icon'] = (string) ( $tab['icon'] ?? '' );
				$unmapped[]         = (string) ( $tab['icon'] ?? '' );
			}

			$tabs[] = $new;
		}

		$saved = $this->tabs->save( $tabs );

		if ( is_wp_error( $saved ) ) {
			$this->logger->error( 'Version 2 tabs could not be migrated.', array( 'fields' => $saved->get_error_data()['fields'] ?? array() ) );

			return array( 'count' => 0, 'unmapped' => $unmapped );
		}

		return array( 'count' => count( $saved ), 'unmapped' => array_values( array_unique( $unmapped ) ) );
	}

	/**
	 * Map one version 2 tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Version 2 array key.
	 * @param array  $tab Version 2 tab.
	 * @param array  $icon Mapped icon reference.
	 * @return array Raw version 3 tab.
	 */
	private function map_tab( string $key, array $tab, array $icon ): array {
		$common = array(
			'label'     => (string) ( $tab['label'] ?? $key ),
			'icon'      => $icon,
			'enabled'   => 'no' !== ( $tab['enabled'] ?? 'yes' ),
			'css_class' => (string) ( $tab['class'] ?? '' ),
		);

		if ( in_array( $key, self::NATIVE_KEYS, true ) ) {
			return array_merge( $common, array( 'id' => $key, 'type' => 'endpoint', 'endpoint' => $key ) );
		}

		// The WooCommerce Subscriptions tab version 2 added on its own.
		if ( 'subscription' === $key ) {
			return array_merge( $common, array( 'id' => 'subscriptions', 'type' => 'endpoint', 'endpoint' => 'subscriptions' ) );
		}

		$id = (string) ( $tab['endpoint'] ?? '' ) ?: $key;

		if ( 'yes' === ( $tab['redirect'] ?? 'no' ) ) {
			return array_merge( $common, array( 'id' => $id, 'type' => 'link', 'url' => (string) ( $tab['link'] ?? '' ) ) );
		}

		return array_merge( $common, array( 'id' => $id, 'type' => 'content', 'content' => (string) ( $tab['content'] ?? '' ) ) );
	}

	/**
	 * Keep the version 2 license key for a one-time MDS activation (the MDS server must know the
	 * key), run by the `account_genius_activate_legacy_license` cron event.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool Whether a key was queued.
	 */
	private function migrate_license(): bool {
		$key    = trim( (string) get_option( self::LEGACY_LICENSE_KEY, '' ) );
		$status = (string) get_option( self::LEGACY_LICENSE_STATUS, '' );

		if ( '' === $key || 'invalid' === $status ) {
			return false;
		}

		update_option( 'account_genius_legacy_license_key', $key, false );

		if ( ! wp_next_scheduled( self::LICENSE_EVENT ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::LICENSE_EVENT );
		}

		return true;
	}
}
