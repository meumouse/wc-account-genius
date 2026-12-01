<?php

namespace MeuMouse\Account_Genius\Ui;

use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Whole panel screens described in PHP. An add-on registers an id, a My Account endpoint, a label and
 * a callback that returns nodes; the core does the rest: the WooCommerce endpoint (rewrite rule, query
 * var, menu item), a navigation tab the merchant edits like the module ones, the Vue renderer (the
 * generic `ScreenView`) and GET /customer/screens/{id}, which runs the callback for the signed-in
 * customer. Without the panel, WooCommerce shows the same nodes as plain HTML.
 *
 *     add_action( 'Account_Genius/Ui/Screens', function ( Screens $screens ) {
 *         $screens->register( 'loyalty', array(
 *             'label'  => __( 'Loyalty points', 'my-plugin' ),
 *             'icon'   => 'gift',
 *             'render' => fn( WP_User $user, array $query ) => array( Ui::metric( … ) ),
 *         ) );
 *     } );
 *
 * Each screen is also a view (`screen-{id}`) with a `main` area, so plugins change it like the others.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
class Screens {

	/**
	 * Option holding the endpoints rules were flushed for.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const FLUSHED_OPTION = 'account_genius_screen_endpoints';

	/**
	 * Registered screens by id.
	 *
	 * @since 3.0.0
	 * @var array<string, array>|null
	 */
	private ?array $screens = null;

	/**
	 * Wire the screens to WooCommerce and the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ), 20 );
		add_filter( 'Account_Genius/Tabs/Module_Endpoints', array( $this, 'module_endpoints' ) );
		add_filter( 'Account_Genius/Customer/Vue_Endpoints', array( $this, 'vue_endpoints' ) );
		add_action( 'Account_Genius/Ui/Views/Register', array( $this, 'register_views' ) );
		add_action( 'init', array( $this, 'add_fallbacks' ), 20 );
		add_action( 'wp_loaded', array( $this, 'maybe_flush' ), 99 );
	}

	/**
	 * Register a screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Screen id (lowercase letters, digits, - and _).
	 * @param array  $args {
	 *     @type string   $label       Navigation label (required).
	 *     @type callable $render      `fn( WP_User $user, array $query ): array` of nodes (required).
	 *                                 `$query` has `value` (the endpoint value: /loyalty/42/) and
	 *                                 `preview` (the appearance editor: sample data).
	 *     @type string   $endpoint    My Account endpoint (default: the id).
	 *     @type string   $icon        Boxicons name of the tab.
	 *     @type string   $title       Page title (default: the label).
	 *     @type string   $description Text under the title.
	 *     @type callable $visible     `fn( WP_User $user ): bool`: hide the tab and the screen.
	 * }
	 * @return bool Whether it was registered.
	 */
	public function register( string $id, array $args ): bool {
		$this->all();

		$id = sanitize_key( $id );

		if ( '' === $id || isset( $this->screens[ $id ] ) || empty( $args['label'] ) || ! is_callable( $args['render'] ?? null ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Screen "%s" needs a unique id, a label and a render callback.', $id ) ), '3.0.0' );

			return false;
		}

		$this->screens[ $id ] = array(
			'id'          => $id,
			'endpoint'    => sanitize_title( (string) ( $args['endpoint'] ?? $id ) ),
			'label'       => (string) $args['label'],
			'icon'        => (string) ( $args['icon'] ?? '' ),
			'title'       => (string) ( $args['title'] ?? $args['label'] ),
			'description' => (string) ( $args['description'] ?? '' ),
			'render'      => $args['render'],
			'visible'     => is_callable( $args['visible'] ?? null ) ? $args['visible'] : null,
		);

		return true;
	}

	/**
	 * Every screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function all(): array {
		if ( null === $this->screens ) {
			$this->screens = array();

			/**
			 * Register panel screens described in PHP (`Screens::register()`).
			 *
			 * @since 3.0.0
			 * @param Screens $screens The registry.
			 */
			do_action( 'Account_Genius/Ui/Screens', $this );
		}

