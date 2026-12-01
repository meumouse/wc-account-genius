<?php

namespace MeuMouse\Account_Genius\Frontend;

use MeuMouse\Account_Genius\Appearance\Site_Brand;
use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Customer\Notices;
use MeuMouse\Account_Genius\Customer\Phone;
use MeuMouse\Account_Genius\Icons\Icon_Ref;
use MeuMouse\Account_Genius\Modules\Avatar\Avatar_Module;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Everything the customer panel needs to render its first screen: the user, the navigation they may
 * see, public settings of the active modules, layout, icon data, queued notices and store URLs.
 * Printed inline with the panel script and served by GET /customer/bootstrap.
 *
 * Navigation items carry a renderer:
 * - vue:    a panel view (WooCommerce core endpoints, content tabs);
 * - server: a full page load where PHP renders the endpoint (endpoints added by other plugins);
 * - link:   an external URL.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Boot_Payload {

	/**
	 * Endpoints the panel renders with its own views.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const VUE_ENDPOINTS = array( 'dashboard', 'orders', 'downloads', 'edit-address', 'payment-methods', 'edit-account', 'customer-logout' );

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 */
	public function __construct( private Container $container ) {}

	/**
	 * Build the payload for the current user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function build(): array {
		$user       = wp_get_current_user();
		$logged_in  = $user->exists();
		$navigation = $logged_in ? $this->navigation( $user ) : array();
		$modules    = $this->modules();
		$icon_refs  = array_column( $navigation, 'icon' );

		foreach ( (array) ( $modules['dashboard']['shortcuts'] ?? array() ) as $shortcut ) {
			$icon_refs[] = $shortcut['icon'] ?? array();
		}

		// Marks of the sign-in providers (brand logos of social login plugins).
		$providers = $this->container->get( 'auth.providers' );
		$icon_refs = array_merge( $icon_refs, $providers->icon_refs() );

		// Icons of the order statuses (badges of the order list and view).
		$statuses = $logged_in ? $this->container->get( 'customer.statuses' ) : null;

		foreach ( $statuses ? $statuses->all() : array() as $status ) {
			$icon_refs[] = $status['icon'];
		}

		/**
		 * Filter the icons sent with the panel (runtime icons are never bundled: brand logos, icons a
		 * module shows). Each is an icon reference, e.g. `array( 'source' => 'boxicons', 'name' =>
		 * 'whatsapp', 'pack' => 'brands' )`.
		 *
		 * @since 3.0.0
		 * @param array $icon_refs Icon references.
		 * @param array $modules   Public data of the active modules.
		 */
		$icon_refs = (array) apply_filters( 'Account_Genius/Customer/Icon_Refs', $icon_refs, $modules );

		$preview = Preview::is_active();
		$layout  = $this->container->get( 'appearance' )->layout();
		$brand   = array_merge( array( 'name' => '', 'tagline' => '', 'logo' => '', 'icon' => '' ), Site_Brand::get() );

		$payload = array(
			'user'         => $logged_in ? ( $preview ? $this->container->get( 'preview.data' )->get()['user'] : $this->user( $user ) ) : null,
			'navigation'   => $navigation,
			'endpoints'    => $this->endpoints(),
			'modules'      => (object) $modules,
			'layout'       => $layout,
			'icons'        => (object) $this->container->get( 'icons.resolver' )->resolve( array_filter( $icon_refs ) ),
			// The preview may switch to the guest screens.
			'auth'         => $logged_in && ! $preview ? null : $this->container->get( 'auth' )->settings(),
			'reset'        => $logged_in ? null : $this->reset_link(),
			'notices'      => $preview ? array() : array_merge( Notices::from_url(), Notices::take_all() ),
			// The brand comes from the site settings (title, tagline, logo, icon) unless the layout overrides it.
			'store'        => array(
				'name'       => $brand['name'],
				'tagline'    => $brand['tagline'],
				'logo'       => $this->logo( $brand ),
				'icon'       => $brand['icon'],
				'auth_image' => $this->auth_image(),
				'country'    => Phone::store_country(),
			),
			'cart'         => $this->cart(),
			'ui'           => $this->ui( $logged_in ? $user->ID : 0, $layout, $preview ),
			// Tabs of the order list (statuses grouped by Customer\Order_Statuses).
			'order_groups' => $statuses ? $statuses->groups() : array(),
			// Ways to sign in other than the password (Auth\Providers), for the sign-in screens.
			'auth_providers' => $logged_in && ! $preview ? array() : $providers->for_panel(),
			'urls'         => array(
				'home'    => home_url( '/' ),
				'shop'    => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' ),
				'cart'    => function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : '',
				'account' => Assets::account_url(),
			),
		);

		/**
		 * Filter the customer panel boot payload. Add-ons add their data here.
		 *
		 * @since 3.0.0
		 * @param array        $payload Payload.
		 * @param WP_User|null $user Current user, null for visitors.
		 */
		return (array) apply_filters( 'Account_Genius/Customer/Boot_Payload', $payload, $logged_in ? $user : null );
	}

	/**
	 * Manifests of the views drawn from the boot payload (the rest come with their REST answer): the
	 * shell and, for customers, the dashboard, orders, downloads and addresses; the sign-in screen for
	 * visitors (and in the preview, which may switch to it). Also the screens and dashboard widgets
	 * add-ons describe in PHP: `screens` (id and endpoint, for the router) and `widgets` (id and default
	 * size; their nodes come with GET /customer/dashboard).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id Customer, 0 for visitors.
	 * @param array $layout Layout options.
	 * @param bool  $preview Appearance preview.
	 * @return array{version: int, views: object, screens: array[], widgets: object}
	 */
	private function ui( int $user_id, array $layout, bool $preview ): array {
		$views   = $this->container->get( 'ui.views' );
		$context = array( 'user_id' => $user_id, 'preview' => $preview );
		$list    = array( 'shell' => $context );

		if ( $user_id > 0 ) {
			$list['dashboard'] = $context + array( 'widgets' => array_values( (array) ( $layout['dashboard_widgets'] ?? array() ) ) );
			$list['orders']    = $context;
			$list['downloads'] = $context;
			$list['addresses'] = $context;
		}

		if ( 0 === $user_id || $preview ) {
			$list['login'] = $context;
		}

		$payloads = array();

		foreach ( $list as $view => $view_context ) {
			$payloads[ $view ] = $views->payload( $view, $view_context );
		}

		$screens = array();
		$user    = $user_id > 0 ? get_userdata( $user_id ) : false;

		if ( $user ) {
			foreach ( $this->container->get( 'ui.screens' )->all() as $screen ) {
				if ( $this->container->get( 'ui.screens' )->visible( $screen, $user ) ) {
					$screens[] = array( 'id' => $screen['id'], 'endpoint' => $screen['endpoint'] );
				}
			}
		}

		return array(
			'version' => 1,
			'views'   => (object) array_filter( $payloads ),
			'screens' => $screens,
			'widgets' => (object) ( $user_id > 0 ? $this->container->get( 'ui.widgets' )->sizes() : array() ),
		);
	}

	/**
	 * The current user.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_User $user User.
	 * @return array
	 */
	public function user( WP_User $user ): array {
		$modules = $this->container->get( 'modules' );
		$avatar  = $modules->is_active( Avatar_Module::ID ) ? $this->container->get( 'avatar' )->url( $user->ID, 192 ) : '';

		return array(
			'id'           => $user->ID,
			'display_name' => $user->display_name,
			'first_name'   => (string) $user->first_name,
			'last_name'    => (string) $user->last_name,
			'email'        => $user->user_email,
			'avatar'       => '' !== $avatar ? $avatar : (string) get_avatar_url( $user->ID, array( 'size' => 192 ) ),
			'has_avatar'   => '' !== $avatar,
		);
	}

	/**
	 * Tabs the user may see, with their path relative to the My Account page and their renderer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_User $user User.
	 * @return array[]
	 */
	public function navigation( WP_User $user ): array {
		$endpoints = $this->container->get( 'endpoints' );
		$available = $endpoints->all();
		$items     = array();
		$tabs      = $this->container->get( 'tabs' )->display();
		$covered   = array();
		$counts    = $this->container->get( 'navigation.counts' );
		$group     = '';

		foreach ( $tabs as $tab ) {
			$covered[ $tab['id'] ] = true;

			if ( 'endpoint' === $tab['type'] ) {
				$covered[ $tab['endpoint'] ] = true;
			}

			if ( 'heading' === $tab['type'] ) {
				// A hidden heading merges its tabs into the previous group.
				if ( $tab['enabled'] ) {
					$group = $tab['label'];
				}

				continue;
			}

			if ( ! $tab['enabled'] || ( ! empty( $tab['roles'] ) && ! array_intersect( $tab['roles'], (array) $user->roles ) ) || ! $counts->matches( (string) ( $tab['condition'] ?? '' ), $user ) ) {
				continue;
			}

			$item = array(
				'id'        => $tab['id'],
				'label'     => $tab['label'],
				'icon'      => Icon_Ref::sanitize( $tab['icon'] ),
				'css_class' => $tab['css_class'],
				'path'      => '',
				'url'       => '',
				'new_tab'   => false,
				'renderer'  => 'vue',
				'group'     => $group,
				'parent'    => (string) ( $tab['parent'] ?? '' ),
				'badge'     => (string) ( $tab['badge'] ?? '' ),
				'count'     => (string) ( $tab['count'] ?? '' ),
				'highlight' => ! empty( $tab['highlight'] ),
			);

			if ( 'link' === $tab['type'] ) {
				$item['url']      = $tab['url'];
				$item['new_tab']  = $tab['new_tab'];
				$item['renderer'] = 'link';
			} elseif ( 'content' === $tab['type'] || 'sections' === $tab['type'] ) {
				$item['path'] = $tab['id'];
			} else {
				// Third-party endpoints that no longer exist (plugin deactivated) are left out.
				if ( ! isset( $available[ $tab['endpoint'] ] ) ) {
					continue;
				}

				$item['path']     = $endpoints->slug( $tab['endpoint'] );
				$item['endpoint'] = $tab['endpoint'];
				$item['renderer'] = in_array( $tab['endpoint'], $this->vue_endpoints(), true ) ? 'vue' : 'server';
			}

			$items[] = $item;
		}

		// Endpoints other plugins added after the navigation was saved show up (before "Log out") until
		// the merchant places them on the Navigation screen.
		$extra = array();

		foreach ( $available as $key => $endpoint ) {
			if ( isset( $covered[ $key ] ) || $endpoint['native'] ) {
				continue;
			}

			$extra[] = array(
				'id'        => $key,
				'label'     => $endpoint['label'],
				'icon'      => array(),
				'css_class' => '',
				'path'      => $endpoint['slug'],
				'url'       => '',
				'new_tab'   => false,
				'renderer'  => in_array( $key, $this->vue_endpoints(), true ) ? 'vue' : 'server',
				'endpoint'  => $key,
				'group'     => '',
				'parent'    => '',
				'badge'     => '',
				'count'     => '',
				'highlight' => false,
			);
		}

		$position = count( $items );

		foreach ( $items as $index => $item ) {
			if ( 'customer-logout' === ( $item['endpoint'] ?? '' ) ) {
				$position = $index;
			}
		}

		// Extra endpoints join the group of the item they land after.
		$extra_group = $position > 0 ? $items[ $position - 1 ]['group'] : '';
		$extra       = array_map( fn( $item ) => array_merge( $item, array( 'group' => $extra_group ) ), $extra );

		array_splice( $items, $position, 0, $extra );

		// Children of a parent the user can't see move up to the top level; parents keep their group.
		$visible = array_column( $items, 'id', 'id' );

		foreach ( $items as $index => $item ) {
			if ( '' !== $item['parent'] && ! isset( $visible[ $item['parent'] ] ) ) {
				$items[ $index ]['parent'] = '';
			}
		}

		/**
		 * Filter the navigation of the customer panel for a user.
		 *
		 * @since 3.0.0
		 * @param array[] $items Navigation items.
		 * @param WP_User $user User.
		 */
		return (array) apply_filters( 'Account_Genius/Customer/Navigation', $items, $user );
	}

	/**
	 * Endpoints the panel renders in Vue (the others are rendered by PHP: `server`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function vue_endpoints(): array {
		/**
		 * Filter the endpoints the panel renders itself. Integrations and add-ons that register a Vue
		 * view for an endpoint add it here.
		 *
		 * @since 3.0.0
		 * @param string[] $endpoints Endpoint keys.
		 */
		return array_values( (array) apply_filters( 'Account_Genius/Customer/Vue_Endpoints', self::VUE_ENDPOINTS ) );
	}

	/**
	 * URL slugs of the WooCommerce endpoints the panel routes (customizable in WooCommerce).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	private function endpoints(): array {
		$endpoints = $this->container->get( 'endpoints' );
		$slugs     = array();

		$keys = array( 'orders', 'view-order', 'downloads', 'edit-address', 'payment-methods', 'add-payment-method', 'edit-account', 'customer-logout', 'lost-password' );

		/**
		 * Filter the endpoints whose URL slug the panel needs (its own routes are built from them).
		 *
		 * @since 3.0.0
		 * @param string[] $keys Endpoint keys (query vars).
		 */
		foreach ( (array) apply_filters( 'Account_Genius/Customer/Endpoint_Keys', $keys ) as $key ) {
			$slugs[ $key ] = $endpoints->slug( $key );
		}

		return $slugs;
	}

	/**
	 * Public settings and computed values of the active modules.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	private function modules(): array {
		$settings = $this->container->get( 'settings' );
		$modules  = array();

		foreach ( $this->container->get( 'modules' )->active() as $id => $module ) {
			$modules[ $id ] = array_merge( $settings->public_values( $id ), $module->customer_config( $settings->all( $id ) ) );
		}

		return $modules;
	}

	/**
	 * Password reset link the visitor followed. WooCommerce moves `?key=&login=` from the e-mail link
	 * into an HTTP-only cookie and redirects to `lost-password/?show-reset-form=true`; the reset form
	 * needs the pair back, as WooCommerce's own form gets it in hidden fields. The cookie holds
	 * `<user id>:<key>` (`<login>:<key>` before WooCommerce 5.x), so both are tried.
	 *
	 * @since 3.0.0
	 * @version 3.0.2
	 * @return array{login: string, key: string, valid: bool}|null
	 */
	private function reset_link(): ?array {
		$cookie = 'wp-resetpass-' . COOKIEHASH;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by WooCommerce's redirect.
		if ( ! isset( $_GET['show-reset-form'], $_COOKIE[ $cookie ] ) ) {
			return null;
		}

		$value          = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) );
		[ $user, $key ] = array_pad( explode( ':', $value, 2 ), 2, '' );
		$candidates     = array();

		if ( ctype_digit( $user ) ) {
			$by_id = get_userdata( (int) $user );

			if ( $by_id instanceof WP_User ) {
				$candidates[] = $by_id->user_login;
			}
		}

		$candidates[] = $user;

		foreach ( array_unique( $candidates ) as $login ) {
			if ( '' !== $key && check_password_reset_key( $key, $login ) instanceof WP_User ) {
				return array(
					'login' => $login,
					'key'   => $key,
					'valid' => true,
				);
			}
		}

		return array(
			'login' => '',
			'key'   => '',
			'valid' => false,
		);
	}

	/**
	 * Items in the cart (the top bar shows the count next to the cart link).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{count: int}
	 */
	private function cart(): array {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;

		return array( 'count' => $cart ? (int) $cart->get_cart_contents_count() : 0 );
	}

	/**
	 * Image of the sign-in brand panel (layout option auth_image).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function auth_image(): string {
		$id  = (int) ( $this->container->get( 'appearance' )->layout()['auth_image'] ?? 0 );
		$url = $id > 0 ? wp_get_attachment_image_url( $id, 'large' ) : false;

		return $url ? (string) $url : '';
	}

	/**
	 * Canvas header logo URL, falling back to the site logo.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $brand Site brand (Appearance\Site_Brand::get()).
	 * @return string
	 */
	private function logo( array $brand ): string {
		$id  = (int) ( $this->container->get( 'appearance' )->layout()['canvas_logo'] ?? 0 );
		$url = $id > 0 ? wp_get_attachment_image_url( $id, 'medium' ) : false;

		return $url ? (string) $url : (string) ( $brand['logo'] ?? '' );
	}
}
