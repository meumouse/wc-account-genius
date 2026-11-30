<?php

/**
 * Order statuses: defaults, statuses of plugins, the merchant's choices, groups, progress steps and
 * order actions through the API.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Order_Statuses;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_statuses  = $account_genius_container->get( 'customer.statuses' );
$account_genius_customer  = account_genius_test_user( 'customer' );

// Defaults: the core tabs keep the statuses they always had.
$account_genius_statuses->flush();

account_genius_check_same(
	array(
		'open'      => array( 'failed', 'on-hold', 'pending', 'processing' ),
		'completed' => array( 'completed' ),
		'closed'    => array( 'cancelled', 'refunded' ),
	),
	( function ( array $groups ): array {
		$map = array();

		foreach ( $groups as $group ) {
			// Core statuses only: the site may have statuses of plugins too.
			$map[ $group['id'] ] = array_values( array_filter( $group['statuses'], array( Order_Statuses::class, 'is_core' ) ) );
			sort( $map[ $group['id'] ] );
		}

		return $map;
	} )( $account_genius_statuses->groups() ),
	'core statuses land in the core tabs'
);
account_genius_check( true === $account_genius_statuses->get( 'cancelled' )['stopped'], 'cancelled orders stop the progress' );
account_genius_check_same( 'on_hold', Order_Statuses::field_key( 'on-hold' ), 'status keys become settings keys' );
account_genius_check_same( 's_1st', Order_Statuses::field_key( '1st' ), 'settings keys start with a letter' );

// A status of a plugin.
$account_genius_register = fn( array $statuses ) => array_merge( $statuses, array( 'wc-shipped' => 'Shipped' ) );

add_filter( 'wc_order_statuses', $account_genius_register );
$account_genius_statuses->flush();

$account_genius_shipped = $account_genius_statuses->get( 'wc-shipped' );

account_genius_check_same( 'Shipped', $account_genius_shipped['label'] ?? null, 'statuses of plugins are listed' );
account_genius_check_same( 'open', $account_genius_shipped['group'] ?? null, 'statuses of plugins default to "In progress"' );
account_genius_check( array_key_exists( 'step', $account_genius_shipped ) && null === $account_genius_shipped['step'], 'statuses of plugins are not steps by default' );
account_genius_check_same( 'Shipped', $account_genius_statuses->custom()['shipped'] ?? null, 'the settings list the statuses of plugins' );

// The settings schema is built on init: build it again with the new status.
$account_genius_module = $account_genius_container->get( 'modules' )->get( 'order_statuses' );
$account_genius_container->get( 'settings.schema' )->register_module( $account_genius_module );

$account_genius_fields = array_column( $account_genius_container->get( 'modules' )->get( 'order_statuses' )->settings()[0]['fields'], null, 'key' );

account_genius_check( isset( $account_genius_fields['shipped'], $account_genius_fields['on_hold'] ), 'the settings have a group of fields per status' );
account_genius_check( in_array( 'step', array_column( $account_genius_fields['shipped']['fields'], 'key' ), true ) && ! in_array( 'step', array_column( $account_genius_fields['on_hold']['fields'], 'key' ), true ), 'only statuses of plugins can become steps' );

// The merchant's choices (module settings).
$account_genius_saved = $account_genius_container->get( 'settings' )->save( 'order_statuses', array(
	'statuses' => array(
		'shipped' => array( 'group' => 'completed', 'tone' => 'success', 'icon' => array( 'source' => 'boxicons', 'name' => 'truck', 'pack' => 'basic' ), 'stopped' => false, 'step' => true, 'step_after' => 'processing', 'step_label' => 'On its way' ),
	),
) );

account_genius_check( ! is_wp_error( $account_genius_saved ), 'the choices are saved', is_wp_error( $account_genius_saved ) ? $account_genius_saved->get_error_data() : null );

$account_genius_statuses->flush();
$account_genius_shipped = $account_genius_statuses->get( 'shipped' );

account_genius_check_same( 'completed', $account_genius_shipped['group'], 'the merchant moves a status to another tab' );
account_genius_check_same( 'success', $account_genius_shipped['tone'], 'the merchant picks the tone' );
account_genius_check_same( array( 'after' => 'processing', 'label' => 'On its way' ), $account_genius_shipped['step'], 'the merchant makes a status a step' );
account_genius_check( in_array( 'shipped', array_column( $account_genius_statuses->groups(), 'statuses', 'id' )['completed'], true ), 'the tab of a status follows the choice' );

// The progress of an order with that status.
$account_genius_order = wc_create_order( array( 'customer_id' => $account_genius_customer ) );
$account_genius_order->set_status( 'processing' );
$account_genius_order->save();
$account_genius_order->set_status( 'shipped' );
$account_genius_order->save();

$account_genius_order = wc_get_order( $account_genius_order->get_id() );
$account_genius_tracker = $account_genius_container->get( 'customer.orders' )->tracker( $account_genius_order );
$account_genius_steps   = array_column( $account_genius_tracker['steps'], null, 'key' );

account_genius_check_same( array( 'placed', 'paid', 'processing', 'shipped', 'completed' ), array_column( $account_genius_tracker['steps'], 'key' ), 'steps of plugins sit after their core step' );
account_genius_check_same( 'On its way', $account_genius_steps['shipped']['label'], 'the step has its name' );
account_genius_check( $account_genius_steps['shipped']['done'] && $account_genius_steps['processing']['done'] && ! $account_genius_steps['completed']['done'], 'the order reached the step, not "Completed"' );
account_genius_check( null !== $account_genius_steps['shipped']['date'], 'the step date is the moment the order got the status' );
account_genius_check_same( 'active', $account_genius_tracker['state'], 'the progress goes on' );
account_genius_check_same( 'success', Formatter::status( $account_genius_order )['tone'], 'badges follow the chosen tone' );
account_genius_check_same( 'truck', Formatter::status( $account_genius_order )['icon']['name'] ?? null, 'badges carry the chosen icon' );

// A plugin sets the status as an end of the progress.
$account_genius_stop = function ( array $statuses ): array {
	$statuses['shipped']['stopped'] = true;

	return $statuses;
};

add_filter( 'Account_Genius/Orders/Statuses', $account_genius_stop );
$account_genius_statuses->flush();

account_genius_check_same( 'shipped', $account_genius_container->get( 'customer.orders' )->tracker( $account_genius_order )['state'], 'plugins change statuses through the filter' );

remove_filter( 'Account_Genius/Orders/Statuses', $account_genius_stop );

// Order actions through the API.
$account_genius_actions = fn( array $actions ) => array_merge( $actions, array( array( 'id' => 'confirm-receipt', 'label' => 'I got it', 'request' => array( 'path' => 'my-plugin/v1/received', 'body' => array( 'order' => 1 ) ) ) ) );
$account_genius_meta    = fn( array $meta, string $id ) => 'confirm-receipt' === $id ? array( 'icon' => 'check', 'variant' => 'primary', 'confirm' => 'Did it arrive?' ) : $meta;

add_filter( 'Account_Genius/Orders/Actions', $account_genius_actions );
add_filter( 'Account_Genius/Orders/Action_Meta', $account_genius_meta, 10, 2 );

// The customer views the order (view_order capability).
wp_set_current_user( $account_genius_customer );
$account_genius_detail = $account_genius_container->get( 'customer.orders' )->get( $account_genius_customer, $account_genius_order->get_id() );
wp_set_current_user( 0 );

remove_filter( 'Account_Genius/Orders/Actions', $account_genius_actions );
remove_filter( 'Account_Genius/Orders/Action_Meta', $account_genius_meta, 10 );

$account_genius_action = array_column( $account_genius_detail['actions'], null, 'id' )['confirm-receipt'] ?? array();
$account_genius_node   = $account_genius_action['node']['nodes'][0] ?? array();

account_genius_check_same( 'button', $account_genius_node['component'] ?? null, 'actions through the API become a button node' );
account_genius_check_same( rest_url( 'my-plugin/v1/received' ), $account_genius_node['action']['url'] ?? null, 'the node calls the route of the plugin' );
account_genius_check_same( 'Did it arrive?', $account_genius_node['action']['confirm']['title'] ?? null, 'the node asks first' );
account_genius_check_same( 'reload', $account_genius_node['action']['then'] ?? null, 'the order reloads after the action' );
account_genius_check_same( 'primary', $account_genius_node['props']['variant'] ?? null, 'the node keeps the variant' );

// Clean up.
$account_genius_order->delete( true );
$account_genius_container->get( 'settings' )->reset( 'order_statuses' );
remove_filter( 'wc_order_statuses', $account_genius_register );
$account_genius_container->get( 'settings.schema' )->register_module( $account_genius_module );
$account_genius_statuses->flush();
