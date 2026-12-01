<?php

namespace MeuMouse\Account_Genius\Account;

use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Counters and visibility conditions of the navigation tabs.
 *
 * A tab may show a counter (`count`: orders, downloads…) and may depend on a condition (`condition`:
 * "has orders", "has subscriptions"…). Counters reach the panel through GET /customer/navigation/counts
 * after the first render, so they never slow the page down; conditions run when the navigation is built.
 * Values are memoized for the request: a counter and a condition often read the same data.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Account
 * @author MeuMouse.com
 */
class Navigation_Counts {

	/**
	 * Values computed in this request, keyed by "<user id>:<source>".
	 *
	 * @since 3.0.0
	 * @var array<string, int>
	 */
	private array $memo = array();

	/**
	 * Counter sources.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{label: string, callback: callable}> Source key => label and `callback( int $user_id ): int`.
	 */
	public function sources(): array {
		$sources = array(
			'orders'         => array(
				'label'    => __( 'Orders', 'wc-account-genius' ),
				'callback' => fn( int $user_id ) => (int) wc_get_customer_order_count( $user_id ),
			),
			'pending_orders' => array(
				'label'    => __( 'Orders awaiting payment', 'wc-account-genius' ),
				'callback' => array( $this, 'pending_orders' ),
			),
			'downloads'      => array(
				'label'    => __( 'Downloads', 'wc-account-genius' ),
				'callback' => fn( int $user_id ) => count( wc_get_customer_available_downloads( $user_id ) ),
			),
		);

		if ( function_exists( 'wcs_get_users_subscriptions' ) ) {
			$sources['subscriptions'] = array(
				'label'    => __( 'Active subscriptions', 'wc-account-genius' ),
				'callback' => array( $this, 'active_subscriptions' ),
			);
		}

		/**
		 * Filter the counter sources of the navigation tabs. Add-ons add theirs:
		 * `$sources['points'] = array( 'label' => 'Points', 'callback' => fn( $user_id ) => 120 );`
		 *
		 * @since 3.0.0
		 * @param array $sources Source key => array( label, callback( int $user_id ): int ).
		 */
		return (array) apply_filters( 'Account_Genius/Navigation/Count_Sources', $sources );
	}

	/**
	 * Visibility conditions.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{label: string, callback: callable}> Condition key => label and `callback( WP_User $user ): bool`.
	 */
	public function conditions(): array {
		$conditions = array(
			'has_orders'    => array(
				'label'    => __( 'Customers with orders', 'wc-account-genius' ),
				'callback' => fn( WP_User $user ) => $this->value( 'orders', $user->ID ) > 0,
			),
			'no_orders'     => array(
				'label'    => __( 'Customers without orders', 'wc-account-genius' ),
				'callback' => fn( WP_User $user ) => 0 === $this->value( 'orders', $user->ID ),
			),
			'has_downloads' => array(
				'label'    => __( 'Customers with downloads', 'wc-account-genius' ),
				'callback' => fn( WP_User $user ) => $this->value( 'downloads', $user->ID ) > 0,
			),
		);

		if ( function_exists( 'wcs_get_users_subscriptions' ) ) {
			$conditions['has_subscriptions'] = array(
				'label'    => __( 'Customers with an active subscription', 'wc-account-genius' ),
				'callback' => fn( WP_User $user ) => $this->value( 'subscriptions', $user->ID ) > 0,
			);
		}

		/**
		 * Filter the visibility conditions of the navigation tabs.
		 *
		 * @since 3.0.0
		 * @param array $conditions Condition key => array( label, callback( WP_User $user ): bool ).
		 */
		return (array) apply_filters( 'Account_Genius/Navigation/Conditions', $conditions );
	}

	/**
	 * Whether a user meets a condition. Unknown conditions (an add-on was deactivated) pass.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string  $condition Condition key; empty for none.
	 * @param WP_User $user User.
	 * @return bool
	 */
	public function matches( string $condition, WP_User $user ): bool {
		if ( '' === $condition ) {
			return true;
		}

		$conditions = $this->conditions();

		if ( ! isset( $conditions[ $condition ] ) || ! is_callable( $conditions[ $condition ]['callback'] ) ) {
			return true;
		}

		return (bool) call_user_func( $conditions[ $condition ]['callback'], $user );
	}

	/**
	 * Values of the given counter sources for a user (unknown sources are left out).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int      $user_id User ID.
	 * @param string[] $keys Source keys.
	 * @return array<string, int>
	 */
	public function counts( int $user_id, array $keys ): array {
		$counts  = array();
		$sources = $this->sources();

		foreach ( array_unique( $keys ) as $key ) {
			if ( isset( $sources[ $key ] ) ) {
				$counts[ $key ] = $this->value( $key, $user_id, $sources );
			}
		}

		return $counts;
	}

	/**
	 * Options for the admin (key => label) of the sources and the conditions.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{count_sources: array[], conditions: array[]}
	 */
	public function options(): array {
		$map = fn( array $items ) => array_values( array_map( fn( $key, $item ) => array( 'value' => (string) $key, 'label' => (string) ( $item['label'] ?? $key ) ), array_keys( $items ), $items ) );

		return array(
			'count_sources' => $map( $this->sources() ),
			'conditions'    => $map( $this->conditions() ),
		);
	}

	/**
	 * Memoized value of a source.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string     $key Source key.
	 * @param int        $user_id User ID.
	 * @param array|null $sources Sources (computed when null).
	 * @return int
	 */
	private function value( string $key, int $user_id, ?array $sources = null ): int {
		$memo = $user_id . ':' . $key;

		if ( ! isset( $this->memo[ $memo ] ) ) {
			$sources = $sources ?? $this->sources();
			$source  = $sources[ $key ]['callback'] ?? null;

			$this->memo[ $memo ] = is_callable( $source ) ? max( 0, (int) call_user_func( $source, $user_id ) ) : 0;
		}

		return $this->memo[ $memo ];
	}

	/**
	 * Orders waiting for the customer to pay (pending or failed).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return int
	 */
	public function pending_orders( int $user_id ): int {
		$result = wc_get_orders( array(
			'customer_id' => $user_id,
			'status'      => array( 'wc-pending', 'wc-failed' ),
			'limit'       => 1,
			'paginate'    => true,
			'return'      => 'ids',
		) );

		return is_object( $result ) ? (int) $result->total : 0;
	}

	/**
	 * Active subscriptions (WooCommerce Subscriptions).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User ID.
	 * @return int
	 */
	public function active_subscriptions( int $user_id ): int {
		$active = 0;

		foreach ( (array) wcs_get_users_subscriptions( $user_id ) as $subscription ) {
			if ( is_object( $subscription ) && $subscription->has_status( array( 'active', 'pending-cancel' ) ) ) {
				++$active;
			}
		}

		return $active;
	}
}
