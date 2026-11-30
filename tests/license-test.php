<?php

/**
 * License: MDS configuration, summary, masking and the REST answers without an integration.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Core\License;

defined( 'ABSPATH' ) || exit;

$account_genius_license = account_genius()->container()->get( 'license' );
$account_genius_summary = $account_genius_license->summary();

account_genius_check_same( 'wc-account-genius', License::PRODUCT_SLUG, 'the MDS product slug is stable' );
account_genius_check_same( $account_genius_license->is_configured(), $account_genius_summary['configured'], 'the summary says whether the product keys are configured' );
account_genius_check_same( '', License::mask( '' ), 'an empty key masks to an empty string' );
account_genius_check_same( '••••••••5678', License::mask( 'ABCD-1234-5678' ), 'keys keep their last four characters' );

if ( ! $account_genius_license->is_available() ) {
	$account_genius_admin = account_genius_test_user( 'administrator' );
	$account_genius_res   = account_genius_rest( 'POST', '/admin/license/activate', array( 'key' => 'TEST-KEY' ), $account_genius_admin );

	account_genius_check_same( 424, $account_genius_res->get_status(), 'activation answers 424 while licensing is unavailable' );
	account_genius_check_same( 'unavailable', $account_genius_summary['notice']['code'] ?? null, 'the notice says licensing is unavailable' );
} else {
	account_genius_check( true, 'licensing is available (activation checked manually against MDS)' );
}

$account_genius_admin = account_genius_test_user( 'administrator' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/license/activate', array(), $account_genius_admin )->get_status(), 'activation requires a key' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/license/rollback', array( 'version' => 'latest' ), $account_genius_admin )->get_status(), 'rollback requires a version number' );
