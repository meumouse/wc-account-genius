<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

use MeuMouse\Account_Genius\Account\Endpoints;
use MeuMouse\Account_Genius\Account\Navigation_Counts;
use MeuMouse\Account_Genius\Account\Tab_Endpoints;
use MeuMouse\Account_Genius\Account\Tab_Repository;
use MeuMouse\Account_Genius\Admin\Assets as Admin_Assets;
use MeuMouse\Account_Genius\Admin\Menu;
use MeuMouse\Account_Genius\Admin\Plugin_Row;
use MeuMouse\Account_Genius\Appearance\Appearance_Service;
use MeuMouse\Account_Genius\Appearance\Component_Schema;
use MeuMouse\Account_Genius\Appearance\Css_Compiler;
use MeuMouse\Account_Genius\Appearance\History as Appearance_History;
use MeuMouse\Account_Genius\Appearance\Layout_Schema;
use MeuMouse\Account_Genius\Appearance\Preset_Registry;
use MeuMouse\Account_Genius\Appearance\Repository as Appearance_Repository;
use MeuMouse\Account_Genius\Appearance\Token_Schema;
use MeuMouse\Account_Genius\Auth\Auth_Service;
use MeuMouse\Account_Genius\Auth\Providers as Auth_Providers;
use MeuMouse\Account_Genius\Auth\Registration_Phone;
use MeuMouse\Account_Genius\Customer\Account_Service;
use MeuMouse\Account_Genius\Customer\Address_Service;
use MeuMouse\Account_Genius\Customer\Dashboard_Service;
use MeuMouse\Account_Genius\Customer\Downloads_Service;
use MeuMouse\Account_Genius\Customer\Order_Statuses;
use MeuMouse\Account_Genius\Customer\Orders_Service;
use MeuMouse\Account_Genius\Customer\Payment_Methods_Service;
use MeuMouse\Account_Genius\Customer\Notifications_Service;
use MeuMouse\Account_Genius\Customer\Phone;
use MeuMouse\Account_Genius\Customer\Security_Service;
use MeuMouse\Account_Genius\Frontend\Assets as Frontend_Assets;
use MeuMouse\Account_Genius\Frontend\Boot_Payload;
use MeuMouse\Account_Genius\Frontend\Frame_Options;
use MeuMouse\Account_Genius\Frontend\Preview;
use MeuMouse\Account_Genius\Frontend\Preview_Data;
use MeuMouse\Account_Genius\Frontend\Render_Mode;
use MeuMouse\Account_Genius\Frontend\Renderer;
use MeuMouse\Account_Genius\Icons\Custom_Icon_Repository;
use MeuMouse\Account_Genius\Integrations\Block;
use MeuMouse\Account_Genius\Integrations\Cache;
use MeuMouse\Account_Genius\Integrations\Multilingual;
use MeuMouse\Account_Genius\Integrations\Theme_Compatibility;
use MeuMouse\Account_Genius\Icons\Icon_Catalog;
use MeuMouse\Account_Genius\Icons\Icon_Resolver;
use MeuMouse\Account_Genius\Icons\Svg_Sanitizer;
use MeuMouse\Account_Genius\Migration\Legacy_Icon_Map;
use MeuMouse\Account_Genius\Migration\V2_Migrator;
use MeuMouse\Account_Genius\Modules\Module_Registry;
use MeuMouse\Account_Genius\Payments\Method_Types as Payment_Method_Types;
use MeuMouse\Account_Genius\Rest\Route_Registry;
use MeuMouse\Account_Genius\Settings\Repository as Settings_Repository;
use MeuMouse\Account_Genius\Settings\Schema_Registry;
use MeuMouse\Account_Genius\Site_Menu\Account_Menu as Site_Menu;
use MeuMouse\Account_Genius\Tools\Tools_Service;
use MeuMouse\Account_Genius\Ui\Catalog as Ui_Catalog;
use MeuMouse\Account_Genius\Ui\Sanitizer as Ui_Sanitizer;
use MeuMouse\Account_Genius\Ui\Screens as Ui_Screens;
use MeuMouse\Account_Genius\Ui\Section_Types as Ui_Section_Types;
use MeuMouse\Account_Genius\Ui\Views as Ui_Views;
use MeuMouse\Account_Genius\Ui\Widgets as Ui_Widgets;

