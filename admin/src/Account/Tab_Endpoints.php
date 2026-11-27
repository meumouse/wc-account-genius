<?php

namespace MeuMouse\Account_Genius\Account;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the navigation tabs real My Account endpoints for WordPress and WooCommerce:
 * - content tabs get a rewrite endpoint and a WooCommerce query var (so their URL resolves to the
 *   account page and `is_wc_endpoint_url()` knows them), and render their content through
 *   `woocommerce_account_{slug}_endpoint` (WooCommerce templates and the server renderer);
 * - the WooCommerce account menu follows the tabs (order, labels, hidden tabs), so themes and
 *   plugins that read it agree with the panel.
 *
 * Rewrite rules are flushed once after the tabs change (`account_genius_flush_rewrites`).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Account
 * @author MeuMouse.com
 */
class Tab_Endpoints {

	/**
	 * Option set when the rewrite rules need a flush.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const FLUSH_OPTION = 'account_genius_flush_rewrites';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Tab_Repository $tabs Tabs.
	 */
	public function __construct( private Tab_Repository $tabs ) {}

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'add_endpoints' ), 20 );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ), 999 );
		add_filter( 'woocommerce_get_endpoint_url', array( $this, 'link_url' ), 10, 2 );
		add_action( 'wp_loaded', array( $this, 'maybe_flush' ), 99 );
	}

	/**
	 * Enabled content tabs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function content_tabs(): array {
		return array_values( array_filter( $this->tabs->display(), fn( $tab ) => in_array( $tab['type'], array( 'content', 'sections' ), true ) && $tab['enabled'] ) );
	}

	/**
	 * Add a rewrite endpoint and the content renderer for each content tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function add_endpoints(): void {
		foreach ( $this->content_tabs() as $tab ) {
			add_rewrite_endpoint( $tab['id'], EP_ROOT | EP_PAGES );

			add_action( 'woocommerce_account_' . $tab['id'] . '_endpoint', function() use ( $tab ) {
				echo self::render_content( $tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized when saved (wp_kses_post without unfiltered_html), shortcodes rendered here.
			} );

			add_filter( 'woocommerce_endpoint_' . $tab['id'] . '_title', fn() => $tab['label'] );
		}
	}

	/**
	 * HTML of a content tab: shortcodes run, paragraphs added.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Content tab.
	 * @return string
	 */
	public static function render_content( array $tab ): string {
		/**
		 * Filter the HTML of a content tab.
		 *
		 * @since 3.0.0
		 * @param string $html Rendered content.
		 * @param array  $tab Tab.
		 */
		return (string) apply_filters( 'Account_Genius/Tabs/Content', do_shortcode( wpautop( (string) $tab['content'] ) ), $tab );
	}

	/**
	 * WooCommerce query vars for the content tabs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ): array {
		$vars = (array) $vars;

		foreach ( $this->content_tabs() as $tab ) {
			$vars[ $tab['id'] ] = $tab['id'];
		}

		return $vars;
	}

	/**
	 * Order, label and hide the WooCommerce account menu items following the tabs. Items added by
	 * other plugins that have no tab yet keep their place at the end.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $items Menu key => label.
	 * @return array
	 */
	public function menu_items( $items ): array {
		$items  = (array) $items;
		$sorted = array();

		foreach ( $this->tabs->display() as $tab ) {
			$key = 'endpoint' === $tab['type'] ? $tab['endpoint'] : $tab['id'];

			if ( ! $tab['enabled'] ) {
				unset( $items[ $key ] );
				continue;
			}

			if ( 'endpoint' !== $tab['type'] || isset( $items[ $key ] ) ) {
				$sorted[ $key ] = '' !== $tab['label'] ? $tab['label'] : ( $items[ $key ] ?? $key );
				unset( $items[ $key ] );
			}
		}

		return $sorted + $items;
	}

	/**
	 * Link tabs in the WooCommerce menu point at their URL.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $url Endpoint URL.
	 * @param string $endpoint Endpoint (menu key).
	 * @return string
	 */
	public function link_url( $url, $endpoint ): string {
		foreach ( $this->tabs->display() as $tab ) {
			if ( 'link' === $tab['type'] && $tab['id'] === $endpoint ) {
				return $tab['url'];
			}
		}

		return (string) $url;
	}

	/**
	 * Flush the rewrite rules once after the tabs changed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function maybe_flush(): void {
		if ( get_option( self::FLUSH_OPTION ) ) {
			delete_option( self::FLUSH_OPTION );
			flush_rewrite_rules( false );
		}
	}
}
