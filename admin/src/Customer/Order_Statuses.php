<?php

namespace MeuMouse\Account_Genius\Customer;

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use MeuMouse\Account_Genius\Modules\Order_Statuses\Order_Statuses_Module;
use MeuMouse\Account_Genius\Settings\Repository as Settings_Repository;
use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * How the panel presents each order status, those of WooCommerce and those plugins register
 * ("Shipped", "Delivered", "Awaiting pickup"): badge tone and icon, the tab of the order list it
 * belongs to, whether it is a step of the order progress (and after which one) and whether it ends
 * the progress. The merchant adjusts them in Features → Order statuses; plugins through
 * `Account_Genius/Orders/Statuses`.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Customer
 * @author MeuMouse.com
 */
class Order_Statuses {

	/**
	 * Meta key holding when an order entered each status (status => timestamp), for the dates of the
	 * progress steps.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const DATES_META = '_account_genius_status_dates';

	/**
	 * Tabs of the order list, in order.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const GROUPS = array( 'open', 'completed', 'closed' );

	/**
	 * Progress steps of the core, in order (the "paid" step has no status of its own).
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const CORE_STEPS = array( 'placed', 'paid', 'processing', 'completed' );

	/**
	 * Descriptors, once built.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $statuses = null;

	/**
	 * Create the registry.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Settings_Repository|null $settings Settings (the merchant's choices).
	 */
	public function __construct( private ?Settings_Repository $settings = null ) {}

	/**
	 * Record when an order enters a status.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_order_status_changed', array( $this, 'record_date' ), 10, 4 );
	}

	/**
	 * Remember the moment of a status change (the date of a custom progress step).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int           $order_id Order id.
	 * @param string        $from Previous status.
	 * @param string        $to New status.
	 * @param WC_Order|null $order Order.
	 * @return void
	 */
	public function record_date( $order_id, $from, $to, $order = null ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WooCommerce hook signature.
		$order = $order instanceof WC_Order ? $order : wc_get_order( (int) $order_id );

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$dates                 = (array) $order->get_meta( self::DATES_META );
		$dates[ (string) $to ] = time();

		$order->update_meta_data( self::DATES_META, $dates );
		$order->save_meta_data();
	}

	/**
	 * Every status shown in My Account: key (without "wc-") => `key`, `label`, `tone`, `icon`
	 * (icon reference), `group`, `step` (null, or `after` and `label`), `stopped`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function all(): array {
		if ( null !== $this->statuses ) {
			return $this->statuses;
		}

		$choices  = $this->choices();
		$statuses = array();

		foreach ( $this->woocommerce_statuses() as $key => $label ) {
			$status = array_merge( $this->defaults( $key ), array( 'key' => $key, 'label' => $label ) );
			$chosen = (array) ( $choices[ self::field_key( $key ) ] ?? array() );

			if ( array() !== $chosen ) {
				$status['group']   = in_array( $chosen['group'] ?? '', self::GROUPS, true ) ? $chosen['group'] : $status['group'];
				$status['tone']    = in_array( $chosen['tone'] ?? '', array( 'neutral', 'info', 'success', 'warning', 'danger' ), true ) ? $chosen['tone'] : $status['tone'];
				$status['stopped'] = isset( $chosen['stopped'] ) ? (bool) $chosen['stopped'] : $status['stopped'];

				if ( Icon_Ref::is_valid( $chosen['icon'] ?? null ) ) {
					$status['icon'] = Icon_Ref::sanitize( $chosen['icon'] );
				}

				if ( ! self::is_core( $key ) && isset( $chosen['step'] ) ) {
					$status['step'] = $chosen['step'] ? array(
						'after' => in_array( $chosen['step_after'] ?? '', self::CORE_STEPS, true ) ? $chosen['step_after'] : 'processing',
						'label' => '' !== (string) ( $chosen['step_label'] ?? '' ) ? (string) $chosen['step_label'] : $label,
					) : null;
				}
			}

			$statuses[ $key ] = $status;
		}

		/**
		 * Filter how the panel presents the order statuses (key without "wc-" => `label`, `tone`,
		 * `icon`, `group`: open, completed or closed (or a group of `Account_Genius/Orders/Status_Groups`),
		 * `step`: null or `array( 'after' => 'processing', 'label' => 'Shipped' )`, `stopped`).
		 *
		 * @since 3.0.0
		 * @param array $statuses Statuses.
		 */
		$filtered = (array) apply_filters( 'Account_Genius/Orders/Statuses', $statuses );

		$this->statuses = array_map(
			fn( $status ) => array_merge( array( 'tone' => 'neutral', 'icon' => array(), 'group' => 'open', 'step' => null, 'stopped' => false ), (array) $status ),
			array_filter( $filtered, 'is_array' )
		);

