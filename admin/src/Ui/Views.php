<?php

namespace MeuMouse\Account_Genius\Ui;

use MeuMouse\Account_Genius\Icons\Icon_Resolver;
use MeuMouse\Account_Genius\Core\Logger;
use Throwable;

defined( 'ABSPATH' ) || exit;

/**
 * The views of the customer panel that PHP can change: their areas, native sections, regions and
 * table columns. `payload()` builds a view's manifest (`View_Manifest`), runs the region filters
 * (`Account_Genius/Ui/Region/{region}`: nodes added at a fixed spot) and the view filter
 * (`Account_Genius/Ui/View/{view}`), and returns what the panel renders (`ui` of the view's REST
 * answer, or `boot.ui.views` for views drawn from the boot payload).
 *
 * The native sections listed here must match the slots each Vue view implements
 * (`app/src/customer/views/sections.json`; tests/views-test.php compares both).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
class Views {

	/**
	 * Definitions, once the add-ons registered theirs.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $definitions = null;

	/**
	 * Create the registry.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Sanitizer     $sanitizer Node validation.
	 * @param Icon_Resolver $icons Icon data.
	 * @param Logger|null   $logger Logs failing filters in the preview.
	 */
	public function __construct( private Sanitizer $sanitizer, private Icon_Resolver $icons, private ?Logger $logger = null ) {}

	/**
	 * Register a view (an add-on screen, `Screens`): `areas`, `sections` (id => `area`, `props`),
	 * `build` (`fn( View_Manifest $manifest, array $context )`: sections that depend on the context),
	 * `regions` (region => `area`, or `before`/`after` a section), `columns`, `items` (regions drawn
	 * per list item).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $view View id.
	 * @param array  $definition Definition.
	 * @return void
	 */
	public function register( string $view, array $definition ): void {
		$this->definitions();

		$this->definitions[ sanitize_key( $view ) ] = array_merge(
			array( 'areas' => array( 'main' ), 'sections' => array(), 'regions' => array(), 'columns' => array(), 'items' => array() ),
			$definition
		);
	}

	/**
	 * Every view definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function definitions(): array {
		if ( null === $this->definitions ) {
			$this->definitions = $this->defaults();

			/**
			 * Register panel views that PHP can change (add-on screens):
			 * `$views->register( 'my-view', array( 'areas' => array( 'main' ), 'sections' => … ) )`.
			 *
			 * @since 3.0.0
			 * @param Views $views The registry.
			 */
			do_action( 'Account_Genius/Ui/Views/Register', $this );
		}

		return $this->definitions;
	}

	/**
	 * Manifest of a view after the region and view filters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $view View id.
	 * @param array  $context What the filters get: `user_id`, the view's object (`order`,
	 *                        `subscription`), `preview` (true in the appearance editor, where objects
	 *                        are absent).
	 * @return View_Manifest|null Null for an unknown view.
	 */
	public function manifest( string $view, array $context = array() ): ?View_Manifest {
		$definition = $this->definitions()[ $view ] ?? null;

		if ( null === $definition ) {
			return null;
		}

		$sections = is_callable( $definition['sections'] ) ? (array) call_user_func( $definition['sections'], $context ) : (array) $definition['sections'];
		$manifest = new View_Manifest( $view, (array) $definition['areas'], $sections, (array) $definition['columns'] );

		if ( is_callable( $definition['build'] ?? null ) ) {
			call_user_func( $definition['build'], $manifest, $context );
		}

		foreach ( (array) $definition['regions'] as $region => $position ) {
			$nodes = $this->run(
				fn() => (array) apply_filters( "Account_Genius/Ui/Region/{$region}", array(), $context ),
				$context,
				array()
			);

			if ( array() !== $nodes ) {
				$manifest->insert( 1 === count( $nodes ) ? reset( $nodes ) : Ui::stack( array_values( $nodes ) ), (array) $position, 'region-' . str_replace( '.', '-', $region ) );
			}
		}

		$filtered = $this->run(
			/**
			 * Change a view of the customer panel: hide, move, rename, wrap or replace its sections,
			 * insert nodes, add table columns (`View_Manifest`).
			 *
			 * @since 3.0.0
			 * @param View_Manifest $manifest Sections of the view.
			 * @param array         $context `user_id`, the view's object, `preview`.
			 */
			fn() => apply_filters( "Account_Genius/Ui/View/{$view}", $manifest, $context ),
			$context,
			$manifest
		);

		$manifest = $filtered instanceof View_Manifest ? $filtered : $manifest;

		/**
		 * A view manifest is ready (logs, tests).
		 *
		 * @since 3.0.0
		 * @param View_Manifest $manifest Manifest.
		 * @param array         $context Context.
		 */
		do_action( 'Account_Genius/Ui/View_Built', $manifest, $context );

		return $manifest;
	}

	/**
	 * What the panel gets for a view: its sections (nodes validated), table columns and icon data.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string             $view View id.
	 * @param array              $context Context (see `manifest()`).
	 * @param View_Manifest|null $manifest Manifest already built (to reuse its column cells).
	 * @return array|null
	 */
	public function payload( string $view, array $context = array(), ?View_Manifest $manifest = null ): ?array {
		$manifest ??= $this->manifest( $view, $context );

		if ( null === $manifest ) {
			return null;
		}

		$plain    = $manifest->to_array();
		$refs     = array();
		$sections = array();

		foreach ( $plain['sections'] as $section ) {
			foreach ( array( 'node', 'wrap' ) as $key ) {
				if ( ! isset( $section[ $key ] ) ) {
					continue;
				}

				$clean = $this->sanitizer->sanitize( array( $section[ $key ] ) );
				$refs  = array_merge( $refs, $clean['icons'] );

				if ( array() === $clean['nodes'] ) {
					unset( $section[ $key ] );

					if ( 'node' === $key ) {
						continue 2;
					}
				} else {
					$section[ $key ] = $clean['nodes'][0];
				}
			}

			if ( isset( $section['props'] ) ) {
				$section['props'] = (object) Node::plain( $section['props'] );
			}

			$sections[] = $section;
		}

		return array(
			'sections' => $sections,
			'columns'  => $plain['columns'],
			'icons'    => (object) ( array() === $refs ? array() : $this->icons->resolve( $refs ) ),
		);
	}

	/**
	 * Nodes of a region drawn once per list item (`orders.row.meta`, `downloads.item.actions`,
	 * `payment_methods.method.actions`), or null when nothing was added.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $region Region.
	 * @param array  $context The item (`order`, `download`, `token`), `user_id`.
	 * @return array|null Payload (`nodes`, `icons`).
	 */
	public function item_region( string $region, array $context ): ?array {
		if ( ! has_filter( "Account_Genius/Ui/Region/{$region}" ) ) {
			return null;
		}

		$nodes = $this->run( fn() => (array) apply_filters( "Account_Genius/Ui/Region/{$region}", array(), $context ), $context, array() );

		if ( array() === $nodes ) {
			return null;
		}

		$clean = $this->sanitizer->sanitize( array_values( $nodes ) );

		if ( array() === $clean['nodes'] ) {
			return null;
		}

		return array(
			'nodes' => $clean['nodes'],
			'icons' => (object) ( array() === $clean['icons'] ? array() : $this->icons->resolve( $clean['icons'] ) ),
		);
	}

	/**
	 * Cells of the added table columns for one row, validated: column key => payload.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param View_Manifest $manifest Manifest.
	 * @param mixed         $row Row.
	 * @return array<string, array>
	 */
	public function cells( View_Manifest $manifest, mixed $row ): array {
		$cells = array();

		foreach ( $manifest->cells( $row ) as $key => $node ) {
			$clean = $this->sanitizer->sanitize( array( $node ) );

			if ( array() !== $clean['nodes'] ) {
				$cells[ $key ] = array(
					'nodes' => $clean['nodes'],
					'icons' => (object) ( array() === $clean['icons'] ? array() : $this->icons->resolve( $clean['icons'] ) ),
				);
			}
		}

		return $cells;
	}

	/**
	 * Run a filter; in the preview (sample data, no real objects) a failing callback is logged
	 * instead of breaking the editor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param callable $callback Filter call.
	 * @param array    $context Context.
	 * @param mixed    $fallback Value when it fails.
	 * @return mixed
	 */
	private function run( callable $callback, array $context, mixed $fallback ): mixed {
		if ( empty( $context['preview'] ) ) {
			return $callback();
		}

		try {
			return $callback();
		} catch ( Throwable $error ) {
			if ( $this->logger ) {
				$this->logger->warning( 'A UI filter failed in the preview: ' . $error->getMessage() );
			}

			return $fallback;
		}
	}

	/**
	 * Views of the core.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	private function defaults(): array {
		$title = array( 'props' => array( 'title' ) );

		$views = array(
			'shell'           => array(
				'areas'   => array( 'announcements' ),
				'regions' => array( 'shell.announcements' => array( 'area' => 'announcements' ) ),
			),
			'login'           => array(
				'areas'   => array( 'before_form', 'register_fields', 'after_form', 'footer' ),
				'regions' => array(
					'auth.login.before_form'     => array( 'area' => 'before_form' ),
					'auth.register.after_fields' => array( 'area' => 'register_fields' ),
					'auth.login.after_form'      => array( 'area' => 'after_form' ),
					'auth.footer'                => array( 'area' => 'footer' ),
				),
			),
			'dashboard'       => array(
				'areas'    => array( 'before', 'widgets', 'after' ),
				'sections' => fn( array $context ): array => array_fill_keys( (array) ( $context['widgets'] ?? array() ), array( 'area' => 'widgets', 'props' => array( 'title' ) ) ),
				'regions'  => array(
					'dashboard.before' => array( 'area' => 'before' ),
					'dashboard.after'  => array( 'area' => 'after' ),
				),
			),
			'orders'          => array(
				'areas'    => array( 'top', 'main' ),
				'sections' => array(
					'tabs'    => array( 'area' => 'top' ),
					'filters' => array( 'area' => 'top' ),
					'list'    => array( 'area' => 'main' ),
				),
				'regions'  => array( 'orders.before_list' => array( 'before' => 'list' ) ),
				'columns'  => array(
					'number'  => array(),
					'date'    => array(),
					'status'  => array(),
					'total'   => array( 'align' => 'right' ),
					'actions' => array( 'align' => 'right' ),
				),
				'items'    => array( 'orders.row.meta' ),
			),
			'order'           => array(
				'areas'    => array( 'header', 'top', 'main', 'sidebar', 'bottom' ),
				'sections' => array(
					'status'           => array( 'area' => 'header' ),
					'tracker'          => array( 'area' => 'top' ),
					'actions'          => array( 'area' => 'top' ),
					'items'            => array( 'area' => 'main' ) + $title,
					'invoices'         => array( 'area' => 'sidebar' ) + $title,
					'tracking'         => array( 'area' => 'sidebar' ) + $title,
					'billing_address'  => array( 'area' => 'sidebar' ) + $title,
					'shipping_address' => array( 'area' => 'sidebar' ) + $title,
					'note'             => array( 'area' => 'sidebar' ) + $title,
					'downloads'        => array( 'area' => 'bottom' ) + $title,
					'updates'          => array( 'area' => 'bottom' ) + $title,
					'subscriptions'    => array( 'area' => 'bottom' ) + $title,
				),
				'regions'  => array(
					'order.header.actions'    => array( 'area' => 'header' ),
					'order.main.before_items' => array( 'before' => 'items' ),
					'order.main.after_items'  => array( 'after' => 'items' ),
					'order.sidebar'           => array( 'area' => 'sidebar' ),
					'order.after'             => array( 'area' => 'bottom' ),
				),
			),
			'downloads'       => array(
				'areas'    => array( 'main' ),
				'sections' => array( 'list' => array( 'area' => 'main' ) ),
				'regions'  => array( 'downloads.before' => array( 'before' => 'list' ) ),
				'items'    => array( 'downloads.item.actions' ),
			),
			'addresses'       => array(
				'areas'    => array( 'main' ),
				'sections' => array( 'list' => array( 'area' => 'main' ) ),
				'regions'  => array( 'addresses.after' => array( 'after' => 'list' ) ),
			),
			'payment_methods' => array(
				'areas'    => array( 'header', 'main' ),
				'sections' => array(
					'add'  => array( 'area' => 'header' ),
					'list' => array( 'area' => 'main' ),
				),
				'regions'  => array(
					'payment_methods.before' => array( 'before' => 'list' ),
					'payment_methods.after'  => array( 'after' => 'list' ),
				),
				'items'    => array( 'payment_methods.method.actions' ),
			),
			'account'         => array(
				'areas'    => array( 'top', 'cards', 'bottom' ),
				'sections' => array(
					'profile'   => array( 'area' => 'top' ),
					'personal'  => array( 'area' => 'cards' ) + $title,
					'whatsapp'  => array( 'area' => 'cards' ),
					'google'    => array( 'area' => 'cards' ),
					'connections' => array( 'area' => 'cards' ),
					'addresses' => array( 'area' => 'cards' ) + $title,
					'security'  => array( 'area' => 'cards' ) + $title,
					'privacy'   => array( 'area' => 'cards' ) + $title,
				),
				'regions'  => array(
					'account.cards'    => array( 'before' => 'addresses' ),
					'account.security' => array( 'after' => 'security' ),
					'account.after'    => array( 'area' => 'bottom' ),
				),
			),
			'subscription'    => array(
				'areas'    => array( 'header', 'top', 'main', 'sidebar', 'bottom' ),
				'sections' => array(
					'status'           => array( 'area' => 'header' ),
					'notices'          => array( 'area' => 'top' ),
					'actions'          => array( 'area' => 'top' ),
					'details'          => array( 'area' => 'main' ) + $title,
					'items'            => array( 'area' => 'main' ) + $title,
					'billing_address'  => array( 'area' => 'sidebar' ) + $title,
					'shipping_address' => array( 'area' => 'sidebar' ) + $title,
					'downloads'        => array( 'area' => 'bottom' ) + $title,
					'updates'          => array( 'area' => 'bottom' ) + $title,
					'related_orders'   => array( 'area' => 'bottom' ) + $title,
				),
				'regions'  => array(
					'subscription.sidebar' => array( 'area' => 'sidebar' ),
					'subscription.after'   => array( 'area' => 'bottom' ),
				),
			),
		);

		foreach ( $views as $id => $view ) {
			$views[ $id ] = array_merge( array( 'sections' => array(), 'regions' => array(), 'columns' => array(), 'items' => array() ), $view );
		}

		return $views;
	}
}
