<?php
/**
 * Plugin Name:       Account Genius — Loyalty points (example)
 * Description:       Example add-on written only in PHP: a "Loyalty points" screen with a redeem form, a dashboard widget, points on each order of the list and in the order view. The Account Genius panel draws everything with its own components.
 * Version:           2.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce, wc-account-genius
 * Author:            MeuMouse.com
 * License:           GPL-2.0-or-later
 * Text Domain:       account-genius-loyalty
 *
 * @package Account_Genius_Loyalty
 */

use MeuMouse\Account_Genius\Ui\Screens;
use MeuMouse\Account_Genius\Ui\Ui;
use MeuMouse\Account_Genius\Ui\View_Manifest;
use MeuMouse\Account_Genius\Ui\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Points needed for each redemption (one point for each unit spent on completed orders).
 *
 * @var int
 */
const ACCOUNT_GENIUS_LOYALTY_STEP = 100;

/**
 * Points of a customer: earned on completed orders, minus the redeemed ones.
 *
 * @param int $user_id Customer.
 * @return array{points: int, earned: int, redeemed: int, history: array[]}
 */
function account_genius_loyalty_points( int $user_id ): array {
	$orders  = wc_get_orders( array( 'customer_id' => $user_id, 'status' => array( 'completed' ), 'limit' => 20 ) );
	$history = array();
	$earned  = 0;

	foreach ( $orders as $order ) {
		$points  = account_genius_loyalty_order_points( $order );
		$earned += $points;

		$history[] = array(
			'id'    => (string) $order->get_id(),
			/* translators: %s: order number */
			'title' => sprintf( __( 'Order #%s', 'account-genius-loyalty' ), $order->get_order_number() ),
			'date'  => $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '',
			/* translators: %d: points */
			'text'  => sprintf( __( '+%d points', 'account-genius-loyalty' ), $points ),
		);
	}

	$redeemed = (int) get_user_meta( $user_id, 'account_genius_loyalty_redeemed', true );

	return array(
		'points'   => max( 0, $earned - $redeemed ),
		'earned'   => $earned,
		'redeemed' => $redeemed,
		'history'  => $history,
	);
}

/**
 * Points an order earns.
 *
 * @param WC_Order $order Order.
 * @return int
 */
function account_genius_loyalty_order_points( WC_Order $order ): int {
	return (int) floor( (float) $order->get_total() );
}

/**
 * The balance card, shared by the screen and the dashboard widget.
 *
 * @param int $points Balance.
 * @return MeuMouse\Account_Genius\Ui\Node
 */
function account_genius_loyalty_metric( int $points ): MeuMouse\Account_Genius\Ui\Node {
	return Ui::metric( array(
		'label' => __( 'Your points', 'account-genius-loyalty' ),
		'value' => number_format_i18n( $points ),
		'icon'  => 'gift',
		/* translators: %d: points needed for a redemption */
		'hint'  => sprintf( __( 'Redeem every %d points for a discount coupon.', 'account-genius-loyalty' ), ACCOUNT_GENIUS_LOYALTY_STEP ),
	) );
}

