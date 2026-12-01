<?php

namespace MeuMouse\Account_Genius\Modules\Reviews;

use MeuMouse\Account_Genius\Account\Tab_Endpoints;
use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Modules\Abstract_Module;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Review_Create;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Review_Skip;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Reviews_List;

defined( 'ABSPATH' ) || exit;

/**
 * Review requests in the panel: once an order reaches one of the chosen statuses (completed by
 * default) its products wait in the "Reviews" tab ("To review" and "My reviews"), counted on the tab,
 * announced on the dashboard and, through the bell, right away or some days later. Reviews are
 * WooCommerce product reviews (`Reviews_Service`). The tab is edited on the Navigation screen like the
 * WooCommerce ones (URL slug in the `account_genius_reviews_endpoint` option).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Reviews
 * @author MeuMouse.com
 */
class Reviews_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'reviews';

	/**
	 * My Account endpoint (menu key).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ENDPOINT = 'reviews';

	/**
	 * Option holding the URL slug of the endpoint.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SLUG_OPTION = 'account_genius_reviews_endpoint';

	/**
	 * Statuses that never ask for a review.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	private const EXCLUDED_STATUSES = array( 'pending', 'failed', 'cancelled', 'refunded', 'checkout-draft' );

	/**
	 * Id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function id(): string {
		return self::ID;
	}

	/**
	 * Name on the Features screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function label(): string {
		return __( 'Review requests', 'wc-account-genius' );
	}

	/**
	 * Description on the Features screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Ask customers to review the products they bought once the order reaches a status (completed by default): a "Reviews" tab with the products to review and the reviews they wrote, a notice on the dashboard and a notification.', 'wc-account-genius' );
	}

	/**
	 * Icon on the Features screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'star';
	}

	/**
	 * Available while WooCommerce accepts product reviews.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_available(): bool {
		return parent::is_available() && Reviews_Service::reviews_enabled();
	}

	/**
	 * Why the module is unavailable.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function unavailable_reason(): string {
		if ( function_exists( 'WC' ) && ! Reviews_Service::reviews_enabled() ) {
			return __( 'Turn on product reviews in WooCommerce → Settings → Products.', 'wc-account-genius' );
		}

		return parent::unavailable_reason();
	}

	/**
	 * Sections.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function sections(): array {
		return array(
			'general' => array(
				'label'       => __( 'When to ask', 'wc-account-genius' ),
				'description' => __( 'Moderation, star ratings and "verified owner" labels follow the WooCommerce product review settings.', 'wc-account-genius' ),
			),
			'notices' => array(
				'label'       => __( 'How to ask', 'wc-account-genius' ),
				'description' => '',
			),
		);
	}

	/**
	 * Settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'              => 'statuses',
				'type'             => 'multiselect',
				'label'            => __( 'Order statuses', 'wc-account-genius' ),
				'description'      => __( 'The products of an order are ready to review once it reaches one of these statuses (e.g. "Delivered", added by a shipping plugin).', 'wc-account-genius' ),
				'default'          => array( 'completed' ),
				'required'         => true,
				'options_callback' => array( self::class, 'status_options' ),
			),
			array(
				'key'         => 'delay_days',
				'type'        => 'number',
				'label'       => __( 'Days to wait', 'wc-account-genius' ),
				'description' => __( 'Days after the order reaches the status before asking, so the customer has time to use the product. 0 asks right away.', 'wc-account-genius' ),
				'default'     => 0,
				'min'         => 0,
				'max'         => 60,
				'integer'     => true,
			),
			array(
				'key'         => 'max_age_days',
				'type'        => 'number',
				'label'       => __( 'Orders from the last (days)', 'wc-account-genius' ),
				'description' => __( 'Older orders are not listed to review. 0 lists every order.', 'wc-account-genius' ),
				'default'     => 90,
				'min'         => 0,
				'max'         => 730,
				'integer'     => true,
			),
			array(
				'key'         => 'dashboard_notice',
				'type'        => 'toggle',
				'section'     => 'notices',
				'label'       => __( 'Notice on the dashboard', 'wc-account-genius' ),
				'description' => __( 'Show a notice with the number of products to review at the top of the dashboard.', 'wc-account-genius' ),
				'default'     => true,
				'visibility'  => 'public',
			),
			array(
				'key'         => 'notify',
				'type'        => 'toggle',
				'section'     => 'notices',
				'label'       => __( 'Notification', 'wc-account-genius' ),
				'description' => __( 'Add a notification to the bell of the panel when the products of an order are ready to review (with panel notifications on).', 'wc-account-genius' ),
				'default'     => true,
			),
		);
	}

	/**
	 * Order statuses that may ask for reviews (WooCommerce's and those of plugins).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Key without "wc-" => label.
	 */
	public static function status_options(): array {
		$options = array();

		foreach ( function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array() as $key => $label ) {
			$key = str_starts_with( (string) $key, 'wc-' ) ? substr( (string) $key, 3 ) : (string) $key;

			if ( ! in_array( $key, self::EXCLUDED_STATUSES, true ) ) {
				$options[ $key ] = (string) $label;
			}
		}

		return $options;
	}

	/**
	 * Register the service; turning the module on or off changes the endpoints.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set( 'reviews', fn( Container $c ) => new Reviews_Service( $c->get( 'settings' ), $c->get( 'customer.statuses' ), $c->get( 'customer.notifications' ) ) );

		add_action( 'Account_Genius/Modules/Toggled', function( $id ) {
			if ( self::ID === $id ) {
				update_option( Tab_Endpoints::FLUSH_OPTION, 1, true );
			}
		} );
	}

	/**
	 * The endpoint, its tab and counter, the panel view and the requests.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {
		$endpoints = fn( $keys ) => array_values( array_unique( array_merge( (array) $keys, array( self::ENDPOINT ) ) ) );

		add_filter( 'Account_Genius/Customer/Vue_Endpoints', $endpoints );
		add_filter( 'Account_Genius/Customer/Endpoint_Keys', $endpoints );
		add_filter( 'Account_Genius/Tabs/Module_Endpoints', array( $this, 'navigation_endpoint' ) );
		add_filter( 'Account_Genius/Navigation/Count_Sources', array( $this, 'count_source' ) );
		add_filter( 'Account_Genius/Preview/Data', array( Reviews_Service::class, 'preview_data' ) );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ), 20 );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', fn() => __( 'Reviews', 'wc-account-genius' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render_fallback' ) );
		add_action( 'wp_loaded', array( $this, 'ensure_rewrite_rule' ), 100 );

		account_genius()?->container()->get( 'reviews' )->register_hooks();
	}

	/**
	 * Flush the rewrite rules when they lack the endpoint (the module was turned on, its slug changed,
	 * or the rules were rebuilt while it was off), at most once an hour so a site whose rules can't
	 * hold it never flushes on every request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function ensure_rewrite_rule(): void {
		$rules = get_option( 'rewrite_rules' );

		// Plain permalinks: no rules, endpoints work through the query string.
		if ( ! is_array( $rules ) || empty( $rules ) || get_transient( 'account_genius_reviews_flushed' ) ) {
			return;
		}

		$pattern = '/' . (string) get_option( self::SLUG_OPTION, self::ENDPOINT ) . '(/(.*))?/?$';

		foreach ( array_keys( $rules ) as $rule ) {
			if ( str_ends_with( (string) $rule, $pattern ) ) {
				return;
			}
		}

		set_transient( 'account_genius_reviews_flushed', 1, HOUR_IN_SECONDS );
		flush_rewrite_rules( false );
	}

	/**
	 * Routes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function routes(): array {
		return array( Reviews_List::class, Review_Create::class, Review_Skip::class );
	}

	/**
	 * Values the panel needs before the tab loads: the products waiting for a review (dashboard
	 * notice) and the newest order they come from (a new order shows a dismissed notice again).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $settings Module settings.
	 * @return array
	 */
	public function customer_config( array $settings ): array {
		$user_id = get_current_user_id();
		$pending = $user_id > 0 && ! empty( $settings['dashboard_notice'] ) ? account_genius()?->container()->get( 'reviews' )->pending( $user_id ) ?? array() : array();

		return array(
			'pending' => count( $pending ),
			'latest'  => (int) ( $pending[0]['order']['id'] ?? 0 ),
		);
	}

	/**
	 * The "Reviews" tab of the navigation, counting the products to review.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $endpoints Module endpoints.
	 * @return array
	 */
	public function navigation_endpoint( $endpoints ): array {
		$endpoints = (array) $endpoints;

		$endpoints[ self::ENDPOINT ] = array(
			'label'       => __( 'Reviews', 'wc-account-genius' ),
			'icon'        => 'star',
			'module'      => self::ID,
			'slug_option' => self::SLUG_OPTION,
			'count'       => self::ID,
		);

		return $endpoints;
	}

	/**
	 * Counter of the products to review.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $sources Counter sources.
	 * @return array
	 */
	public function count_source( $sources ): array {
		$sources = (array) $sources;

		$sources[ self::ID ] = array(
			'label'    => __( 'Products to review', 'wc-account-genius' ),
			'callback' => fn( int $user_id ) => account_genius()?->container()->get( 'reviews' )->count( $user_id ) ?? 0,
		);

		return $sources;
	}

	/**
	 * Query var of the endpoint (WooCommerce adds its rewrite endpoint).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ): array {
		$vars = (array) $vars;

		$vars[ self::ENDPOINT ] = (string) get_option( self::SLUG_OPTION, self::ENDPOINT );

		return $vars;
	}

	/**
	 * Menu item of the endpoint, before "Log out" (the tab editor orders it afterwards).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $items Menu items.
	 * @return array
	 */
	public function menu_items( $items ): array {
		$items  = (array) $items;
		$logout = $items['customer-logout'] ?? null;

		unset( $items['customer-logout'] );

		$items[ self::ENDPOINT ] = $items[ self::ENDPOINT ] ?? __( 'Reviews', 'wc-account-genius' );

		if ( null !== $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}

	/**
	 * Without the panel (or for a theme that renders My Account itself): the products to review as
	 * links to their review forms.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function render_fallback(): void {
		$pending = account_genius()?->container()->get( 'reviews' )->pending( get_current_user_id() ) ?? array();

		if ( empty( $pending ) ) {
			echo '<p>' . esc_html__( 'There is nothing to review right now.', 'wc-account-genius' ) . '</p>';

			return;
		}

		echo '<ul class="account-genius-reviews">';

		foreach ( $pending as $item ) {
			echo '<li>';

			if ( '' !== $item['url'] ) {
				printf( '<a href="%s">%s</a>', esc_url( $item['url'] . '#reviews' ), esc_html( $item['name'] ) );
			} else {
				echo esc_html( $item['name'] );
			}

			echo '</li>';
		}

		echo '</ul>';
	}
}
