<?php

/**
 * Module registry: built-in modules, toggles and descriptions.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

$account_genius_modules = account_genius()->container()->get( 'modules' );

account_genius_check( $account_genius_modules->is_loaded(), 'modules load on init' );
account_genius_check( null !== $account_genius_modules->get( 'general' ), 'the general module is registered' );
account_genius_check( null !== $account_genius_modules->get( 'avatar' ), 'the avatar module is registered' );
account_genius_check( $account_genius_modules->is_active( 'general' ), 'the general module is always active' );

$account_genius_core = $account_genius_modules->set_enabled( 'general', false );
account_genius_check( is_wp_error( $account_genius_core ) && 409 === ( $account_genius_core->get_error_data()['status'] ?? 0 ), 'core modules cannot be disabled' );

$account_genius_missing = $account_genius_modules->set_enabled( 'nope', true );
account_genius_check( is_wp_error( $account_genius_missing ) && 404 === ( $account_genius_missing->get_error_data()['status'] ?? 0 ), 'unknown modules answer 404' );

account_genius_check_same( true, $account_genius_modules->set_enabled( 'avatar', false ), 'optional modules can be disabled' );
account_genius_check_same( 'inactive', $account_genius_modules->status( 'avatar' ), 'a disabled module reports inactive' );
account_genius_check_same( true, $account_genius_modules->set_enabled( 'avatar', true ), 'optional modules can be enabled' );

$account_genius_described = $account_genius_modules->describe( $account_genius_modules->get( 'avatar' ) );
account_genius_check_same( 'avatar', $account_genius_described['id'], 'descriptions carry the id' );
account_genius_check_same( true, $account_genius_described['has_settings'], 'descriptions say whether the module has settings' );
