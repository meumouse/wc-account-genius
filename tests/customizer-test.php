<?php

/**
 * Visual customizer: presets, saved versions, the editor payload, the preview mode, the sample data
 * (same shapes as the customer routes) and the editor routes.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Appearance\History;
use MeuMouse\Account_Genius\Frontend\Preview;

defined( 'ABSPATH' ) || exit;

$account_genius_container  = account_genius()->container();
$account_genius_appearance = $account_genius_container->get( 'appearance' );
$account_genius_history    = $account_genius_container->get( 'appearance.history' );
$account_genius_admin      = account_genius_test_user( 'administrator' );
$account_genius_customer   = account_genius_test_user( 'customer' );

delete_option( 'account_genius_appearance' );
delete_option( History::OPTION );

// Presets: every preset passes the validation of a save.
$account_genius_presets = $account_genius_container->get( 'appearance.presets' )->presets();

account_genius_check( isset( $account_genius_presets['default'] ) && count( $account_genius_presets ) >= 5, 'presets are available' );

foreach ( $account_genius_presets as $account_genius_id => $account_genius_preset ) {
	$account_genius_result = $account_genius_appearance->save( array(
		'preset'      => $account_genius_id,
		'tokens'      => (array) $account_genius_preset['values']['tokens'],
		'tokens_dark' => (array) $account_genius_preset['values']['tokens_dark'],
		'components'  => (array) $account_genius_preset['values']['components'],
		'layout'      => (array) $account_genius_preset['values']['layout'],
	) );

	account_genius_check( ! is_wp_error( $account_genius_result ), "preset {$account_genius_id} passes validation", is_wp_error( $account_genius_result ) ? $account_genius_result->get_error_data() : null );
}

// Editor payload.
$account_genius_client = $account_genius_appearance->for_client();

account_genius_check_same( count( $account_genius_presets ), count( $account_genius_client['presets'] ), 'the editor payload lists the presets' );
account_genius_check( isset( $account_genius_client['css']['shadow']['sm'], $account_genius_client['css']['font']['system'] ), 'the editor payload has the preset CSS for the live compiler' );
account_genius_check( str_contains( $account_genius_client['preview']['url'], Preview::QUERY_ARG . '=' ), 'the editor payload has the preview URL' );
account_genius_check( in_array( 'icon-button', $account_genius_client['components'][0]['targets'] ?? array(), true ), 'components list the elements they style' );

// Saved versions.
delete_option( History::OPTION );

$account_genius_appearance->reset();
$account_genius_appearance->save( array( 'tokens' => array( 'color.primary' => '#112233' ) ) );
$account_genius_appearance->save( array( 'tokens' => array( 'color.primary' => '#112233' ) ) );

$account_genius_versions = $account_genius_history->list();

account_genius_check_same( 2, count( $account_genius_versions ), 'every distinct save is a version, identical saves are not' );
account_genius_check( $account_genius_versions[0]['current'] ?? false, 'the newest version is the current one' );
account_genius_check_same( 1, $account_genius_versions[0]['changes'] ?? null, 'versions count their overrides' );
account_genius_check( $account_genius_history->restore( $account_genius_versions[1]['id'] ), 'a version can be restored' );
account_genius_check( ! isset( $account_genius_appearance->get()['tokens']['color.primary'] ), 'restoring brings its values back' );
account_genius_check_same( 3, count( $account_genius_history->list() ), 'a restore becomes the newest version' );
account_genius_check( ! $account_genius_history->restore( 'nope' ), 'unknown versions are not restored' );

for ( $account_genius_i = 0; $account_genius_i < History::LIMIT + 5; $account_genius_i++ ) {
	$account_genius_appearance->save( array( 'tokens' => array( 'color.primary' => sprintf( '#0000%02x', $account_genius_i ) ) ) );
}

account_genius_check_same( History::LIMIT, count( $account_genius_history->list() ), 'only the newest versions are kept' );

// Routes.
account_genius_check_same( 403, account_genius_rest( 'GET', '/admin/appearance/history', array(), $account_genius_customer )->get_status(), 'customers cannot read the versions' );

$account_genius_listed = account_genius_rest( 'GET', '/admin/appearance/history', array(), $account_genius_admin );
account_genius_check_same( History::LIMIT, count( (array) $account_genius_listed->get_data() ), 'GET /admin/appearance/history lists the versions' );

$account_genius_restored = account_genius_rest( 'POST', '/admin/appearance/history/' . $account_genius_listed->get_data()[3]['id'] . '/restore', array(), $account_genius_admin );
account_genius_check( 200 === $account_genius_restored->get_status() && isset( $account_genius_restored->get_data()['values'] ), 'POST …/restore answers the editor payload' );
account_genius_check_same( 404, account_genius_rest( 'POST', '/admin/appearance/history/zzz/restore', array(), $account_genius_admin )->get_status(), 'restoring an unknown version answers 404' );
account_genius_check_same( 403, account_genius_rest( 'GET', '/admin/preview-data', array(), $account_genius_customer )->get_status(), 'customers cannot read the preview data' );

$account_genius_sample = json_decode( (string) wp_json_encode( account_genius_rest( 'GET', '/admin/preview-data', array(), $account_genius_admin )->get_data() ), true );
account_genius_check_same( 'Alex Morgan', $account_genius_sample['user']['display_name'] ?? null, 'GET /admin/preview-data has the sample customer' );

// The sample data has the shapes of the customer routes.
$account_genius_product = new WC_Product_Simple();
$account_genius_product->set_name( 'AG Preview Product' );
$account_genius_product->set_regular_price( '10' );
$account_genius_product->save();

$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_customer ) );
$account_genius_order->add_product( $account_genius_product, 1 );
$account_genius_order->calculate_totals();
$account_genius_order->update_status( 'completed' );

$account_genius_real = function( string $route ) use ( $account_genius_customer ) {
	return json_decode( (string) wp_json_encode( account_genius_rest( 'GET', $route, array(), $account_genius_customer )->get_data() ), true );
};
$account_genius_keys = function( $value ) {
	$keys = is_array( $value ) ? array_keys( $value ) : array();

	sort( $keys );

	return $keys;
};

$account_genius_real_detail   = $account_genius_real( '/customer/orders/' . $account_genius_order->get_id() );
$account_genius_sample_detail = $account_genius_sample['routes']['customer/orders/1042'];
$account_genius_real_list     = $account_genius_real( '/customer/orders' );

account_genius_check_same( $account_genius_keys( $account_genius_real_list[0] ?? null ), $account_genius_keys( $account_genius_sample['routes']['customer/orders'][0] ), 'sample orders have the list shape' );
account_genius_check_same( $account_genius_keys( $account_genius_real_detail ), $account_genius_keys( $account_genius_sample_detail ), 'sample orders have the detail shape' );
account_genius_check_same( $account_genius_keys( $account_genius_real_detail['items'][0] ?? null ), $account_genius_keys( $account_genius_sample_detail['items'][0] ), 'sample order items have the item shape' );
account_genius_check_same( $account_genius_keys( $account_genius_real_detail['totals'][0] ?? null ), $account_genius_keys( $account_genius_sample_detail['totals'][0] ), 'sample order totals have the totals shape' );
account_genius_check_same( $account_genius_keys( $account_genius_real_detail['status'] ), $account_genius_keys( $account_genius_sample_detail['status'] ), 'sample statuses have the status shape' );

$account_genius_real_dashboard = $account_genius_real( '/customer/dashboard' );
account_genius_check_same( $account_genius_keys( $account_genius_real_dashboard['stats'] ?? null ), $account_genius_keys( $account_genius_sample['routes']['customer/dashboard']['stats'] ), 'sample dashboard has the dashboard shape' );

foreach ( array( '/customer/addresses', '/customer/addresses/billing', '/customer/account', '/customer/payment-methods' ) as $account_genius_route ) {
	account_genius_check_same( $account_genius_keys( $account_genius_real( $account_genius_route ) ), $account_genius_keys( $account_genius_sample['routes'][ ltrim( $account_genius_route, '/' ) ] ), "sample {$account_genius_route} has the route shape" );
}

$account_genius_sample_form = $account_genius_sample['routes']['customer/addresses/billing'];
$account_genius_first_name  = array_values( array_filter( $account_genius_sample_form['fields'], fn( $field ) => 'billing_first_name' === $field['key'] ) )[0] ?? array();
account_genius_check_same( 'Alex', $account_genius_first_name['value'] ?? null, 'the sample address form is filled with the sample customer' );

$account_genius_order->delete( true );
$account_genius_product->delete( true );

// Preview mode.
wp_set_current_user( $account_genius_admin );
$_GET[ Preview::QUERY_ARG ] = wp_create_nonce( Preview::NONCE_ACTION );
account_genius_check( Preview::is_active(), 'managers with a valid nonce get the preview' );

$account_genius_boot = $account_genius_container->get( 'boot_payload' )->build();
account_genius_check_same( 'Alex Morgan', $account_genius_boot['user']['display_name'] ?? null, 'the preview shows the sample customer' );
account_genius_check( is_array( $account_genius_boot['auth'] ?? null ), 'the preview carries the auth settings for the guest screens' );

$_GET[ Preview::QUERY_ARG ] = 'bad-nonce';
account_genius_check( ! Preview::is_active(), 'an invalid nonce gets no preview' );

wp_set_current_user( $account_genius_customer );
$_GET[ Preview::QUERY_ARG ] = wp_create_nonce( Preview::NONCE_ACTION );
account_genius_check( ! Preview::is_active(), 'customers never get the preview' );

unset( $_GET[ Preview::QUERY_ARG ] );
wp_set_current_user( 0 );