		return $this->screens;
	}

	/**
	 * One screen, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Screen id.
	 * @return array|null
	 */
	public function get( string $id ): ?array {
		return $this->all()[ $id ] ?? null;
	}

	/**
	 * Whether a user may see a screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array   $screen Screen.
	 * @param WP_User $user User.
	 * @return bool
	 */
	public function visible( array $screen, WP_User $user ): bool {
		return null === $screen['visible'] || (bool) call_user_func( $screen['visible'], $user );
	}

	/**
	 * What the panel gets for a screen: title, description and the nodes (as a view with one area, so
	 * plugins change it through `Account_Genius/Ui/View/screen-{id}`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array   $screen Screen.
	 * @param WP_User $user Customer.
	 * @param array   $query `value`, `preview`.
	 * @return array{id: string, title: string, description: string, ui: array|null}
	 */
	public function payload( array $screen, WP_User $user, array $query = array() ): array {
		$nodes = (array) call_user_func( $screen['render'], $user, $query );
		$views = account_genius()->container()->get( 'ui.views' );

		// A screen registered after the views were listed (late add-ons, tests) gets its view now.
		if ( ! isset( $views->definitions()[ 'screen-' . $screen['id'] ] ) ) {
			$views->register( 'screen-' . $screen['id'], $this->view_definition( $screen['id'] ) );
		}

		$view = $views->manifest( 'screen-' . $screen['id'], array( 'user_id' => $user->ID, 'screen' => $screen['id'], 'preview' => ! empty( $query['preview'] ), 'nodes' => $nodes ) );

		return array(
			'id'          => $screen['id'],
			'title'       => $screen['title'],
			'description' => $screen['description'],
			'ui'          => $view ? $views->payload( 'screen-' . $screen['id'], array(), $view ) : null,
		);
	}

	/**
	 * One view per screen: its nodes are the `content` section of the `main` area.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Views $views View registry.
	 * @return void
	 */
	public function register_views( Views $views ): void {
		foreach ( array_keys( $this->all() ) as $id ) {
			$views->register( 'screen-' . $id, $this->view_definition( $id ) );
		}
	}

	/**
	 * View of a screen: one `main` area holding the nodes of its callback (`content-1`, `content-2`…)
	 * and the `screen.{id}.after` region.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Screen id.
	 * @return array
	 */
	private function view_definition( string $id ): array {
		return array(
			'areas'    => array( 'main' ),
			'sections' => array(),
			'build'    => function ( View_Manifest $manifest, array $context ): void {
				foreach ( array_values( (array) ( $context['nodes'] ?? array() ) ) as $index => $node ) {
					$manifest->insert( $node, array( 'area' => 'main' ), 'content-' . ( $index + 1 ) );
				}
			},
			'regions'  => array( "screen.{$id}.after" => array( 'area' => 'main' ) ),
		);
	}

	/**
	 * Query vars of the screens (WooCommerce adds their rewrite endpoints).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ): array {
		$vars = (array) $vars;

		foreach ( $this->all() as $screen ) {
			$vars[ $screen['endpoint'] ] = $screen['endpoint'];
		}

		return $vars;
	}

	/**
	 * Menu items of the screens, before "Log out" (the tab editor orders them afterwards).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $items Menu items.
	 * @return array
	 */
	public function menu_items( $items ): array {
		$items  = (array) $items;
		$logout = $items['customer-logout'] ?? null;
		$user   = wp_get_current_user();

		unset( $items['customer-logout'] );

		foreach ( $this->all() as $screen ) {
			if ( ! isset( $items[ $screen['endpoint'] ] ) && $this->visible( $screen, $user ) ) {
				$items[ $screen['endpoint'] ] = $screen['label'];
			}
		}

		if ( null !== $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}

	/**
	 * Screens as navigation tabs edited like the module ones (label, icon, position).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $endpoints Module endpoints.
	 * @return array
	 */
	public function module_endpoints( $endpoints ): array {
		$endpoints = (array) $endpoints;

		foreach ( $this->all() as $screen ) {
			$endpoints[ $screen['endpoint'] ] = array(
				'label'  => $screen['label'],
				'icon'   => $screen['icon'],
				'module' => 'screen-' . $screen['id'],
			);
		}

		return $endpoints;
	}

	/**
	 * The panel draws the screens in Vue.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $endpoints Vue endpoints.
	 * @return array
	 */
	public function vue_endpoints( $endpoints ): array {
		return array_merge( (array) $endpoints, array_column( $this->all(), 'endpoint' ) );
	}

	/**
	 * Without the panel (or for a theme that renders My Account itself), WooCommerce shows the nodes as
	 * plain HTML, and the page title is the screen's.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function add_fallbacks(): void {
		foreach ( $this->all() as $screen ) {
			add_action( 'woocommerce_account_' . $screen['endpoint'] . '_endpoint', function () use ( $screen ) {
				$user = wp_get_current_user();

				if ( $user->exists() && $this->visible( $screen, $user ) ) {
					echo account_genius_render_ui( (array) call_user_func( $screen['render'], $user, array( 'value' => (string) get_query_var( $screen['endpoint'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nodes are validated and escaped by account_genius_render_ui().
				}
			} );

			add_filter( 'woocommerce_endpoint_' . $screen['endpoint'] . '_title', fn() => $screen['title'] );
		}
	}

	/**
	 * Flush the rewrite rules once when the set of screen endpoints changes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function maybe_flush(): void {
		$endpoints = array_column( $this->all(), 'endpoint' );

		sort( $endpoints );

		$hash  = md5( implode( ',', $endpoints ) );
		$saved = get_option( self::FLUSHED_OPTION );

		// Nothing registered yet and nothing flushed before: no rules to change.
		if ( false === $saved && array() === $endpoints ) {
			return;
		}

		if ( $saved !== $hash ) {
			update_option( self::FLUSHED_OPTION, $hash, false );
			flush_rewrite_rules( false );
		}
	}
}
