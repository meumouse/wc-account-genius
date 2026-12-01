<?php

namespace MeuMouse\Account_Genius\Modules\Subscriptions;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Modules\Abstract_Module;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Payment_Method_Subscriptions;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Subscription_Auto_Renew;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Subscription_Get;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Subscriptions_List;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Subscriptions in the panel: the subscriptions list and detail render in Vue (instead
 * of the HTML of the plugin), with everything its My Account pages offer: the actions (cancel,
 * suspend, reactivate, resubscribe, renew early, change payment method or address) as links it
 * processes itself, the auto-renew toggle, switching and removing items, dates, notes, downloads,
 * related orders and gifts. Elsewhere in the panel (Panel_Integration): the subscriptions of an
 * order, addresses and saved cards that update the subscriptions, notifications and search. On the
 * Navigation screen, the "Subscriptions" tab is edited like the WooCommerce ones (URL slug included).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Subscriptions
 * @author MeuMouse.com
 */
class Subscriptions_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'subscriptions';

	/**
	 * Endpoints the panel renders.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const ENDPOINTS = array( 'subscriptions', 'view-subscription' );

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
	 * Label.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function label(): string {
		return __( 'Subscriptions', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Show WooCommerce Subscriptions in the panel design, with every action the customer can take.', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'refresh-cw';
	}

	/**
	 * Requirements.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function requirements(): array {
		return array( 'woocommerce-subscriptions' );
	}

	/**
	 * On by default when Subscriptions is active.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function default_enabled(): bool {
		return true;
	}

	/**
	 * Register the service.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set( 'customer.subscriptions', fn( Container $c ) => new Subscriptions_Service( $c->get( 'customer.orders' ) ) );
		$container->set( 'subscriptions.panel', fn( Container $c ) => new Panel_Integration( $c->get( 'customer.subscriptions' ), $c->get( 'customer.payment_methods' ) ) );
	}

	/**
	 * Route the Subscriptions endpoints to the panel views.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {
		$endpoints = fn( $keys ) => array_values( array_unique( array_merge( (array) $keys, self::ENDPOINTS ) ) );

		add_filter( 'Account_Genius/Customer/Vue_Endpoints', $endpoints );
		add_filter( 'Account_Genius/Customer/Endpoint_Keys', $endpoints );
		add_filter( 'Account_Genius/Preview/Data', array( Subscriptions_Service::class, 'preview_data' ) );
		add_filter( 'Account_Genius/Tabs/Module_Endpoints', array( $this, 'navigation_endpoint' ) );

		account_genius()?->container()->get( 'subscriptions.panel' )->register_hooks();
	}

	/**
	 * The "Subscriptions" tab of the navigation: edited on the Navigation screen like the WooCommerce
	 * tabs, its URL slug saved where Subscriptions keeps it (Advanced → Account endpoints).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $endpoints Module endpoints.
	 * @return array
	 */
	public function navigation_endpoint( $endpoints ): array {
		$endpoints = (array) $endpoints;

		$endpoints['subscriptions'] = array(
			'label'       => __( 'Subscriptions', 'wc-account-genius' ),
			'icon'        => 'refresh-cw',
			'module'      => self::ID,
			'slug_option' => 'woocommerce_myaccount_subscriptions_endpoint',
		);

		return $endpoints;
	}

	/**
	 * Routes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function routes(): array {
		return array( Subscriptions_List::class, Subscription_Get::class, Subscription_Auto_Renew::class, Payment_Method_Subscriptions::class );
	}
}
