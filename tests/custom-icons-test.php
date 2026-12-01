<?php

/**
 * Custom icons: SVG sanitization, storage, resolution and the admin routes.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use MeuMouse\Account_Genius\Icons\Svg_Sanitizer;

defined( 'ABSPATH' ) || exit;

$account_genius_sanitizer = new Svg_Sanitizer();

$account_genius_svg = $account_genius_sanitizer->sanitize(
	'<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" onload="alert(1)"><script>alert(1)</script><path fill="#ff0000" d="M0 0h24v24H0z" onclick="x()"/><a href="https://evil.test"><circle cx="1" cy="1" r="1"/></a></svg>'
);

account_genius_check( is_array( $account_genius_svg ), 'a valid SVG is accepted' );
account_genius_check_same( '0 0 24 24', $account_genius_svg[0] ?? null, 'the viewBox is kept' );
account_genius_check( ! str_contains( (string) ( $account_genius_svg[1] ?? '' ), 'script' ), 'scripts are removed' );
account_genius_check( ! str_contains( (string) ( $account_genius_svg[1] ?? '' ), 'onclick' ), 'event handlers are removed' );
account_genius_check( ! str_contains( (string) ( $account_genius_svg[1] ?? '' ), 'evil.test' ), 'remote references are removed' );
account_genius_check( str_contains( (string) ( $account_genius_svg[1] ?? '' ), 'currentColor' ), 'monochrome icons use currentColor' );

$account_genius_sized = $account_genius_sanitizer->sanitize( '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="16"><rect width="32" height="16"/></svg>' );
account_genius_check_same( '0 0 32 16', $account_genius_sized[0] ?? null, 'a missing viewBox is derived from width and height' );
account_genius_check_same( null, $account_genius_sanitizer->sanitize( '<html><body>not svg</body></html>' ), 'non-SVG markup is refused' );
account_genius_check_same( null, $account_genius_sanitizer->sanitize( '' ), 'empty markup is refused' );

// Storage and routes.
$account_genius_admin = account_genius_test_user( 'administrator' );
$account_genius_res   = account_genius_rest( 'POST', '/admin/icons', array( 'name' => 'Test icon', 'markup' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><path d="M0 0h10v10H0z"/></svg>' ), $account_genius_admin );

account_genius_check_same( 201, $account_genius_res->get_status(), 'icons can be created from SVG code' );

$account_genius_icon = $account_genius_res->get_data();
$account_genius_id   = (int) ( $account_genius_icon['id'] ?? 0 );

account_genius_check_same( array( 'source' => 'custom', 'id' => $account_genius_id ), $account_genius_icon['ref'] ?? null, 'the response carries the icon reference' );
account_genius_check( in_array( $account_genius_id, array_column( account_genius_rest( 'GET', '/admin/icons', array(), $account_genius_admin )->get_data(), 'id' ), true ), 'the icon is listed' );
account_genius_check_same( 422, account_genius_rest( 'POST', '/admin/icons', array( 'markup' => '<p>no</p>' ), $account_genius_admin )->get_status(), 'invalid SVG code answers 422' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/icons', array(), $account_genius_admin )->get_status(), 'a request without a file or code answers 400' );

// Resolution.
$account_genius_resolved = account_genius()->container()->get( 'icons.resolver' )->resolve( array(
	Icon_Ref::boxicons( 'cart' ),
	array( 'source' => 'custom', 'id' => $account_genius_id ),
	Icon_Ref::boxicons( 'no-such-icon' ),
) );

account_genius_check( isset( $account_genius_resolved['boxicons:cart:basic'] ), 'Boxicons references resolve' );
account_genius_check( isset( $account_genius_resolved[ 'custom:' . $account_genius_id ] ), 'custom references resolve' );
account_genius_check( ! isset( $account_genius_resolved['boxicons:no-such-icon:basic'] ), 'unknown icons are left out' );
account_genius_check( isset( get_option( 'account_genius_icon_cache', array() )['boxicons:cart:basic'] ), 'resolved Boxicons are cached' );

account_genius_check_same( 204, account_genius_rest( 'DELETE', '/admin/icons/' . $account_genius_id, array(), $account_genius_admin )->get_status(), 'icons can be deleted' );
account_genius_check_same( 404, account_genius_rest( 'DELETE', '/admin/icons/' . $account_genius_id, array(), $account_genius_admin )->get_status(), 'deleting a missing icon answers 404' );
