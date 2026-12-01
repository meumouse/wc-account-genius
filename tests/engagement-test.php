<?php

/**
 * Engagement: notifications (order events, add-ons, read state, cap, switch), search, "buy again"
 * and the "sections" tab type.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Customer\Notifications_Service;

defined( 'ABSPATH' ) || exit;

$account_genius_shopper  = account_genius_test_user( 'customer' );
$account_genius_notices  = account_genius()->container()->get( 'customer.notifications' );
$account_genius_settings = account_genius()->container()->get( 'settings' );

delete_user_meta( $account_genius_shopper, Notifications_Service::META_KEY );
$account_genius_settings->save( 'general', array( 'notifications' => true ) );

// Order events.
$account_genius_item = new WC_Product_Simple();
$account_genius_item->set_name( 'AG Notebook' );
$account_genius_item->set_regular_price( '15' );
$account_genius_item->save();

$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_shopper ) );
$account_genius_order->add_product( $account_genius_item, 1 );
$account_genius_order->calculate_totals();
$account_genius_order->update_status( 'processing' );
$account_genius_order->add_order_note( 'Packed and ready.', 1 );

$account_genius_list  = account_genius_rest( 'GET', '/customer/notifications', array(), $account_genius_shopper )->get_data();
$account_genius_types = array_column( $account_genius_list['items'] ?? array(), 'type' );

account_genius_check( in_array( 'order_status', $account_genius_types, true ), 'a status change notifies the customer', $account_genius_list );
account_genius_check( in_array( 'order_note', $account_genius_types, true ), 'a note to the customer notifies them' );
account_genius_check_same( count( $account_genius_list['items'] ), $account_genius_list['unread'] ?? null, 'new notifications are unread' );
account_genius_check( isset( $account_genius_list['items'][0]['date']['relative'] ), 'notifications carry a relative date' );

// Read state.
$account_genius_first = $account_genius_list['items'][0]['id'];
$account_genius_read  = account_genius_rest( 'POST', '/customer/notifications/read', array( 'id' => $account_genius_first ), $account_genius_shopper )->get_data();

account_genius_check_same( count( $account_genius_list['items'] ) - 1, $account_genius_read['unread'] ?? null, 'one notification is marked as read' );
account_genius_check_same( 0, account_genius_rest( 'POST', '/customer/notifications/read', array(), $account_genius_shopper )->get_data()['unread'] ?? null, 'all notifications are marked as read' );

// Add-ons and the cap.
for ( $account_genius_index = 0; $account_genius_index < Notifications_Service::LIMIT + 5; $account_genius_index++ ) {
	do_action( 'Account_Genius/Notifications/Push', $account_genius_shopper, array( 'title' => 'Points #' . $account_genius_index, 'icon' => 'gift', 'tone' => 'success' ) );
}

$account_genius_list = $account_genius_notices->list( $account_genius_shopper );

account_genius_check_same( Notifications_Service::LIMIT, count( $account_genius_list['items'] ), 'notifications are capped' );
account_genius_check_same( 'Points #' . ( Notifications_Service::LIMIT + 4 ), $account_genius_list['items'][0]['title'], 'the newest comes first' );
account_genius_check( null === $account_genius_notices->push( $account_genius_shopper, array( 'title' => '' ) ), 'a notification needs a title' );

$account_genius_settings->save( 'general', array( 'notifications' => false ) );
account_genius_check( null === $account_genius_notices->push( $account_genius_shopper, array( 'title' => 'Off' ) ), 'nothing is recorded while notifications are off' );
$account_genius_settings->save( 'general', array( 'notifications' => true ) );

account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/notifications' )->get_status(), 'visitors get 401' );

// Search.
account_genius_test_clear_rate_limits();

$account_genius_found = account_genius_rest( 'GET', '/customer/search', array( 'q' => 'Notebook' ), $account_genius_shopper )->get_data();

account_genius_check( in_array( $account_genius_order->get_id(), array_map( 'intval', array_column( $account_genius_found['orders'] ?? array(), 'id' ) ), true ), 'search finds orders by product', $account_genius_found );
account_genius_check_same( 400, account_genius_rest( 'GET', '/customer/search', array( 'q' => 'a' ), $account_genius_shopper )->get_status(), 'search needs two characters' );

// Buy again.
$account_genius_order->update_status( 'completed' );
account_genius()->container()->get( 'customer.dashboard' )->flush( $account_genius_shopper );

$account_genius_again = account_genius_rest( 'GET', '/customer/dashboard', array(), $account_genius_shopper )->get_data()['buy_again'] ?? array();

account_genius_check( in_array( $account_genius_item->get_id(), array_column( $account_genius_again, 'id' ), true ), 'products of paid orders can be bought again', $account_genius_again );

// Sections tab.
$account_genius_tabs  = account_genius()->container()->get( 'tabs' );
$account_genius_clean = $account_genius_tabs->normalize( array(
	'id'       => 'help',
	'type'     => 'sections',
	'label'    => 'Help',
	'sections' => array(
		array( 'type' => 'faq', 'title' => 'FAQ', 'items' => array( array( 'question' => '<b>Shipping?</b>', 'answer' => 'Two days.' ) ) ),
		array( 'type' => 'cta', 'title' => 'Talk to us', 'label' => 'Chat', 'url' => 'javascript:alert(1)' ),
		array( 'type' => 'unknown', 'title' => 'Dropped' ),
		array( 'type' => 'cards', 'items' => array_fill( 0, 20, array( 'title' => 'Card', 'url' => 'https://example.test' ) ) ),
	),
) );

account_genius_check_same( array( 'faq', 'cta', 'cards' ), array_column( $account_genius_clean['sections'], 'type' ), 'unknown blocks are dropped' );
account_genius_check_same( 'Shipping?', $account_genius_clean['sections'][0]['items'][0]['question'], 'block texts are stripped of HTML' );
account_genius_check_same( '', $account_genius_clean['sections'][1]['url'], 'block links refuse unsafe schemes' );
account_genius_check_same( 12, count( $account_genius_clean['sections'][2]['items'] ), 'list blocks are capped' );

delete_option( 'account_genius_tabs' );
$account_genius_saved = $account_genius_tabs->save( array_merge( $account_genius_tabs->all(), array( $account_genius_clean ) ) );
account_genius_check( ! is_wp_error( $account_genius_saved ), 'a sections tab saves' );

$account_genius_page = account_genius_rest( 'GET', '/customer/tabs/help', array(), $account_genius_shopper )->get_data();

account_genius_check_same( 'sections', $account_genius_page['type'] ?? null, 'the content route answers the blocks of a sections tab' );
account_genius_check_same( 3, count( $account_genius_page['sections'] ?? array() ), 'every block reaches the panel' );
account_genius_check( in_array( 'help', array_column( account_genius()->container()->get( 'boot_payload' )->navigation( get_userdata( $account_genius_shopper ) ), 'path' ), true ), 'sections tabs route by their id' );

delete_option( 'account_genius_tabs' );
delete_user_meta( $account_genius_shopper, Notifications_Service::META_KEY );
$account_genius_order->delete( true );
$account_genius_item->delete( true );
account_genius()->container()->get( 'customer.dashboard' )->flush( $account_genius_shopper );
