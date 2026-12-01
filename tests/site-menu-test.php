<?php

/**
 * Site account menu: the `user_menu` layout option, the items a customer gets, the shortcode markup
 * for customers and visitors, its attributes and the classic menu integration.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Appearance\Layout_Schema;
use MeuMouse\Account_Genius\Site_Menu\Account_Menu;

defined( 'ABSPATH' ) || exit;

$account_genius_container  = account_genius()->container();
$account_genius_appearance = $account_genius_container->get( 'appearance' );
$account_genius_menu       = $account_genius_container->get( 'site_menu' );
$account_genius_customer   = get_user_by( 'id', account_genius_test_user( 'customer' ) );

delete_option( 'account_genius_appearance' );
delete_option( 'account_genius_tabs' );

// Layout option.
account_genius_check_same( Layout_Schema::USER_MENU, $account_genius_appearance->layout()['user_menu'], 'the account menu defaults to account details, addresses, payment methods and log out' );
account_genius_check_same( array( 'orders', 'x', '5' ), Layout_Schema::sanitize_menu_items( array( 'orders', 'Orders', '<b>x</b>', '', 5, array() ) ), 'menu item ids are sanitized and unique' );

$account_genius_result = $account_genius_appearance->save( array( 'layout' => array( 'user_menu' => 'orders' ) ) );

account_genius_check( is_wp_error( $account_genius_result ), 'a menu that is not a list is refused' );

$account_genius_result = $account_genius_appearance->save( array( 'layout' => array( 'user_menu' => array( 'customer-logout', 'orders', 'gone-plugin', 'downloads' ) ) ) );

account_genius_check( ! is_wp_error( $account_genius_result ), 'the account menu saves' );

// Phone tab bar: empty by default (the navigation order decides), at most four screens.
account_genius_check_same( array(), $account_genius_appearance->layout()['tab_bar'], 'the tab bar follows the navigation by default' );

$account_genius_result = $account_genius_appearance->save( array( 'layout' => array( 'tab_bar' => array( 'downloads', 'orders', 'edit-address', 'edit-account', 'payment-methods' ) ) ) );

account_genius_check( ! is_wp_error( $account_genius_result ), 'the tab bar saves' );
account_genius_check_same( array( 'downloads', 'orders', 'edit-address', 'edit-account' ), $account_genius_appearance->layout()['tab_bar'], 'the tab bar keeps its order and at most four screens' );

// Items: chosen order, unknown ids skipped, "Log out" last with its nonce URL.
$account_genius_items = $account_genius_menu->items( $account_genius_customer );

account_genius_check_same( array( 'orders', 'downloads', 'customer-logout' ), array_column( $account_genius_items, 'id' ), 'items follow the setting, "Log out" last' );
account_genius_check( str_contains( (string) end( $account_genius_items )['url'], '_wpnonce=' ), 'the log out item signs out directly' );
account_genius_check( true === end( $account_genius_items )['danger'], 'the log out item is marked' );
account_genius_check_same( array( 'downloads' ), array_column( $account_genius_menu->items( $account_genius_customer, array( 'downloads' ) ), 'id' ), 'an explicit list wins over the setting' );

// Shortcode markup.
wp_set_current_user( $account_genius_customer->ID );

$account_genius_html = do_shortcode( '[' . Account_Menu::SHORTCODE . ']' );

account_genius_check( str_contains( $account_genius_html, 'data-ag-site-menu' ) && str_contains( $account_genius_html, 'popover="auto"' ), 'customers get the menu popover' );
account_genius_check( str_contains( $account_genius_html, 'role="menu"' ) && 3 === substr_count( $account_genius_html, 'role="menuitem"' ), 'the menu lists the chosen items' );
account_genius_check( str_contains( $account_genius_html, esc_html( $account_genius_customer->user_email ) ), 'the menu header shows the e-mail' );
account_genius_check( ! preg_match( '/>\s+</', $account_genius_html ), 'no whitespace between tags (wpautop-proof)' );

$account_genius_html = do_shortcode( '[' . Account_Menu::SHORTCODE . ' header="no" icons="no" name="no" align="start" theme="dark"]' );

account_genius_check( ! str_contains( $account_genius_html, esc_html( $account_genius_customer->user_email ) ), 'header="no" drops the name and e-mail' );
account_genius_check( str_contains( $account_genius_html, 'data-ag-align="start"' ) && str_contains( $account_genius_html, 'data-ag-theme="dark"' ), 'align and theme reach the markup' );

wp_set_current_user( 0 );

$account_genius_html = do_shortcode( '[' . Account_Menu::SHORTCODE . ']' );

account_genius_check( str_contains( $account_genius_html, 'site-menu-sign-in' ) && ! str_contains( $account_genius_html, 'role="menuitem"' ), 'visitors get the sign-in panel' );
account_genius_check( str_contains( do_shortcode( '[' . Account_Menu::SHORTCODE . ' guest="link"]' ), '<a href=' ), 'guest="link" is a plain link' );
account_genius_check_same( '', do_shortcode( '[' . Account_Menu::SHORTCODE . ' guest="hidden"]' ), 'guest="hidden" renders nothing' );

// Classic menus: a custom link labelled with the shortcode becomes the widget.
account_genius_check( str_contains( $account_genius_menu->nav_menu_item( '<a href="#">x</a>', (object) array( 'title' => '[' . Account_Menu::SHORTCODE . ']' ) ), 'data-ag-site-menu' ), 'a menu item labelled with the shortcode renders the widget' );
account_genius_check_same( '<a>Shop</a>', $account_genius_menu->nav_menu_item( '<a>Shop</a>', (object) array( 'title' => 'Shop' ) ), 'other menu items are untouched' );

// Tokens scoped to the widget.
account_genius_check( str_contains( $account_genius_appearance->scoped_css( Account_Menu::SELECTOR ), '.ag-site-menu{' ) && ! str_contains( $account_genius_appearance->scoped_css( Account_Menu::SELECTOR ), '#ag-customer' ), 'the tokens compile for the widget scope' );
