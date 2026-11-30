<?php
/**
 * Plugin Name:       Account Genius — Social login provider (example)
 * Description:       Example add-on: how a social login or SSO plugin adds its button to the Account Genius sign-in screens and its row to "Connected accounts". The sign-in itself is a stub: replace it with your provider's OAuth flow.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce, wc-account-genius
 * Author:            MeuMouse.com
 * License:           GPL-2.0-or-later
 * Text Domain:       account-genius-social-login
 *
 * @package Account_Genius_Social_Login
 */

use MeuMouse\Account_Genius\Auth\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * User meta holding the linked identity (an e-mail here; a provider id in a real plugin).
 *
 * @var string
 */
const ACCOUNT_GENIUS_SOCIAL_LOGIN_META = 'account_genius_social_login_identity';

/**
 * Where the button sends the customer: the provider's authorization page in a real plugin. The
 * context (login, register or link) usually travels in the OAuth state.
 *
 * @param string $context login, register or link.
 * @return string
 */
function account_genius_social_login_url( string $context ): string {
	return add_query_arg( array( 'example-id' => $context ), home_url( '/' ) );
}

add_action( 'Account_Genius/Auth/Providers', function ( Providers $providers ) {
	$providers->register( 'example-id', array(
		'label'    => __( 'Continue with Example ID', 'account-genius-social-login' ),
		'labels'   => array(
			'register' => __( 'Sign up with Example ID', 'account-genius-social-login' ),
			'account'  => 'Example ID',
		),
		// A brand logo from the Boxicons brands pack, sent with the panel.
		'mark'     => array( 'source' => 'boxicons', 'name' => 'meta', 'pack' => 'brands' ),
		'url'      => 'account_genius_social_login_url',
		// Below Google ("order" 10), under the form.
		'order'    => 30,
		'position' => 'below',
		// Hide the button until the plugin is configured.
		'ready'    => fn() => true,
		'account'  => array(
			'linked' => fn( int $user_id ) => (string) get_user_meta( $user_id, ACCOUNT_GENIUS_SOCIAL_LOGIN_META, true ),
			'link'   => fn() => account_genius_social_login_url( 'link' ),
			'unlink' => function ( int $user_id ) {
				delete_user_meta( $user_id, ACCOUNT_GENIUS_SOCIAL_LOGIN_META );

				return true;
			},
		),
	) );
} );

/**
 * The provider's return URL: a real plugin checks the OAuth answer here, finds or creates the account,
 * signs in and redirects to My Account. Account Genius shows notices passed as `?ag_notice=<code>`
 * (`Account_Genius/Customer/Url_Notices`), so the stub links the current customer and says so.
 */
add_action( 'template_redirect', function () {
	$context = isset( $_GET['example-id'] ) ? sanitize_key( wp_unslash( $_GET['example-id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- stub of an OAuth return URL.

	if ( '' === $context ) {
		return;
	}

	if ( 'link' === $context && is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), ACCOUNT_GENIUS_SOCIAL_LOGIN_META, wp_get_current_user()->user_email );
	}

	wp_safe_redirect( add_query_arg( 'ag_notice', 'example_id_' . $context, wc_get_page_permalink( 'myaccount' ) ) );
	exit;
} );

add_filter( 'Account_Genius/Customer/Url_Notices', function ( array $notices ): array {
	$notices['example_id_link']     = array( 'tone' => 'success', 'message' => __( 'Your Example ID is linked.', 'account-genius-social-login' ) );
	$notices['example_id_login']    = array( 'tone' => 'info', 'message' => __( 'Example ID is a stub: plug your provider\'s sign-in here.', 'account-genius-social-login' ) );
	$notices['example_id_register'] = $notices['example_id_login'];

	return $notices;
} );

/**
 * A second step after the password, for accounts that ask for it (a 2FA plugin would check a code).
 */
add_filter( 'Account_Genius/Auth/Login_Challenge', function ( $error, WP_User $user ) {
	if ( get_user_meta( $user->ID, 'account_genius_social_login_require_link', true ) && ! get_user_meta( $user->ID, ACCOUNT_GENIUS_SOCIAL_LOGIN_META, true ) ) {
		return new WP_Error(
			'example_id_required',
			__( 'This account signs in with Example ID.', 'account-genius-social-login' ),
			array(
				'status'    => 403,
				'challenge' => array(
					MeuMouse\Account_Genius\Ui\Ui::button( __( 'Continue with Example ID', 'account-genius-social-login' ) )
						->action( MeuMouse\Account_Genius\Ui\Ui::open( account_genius_social_login_url( 'login' ) ) ),
				),
			)
		);
	}

	return $error;
}, 10, 2 );