		return $this->statuses;
	}

	/**
	 * One status, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Status key (with or without "wc-").
	 * @return array|null
	 */
	public function get( string $key ): ?array {
		return $this->all()[ str_starts_with( $key, 'wc-' ) ? substr( $key, 3 ) : $key ] ?? null;
	}

	/**
	 * Tabs of the order list: `id`, `label` (empty for the core ones: the panel translates them) and
	 * the statuses they hold.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<int, array{id: string, label: string, statuses: string[]}>
	 */
	public function groups(): array {
		$groups = array_fill_keys( self::GROUPS, '' );

		/**
		 * Filter the tabs of the order list (after "All"): id => label. Core tabs: open (In progress),
		 * completed, closed (Cancelled); statuses join a tab through their `group`.
		 *
		 * @since 3.0.0
		 * @param array $groups Tab id => label ('' for the core ones).
		 */
		$groups = (array) apply_filters( 'Account_Genius/Orders/Status_Groups', $groups );
		$list   = array();

		foreach ( $groups as $id => $label ) {
			$id = sanitize_key( (string) $id );

			if ( '' === $id ) {
				continue;
			}

			$list[ $id ] = array(
				'id'       => $id,
				'label'    => (string) $label,
				'statuses' => array(),
			);
		}

		foreach ( $this->all() as $key => $status ) {
			if ( isset( $list[ $status['group'] ] ) ) {
				$list[ $status['group'] ]['statuses'][] = $key;
			}
		}

		return array_values( array_filter( $list, fn( $group ) => array() !== $group['statuses'] || '' === $group['label'] ) );
	}

	/**
	 * Statuses that are progress steps, in the order they are reached: core step => statuses after it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array[]>
	 */
	public function custom_steps(): array {
		$steps = array_fill_keys( self::CORE_STEPS, array() );

		foreach ( $this->all() as $key => $status ) {
			if ( is_array( $status['step'] ) && ! self::is_core( $key ) ) {
				$steps[ $status['step']['after'] ?? 'processing' ][] = array( 'key' => $key, 'label' => (string) ( $status['step']['label'] ?? $status['label'] ) );
			}
		}

		return $steps;
	}

	/**
	 * When an order entered a status (null when unknown).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @param string   $status Status key.
	 * @return int|null Timestamp.
	 */
	public function date( WC_Order $order, string $status ): ?int {
		$dates = (array) $order->get_meta( self::DATES_META );

		return isset( $dates[ $status ] ) ? (int) $dates[ $status ] : null;
	}

	/**
	 * Statuses of plugins (not WooCommerce's), for the settings screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Key => label.
	 */
	public function custom(): array {
		return array_filter( $this->woocommerce_statuses(), fn( $key ) => ! self::is_core( $key ), ARRAY_FILTER_USE_KEY );
	}

	/**
	 * Forget the built list (settings saved, tests).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function flush(): void {
		$this->statuses = null;
	}

	/**
	 * Settings key of a status (settings keys take letters, digits and underscores: `on-hold` → `on_hold`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Status key.
	 * @return string
	 */
	public static function field_key( string $key ): string {
		$field = preg_replace( '/[^a-z0-9_]/', '_', strtolower( $key ) );

		return substr( preg_match( '/^[a-z]/', $field ) ? $field : 's_' . $field, 0, 64 );
	}

	/**
	 * Whether a status is one of WooCommerce's.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Status key.
	 * @return bool
	 */
	public static function is_core( string $key ): bool {
		return in_array( $key, array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed', 'checkout-draft' ), true );
	}

	/**
	 * How a status is presented before the merchant and plugins change it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Status key.
	 * @return array
	 */
	public function defaults( string $key ): array {
		$core = array(
			'pending'    => array( 'open', 'warning', 'clock', false ),
			'on-hold'    => array( 'open', 'warning', 'pause-circle', false ),
			'processing' => array( 'open', 'info', 'package', false ),
			'failed'     => array( 'open', 'danger', 'x-circle', true ),
			'completed'  => array( 'completed', 'success', 'check-circle', false ),
			'cancelled'  => array( 'closed', 'danger', 'x-circle', true ),
			'refunded'   => array( 'closed', 'neutral', 'undo', true ),
		);

		// Statuses of plugins are usually between "processing" and "completed" (shipped, delivered).
		[ $group, $tone, $icon, $stopped ] = $core[ $key ] ?? array( 'open', Formatter::STATUS_TONES[ $key ] ?? 'info', 'truck', false );

		return array(
			'group'   => $group,
			'tone'    => $tone,
			'icon'    => Icon_Ref::boxicons( $icon ),
			'step'    => null,
			'stopped' => $stopped,
		);
	}

	/**
	 * Statuses shown in My Account (key without "wc-" => label); the checkout draft never is.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	private function woocommerce_statuses(): array {
		$statuses = array();

		foreach ( (array) wc_get_order_statuses() as $key => $label ) {
			$key = str_starts_with( (string) $key, 'wc-' ) ? substr( (string) $key, 3 ) : (string) $key;

			if ( 'checkout-draft' !== $key ) {
				$statuses[ $key ] = (string) $label;
			}
		}

		return $statuses;
	}

	/**
	 * The merchant's choices (module `order_statuses`, when active).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	private function choices(): array {
		if ( null === $this->settings || ! account_genius() || ! account_genius()->container()->get( 'modules' )->is_active( Order_Statuses_Module::ID ) ) {
			return array();
		}

		$choices = (array) $this->settings->get( Order_Statuses_Module::ID, 'statuses', array() );

		return array_filter( $choices, 'is_array' );
	}
}
