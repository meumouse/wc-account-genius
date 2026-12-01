<?php

namespace MeuMouse\Account_Genius\Modules\Order_Statuses;

use MeuMouse\Account_Genius\Customer\Order_Statuses;
use MeuMouse\Account_Genius\Modules\Abstract_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Order statuses in the panel: the merchant chooses, for each status (WooCommerce's and those of
 * plugins), its badge tone and icon, the tab of the order list it belongs to and, for statuses of
 * plugins, whether it is a step of the order progress. Turned off, the defaults apply
 * (`Customer\Order_Statuses`).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Order_Statuses
 * @author MeuMouse.com
 */
class Order_Statuses_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'order_statuses';

	/**
	 * Module id.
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
		return __( 'Order statuses', 'wc-account-genius' );
	}

	/**
	 * Description on the Features screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Choose how each order status shows in the panel: color, icon, tab of the order list and, for statuses added by plugins (shipped, delivered…), a step of the order progress.', 'wc-account-genius' );
	}

	/**
	 * Icon on the Features screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'truck';
	}

	/**
	 * On by default: without choices it only applies the defaults.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function default_enabled(): bool {
		return true;
	}

	/**
	 * One group of fields per status.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		if ( ! function_exists( 'wc_get_order_statuses' ) || ! account_genius() ) {
			return array();
		}

		$registry = account_genius()->container()->get( 'customer.statuses' );
		$groups   = array(
			'open'      => __( 'In progress', 'wc-account-genius' ),
			'completed' => __( 'Completed', 'wc-account-genius' ),
			'closed'    => __( 'Cancelled', 'wc-account-genius' ),
		);
		$tones    = array(
			'neutral' => __( 'Neutral', 'wc-account-genius' ),
			'info'    => __( 'Information', 'wc-account-genius' ),
			'success' => __( 'Success', 'wc-account-genius' ),
			'warning' => __( 'Warning', 'wc-account-genius' ),
			'danger'  => __( 'Danger', 'wc-account-genius' ),
		);
		$after    = array(
			'paid'       => __( 'After "Payment confirmed"', 'wc-account-genius' ),
			'processing' => __( 'After "Being prepared"', 'wc-account-genius' ),
		);
		$statuses = array();

		foreach ( wc_get_order_statuses() as $key => $label ) {
			$key = str_starts_with( (string) $key, 'wc-' ) ? substr( (string) $key, 3 ) : (string) $key;

			if ( 'checkout-draft' === $key ) {
				continue;
			}

			$defaults = $registry->defaults( $key );
			$fields   = array(
				array( 'key' => 'group', 'type' => 'select', 'label' => __( 'Order list tab', 'wc-account-genius' ), 'options' => $groups, 'default' => $defaults['group'] ),
				array( 'key' => 'tone', 'type' => 'select', 'label' => __( 'Badge color', 'wc-account-genius' ), 'options' => $tones, 'default' => $defaults['tone'] ),
				array( 'key' => 'icon', 'type' => 'icon', 'label' => __( 'Icon', 'wc-account-genius' ), 'default' => $defaults['icon'] ),
			);

			if ( ! Order_Statuses::is_core( $key ) ) {
				$fields[] = array( 'key' => 'stopped', 'type' => 'toggle', 'label' => __( 'Ends the order progress (like "Cancelled")', 'wc-account-genius' ), 'default' => false );
				$fields[] = array( 'key' => 'step', 'type' => 'toggle', 'label' => __( 'Show as a step of the order progress', 'wc-account-genius' ), 'default' => false );
				$fields[] = array( 'key' => 'step_after', 'type' => 'select', 'label' => __( 'Position of the step', 'wc-account-genius' ), 'options' => $after, 'default' => 'processing', 'depends_on' => array( 'step' => true ) );
				$fields[] = array( 'key' => 'step_label', 'type' => 'text', 'label' => __( 'Step name', 'wc-account-genius' ), 'placeholder' => (string) $label, 'default' => '', 'depends_on' => array( 'step' => true ) );
			}

			$statuses[] = array(
				'key'    => Order_Statuses::field_key( $key ),
				'type'   => 'object',
				'label'  => (string) $label,
				'fields' => $fields,
			);
		}

		return array(
			array(
				'key'         => 'statuses',
				'type'        => 'object',
				'label'       => __( 'Statuses', 'wc-account-genius' ),
				'description' => __( 'Statuses added by plugins show up here once those plugins are active.', 'wc-account-genius' ),
				'fields'      => $statuses,
			),
		);
	}
}
