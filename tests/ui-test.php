<?php

/**
 * Nodes built in PHP for the panel: the factory, the catalog and the sanitizer.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Ui\Node;
use MeuMouse\Account_Genius\Ui\Ui;

defined( 'ABSPATH' ) || exit;

$account_genius_ui = account_genius()->container()->get( 'ui.sanitizer' );

// The factory builds plain arrays; actions and nested nodes become arrays too.
$account_genius_card = Ui::card( array( 'title' => 'Points' ), array(
	Ui::metric( array( 'label' => 'Balance', 'value' => 1250, 'icon' => 'gift' ) ),
	Ui::button( 'Redeem', array( 'icon' => 'check' ) )->action( Ui::request( 'POST', 'my-plugin/v1/redeem', array(
		'confirm' => 'Redeem 1,000 points?',
		'then'    => 'reload',
		'body'    => array( 'points' => 1000 ),
	) ) ),
) );

$account_genius_clean = $account_genius_ui->sanitize( array( $account_genius_card ) );
$account_genius_tree  = $account_genius_clean['nodes'][0] ?? array();

account_genius_check_same( 'card', $account_genius_tree['component'] ?? null, 'a card survives' );
account_genius_check_same( array( 'title' => 'Points' ), $account_genius_tree['props'] ?? null, 'only the props it was given are sent' );
account_genius_check_same( array( 'source' => 'boxicons', 'name' => 'gift', 'pack' => 'basic' ), $account_genius_tree['children'][0]['props']['icon'] ?? null, 'icon names become references' );
account_genius_check_same( 1250, $account_genius_tree['children'][0]['props']['value'] ?? null, 'numeric metric values stay numbers' );

$account_genius_request = $account_genius_tree['children'][1]['action'] ?? array();

account_genius_check_same( 'request', $account_genius_request['type'] ?? null, 'button actions survive' );
account_genius_check_same( rest_url( 'my-plugin/v1/redeem' ), $account_genius_request['url'] ?? null, 'request paths become URLs under the REST root' );
account_genius_check_same( 'reload', $account_genius_request['then'] ?? null, 'then is kept' );
account_genius_check_same( array( 'points' => 1000 ), $account_genius_request['body'] ?? null, 'the body is kept' );
account_genius_check_same( array( 'title' => 'Redeem 1,000 points?', 'message' => '', 'confirm_label' => '', 'danger' => false ), $account_genius_request['confirm'] ?? null, 'a confirmation string becomes a title' );

account_genius_check_same(
	array( 'boxicons:check:basic', 'boxicons:gift:basic' ),
	( function ( array $refs ): array {
		$keys = array_map( array( MeuMouse\Account_Genius\Icons\Icon_Ref::class, 'key' ), $refs );
		sort( $keys );
		return $keys;
	} )( $account_genius_clean['icons'] ),
	'the icons of the tree are collected for the payload'
);

// Unknown components, props, children and actions are dropped.
$account_genius_clean = $account_genius_ui->sanitize( array(
	array( 'component' => 'script', 'props' => array( 'src' => 'https://example.com/x.js' ) ),
	array( 'component' => 'badge', 'props' => array( 'text' => 'New', 'onclick' => 'alert(1)', 'class' => 'x' ) ),
	array( 'component' => 'badge', 'props' => array( 'text' => 'Kids' ), 'children' => array( Ui::text( 'never' ) ), 'action' => Ui::open( 'https://example.com' ) ),
	array( 'component' => 'badge', 'props' => array( 'tone' => 'success' ) ),
	'not a node',
) );

account_genius_check_same(
	array(
		array( 'component' => 'badge', 'props' => array( 'text' => 'New' ) ),
		array( 'component' => 'badge', 'props' => array( 'text' => 'Kids' ) ),
	),
	$account_genius_clean['nodes'],
	'unknown components and props, children of leaf components, unsupported actions and nodes missing required props are dropped'
);

// Text stays text; HTML only survives in the html component, through wp_kses_post().
$account_genius_clean = $account_genius_ui->sanitize( array(
	Ui::text( '<img src=x onerror=alert(1)>' ),
	Ui::html( '<p onclick="alert(1)">Hi <script>alert(1)</script><strong>there</strong></p>' ),
) );

account_genius_check_same( '<img src=x onerror=alert(1)>', $account_genius_clean['nodes'][0]['props']['text'] ?? null, 'text is sent as is (the panel renders it as text)' );
account_genius_check_same( '<p>Hi alert(1)<strong>there</strong></p>', $account_genius_clean['nodes'][1]['props']['html'] ?? null, 'html goes through wp_kses_post()' );

// Enums, numbers and URLs.
$account_genius_clean = $account_genius_ui->sanitize( array(
	Ui::grid( array( Ui::divider() ), array( 'columns' => '3', 'gap' => 'huge' ) ),
	Ui::image( 'javascript:alert(1)' ),
	Ui::button( 'Go' )->action( Ui::open( 'javascript:alert(1)' ) ),
	Ui::link( 'Mail' )->action( Ui::open( 'mailto:help@example.com', true ) ),
	Ui::metric( array( 'label' => 'Orders', 'value' => 3 ) )->action( Ui::copy( 'x' ) ),
) );

account_genius_check_same( array( 'columns' => 3 ), $account_genius_clean['nodes'][0]['props'] ?? null, 'enum values keep their declared type; invalid ones are dropped' );
account_genius_check_same( array( 'component' => 'divider' ), $account_genius_clean['nodes'][0]['children'][0] ?? null, 'empty props are left out' );
account_genius_check_same( 'button', $account_genius_clean['nodes'][1]['component'] ?? null, 'an image without a safe URL is dropped' );
account_genius_check( ! isset( $account_genius_clean['nodes'][1]['action'] ), 'javascript: links are dropped' );
account_genius_check_same( array( 'type' => 'link', 'url' => 'mailto:help@example.com', 'new_tab' => true ), $account_genius_clean['nodes'][2]['action'] ?? null, 'mailto links are kept' );
account_genius_check( ! isset( $account_genius_clean['nodes'][3]['action'] ), 'metrics accept only link and navigate actions' );

// Requests only reach this site's REST root.
$account_genius_paths = array(
	'https://example.com/wp-json/x/v1/y' => false,
	'//example.com/x'                    => false,
	'my-plugin/v1/../../wp-admin'        => false,
	'/account-genius/v1/customer/orders' => true,
	rest_url( 'my-plugin/v1/a' )         => true,
);

foreach ( $account_genius_paths as $account_genius_path => $account_genius_allowed ) {
	$account_genius_clean = $account_genius_ui->sanitize( array( Ui::button( 'Go' )->action( Ui::request( 'POST', $account_genius_path ) ) ) );

	account_genius_check_same( $account_genius_allowed, isset( $account_genius_clean['nodes'][0]['action'] ), 'request path ' . $account_genius_path );
}

// Modals and navigation.
$account_genius_clean = $account_genius_ui->sanitize( array(
	Ui::button( 'Details' )->action( Ui::modal( 'Details', array( Ui::text( 'Inside' ) ), array( 'size' => 'xl' ) ) ),
	Ui::button( 'Empty' )->action( Ui::modal( 'Empty', array( Ui::component( 'nope' ) ) ) ),
	Ui::link( 'Order' )->action( Ui::navigate( 'View-Order', 42 ) ),
) );

account_genius_check_same(
	array( 'type' => 'modal', 'title' => 'Details', 'nodes' => array( array( 'component' => 'text', 'props' => array( 'text' => 'Inside' ) ) ) ),
	$account_genius_clean['nodes'][0]['action'] ?? null,
	'modal content is sanitized and invalid sizes are dropped'
);
account_genius_check( ! isset( $account_genius_clean['nodes'][1]['action'] ), 'a modal with no valid content is dropped' );
account_genius_check_same( array( 'type' => 'navigate', 'endpoint' => 'view-order', 'value' => '42' ), $account_genius_clean['nodes'][2]['action'] ?? null, 'navigate actions keep a clean endpoint' );

// List items: invalid items are dropped, links keep a URL or an endpoint.
$account_genius_clean = $account_genius_ui->sanitize( array(
	Ui::list( array(
		array( 'id' => 'a', 'title' => 'First', 'link' => array( 'label' => 'Open', 'endpoint' => 'orders' ) ),
		array( 'id' => 'b' ),
		array( 'id' => 'c', 'title' => 'Third', 'tone' => 'pink', 'link' => array( 'label' => 'Bad', 'url' => 'javascript:x' ) ),
	) ),
) );

account_genius_check_same(
	array(
		array( 'id' => 'a', 'title' => 'First', 'link' => array( 'label' => 'Open', 'endpoint' => 'orders', 'value' => '' ) ),
		array( 'id' => 'c', 'title' => 'Third' ),
	),
	$account_genius_clean['nodes'][0]['props']['items'] ?? null,
	'list items are validated one by one'
);

// Limits.
$account_genius_deep = Ui::text( 'bottom' );

for ( $account_genius_level = 0; $account_genius_level < 20; $account_genius_level++ ) {
	$account_genius_deep = Ui::stack( array( $account_genius_deep ) );
}

$account_genius_clean = $account_genius_ui->sanitize( array( $account_genius_deep ) );
$account_genius_depth = 0;
$account_genius_node  = $account_genius_clean['nodes'][0] ?? null;

while ( is_array( $account_genius_node ) ) {
	++$account_genius_depth;
	$account_genius_node = $account_genius_node['children'][0] ?? null;
}

account_genius_check_same( MeuMouse\Account_Genius\Ui\Sanitizer::MAX_DEPTH, $account_genius_depth, 'trees are cut at the maximum depth' );

$account_genius_clean = $account_genius_ui->sanitize( array_fill( 0, 600, Ui::divider() ) );

account_genius_check_same( MeuMouse\Account_Genius\Ui\Sanitizer::MAX_NODES, count( $account_genius_clean['nodes'] ), 'trees are capped in size' );

// Add-on components come from the catalog filter.
$account_genius_catalog_filter = function ( array $components ): array {
	$components['my-plugin/points'] = array(
		'props'  => array( 'balance' => array( 'type' => 'int', 'required' => true ) ),
		'action' => array( 'navigate' ),
	);
	$components['Bad Name']         = array( 'props' => array() );

	return $components;
};

add_filter( 'Account_Genius/Ui/Catalog', $account_genius_catalog_filter );
account_genius()->container()->get( 'ui.catalog' )->flush();

$account_genius_clean = $account_genius_ui->sanitize( array(
	Ui::component( 'my-plugin/points', array( 'balance' => '30', 'extra' => true ) )->action( Ui::navigate( 'points' ) ),
	new Node( 'Bad Name' ),
) );

account_genius_check_same(
	array( array( 'component' => 'my-plugin/points', 'props' => array( 'balance' => 30 ), 'action' => array( 'type' => 'navigate', 'endpoint' => 'points', 'value' => '' ) ) ),
	$account_genius_clean['nodes'],
	'add-on components are validated with the props they declare; invalid names are ignored'
);

remove_filter( 'Account_Genius/Ui/Catalog', $account_genius_catalog_filter );
account_genius()->container()->get( 'ui.catalog' )->flush();

// The payload carries the icon data and serializes props as JSON objects.
$account_genius_payload = Ui::payload( array( Ui::badge( 'Gift', array( 'icon' => 'gift' ) ) ) );
$account_genius_json    = json_decode( (string) wp_json_encode( $account_genius_payload ), true );

account_genius_check_same( 'badge', $account_genius_json['nodes'][0]['component'] ?? null, 'the payload has the nodes' );

if ( account_genius()->container()->get( 'icons.catalog' )->is_available() ) {
	account_genius_check( isset( $account_genius_json['icons']['boxicons:gift:basic'] ), 'the payload has the SVG data of the icons' );
}

account_genius_check_same( '{}', wp_json_encode( Ui::payload( array() )['icons'] ), 'icons are an object even when empty' );
