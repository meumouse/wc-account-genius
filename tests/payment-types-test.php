<?php

/**
 * Saved payment methods: token types, card brand colors and the ways to add a method.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Payments\Method_Types;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_types     = $account_genius_container->get( 'payments.types' );
$account_genius_customer  = account_genius_test_user( 'customer' );

// Token types: cards are drawn as card faces, other types with their icon and details.
$account_genius_card = new WC_Payment_Token_CC();
$account_genius_card->set_token( 'tok_test_card' );
$account_genius_card->set_gateway_id( 'test-gateway' );
$account_genius_card->set_card_type( 'visa' );
$account_genius_card->set_last4( '4242' );
$account_genius_card->set_expiry_month( '12' );
$account_genius_card->set_expiry_year( '2030' );
$account_genius_card->set_user_id( $account_genius_customer );
$account_genius_card->save();

$account_genius_bank = new WC_Payment_Token_ECheck();
$account_genius_bank->set_token( 'tok_test_bank' );
$account_genius_bank->set_gateway_id( 'test-gateway' );
$account_genius_bank->set_last4( '6789' );
$account_genius_bank->set_user_id( $account_genius_customer );
$account_genius_bank->save();

$account_genius_card_info = $account_genius_types->describe( $account_genius_card );
$account_genius_bank_info = $account_genius_types->describe( $account_genius_bank );

account_genius_check_same( 'card', $account_genius_card_info['kind'], 'cards are drawn as card faces' );
account_genius_check_same( 'other', $account_genius_bank_info['kind'], 'bank accounts are not cards' );
account_genius_check_same( 'bank', $account_genius_bank_info['icon']['name'] ?? null, 'bank accounts have their icon' );
account_genius_check_same( array( '•••• 6789' ), $account_genius_bank_info['details'], 'bank accounts show their last digits' );

// A gateway's own token type.
$account_genius_paypal = fn( array $types ) => array_merge( $types, array(
	'eCheck' => array(
		'label'   => 'PayPal',
		'icon'    => array( 'source' => 'boxicons', 'name' => 'paypal', 'pack' => 'brands' ),
		'details' => fn( WC_Payment_Token $token ) => array( 'alex@paypal.example' ),
	),
) );

add_filter( 'Account_Genius/Payment_Methods/Types', $account_genius_paypal );
$account_genius_bank_info = $account_genius_types->describe( $account_genius_bank );
remove_filter( 'Account_Genius/Payment_Methods/Types', $account_genius_paypal );

account_genius_check_same( array( 'PayPal', array( 'alex@paypal.example' ) ), array( $account_genius_bank_info['type_label'], $account_genius_bank_info['details'] ), 'gateways describe their token types' );

// The list sends the description of each method (WooCommerce hides tokens of gateways that are off:
// the test gateway is not a real one).
$account_genius_keep = fn( $tokens, $user_id ) => $user_id === $account_genius_customer ? array( $account_genius_card->get_id() => $account_genius_card, $account_genius_bank->get_id() => $account_genius_bank ) : $tokens;

add_filter( 'woocommerce_get_customer_payment_tokens', $account_genius_keep, 99, 2 );
$account_genius_list    = $account_genius_container->get( 'customer.payment_methods' )->list( $account_genius_customer );
$account_genius_methods = array_column( $account_genius_list['methods'], null, 'id' );

remove_filter( 'woocommerce_get_customer_payment_tokens', $account_genius_keep, 99 );

account_genius_check_same( 'card', $account_genius_methods[ $account_genius_card->get_id() ]['kind'] ?? null, 'the list says how each method is drawn' );
account_genius_check( array_key_exists( 'add_options', $account_genius_list ), 'the list has the ways to add a method' );

// Brand colors are appearance properties.
$account_genius_components = $account_genius_container->get( 'appearance.components' )->components();
$account_genius_props      = array_column( $account_genius_components['payment-card']['properties'] ?? array(), 'default', 'key' );

account_genius_check_same( '#1a1f71', $account_genius_props['visa-from'] ?? null, 'card brand colors become properties of the "Payment cards" component' );
account_genius_check( isset( $account_genius_props['american-express-to'] ), 'brand names become slugs' );
account_genius_check_same( 'american-express', Method_Types::brand_slug( 'American Express' ), 'brand slugs drop spaces' );

$account_genius_brand = fn( array $brands ) => array_merge( $brands, array( 'Cabal' => array( 'label' => 'Cabal', 'from' => '#004a8f', 'to' => 'not a color' ) ) );

add_filter( 'Account_Genius/Payment_Methods/Brands', $account_genius_brand );
$account_genius_brands = $account_genius_types->brands();
remove_filter( 'Account_Genius/Payment_Methods/Brands', $account_genius_brand );

account_genius_check_same( array( 'label' => 'Cabal', 'from' => '#004a8f', 'to' => '{color.primary-hover}' ), $account_genius_brands['cabal'] ?? null, 'plugins add brands; invalid colors fall back to the primary ones' );

// Ways to add a method.
$account_genius_add = fn( array $options ) => array_merge( $options, array(
	array( 'gateway' => 'My Gateway', 'label' => 'Pix', 'mode' => 'component' ),
	array( 'gateway' => 'other', 'mode' => 'teleport', 'url' => 'javascript:alert(1)' ),
	array( 'label' => 'No gateway' ),
) );

add_filter( 'Account_Genius/Payment_Methods/Add', $account_genius_add );
$account_genius_options = array_column( $account_genius_types->add_options( 'https://shop.example/my-account/add-payment-method/' ), null, 'gateway' );
remove_filter( 'Account_Genius/Payment_Methods/Add', $account_genius_add );

account_genius_check_same( 'component', $account_genius_options['mygateway']['mode'] ?? null, 'gateways add methods in a component' );
account_genius_check_same( array( 'gateway' => 'other', 'label' => 'other', 'mode' => 'server', 'url' => '' ), $account_genius_options['other'] ?? null, 'unknown modes become the add payment method page; unsafe URLs are dropped' );
account_genius_check( ! isset( $account_genius_options[''] ), 'options need a gateway' );

// Clean up.
WC_Payment_Tokens::delete( $account_genius_card->get_id() );
WC_Payment_Tokens::delete( $account_genius_bank->get_id() );
