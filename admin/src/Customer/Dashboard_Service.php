<?php

namespace MeuMouse\Account_Genius\Customer;

use MeuMouse\Account_Genius\Modules\Dashboard\Dashboard_Module;
use MeuMouse\Account_Genius\Settings\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Data of the dashboard widgets: order statistics and recent orders.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Dashboard_Service {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Orders_Service $orders Orders.
	 * @param Repository     $settings Settings.
	 */
	public function __construct( private Orders_Service $orders, private Repository $settings ) {}

	/**
	 * Widget data.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return array{stats: array, recent_orders: array[]}
	 */
	public function get( int $user_id ): array {
		$recent = (int) $this->settings->get( Dashboard_Module::ID, 'recent_orders', 3 );

		return array(
			'stats'         => array(
				'orders'      => (int) wc_get_customer_order_count( $user_id ),
				'total_spent' => Formatter::money( (float) wc_get_customer_total_spent( $user_id ) ),
				'downloads'   => count( wc_get_customer_available_downloads( $user_id ) ),
			),
			'recent_orders' => $this->orders->list( $user_id, 1, max( 1, $recent ) )['items'],
		);
	}
}