/**
 * Plugin kernel: defines constants, builds the service container and wires the core services.
 *
 * @since 3.0.0
 * @version 3.0.1
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
final class Plugin {

	/**
	 * Booted instance.
	 *
	 * @since 3.0.0
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Service container.
	 *
	 * @since 3.0.0
	 * @var Container
	 */
	private Container $container;

	/**
	 * Boot the plugin once.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $file Absolute path to the main plugin file.
	 * @param string $version Plugin version.
	 * @return Plugin
	 */
	public static function boot( string $file, string $version ): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self( $file, $version );
		}

		return self::$instance;
	}

	/**
	 * Get the booted instance.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Plugin|null
	 */
	public static function instance(): ?Plugin {
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $file Main plugin file.
	 * @param string $version Plugin version.
	 */
	private function __construct( private string $file, private string $version ) {
		$this->define_constants();

		require_once ACCOUNT_GENIUS_SRC . 'Core/Functions.php';

		$this->container = new Container();
		$this->register_services();
		$this->register_hooks();
	}

	/**
	 * Get the service container.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Container
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Get the plugin version.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function version(): string {
		return $this->version;
	}

	/**
	 * Define the plugin constants.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	private function define_constants(): void {
		$constants = array(
			'ACCOUNT_GENIUS_VERSION'        => $this->version,
			'ACCOUNT_GENIUS_FILE'           => $this->file,
			'ACCOUNT_GENIUS_BASENAME'       => plugin_basename( $this->file ),
			'ACCOUNT_GENIUS_DIR'            => plugin_dir_path( $this->file ),
			'ACCOUNT_GENIUS_SRC'            => plugin_dir_path( $this->file ) . 'admin/src/',
			'ACCOUNT_GENIUS_URL'            => plugin_dir_url( $this->file ),
			'ACCOUNT_GENIUS_SLUG'           => 'wc-account-genius',
			'ACCOUNT_GENIUS_REST_NAMESPACE' => 'account-genius/v1',
		);

		foreach ( $constants as $name => $value ) {
			if ( ! defined( $name ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- every name above starts with ACCOUNT_GENIUS_.
				define( $name, $value );
			}
		}
	}

	/**
	 * Register the core services in the container.
	 *
	 * @since 3.0.0
	 * @version 3.0.1
	 * @return void
	 */
	private function register_services(): void {
		$c = $this->container;

		$c->set( 'logger', fn() => new Logger() );
		$c->set( 'settings.schema', fn() => new Schema_Registry() );
		$c->set( 'settings', fn( Container $c ) => new Settings_Repository( $c->get( 'settings.schema' ) ) );
		$c->set( 'modules', fn( Container $c ) => new Module_Registry( $c ) );
		$c->set( 'rest', fn( Container $c ) => new Route_Registry( $c ) );
		$c->set( 'license', fn( Container $c ) => new License( $c->get( 'logger' ) ) );
		$c->set( 'plugin_installer', fn() => new Plugin_Installer() );
		$c->set( 'vite', fn() => new Vite_Manifest( ACCOUNT_GENIUS_DIR . 'app/dist/', ACCOUNT_GENIUS_URL . 'app/dist/' ) );
		$c->set( 'icons.catalog', fn() => new Icon_Catalog( ACCOUNT_GENIUS_DIR . 'app/dist/icons/boxicons.json' ) );
		$c->set( 'tabs', fn() => new Tab_Repository() );
		$c->set( 'endpoints', fn( Container $c ) => new Endpoints( $c->get( 'tabs' ) ) );
		$c->set( 'navigation.counts', fn() => new Navigation_Counts() );
		$c->set( 'customer.orders', fn() => new Orders_Service() );
		$c->set( 'customer.statuses', fn( Container $c ) => new Order_Statuses( $c->get( 'settings' ) ) );
		$c->set( 'customer.downloads', fn() => new Downloads_Service() );
		$c->set( 'customer.addresses', fn() => new Address_Service() );
		$c->set( 'customer.account', fn() => new Account_Service() );
		$c->set( 'customer.security', fn() => new Security_Service() );
		$c->set( 'customer.notifications', fn( Container $c ) => new Notifications_Service( $c->get( 'settings' ) ) );
		$c->set( 'customer.payment_methods', fn() => new Payment_Methods_Service() );
		$c->set( 'payments.types', fn() => new Payment_Method_Types() );
		$c->set( 'customer.dashboard', fn( Container $c ) => new Dashboard_Service( $c->get( 'customer.orders' ), $c->get( 'settings' ) ) );
		$c->set( 'auth.phone', fn( Container $c ) => new Registration_Phone( $c->get( 'settings' ) ) );
		$c->set( 'auth', fn( Container $c ) => new Auth_Service( $c->get( 'auth.phone' ) ) );
		$c->set( 'auth.providers', fn() => new Auth_Providers() );
		$c->set( 'boot_payload', fn( Container $c ) => new Boot_Payload( $c ) );
		$c->set( 'tools', fn( Container $c ) => new Tools_Service( $c ) );
		$c->set( 'icons.custom', fn() => new Custom_Icon_Repository( new Svg_Sanitizer() ) );
		$c->set( 'icons.resolver', fn( Container $c ) => new Icon_Resolver( $c->get( 'icons.catalog' ), $c->get( 'icons.custom' ) ) );
		$c->set( 'ui.catalog', fn() => new Ui_Catalog() );
		$c->set( 'ui.sanitizer', fn( Container $c ) => new Ui_Sanitizer( $c->get( 'ui.catalog' ), $c->get( 'logger' ) ) );
		$c->set( 'ui.views', fn( Container $c ) => new Ui_Views( $c->get( 'ui.sanitizer' ), $c->get( 'icons.resolver' ), $c->get( 'logger' ) ) );
		$c->set( 'ui.screens', fn() => new Ui_Screens() );
		$c->set( 'ui.widgets', fn() => new Ui_Widgets() );
		$c->set( 'ui.section_types', fn() => new Ui_Section_Types() );
		$c->set( 'appearance.repository', fn() => new Appearance_Repository() );
		$c->set( 'appearance.tokens', fn() => new Token_Schema() );
		$c->set( 'appearance.components', fn() => new Component_Schema() );
		$c->set( 'appearance.presets', fn() => new Preset_Registry() );
		$c->set( 'appearance.history', fn( Container $c ) => new Appearance_History( $c->get( 'appearance.repository' ) ) );
		$c->set( 'appearance', fn( Container $c ) => new Appearance_Service(
			$c->get( 'appearance.repository' ),
			$c->get( 'appearance.tokens' ),
			$c->get( 'appearance.components' ),
			new Layout_Schema(),
			new Css_Compiler( $c->get( 'appearance.tokens' ), $c->get( 'appearance.components' ) ),
			$c->get( 'appearance.presets' )
		) );
		$c->set( 'migration.v2', fn( Container $c ) => new V2_Migrator(
			$c->get( 'modules' ),
			$c->get( 'tabs' ),
			$c->get( 'appearance.repository' ),
			new Legacy_Icon_Map( $c->get( 'icons.catalog' ) ),
			$c->get( 'logger' )
		) );
		$c->set( 'frontend.mode', fn( Container $c ) => new Render_Mode( $c->get( 'settings' ) ) );
		$c->set( 'frontend.assets', fn( Container $c ) => new Frontend_Assets( $c->get( 'vite' ), $c->get( 'frontend.mode' ) ) );
		$c->set( 'frontend.renderer', fn( Container $c ) => new Renderer( $c->get( 'frontend.mode' ) ) );
		$c->set( 'site_menu', fn( Container $c ) => new Site_Menu( $c ) );
		$c->set( 'preview.data', fn( Container $c ) => new Preview_Data( $c->get( 'customer.addresses' ), $c->get( 'settings' ) ) );
	}

	/**
	 * Wire the core services to WordPress.
	 *
	 * @since 3.0.0
	 * @version 3.0.1
	 * @return void
	 */
	private function register_hooks(): void {
		$c = $this->container;

		Compatibility::register();
		Dependencies::register();

		// MDS has no language packs: the maintained locales ship compiled in languages/.
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );

		// MDS licensing: updates and version downloads only, every feature works without a license.
		$c->get( 'license' )->register_hooks();
		add_action( V2_Migrator::LICENSE_EVENT, fn() => $c->get( 'license' )->activate_legacy_key() );

		// Modules load on init: integrated plugins are loaded and translations are available.
		add_action( 'init', array( $c->get( 'modules' ), 'load' ), 1 );
		add_action( 'admin_init', array( Upgrader::class, 'maybe_upgrade' ) );

		// Version 2 data moves to the version 3 storage once, on the first admin load (two autoloaded
		// options are read when there is nothing to do).
		add_action( 'admin_init', fn() => $c->get( 'migration.v2' )->maybe_run(), 20 );

		// A site that had an active version 2 license activates that key on MDS on the next admin
		// load, after the migration above queued it (or straight from the version 2 options).
		add_action( 'admin_init', fn() => $c->get( 'license' )->maybe_activate_legacy_key(), 30 );

		$c->get( 'rest' )->register_hooks();
		$c->get( 'customer.dashboard' )->register_hooks();
		$c->get( 'customer.notifications' )->register_hooks();
		$c->get( 'customer.statuses' )->register_hooks();
		$c->get( 'payments.types' )->register_hooks();
		Phone::register_hooks();
		$c->get( 'auth.phone' )->register_hooks();
		( new Tab_Endpoints( $c->get( 'tabs' ) ) )->register_hooks();
		( new Multilingual( $c->get( 'tabs' ) ) )->register_hooks();

		// Screens and dashboard widgets add-ons describe in PHP (Ui\Screens, Ui\Widgets).
		$c->get( 'ui.screens' )->register_hooks();
		$c->get( 'ui.widgets' )->register_hooks();

		add_action( 'init', array( Custom_Icon_Repository::class, 'register_post_type' ) );

		// Every saved appearance becomes a version the editor can restore.
		add_action( 'Account_Genius/Appearance/Saved', fn( $appearance ) => $c->get( 'appearance.history' )->record( (array) $appearance ) );

		// The Boxicons catalog may change with an update: resolved icons are cached from it.
		add_action( 'Account_Genius/Core/Upgraded', fn() => $c->get( 'icons.resolver' )->flush() );

		// The phone of the registration moved from Sign in with WhatsApp to the General settings.
		add_action( 'Account_Genius/Core/Upgraded', array( Registration_Phone::class, 'migrate' ) );

		// The customer panel needs WooCommerce, which loads after this plugin (alphabetical order).
		add_action( 'plugins_loaded', function() use ( $c ) {
			if ( ! Dependencies::has_woocommerce() ) {
				return;
			}

			$c->get( 'frontend.renderer' )->register_hooks();
			$c->get( 'frontend.assets' )->register_hooks();
			( new Preview() )->register_hooks();
			( new Block() )->register_hooks();
			$c->get( 'site_menu' )->register_hooks();
			( new Cache() )->register_hooks();
			( new Frame_Options() )->register_hooks();
			( new Theme_Compatibility( $c->get( 'frontend.mode' ) ) )->register_hooks();
		}, 20 );

		if ( is_admin() ) {
			( new Menu() )->register_hooks();
			( new Admin_Assets( $c->get( 'vite' ) ) )->register_hooks();
			( new Plugin_Row( $c->get( 'license' ), $c->get( 'vite' ) ) )->register_hooks();
		}
	}

	/**
	 * Point the text domain at the bundled languages/ directory.
	 *
	 * Only the path is registered: WordPress loads the .mo just in time, and a language pack in
	 * wp-content/languages/plugins/ still takes precedence.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'wc-account-genius', false, dirname( ACCOUNT_GENIUS_BASENAME ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- distributed through MDS, not WordPress.org: no language pack is downloaded for it.
	}
}