add_action( 'plugins_loaded', function () {
	if ( ! function_exists( 'account_genius' ) || ! account_genius() ) {
		return;
	}

	/**
	 * 1. The screen: /my-account/loyalty/. Account Genius adds the endpoint, the navigation tab, the
	 *    Vue view and GET /customer/screens/loyalty; this callback only builds the nodes.
	 */
	add_action( 'Account_Genius/Ui/Screens', function ( Screens $screens ) {
		$screens->register( 'loyalty', array(
			'label'       => __( 'Loyalty points', 'account-genius-loyalty' ),
			'icon'        => 'gift',
			'description' => __( 'One point for each unit spent on completed orders.', 'account-genius-loyalty' ),
			'render'      => function ( WP_User $user, array $query ): array {
				// The appearance editor shows sample data.
				$data = empty( $query['preview'] ) ? account_genius_loyalty_points( $user->ID ) : array(
					'points'  => 1285,
					'history' => array(
						array( 'id' => 'a', 'title' => 'Order #1042', 'date' => wc_format_datetime( new WC_DateTime( '-3 days' ) ), 'text' => '+224 points' ),
						array( 'id' => 'b', 'title' => 'Order #1038', 'date' => wc_format_datetime( new WC_DateTime( '-12 days' ) ), 'text' => '+89 points' ),
					),
				);

				$redeem = Ui::form(
					array(
						array(
							'key'      => 'points',
							'type'     => 'number',
							'label'    => __( 'Points to redeem', 'account-genius-loyalty' ),
							/* translators: %d: points needed for a redemption */
							'hint'     => sprintf( __( 'A multiple of %d.', 'account-genius-loyalty' ), ACCOUNT_GENIUS_LOYALTY_STEP ),
							'required' => true,
							'value'    => ACCOUNT_GENIUS_LOYALTY_STEP,
						),
					),
					__( 'Redeem', 'account-genius-loyalty' ),
					array( 'submit_icon' => 'check' )
				)->action( Ui::request( 'POST', 'account-genius-loyalty/v1/redeem', array( 'then' => 'reload' ) ) );

				return array(
					Ui::grid(
						array(
							account_genius_loyalty_metric( (int) $data['points'] ),
							Ui::card( array( 'title' => __( 'Redeem points', 'account-genius-loyalty' ) ), array( $redeem ) ),
						),
						array( 'columns' => 2, 'gap' => 'lg' )
					),
					$data['history']
						? Ui::card( array( 'title' => __( 'History', 'account-genius-loyalty' ) ), array( Ui::timeline( $data['history'] ) ) )
						: Ui::empty_state( array(
							'icon'        => 'cart',
							'title'       => __( 'No points yet', 'account-genius-loyalty' ),
							'description' => __( 'Completed orders earn points.', 'account-genius-loyalty' ),
						) ),
				);
			},
		) );
	} );

	/**
	 * 2. The dashboard widget: the merchant turns it on in Account Genius → Dashboard.
	 */
	add_action( 'Account_Genius/Ui/Widgets', function ( Widgets $widgets ) {
		$widgets->register( 'loyalty', array(
			'label'  => __( 'Loyalty points', 'account-genius-loyalty' ),
			'size'   => 'third',
			'render' => fn( int $user_id, array $context ) => array(
				account_genius_loyalty_metric( empty( $context['preview'] ) ? account_genius_loyalty_points( $user_id )['points'] : 1285 )->action( Ui::navigate( 'loyalty' ) ),
			),
		) );
	} );

	/**
	 * 3. The points of each order: a badge on the rows of the order list, a column in its table layout
	 *    and a card in the order view.
	 */
	add_filter( 'Account_Genius/Ui/Region/orders.row.meta', function ( array $nodes, array $context ) {
		if ( $context['order']->has_status( 'completed' ) ) {
			/* translators: %d: points */
			$nodes[] = Ui::badge( sprintf( __( '+%d points', 'account-genius-loyalty' ), account_genius_loyalty_order_points( $context['order'] ) ), array( 'tone' => 'success', 'icon' => 'gift' ) );
		}

		return $nodes;
	}, 10, 2 );

	add_filter( 'Account_Genius/Ui/View/orders', function ( View_Manifest $view ) {
		return $view->add_column(
			'points',
			__( 'Points', 'account-genius-loyalty' ),
			fn( WC_Order $order ) => $order->has_status( 'completed' ) ? Ui::text( '+' . account_genius_loyalty_order_points( $order ) ) : null,
			array( 'after' => 'status' )
		);
	} );

	add_filter( 'Account_Genius/Ui/Region/order.sidebar', function ( array $nodes, array $context ) {
		if ( ! empty( $context['order'] ) ) {
			$nodes[] = Ui::card( array( 'title' => __( 'Loyalty points', 'account-genius-loyalty' ) ), array(
				Ui::text( $context['order']->has_status( 'completed' )
					/* translators: %d: points */
					? sprintf( __( 'This order earned %d points.', 'account-genius-loyalty' ), account_genius_loyalty_order_points( $context['order'] ) )
					/* translators: %d: points */
				: sprintf( __( 'This order earns %d points once completed.', 'account-genius-loyalty' ), account_genius_loyalty_order_points( $context['order'] ) ) ),
				Ui::link( __( 'See your points', 'account-genius-loyalty' ) )->action( Ui::navigate( 'loyalty' ) ),
			) );
		}

		return $nodes;
	}, 10, 2 );
} );

/**
 * 4. The redeem route the form posts to. Errors in `data.fields` show under the form field; the
 *    message of the answer becomes the success toast.
 */
add_action( 'rest_api_init', function () {
	register_rest_route( 'account-genius-loyalty/v1', '/redeem', array(
		'methods'             => 'POST',
		'permission_callback' => fn() => is_user_logged_in(),
		'args'                => array(
			'points' => array( 'type' => 'integer', 'required' => true ),
		),
		'callback'            => function ( WP_REST_Request $request ) {
			$user_id = get_current_user_id();
			$points  = (int) $request['points'];
			$balance = account_genius_loyalty_points( $user_id )['points'];

			if ( $points <= 0 || 0 !== $points % ACCOUNT_GENIUS_LOYALTY_STEP || $points > $balance ) {
				return new WP_Error(
					'account_genius_loyalty_invalid',
					__( 'Check the points to redeem.', 'account-genius-loyalty' ),
					array(
						'status' => 422,
						/* translators: 1: step, 2: balance */
						'fields' => array( 'points' => sprintf( __( 'Use a multiple of %1$d, up to %2$d.', 'account-genius-loyalty' ), ACCOUNT_GENIUS_LOYALTY_STEP, $balance ) ),
					)
				);
			}

			update_user_meta( $user_id, 'account_genius_loyalty_redeemed', (int) get_user_meta( $user_id, 'account_genius_loyalty_redeemed', true ) + $points );

			/* translators: %d: points */
			return array( 'message' => sprintf( __( '%d points redeemed. Your coupon is on its way by e-mail.', 'account-genius-loyalty' ), $points ) );
		},
	) );
} );
