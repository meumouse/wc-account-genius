<?php

/**
 * Customer API: ownership, orders, downloads, addresses, account, payment methods, content tabs,
 * the boot payload and the auth routes.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

$account_genius_alice = account_genius_test_user( 'customer' );
$account_genius_bob   = account_genius_test_user( 'subscriber' );

wp_set_password( 'Correct-Horse-1', $account_genius_alice );

// Fixtures: a product and one order per customer.
$account_genius_product = new WC_Product_Simple();
$account_genius_product->set_name( 'AG Test Product' );
$account_genius_product->set_regular_price( '25' );
$account_genius_product->save();

$account_genius_orders = array();

foreach ( array( $account_genius_alice, $account_genius_bob, $account_genius_alice ) as $account_genius_owner ) {
	$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_owner ) );
	$account_genius_order->add_product( $account_genius_product, 2 );
	$account_genius_order->set_billing_first_name( 'Test' );
	$account_genius_order->set_billing_email( 'buyer@example.test' );
	$account_genius_order->calculate_totals();
	$account_genius_order->update_status( 'completed' );
	$account_genius_orders[] = $account_genius_order;
}

// Access control.
account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/orders' )->get_status(), 'visitors get 401 on customer routes' );

$account_genius_list = account_genius_rest( 'GET', '/customer/orders', array( 'per_page' => 1 ), $account_genius_alice );

account_genius_check_same( 200, $account_genius_list->get_status(), 'customers list their orders' );
account_genius_check_same( '2', (string) ( $account_genius_list->get_headers()['X-WP-Total'] ?? '' ), 'the total counts only the customer orders' );
account_genius_check_same( '2', (string) ( $account_genius_list->get_headers()['X-WP-TotalPages'] ?? '' ), 'pagination headers follow per_page' );
account_genius_check_same( 'no-store, private', $account_genius_list->get_headers()['Cache-Control'] ?? null, 'customer responses are private' );

$account_genius_summary = $account_genius_list->get_data()[0] ?? array();
account_genius_check( isset( $account_genius_summary['number'], $account_genius_summary['total']['formatted'], $account_genius_summary['status']['tone'] ), 'order summaries carry number, total and status', $account_genius_summary );
account_genius_check( in_array( 'order-again', array_column( $account_genius_summary['actions'] ?? array(), 'id' ), true ), 'completed orders offer "order again"' );

account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/orders/' . $account_genius_orders[1]->get_id(), array(), $account_genius_alice )->get_status(), 'orders of other customers answer 404' );

$account_genius_detail = account_genius_rest( 'GET', '/customer/orders/' . $account_genius_orders[0]->get_id(), array(), $account_genius_alice )->get_data();
account_genius_check_same( 'AG Test Product', $account_genius_detail['items'][0]['name'] ?? null, 'order details list the items' );
account_genius_check_same( 2, $account_genius_detail['items'][0]['quantity'] ?? null, 'order items carry the quantity' );
account_genius_check( ! empty( $account_genius_detail['totals'] ) && isset( $account_genius_detail['totals'][0]['label'] ), 'order details list the totals' );
account_genius_check( is_array( account_genius_rest( 'GET', '/customer/downloads', array(), $account_genius_alice )->get_data() ), 'downloads are listed' );

$account_genius_dashboard = account_genius_rest( 'GET', '/customer/dashboard', array(), $account_genius_alice )->get_data();
account_genius_check_same( 2, $account_genius_dashboard['stats']['orders'] ?? null, 'the dashboard counts the orders' );
account_genius_check( count( $account_genius_dashboard['recent_orders'] ?? array() ) >= 1, 'the dashboard lists recent orders' );

// Addresses.
$account_genius_billing = account_genius_rest( 'GET', '/customer/addresses/billing', array( 'country' => 'BR' ), $account_genius_alice )->get_data();
$account_genius_fields  = array_column( $account_genius_billing['fields'] ?? array(), null, 'key' );

account_genius_check_same( 'BR', $account_genius_billing['country'] ?? null, 'addresses build the fields for the requested country' );
account_genius_check( isset( $account_genius_fields['billing_first_name'] ), 'address fields come from WooCommerce' );
account_genius_check_same( 'select', $account_genius_fields['billing_country']['type'] ?? null, 'the country is a select' );
account_genius_check( ! empty( $account_genius_fields['billing_state']['options'] ), 'states of the country are options' );

$account_genius_values = array();

foreach ( $account_genius_fields as $account_genius_key => $account_genius_field ) {
	$account_genius_values[ $account_genius_key ] = $account_genius_field['value'];
}

$account_genius_values = array_merge( $account_genius_values, array(
	'billing_first_name' => 'Alice',
	'billing_last_name'  => 'Doe',
	'billing_country'    => 'BR',
	'billing_state'      => 'SP',
	'billing_city'       => 'São Paulo',
	'billing_address_1'  => 'Rua A, 1',
	'billing_postcode'   => '01001-000',
	'billing_phone'      => '11999999999',
	'billing_email'      => 'not-an-email',
) );

// Fields added by plugins (Brazilian market) are part of the form too.
foreach ( array( 'billing_number' => '100', 'billing_neighborhood' => 'Centro', 'billing_birthdate' => '01/01/1990', 'billing_persontype' => '1', 'billing_cpf' => '529.982.247-25' ) as $account_genius_key => $account_genius_value ) {
	if ( isset( $account_genius_fields[ $account_genius_key ] ) ) {
		$account_genius_values[ $account_genius_key ] = $account_genius_value;
	}
}

$account_genius_invalid = account_genius_rest( 'PUT', '/customer/addresses/billing', $account_genius_values, $account_genius_alice );
account_genius_check_same( 422, $account_genius_invalid->get_status(), 'invalid addresses answer 422' );
account_genius_check( isset( $account_genius_invalid->get_data()['data']['fields']['billing_email'] ), 'the invalid field is named' );

$account_genius_values['billing_email'] = 'alice@example.test';
$account_genius_saved_address           = account_genius_rest( 'PUT', '/customer/addresses/billing', $account_genius_values, $account_genius_alice );

account_genius_check( 200 === $account_genius_saved_address->get_status(), 'valid addresses save', $account_genius_saved_address->get_data() );
account_genius_check_same( 'Alice', ( new WC_Customer( $account_genius_alice ) )->get_billing_first_name(), 'the address is stored on the customer' );
account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/addresses/office', array(), $account_genius_alice )->get_status(), 'unknown address types answer 404' );

// Account.
$account_genius_account = account_genius_rest( 'GET', '/customer/account', array(), $account_genius_alice )->get_data();
$account_genius_account = array_merge( $account_genius_account, array( 'first_name' => 'Alice', 'last_name' => 'Doe', 'display_name' => 'Alice D' ) );

$account_genius_no_current = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_account, array( 'new_password' => 'New-Pass-123' ) ), $account_genius_alice );
account_genius_check( isset( $account_genius_no_current->get_data()['data']['fields']['current_password'] ), 'a new password needs the current one' );

$account_genius_wrong = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_account, array( 'new_password' => 'New-Pass-123', 'current_password' => 'wrong' ) ), $account_genius_alice );
account_genius_check( isset( $account_genius_wrong->get_data()['data']['fields']['current_password'] ), 'a wrong current password is refused' );

$account_genius_taken = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_account, array( 'email' => get_userdata( $account_genius_bob )->user_email ) ), $account_genius_alice );
account_genius_check( isset( $account_genius_taken->get_data()['data']['fields']['email'] ), 'e-mails of other accounts are refused', $account_genius_taken->get_data() );

$account_genius_ok = account_genius_rest( 'PUT', '/customer/account', $account_genius_account, $account_genius_alice );
account_genius_check( 200 === $account_genius_ok->get_status(), 'account details save', $account_genius_ok->get_data() );
account_genius_check_same( 'Alice D', get_userdata( $account_genius_alice )->display_name, 'the display name is stored' );

// Account phone: international, in its own meta (`user_phone`), apart from the billing phone.
delete_user_meta( $account_genius_alice, 'user_phone' );
account_genius_check( str_starts_with( (string) ( account_genius_rest( 'GET', '/customer/account', array(), $account_genius_alice )->get_data()['phone'] ?? '' ), '+' ), 'before one is saved, the billing phone shows, international' );

$account_genius_details = array_intersect_key( $account_genius_account, array_flip( array( 'first_name', 'last_name', 'display_name', 'email' ) ) );
$account_genius_bad_tel = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_details, array( 'phone' => '12-34' ) ), $account_genius_alice );

account_genius_check( isset( $account_genius_bad_tel->get_data()['data']['fields']['phone'] ), 'an invalid phone is refused', $account_genius_bad_tel->get_data() );

$account_genius_tel = account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_details, array( 'phone' => '+55 (11) 91234-5678' ) ), $account_genius_alice );

account_genius_check_same( '+5511912345678', $account_genius_tel->get_data()['phone'] ?? null, 'the phone saves in E.164', $account_genius_tel->get_data() );
account_genius_check_same( '+5511912345678', get_user_meta( $account_genius_alice, 'user_phone', true ), 'in the user_phone meta' );
account_genius_check_same( '11999999999', get_user_meta( $account_genius_alice, 'billing_phone', true ), 'the billing phone stays the address\'s' );

account_genius_rest( 'PUT', '/customer/account', $account_genius_details, $account_genius_alice );
account_genius_check_same( '+5511912345678', get_user_meta( $account_genius_alice, 'user_phone', true ), 'a save without the phone keeps it' );

$account_genius_export = MeuMouse\Account_Genius\Customer\Phone::export( get_userdata( $account_genius_alice )->user_email );
account_genius_check_same( '+5511912345678', $account_genius_export['data'][0]['data'][0]['value'] ?? null, 'the phone goes with the personal data export' );

account_genius_rest( 'PUT', '/customer/account', array_merge( $account_genius_details, array( 'phone' => '' ) ), $account_genius_alice );
account_genius_check_same( '', account_genius_rest( 'GET', '/customer/account', array(), $account_genius_alice )->get_data()['phone'] ?? null, 'a removed phone stays removed (the billing phone does not come back)' );

update_user_meta( $account_genius_alice, 'user_phone', '+5511912345678' );
account_genius_check( MeuMouse\Account_Genius\Customer\Phone::erase( get_userdata( $account_genius_alice )->user_email )['items_removed'], 'the personal data eraser removes it' );
account_genius_check_same( '', get_user_meta( $account_genius_alice, 'user_phone', true ), 'and the phone is gone' );

// Payment methods.
$account_genius_token = new WC_Payment_Token_CC();
$account_genius_token->set_token( 'tok_test_' . wp_generate_password( 6, false ) );
$account_genius_token->set_gateway_id( 'bacs' );
$account_genius_token->set_card_type( 'visa' );
$account_genius_token->set_last4( '4242' );
$account_genius_token->set_expiry_month( '12' );
$account_genius_token->set_expiry_year( '2030' );
$account_genius_token->set_user_id( $account_genius_alice );
$account_genius_token->save();

$account_genius_methods = account_genius_rest( 'GET', '/customer/payment-methods', array(), $account_genius_alice )->get_data();
account_genius_check_same( '4242', $account_genius_methods['methods'][0]['last4'] ?? null, 'saved cards are listed' );
account_genius_check_same( '12/30', $account_genius_methods['methods'][0]['expires'] ?? null, 'cards carry the expiry' );
account_genius_check_same( 404, account_genius_rest( 'DELETE', '/customer/payment-methods/' . $account_genius_token->get_id(), array(), $account_genius_bob )->get_status(), 'other customers cannot delete the card' );
account_genius_check_same( 200, account_genius_rest( 'POST', '/customer/payment-methods/' . $account_genius_token->get_id() . '/default', array(), $account_genius_alice )->get_status(), 'customers set their default card' );
account_genius_check_same( array(), account_genius_rest( 'DELETE', '/customer/payment-methods/' . $account_genius_token->get_id(), array(), $account_genius_alice )->get_data()['methods'] ?? null, 'customers delete their card' );

// Content tabs and navigation.
$account_genius_tabs   = account_genius()->container()->get( 'tabs' )->defaults();
$account_genius_tabs[] = array( 'id' => 'ag-courses', 'type' => 'content', 'label' => 'Courses', 'content' => 'Welcome [ag_missing_shortcode]' );
$account_genius_tabs[] = array( 'id' => 'ag-vip', 'type' => 'content', 'label' => 'VIP', 'content' => 'Secret', 'roles' => array( 'administrator' ) );
$account_genius_tabs[] = array( 'id' => 'ag-hidden', 'type' => 'content', 'label' => 'Hidden', 'content' => 'x', 'enabled' => false );
account_genius()->container()->get( 'tabs' )->save( $account_genius_tabs );

$account_genius_content = account_genius_rest( 'GET', '/customer/tabs/ag-courses', array(), $account_genius_alice )->get_data();
account_genius_check( str_contains( $account_genius_content['html'] ?? '', 'Welcome' ), 'content tabs render their HTML' );
account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/tabs/ag-vip', array(), $account_genius_alice )->get_status(), 'role-restricted tabs answer 404 to other roles' );
account_genius_check_same( 404, account_genius_rest( 'GET', '/customer/tabs/ag-hidden', array(), $account_genius_alice )->get_status(), 'hidden tabs answer 404' );

$account_genius_boot = account_genius_rest( 'GET', '/customer/bootstrap', array(), $account_genius_alice )->get_data();
$account_genius_nav  = array_column( $account_genius_boot['navigation'] ?? array(), null, 'id' );

account_genius_check_same( $account_genius_alice, $account_genius_boot['user']['id'] ?? null, 'the boot payload carries the user' );
account_genius_check( isset( $account_genius_nav['orders'] ) && 'vue' === $account_genius_nav['orders']['renderer'], 'core endpoints render in the panel' );
account_genius_check_same( 'ag-courses', $account_genius_nav['ag-courses']['path'] ?? null, 'content tabs route by their id' );
account_genius_check( ! isset( $account_genius_nav['ag-vip'] ) && ! isset( $account_genius_nav['ag-hidden'] ), 'restricted and hidden tabs are left out of the navigation' );
account_genius_check( isset( ( (array) $account_genius_boot['icons'] )['boxicons:cart:basic'] ), 'navigation icons are resolved in the payload' );
account_genius_check( isset( ( (array) $account_genius_boot['modules'] )['general']['render_mode'] ), 'public settings reach the payload' );
account_genius_check( ! isset( ( (array) $account_genius_boot['modules'] )['general']['delete_data_on_uninstall'] ), 'private settings stay out of the payload' );

$account_genius_guest = account_genius_rest( 'GET', '/customer/bootstrap' )->get_data();
account_genius_check( array_key_exists( 'user', $account_genius_guest ) && null === $account_genius_guest['user'], 'visitors get no user' );
account_genius_check( is_array( $account_genius_guest['auth'] ?? null ), 'visitors get the auth settings' );
account_genius_check_same( array(), $account_genius_guest['navigation'] ?? null, 'visitors get no navigation' );

// Auth.
$account_genius_nonce = array( 'X-WP-Nonce' => ( function() {
	wp_set_current_user( 0 );

	return wp_create_nonce( 'wp_rest' );
} )() );

account_genius_check_same( 403, account_genius_rest( 'POST', '/auth/login', array( 'login' => 'x', 'password' => 'y' ) )->get_status(), 'auth routes require a nonce' );
account_genius_check_same( 401, account_genius_rest( 'POST', '/auth/login', array( 'login' => get_userdata( $account_genius_alice )->user_login, 'password' => 'wrong' ), 0, $account_genius_nonce )->get_status(), 'bad credentials answer 401' );
account_genius_check_same( true, account_genius_rest( 'POST', '/auth/lost-password', array( 'login' => 'nobody@example.test' ), 0, $account_genius_nonce )->get_data()['sent'] ?? null, 'lost password answers the same for unknown accounts' );
account_genius_check_same( 422, account_genius_rest( 'POST', '/auth/reset-password', array( 'login' => 'x', 'key' => 'bad', 'password' => 'Abc-12345' ), 0, $account_genius_nonce )->get_status(), 'invalid reset links answer 422' );

$account_genius_registration = get_option( 'woocommerce_enable_myaccount_registration' );
update_option( 'woocommerce_enable_myaccount_registration', 'no' );
account_genius_check_same( 403, account_genius_rest( 'POST', '/auth/register', array( 'email' => 'new@example.test' ), 0, $account_genius_nonce )->get_status(), 'registration answers 403 when closed' );
update_option( 'woocommerce_enable_myaccount_registration', $account_genius_registration );

// Cleanup.
foreach ( $account_genius_orders as $account_genius_order ) {
	$account_genius_order->delete( true );
}

$account_genius_product->delete( true );
