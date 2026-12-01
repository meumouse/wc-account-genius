<?php

/**
 * View manifests: the sections plugins change from PHP and what the panel receives.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Ui\Ui;
use MeuMouse\Account_Genius\Ui\View_Manifest;

defined( 'ABSPATH' ) || exit;

$account_genius_views = account_genius()->container()->get( 'ui.views' );

// The native sections match the slots the Vue views implement (app/src/customer/views/sections.json).
$account_genius_json = json_decode( (string) file_get_contents( ACCOUNT_GENIUS_DIR . 'app/src/customer/views/sections.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.

// Core views only: screens add-ons register are views too (screen-{id}).
foreach ( array_filter( $account_genius_views->definitions(), fn( $id ) => ! str_starts_with( $id, 'screen-' ), ARRAY_FILTER_USE_KEY ) as $account_genius_id => $account_genius_definition ) {
	$account_genius_sections = is_callable( $account_genius_definition['sections'] ) ? array() : array_map( fn( $section ) => $section['area'], $account_genius_definition['sections'] );

	account_genius_check_same( $account_genius_json[ $account_genius_id ]['areas'] ?? null, $account_genius_definition['areas'], "areas of the {$account_genius_id} view match sections.json" );
	account_genius_check_same( $account_genius_json[ $account_genius_id ]['sections'] ?? null, $account_genius_sections, "sections of the {$account_genius_id} view match sections.json" );
}

// Without filters a view keeps its default sections.
$account_genius_payload = $account_genius_views->payload( 'order', array( 'user_id' => 1 ) );

account_genius_check_same( array_keys( $account_genius_json['order']['sections'] ), array_column( $account_genius_payload['sections'], 'id' ), 'the order view keeps its sections in order' );
account_genius_check_same( '{}', wp_json_encode( $account_genius_payload['icons'] ), 'icons are an object' );

// A plugin hides, moves, renames, wraps, inserts and adds a column.
$account_genius_filter = function ( View_Manifest $view, array $context ): View_Manifest {
	account_genius_check_same( 7, $context['user_id'], 'the filter gets the context' );

	return $view->hide( 'order.downloads' )
		->move( 'tracking', 'main', array( 'before' => 'items' ) )
		->set_props( 'items', array( 'title' => 'Products', 'color' => 'red' ) )
		->insert( Ui::notice( array( 'text' => 'Ships tomorrow' ) ), array( 'after' => 'tracker' ), 'shipping-notice' )
		->wrap( 'note', Ui::card( array( 'title' => 'Your note' ) ) )
		->replace( 'updates', Ui::text( 'No updates here' ) )
		->hide( 'no-such-section' );
};
$account_genius_region = fn( array $nodes ) => array_merge( $nodes, array( Ui::badge( 'VIP', array( 'icon' => 'crown' ) ) ) );

add_filter( 'Account_Genius/Ui/View/order', $account_genius_filter, 10, 2 );
add_filter( 'Account_Genius/Ui/Region/order.sidebar', $account_genius_region );

// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- the unknown prop notice is expected.
set_error_handler( fn() => true, E_USER_NOTICE );
$account_genius_payload = $account_genius_views->payload( 'order', array( 'user_id' => 7 ) );
restore_error_handler();

remove_filter( 'Account_Genius/Ui/View/order', $account_genius_filter, 10 );
remove_filter( 'Account_Genius/Ui/Region/order.sidebar', $account_genius_region );

$account_genius_sections = array_column( $account_genius_payload['sections'], null, 'id' );
$account_genius_ids      = array_keys( $account_genius_sections );

account_genius_check( ! isset( $account_genius_sections['downloads'] ), 'hidden sections are left out' );
account_genius_check_same( 'main', $account_genius_sections['tracking']['area'] ?? null, 'moved sections change area' );
account_genius_check( array_search( 'tracking', $account_genius_ids, true ) < array_search( 'items', $account_genius_ids, true ), 'moved sections land before their anchor' );
account_genius_check_same( array( 'title' => 'Products' ), (array) ( $account_genius_sections['items']['props'] ?? array() ), 'only public props are kept' );
account_genius_check_same( 'notice', $account_genius_sections['shipping-notice']['node']['component'] ?? null, 'inserted nodes are sent validated' );
account_genius_check_same( 'top', $account_genius_sections['shipping-notice']['area'] ?? null, 'inserted nodes take the area of their anchor' );
account_genius_check_same( array_search( 'tracker', $account_genius_ids, true ) + 1, array_search( 'shipping-notice', $account_genius_ids, true ), 'inserted nodes land after their anchor' );
account_genius_check_same( 'card', $account_genius_sections['note']['wrap']['component'] ?? null, 'wrapped sections carry their wrapper' );
account_genius_check( ! isset( $account_genius_sections['updates'] ) && isset( $account_genius_sections['updates-replacement'] ), 'replaced sections become nodes' );
account_genius_check_same( 'sidebar', $account_genius_sections['region-order-sidebar']['area'] ?? null, 'region nodes land in their area' );

if ( account_genius()->container()->get( 'icons.catalog' )->is_available() ) {
	account_genius_check( isset( ( (array) $account_genius_payload['icons'] )['boxicons:crown:basic'] ), 'icons of inserted nodes are sent' );
}

// Columns of the orders table, and their cells.
$account_genius_columns = function ( View_Manifest $view ): View_Manifest {
	return $view->add_column( 'tracking', 'Tracking', fn( $row ) => Ui::badge( 'Row ' . $row ), array( 'after' => 'status' ) )
		->hide_column( 'date' )
		->set_column_label( 'total', 'Amount' );
};

add_filter( 'Account_Genius/Ui/View/orders', $account_genius_columns );

$account_genius_manifest = $account_genius_views->manifest( 'orders', array( 'user_id' => 1 ) );
$account_genius_payload  = $account_genius_views->payload( 'orders', array(), $account_genius_manifest );
$account_genius_cells    = $account_genius_views->cells( $account_genius_manifest, 5 );

remove_filter( 'Account_Genius/Ui/View/orders', $account_genius_columns );

account_genius_check_same(
	array(
		array( 'key' => 'number' ),
		array( 'key' => 'status' ),
		array( 'key' => 'tracking', 'label' => 'Tracking', 'custom' => true ),
		array( 'key' => 'total', 'label' => 'Amount', 'align' => 'right' ),
		array( 'key' => 'actions', 'align' => 'right' ),
	),
	$account_genius_payload['columns'],
	'columns: native headers are left to the panel, added and renamed ones are sent'
);
account_genius_check_same( 'Row 5', $account_genius_cells['tracking']['nodes'][0]['props']['text'] ?? null, 'cells are built per row' );

// Item regions: nothing without a filter, validated nodes with one.
account_genius_check_same( null, $account_genius_views->item_region( 'downloads.item.actions', array() ), 'item regions without filters send nothing' );

$account_genius_item = fn( array $nodes, array $context ) => array( Ui::button( 'Gift ' . $context['download']['id'] ) );

add_filter( 'Account_Genius/Ui/Region/downloads.item.actions', $account_genius_item, 10, 2 );
$account_genius_actions = $account_genius_views->item_region( 'downloads.item.actions', array( 'download' => array( 'id' => 'x1' ) ) );
remove_filter( 'Account_Genius/Ui/Region/downloads.item.actions', $account_genius_item, 10 );

account_genius_check_same( 'Gift x1', $account_genius_actions['nodes'][0]['props']['label'] ?? null, 'item regions get their item' );

// In the preview a failing filter is skipped instead of breaking the editor.
$account_genius_broken = function ( View_Manifest $view, array $context ) {
	return $context['order']->get_id(); // No order in the preview.
};

add_filter( 'Account_Genius/Ui/View/order', $account_genius_broken, 10, 2 );
$account_genius_payload = $account_genius_views->payload( 'order', array( 'preview' => true ) );
remove_filter( 'Account_Genius/Ui/View/order', $account_genius_broken, 10 );

account_genius_check( is_array( $account_genius_payload ) && count( $account_genius_payload['sections'] ) > 0, 'a failing filter in the preview keeps the default view' );

// The dashboard follows the widgets of the layout.
$account_genius_payload = $account_genius_views->payload( 'dashboard', array( 'widgets' => array( 'welcome', 'stats' ) ) );

account_genius_check_same( array( 'welcome', 'stats' ), array_column( $account_genius_payload['sections'], 'id' ), 'dashboard sections are the layout widgets' );

// Default props of components.
$account_genius_defaults = fn() => array( 'button' => array( 'size' => 'sm' ) );

add_filter( 'Account_Genius/Ui/Component_Defaults', $account_genius_defaults );
account_genius()->container()->get( 'ui.catalog' )->flush();

$account_genius_clean = account_genius()->container()->get( 'ui.sanitizer' )->sanitize( array( Ui::button( 'A' ), Ui::button( 'B', array( 'size' => 'lg' ) ) ) );

remove_filter( 'Account_Genius/Ui/Component_Defaults', $account_genius_defaults );
account_genius()->container()->get( 'ui.catalog' )->flush();

account_genius_check_same( array( 'sm', 'lg' ), array_map( fn( $node ) => $node['props']['size'] ?? null, $account_genius_clean['nodes'] ), 'component defaults apply unless the node sets the prop' );

// The boot payload carries the views drawn from it.
$account_genius_boot = account_genius()->container()->get( 'boot_payload' )->build();

account_genius_check( isset( $account_genius_boot['ui']['views'] ), 'the boot payload has the view manifests' );
