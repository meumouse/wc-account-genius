<?php

/**
 * Plugin row: the "Check for updates" link, its outcomes and the no-JavaScript notice argument.
 *
 * No request reaches MDS here: the outcomes are mapped from canned check answers.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Admin\Plugin_Row;
use MeuMouse\Account_Genius\Rest\Routes\Admin\Updates_Check;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_license   = $account_genius_container->get( 'license' );
$account_genius_row       = new Plugin_Row( $account_genius_license, $account_genius_container->get( 'vite' ) );

// Outcome of a check.
account_genius_check_same( 'error', Plugin_Row::result( new WP_Error( 'x', 'x' ) ), 'a failed check is an error' );
account_genius_check_same( 'available', Plugin_Row::result( array( 'update_available' => true, 'allows_updates' => true ) ), 'a newer version is available' );
account_genius_check_same( 'current', Plugin_Row::result( array( 'update_available' => false, 'allows_updates' => true ) ), 'no newer version with update rights is up to date' );
account_genius_check_same( 'unlicensed', Plugin_Row::result( array( 'update_available' => false, 'allows_updates' => false ) ), 'without update rights nothing was asked, so it is not "up to date"' );

// Wording, shared by the notice and the route.
foreach ( array( 'available', 'current', 'unlicensed', 'error' ) as $account_genius_result ) {
	$account_genius_outcome = Plugin_Row::outcome( $account_genius_result, $account_genius_license );

	account_genius_check_same( array( 'result', 'type', 'message', 'action' ), array_keys( $account_genius_outcome ), "the {$account_genius_result} outcome has the documented keys" );
	account_genius_check( '' !== $account_genius_outcome['message'], "the {$account_genius_result} outcome says something" );
	account_genius_check( in_array( $account_genius_outcome['type'], array( 'info', 'warning', 'error' ), true ), "the {$account_genius_result} outcome is a notice type" );
}

account_genius_check_same( null, Plugin_Row::outcome( 'current', $account_genius_license )['action'], 'up to date needs no action' );
account_genius_check_same( false, Plugin_Row::outcome( 'unlicensed', $account_genius_license )['action']['update'] ?? null, 'unlicensed links to the license, not to an update' );
account_genius_check_same( 'error', Plugin_Row::outcome( 'anything-else', $account_genius_license )['result'], 'an unknown outcome reads as an error' );

// The link: only on the Account Genius row, only for who may check.
$account_genius_previous = get_current_user_id();

wp_set_current_user( account_genius_test_user( 'administrator' ) );

$account_genius_links = $account_genius_row->row_meta( array( 'Version 3.0.0' ), ACCOUNT_GENIUS_BASENAME );
$account_genius_link  = (string) ( $account_genius_links['account_genius_check_updates'] ?? '' );

account_genius_check( str_contains( $account_genius_link, 'data-account-genius-update-check' ), 'administrators get the link on the Account Genius row', $account_genius_links );
account_genius_check( str_contains( $account_genius_link, 'action=' . Plugin_Row::ACTION ) && str_contains( $account_genius_link, '_wpnonce=' ), 'the link falls back to the nonced admin-post handler' );
account_genius_check( str_contains( $account_genius_link, esc_attr( '/' . ACCOUNT_GENIUS_REST_NAMESPACE . Updates_Check::PATH ) ), 'the link names the REST route for the script' );
account_genius_check_same( array( 'Version 3.0.0' ), $account_genius_row->row_meta( array( 'Version 3.0.0' ), 'hello-dolly/hello.php' ), 'other rows are untouched' );

wp_set_current_user( account_genius_test_user( 'subscriber' ) );
account_genius_check_same( array( 'Version 3.0.0' ), $account_genius_row->row_meta( array( 'Version 3.0.0' ), ACCOUNT_GENIUS_BASENAME ), 'users who cannot update plugins get no link' );

wp_set_current_user( $account_genius_previous );

account_genius_check( in_array( Plugin_Row::RESULT_ARG, $account_genius_row->removable_query_args( array() ), true ), 'the outcome argument leaves the address after the notice' );
account_genius_check( 403 <= account_genius_rest( 'POST', Updates_Check::PATH, array(), account_genius_test_user( 'subscriber' ) )->get_status(), 'subscribers cannot ask for updates' );
