<?php

/**
 * Icons: references, the Boxicons catalog and the version 2 class map.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use MeuMouse\Account_Genius\Migration\Legacy_Icon_Map;

defined( 'ABSPATH' ) || exit;

account_genius_check_same( array(), Icon_Ref::sanitize( 'bx bx-cart' ), 'strings are not references' );
account_genius_check_same( array( 'source' => 'custom', 'id' => 12 ), Icon_Ref::sanitize( array( 'source' => 'custom', 'id' => '12' ) ), 'custom references keep an integer id' );
account_genius_check_same( array(), Icon_Ref::sanitize( array( 'source' => 'custom', 'id' => 0 ) ), 'custom references need a positive id' );
account_genius_check_same( 'boxicons:cart:filled', Icon_Ref::key( Icon_Ref::boxicons( 'cart', 'filled' ) ), 'keys match the TypeScript iconKey()' );
account_genius_check_same( 'custom:7', Icon_Ref::key( array( 'source' => 'custom', 'id' => 7 ) ), 'custom keys match the TypeScript iconKey()' );

$account_genius_catalog = account_genius()->container()->get( 'icons.catalog' );

account_genius_check( $account_genius_catalog->is_available(), 'the Boxicons catalog is built (npm run build:app)' );

if ( $account_genius_catalog->is_available() ) {
	account_genius_check( $account_genius_catalog->has( 'cart', 'filled' ), 'the catalog has packs per icon' );
	account_genius_check( is_array( $account_genius_catalog->svg( 'cart' ) ), 'the catalog returns SVG data' );
	account_genius_check_same( null, $account_genius_catalog->svg( 'no-such-icon' ), 'unknown icons return null' );

	$account_genius_map = new Legacy_Icon_Map( $account_genius_catalog );

	account_genius_check_same( Icon_Ref::boxicons( 'cart' ), $account_genius_map->map( 'bx bx-cart' )['ref'], 'same-name icons map directly' );
	account_genius_check_same( Icon_Ref::boxicons( 'heart', 'filled' ), $account_genius_map->map( 'bx bxs-heart' )['ref'], 'bxs- maps to the filled pack' );
	account_genius_check_same( Icon_Ref::boxicons( 'whatsapp', 'brands' ), $account_genius_map->map( 'bx bxl-whatsapp' )['ref'], 'bxl- maps to the brands pack' );
	account_genius_check_same( Icon_Ref::boxicons( 'arrow-out-right-square-half' ), $account_genius_map->map( 'bx bx-log-out' )['ref'], 'renamed icons use the alias list' );

	$account_genius_unknown = $account_genius_map->map( 'bx bx-definitely-not-an-icon' );
	account_genius_check_same( false, $account_genius_unknown['exact'], 'unknown icons are flagged' );
	account_genius_check_same( Icon_Ref::boxicons( Legacy_Icon_Map::FALLBACK ), $account_genius_unknown['ref'], 'unknown icons fall back to the extension icon' );
	account_genius_check_same( array( 'ref' => array(), 'exact' => true ), $account_genius_map->map( '' ), 'an empty class means no icon' );
}
