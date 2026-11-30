<?php

/**
 * Navigation model: group titles, submenus, badges, counters and visibility conditions.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_tabs      = $account_genius_container->get( 'tabs' );
$account_genius_boot      = $account_genius_container->get( 'boot_payload' );
$account_genius_customer  = get_userdata( account_genius_test_user( 'customer' ) );

delete_option( 'account_genius_tabs' );

$account_genius_defaults = $account_genius_tabs->all();
$account_genius_by_id    = array_column( $account_genius_defaults, null, 'id' );

// Normalization.
$account_genius_heading = $account_genius_tabs->normalize( array( 'id' => 'shopping', 'type' => 'heading', 'label' => 'Shopping', 'parent' => 'orders', 'count' => 'orders', 'badge' => 'New', 'highlight' => true ) );

account_genius_check_same( 'heading', $account_genius_heading['type'], 'group titles are a tab type' );
account_genius_check( '' === $account_genius_heading['parent'] && '' === $account_genius_heading['count'] && '' === $account_genius_heading['badge'] && false === $account_genius_heading['highlight'], 'group titles carry no parent, counter, badge or highlight', $account_genius_heading );

$account_genius_child = $account_genius_tabs->normalize( array( 'id' => 'help', 'type' => 'link', 'label' => 'Help', 'url' => 'https://example.test', 'parent' => 'Orders', 'badge' => str_repeat( 'x', 40 ), 'count' => 'Pending Orders' ) );

account_genius_check_same( 'orders', $account_genius_child['parent'], 'parents are sanitized as slugs' );
account_genius_check_same( 20, mb_strlen( $account_genius_child['badge'] ), 'badges are capped at 20 characters' );
account_genius_check_same( 'pendingorders', $account_genius_child['count'], 'counter sources are sanitized as keys' );

// Validation of submenus.
$account_genius_invalid = $account_genius_tabs->save( array_merge( $account_genius_defaults, array(
	array( 'id' => 'a', 'type' => 'link', 'label' => 'A', 'url' => 'https://example.test/a', 'parent' => 'missing' ),
) ) );
account_genius_check( is_wp_error( $account_genius_invalid ), 'a parent must exist' );

$account_genius_invalid = $account_genius_tabs->save( array_merge( $account_genius_defaults, array(
	array( 'id' => 'group', 'type' => 'heading', 'label' => 'Group' ),
	array( 'id' => 'a', 'type' => 'link', 'label' => 'A', 'url' => 'https://example.test/a', 'parent' => 'group' ),
) ) );
account_genius_check( is_wp_error( $account_genius_invalid ), 'a group title can\'t be a parent' );

$account_genius_invalid = $account_genius_tabs->save( array_merge( $account_genius_defaults, array(
	array( 'id' => 'a', 'type' => 'link', 'label' => 'A', 'url' => 'https://example.test/a', 'parent' => 'orders' ),
	array( 'id' => 'b', 'type' => 'link', 'label' => 'B', 'url' => 'https://example.test/b', 'parent' => 'a' ),
) ) );
account_genius_check( is_wp_error( $account_genius_invalid ), 'submenus are one level deep' );

// Navigation built for a customer.
$account_genius_saved = $account_genius_tabs->save( array(
	array( 'id' => 'overview', 'type' => 'heading', 'label' => 'Overview' ),
	$account_genius_by_id['dashboard'],
	array( 'id' => 'shopping', 'type' => 'heading', 'label' => 'Shopping' ),
	array_merge( $account_genius_by_id['orders'], array( 'count' => 'orders' ) ),
	array( 'id' => 'tracking', 'type' => 'link', 'label' => 'Tracking', 'url' => 'https://example.test/track', 'parent' => 'orders', 'badge' => 'New' ),
	array_merge( $account_genius_by_id['downloads'], array( 'condition' => 'has_downloads' ) ),
	array( 'id' => 'hidden-parent', 'type' => 'link', 'label' => 'Hidden', 'url' => 'https://example.test/h', 'enabled' => false ),
	array( 'id' => 'orphan', 'type' => 'link', 'label' => 'Orphan', 'url' => 'https://example.test/o', 'parent' => 'hidden-parent' ),
	array( 'id' => 'hidden-group', 'type' => 'heading', 'label' => 'Hidden group', 'enabled' => false ),
	array( 'id' => 'welcome', 'type' => 'link', 'label' => 'Welcome', 'url' => 'https://example.test/w', 'condition' => 'no_orders', 'highlight' => true ),
	array( 'id' => 'account', 'type' => 'heading', 'label' => 'Account' ),
	$account_genius_by_id['edit-address'],
	$account_genius_by_id['payment-methods'],
	$account_genius_by_id['edit-account'],
	$account_genius_by_id['customer-logout'],
) );
account_genius_check( ! is_wp_error( $account_genius_saved ), 'groups and submenus save', is_wp_error( $account_genius_saved ) ? $account_genius_saved->get_error_data() : null );

$account_genius_items = array_column( $account_genius_boot->navigation( $account_genius_customer ), null, 'id' );

account_genius_check( ! isset( $account_genius_items['overview'] ) && ! isset( $account_genius_items['shopping'] ), 'group titles are not navigation items' );
account_genius_check_same( 'Overview', $account_genius_items['dashboard']['group'] ?? null, 'items carry the title of their group' );
account_genius_check_same( 'Shopping', $account_genius_items['orders']['group'] ?? null, 'the group lasts until the next title' );
account_genius_check_same( 'orders', $account_genius_items['orders']['count'] ?? null, 'items carry their counter source' );
account_genius_check_same( 'orders', $account_genius_items['tracking']['parent'] ?? null, 'submenu items carry their parent' );
account_genius_check_same( 'New', $account_genius_items['tracking']['badge'] ?? null, 'items carry their badge' );
account_genius_check( ! isset( $account_genius_items['downloads'] ), 'a condition the customer does not meet hides the tab' );
account_genius_check( isset( $account_genius_items['welcome'] ) && true === $account_genius_items['welcome']['highlight'], 'a condition the customer meets shows the tab, highlighted' );
account_genius_check_same( 'Shopping', $account_genius_items['welcome']['group'] ?? null, 'a hidden group title merges its tabs into the previous group' );
account_genius_check_same( '', $account_genius_items['orphan']['parent'] ?? null, 'children of a hidden parent move to the top level' );
account_genius_check_same( 'Account', $account_genius_items['customer-logout']['group'] ?? null, 'the last group holds "Log out"' );

// Counters.
$account_genius_counts = account_genius_rest( 'GET', '/customer/navigation/counts', array(), $account_genius_customer->ID );

account_genius_check_same( 200, $account_genius_counts->get_status(), 'customers read their navigation counters' );
// Tabs of modules the site may have on bring their counters (reviews): left out.
$account_genius_module_counts = array_flip( array_filter( array_column( MeuMouse\Account_Genius\Account\Tab_Repository::module_endpoints(), 'count' ) ) );

account_genius_check_same( array( 'orders' => 0 ), array_diff_key( (array) ( $account_genius_counts->get_data()['counts'] ?? null ), $account_genius_module_counts ), 'only the sources the navigation uses are computed' );
account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/navigation/counts' )->get_status(), 'visitors get 401' );

$account_genius_points = fn( $sources ) => array_merge( $sources, array( 'points' => array( 'label' => 'Points', 'callback' => fn() => 42 ) ) );

add_filter( 'Account_Genius/Navigation/Count_Sources', $account_genius_points );
account_genius_check_same( array( 'points' => 42 ), $account_genius_container->get( 'navigation.counts' )->counts( $account_genius_customer->ID, array( 'points', 'unknown' ) ), 'add-ons add counter sources; unknown sources are left out' );
account_genius_check( in_array( 'points', array_column( $account_genius_container->get( 'navigation.counts' )->options()['count_sources'], 'value' ), true ), 'the admin lists the counter sources' );
remove_filter( 'Account_Genius/Navigation/Count_Sources', $account_genius_points );

account_genius_check( $account_genius_container->get( 'navigation.counts' )->matches( 'removed_addon_condition', $account_genius_customer ), 'unknown conditions pass' );

$account_genius_admin_payload = account_genius_rest( 'GET', '/admin/tabs', array(), account_genius_test_user( 'administrator' ) )->get_data();
account_genius_check( isset( $account_genius_admin_payload['count_sources'], $account_genius_admin_payload['conditions'] ), 'the admin tabs payload lists counter sources and conditions' );

delete_option( 'account_genius_tabs' );
