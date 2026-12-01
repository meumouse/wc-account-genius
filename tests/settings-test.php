<?php

/**
 * Settings: field normalization, validation, sanitization and the repository.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Settings\Field;
use MeuMouse\Account_Genius\Settings\Field_Types;

defined( 'ABSPATH' ) || exit;

// Field normalization.
$account_genius_threw = false;

try {
	Field::normalize( array( 'key' => 'Bad Key' ) );
} catch ( InvalidArgumentException $e ) {
	$account_genius_threw = true;
}

account_genius_check( $account_genius_threw, 'invalid field keys are rejected' );

$account_genius_field = Field::normalize( array( 'key' => 'flag', 'type' => 'toggle' ) );
account_genius_check_same( false, $account_genius_field['default'], 'toggles default to false' );
account_genius_check_same( 'private', $account_genius_field['visibility'], 'fields are private by default' );

$account_genius_icon_field = Field::normalize( array( 'key' => 'icon', 'type' => 'icon' ) );
account_genius_check_same( array(), $account_genius_icon_field['default'], 'icon fields default to no icon' );

// Validation and sanitization.
$account_genius_select = Field::normalize( array( 'key' => 'mode', 'type' => 'select', 'options' => array( 'a' => 'A', 'b' => 'B' ) ) );
account_genius_check_same( array(), Field_Types::validate( $account_genius_select, 'a', 'mode' ), 'a listed option is valid' );
account_genius_check( isset( Field_Types::validate( $account_genius_select, 'z', 'mode' )['mode'] ), 'an unlisted option is refused' );

$account_genius_color = Field::normalize( array( 'key' => 'color', 'type' => 'color' ) );
account_genius_check( isset( Field_Types::validate( $account_genius_color, 'red', 'color' )['color'] ), 'colors must be hex' );
account_genius_check_same( '#008aff', Field_Types::sanitize( $account_genius_color, '#008aff' ), 'hex colors are kept' );

account_genius_check( isset( Field_Types::validate( $account_genius_icon_field, array( 'source' => 'boxicons', 'name' => 'Bad Name' ), 'icon' )['icon'] ), 'malformed icon names are refused' );
account_genius_check_same(
	array( 'source' => 'boxicons', 'name' => 'cart', 'pack' => 'basic' ),
	Field_Types::sanitize( $account_genius_icon_field, array( 'source' => 'boxicons', 'name' => 'cart', 'pack' => 'nope', 'extra' => 1 ) ),
	'icon references are normalized (unknown pack → basic, extra keys dropped)'
);

$account_genius_number = Field::normalize( array( 'key' => 'size', 'type' => 'number', 'min' => 1, 'max' => 10, 'integer' => true ) );
account_genius_check( isset( Field_Types::validate( $account_genius_number, 11, 'size' )['size'] ), 'numbers above max are refused' );
account_genius_check_same( 10, Field_Types::sanitize( $account_genius_number, 15 ), 'numbers are clamped and cast' );

// Repository (General module).
$account_genius_settings = account_genius()->container()->get( 'settings' );

$account_genius_settings->reset( 'general' );

account_genius_check_same( 'canvas', $account_genius_settings->get( 'general', 'render_mode' ), 'render mode defaults to canvas' );
account_genius_check_same( 'fallback', $account_genius_settings->get( 'general', 'missing_key', 'fallback' ), 'unknown keys return the fallback' );

$account_genius_saved = $account_genius_settings->save( 'general', array( 'render_mode' => 'classic' ) );
account_genius_check( is_array( $account_genius_saved ), 'a valid partial update saves', $account_genius_saved );
account_genius_check_same( 'classic', $account_genius_settings->get( 'general', 'render_mode' ), 'the saved value is read back' );
account_genius_check_same( true, $account_genius_settings->get( 'general', 'search' ), 'keys not sent keep their value' );

$account_genius_error = $account_genius_settings->save( 'general', array( 'render_mode' => 'fullscreen' ) );
account_genius_check( is_wp_error( $account_genius_error ) && 422 === ( $account_genius_error->get_error_data()['status'] ?? 0 ), 'invalid values answer 422' );
account_genius_check( isset( $account_genius_error->get_error_data()['fields']['render_mode'] ), 'the error names the invalid field' );

$account_genius_unknown = $account_genius_settings->save( 'nope', array() );
account_genius_check( is_wp_error( $account_genius_unknown ) && 404 === ( $account_genius_unknown->get_error_data()['status'] ?? 0 ), 'unknown modules answer 404' );

account_genius_check( array_key_exists( 'render_mode', $account_genius_settings->public_values( 'general' ) ), 'public fields reach the customer payload' );
account_genius_check( ! array_key_exists( 'delete_data_on_uninstall', $account_genius_settings->public_values( 'general' ) ), 'private fields stay out of the customer payload' );

$account_genius_settings->reset( 'general' );
account_genius_check_same( 'canvas', $account_genius_settings->get( 'general', 'render_mode' ), 'reset restores the defaults' );
account_genius_check_same( 'canvas', account_genius()->container()->get( 'frontend.mode' )->current(), 'the render mode reads the settings' );

$account_genius_badged = \MeuMouse\Account_Genius\Settings\Field::for_client( \MeuMouse\Account_Genius\Settings\Field::normalize( array(
	'key'           => 'badged',
	'type'          => 'select',
	'options'       => array( 'a' => 'A', 'b' => 'B' ),
	'option_badges' => array( 'a' => 'Recommended' ),
) ) );
account_genius_check_same( array( array( 'value' => 'a', 'label' => 'A', 'badge' => 'Recommended' ), array( 'value' => 'b', 'label' => 'B' ) ), $account_genius_badged['options'], 'option badges reach the admin client on their option' );
account_genius_check( ! array_key_exists( 'option_badges', $account_genius_badged ), 'option_badges is folded into the options' );

// Fields kept in another plugin's option (WooCommerce's account settings on the General screen).
$account_genius_wc_option   = 'woocommerce_enable_myaccount_registration';
$account_genius_wc_previous = get_option( $account_genius_wc_option, null );

update_option( $account_genius_wc_option, 'no' );
account_genius_check_same( false, $account_genius_settings->get( 'general', 'wc_myaccount_registration' ), 'option fields read the WooCommerce option ("no" → false)' );

$account_genius_settings->save( 'general', array( 'wc_myaccount_registration' => true ) );
account_genius_check_same( 'yes', get_option( $account_genius_wc_option ), 'saving an option field writes "yes" to the WooCommerce option' );
account_genius_check( ! array_key_exists( 'wc_myaccount_registration', (array) ( get_option( 'account_genius_settings', array() )['general'] ?? array() ) ), 'option fields are not copied into account_genius_settings' );
account_genius_check( ! array_key_exists( 'wc_myaccount_registration', $account_genius_settings->export()['general'] ?? array() ), 'option fields stay out of exports' );

$account_genius_settings->save( 'general', array( 'render_mode' => 'canvas' ) );
account_genius_check_same( 'yes', get_option( $account_genius_wc_option ), 'saving other keys leaves the WooCommerce option alone' );

if ( null === $account_genius_wc_previous ) {
	delete_option( $account_genius_wc_option );
} else {
	update_option( $account_genius_wc_option, $account_genius_wc_previous );
}

$account_genius_settings->reset( 'general' );
