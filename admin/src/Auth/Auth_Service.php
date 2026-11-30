<?php

namespace MeuMouse\Account_Genius\Auth;

use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Notices;
use MeuMouse\Account_Genius\Frontend\Assets;
use MeuMouse\Account_Genius\Security\Rate_Limiter;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Login, registration and password recovery for the panel, following WooCommerce
 * (`WC_Form_Handler::process_login()`, `wc_create_new_customer()`, `WC_Shortcode_My_Account`), so the
 * same settings, hooks and e-mails apply: `authenticate` filters (captcha and 2FA plugins),
 * `woocommerce_process_login_errors`, `woocommerce_registration_errors`, the "Reset password" e-mail.
 *
 * After a successful login or registration the client reloads the page: the new auth cookie needs a
 * new REST nonce.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Auth
 * @author MeuMouse.com
 */
class Auth_Service {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Registration_Phone|null $phone The phone of the registration form (none: not asked).
	 */
	public function __construct( private ?Registration_Phone $phone = null ) {}

	/**
	 * What the login and registration screens need: WooCommerce registration settings and links.
	 * `privacy_text` keeps WooCommerce's [privacy_policy] and [terms] placeholders: the panel turns them
	 * into links to `privacy_url` and `terms_url` (plain words when the page is not set, as WooCommerce).
	 * `register_phone`: whether the registration form asks for a phone (required, optional, hidden).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			'registration_enabled' => 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ),
			'generate_username'    => 'yes' === get_option( 'woocommerce_registration_generate_username' ),
			'generate_password'    => 'yes' === get_option( 'woocommerce_registration_generate_password' ),
			'privacy_text'         => function_exists( 'wc_get_privacy_policy_text' ) ? Formatter::text( (string) wc_get_privacy_policy_text( 'registration' ) ) : '',
			'privacy_url'          => $this->page_url( function_exists( 'wc_privacy_policy_page_id' ) ? (int) wc_privacy_policy_page_id() : 0 ),
			'terms_url'            => $this->page_url( function_exists( 'wc_terms_and_conditions_page_id' ) ? (int) wc_terms_and_conditions_page_id() : 0 ),
			'register_phone'       => $this->phone?->mode() ?? Registration_Phone::HIDDEN,
		);
	}

	/**
	 * Link of a policy page, only once it is published (a draft would answer 404 to guests).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $page_id Page id (0: none).
	 * @return string
	 */
	private function page_url( int $page_id ): string {
		return $page_id > 0 && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
	}

	/**
	 * Sign a user in.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $login Username or e-mail.
	 * @param string $password Password.
	 * @param bool   $remember Keep the session.
	 * @return array|WP_Error `{ user_id }`, 401 on bad credentials, 429 when rate limited.
	 */
	public function login( string $login, string $password, bool $remember ): array|WP_Error {
		$login = trim( wp_unslash( $login ) );

		if ( ! Rate_Limiter::hit_subject( 'login_user', strtolower( $login ), 5, 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'account_genius_rate_limited', __( 'Too many attempts. Please wait a moment and try again.', 'wc-account-genius' ), array( 'status' => 429 ) );
		}

		$validation = apply_filters( 'woocommerce_process_login_errors', new WP_Error(), $login, $password ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		if ( is_wp_error( $validation ) && $validation->has_errors() ) {
			return new WP_Error( 'account_genius_login_failed', Formatter::text( $validation->get_error_message() ), array( 'status' => 401 ) );
		}

		if ( '' === $login ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Username is required.', 'wc-account-genius' ), array( 'status' => 422, 'fields' => array( 'login' => __( 'Username is required.', 'wc-account-genius' ) ) ) );
		}

		$credentials = array(
			'user_login'    => $login,
			'user_password' => $password,
			'remember'      => $remember,
		);

		// An e-mail address signs in the user that owns it, as in WooCommerce.
		if ( is_email( $login ) && (bool) apply_filters( 'woocommerce_get_username_from_email', true ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			$user = get_user_by( 'email', $login );

			if ( $user ) {
				$credentials['user_login'] = $user->user_login;
			}
		}

		// Once the password matched, plugins may ask for a second step (Providers::challenge()).
		$challenge = function ( $user ) {
			if ( $user instanceof WP_User && account_genius() ) {
				$result = account_genius()->container()->get( 'auth.providers' )->challenge( null, $user );

				return is_wp_error( $result ) ? $result : $user;
			}

			return $user;
		};

		add_filter( 'authenticate', $challenge, 99 );

		$user = wp_signon( (array) apply_filters( 'woocommerce_login_credentials', $credentials ), is_ssl() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		remove_filter( 'authenticate', $challenge, 99 );

		if ( is_wp_error( $user ) && isset( ( (array) $user->get_error_data() )['challenge'] ) ) {
			return new WP_Error( 'account_genius_login_challenge', Formatter::text( $user->get_error_message() ), (array) $user->get_error_data() );
		}

		if ( is_wp_error( $user ) ) {
			// WordPress messages may contain links (lost password); the panel shows plain text.
			return new WP_Error( 'account_genius_login_failed', Formatter::text( $user->get_error_message() ), array( 'status' => 401 ) );
		}

		Rate_Limiter::clear( 'login' );

		return array( 'user_id' => $user->ID );
	}

	/**
	 * Create a customer account and sign it in.
	 *
	 * Modules add their own fields through `Account_Genius/Auth/Register_Errors` (validation, field
	 * errors), `Account_Genius/Auth/Register_Meta` (user meta saved with the account, before
	 * `user_register` and `woocommerce_created_customer` run, so their listeners see it) and the
	 * `Account_Genius/Auth/Before_Register` / `Account_Genius/Auth/Registered` actions. Their `$input`
	 * carries `source`: `form` here, the service (`google`) for accounts created by a sign in through
	 * another service (register_external()).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input email, username, password, plus the fields modules add.
	 * @return array|WP_Error `{ user_id }`, 403 when registration is closed, 422 on invalid data.
	 */
	public function register( array $input ): array|WP_Error {
		if ( ! $this->settings()['registration_enabled'] ) {
			return new WP_Error( 'account_genius_forbidden', __( 'Registration is not available.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		$input['source'] = 'form';
		$email           = sanitize_email( (string) ( $input['email'] ?? '' ) );
		$username        = $this->settings()['generate_username'] ? '' : sanitize_user( (string) ( $input['username'] ?? '' ) );
		$password        = $this->settings()['generate_password'] ? '' : (string) ( $input['password'] ?? '' );
		$customer        = $this->create_customer( $email, $username, $password, $input );

		if ( is_wp_error( $customer ) ) {
			return $customer;
		}

		/** WooCommerce signs new customers in unless told otherwise. */
		if ( (bool) apply_filters( 'woocommerce_registration_auth_new_customer', true, $customer ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
			wc_set_customer_auth_cookie( $customer );
		}

		return array( 'user_id' => $customer );
	}

	/**
	 * Create a customer account for someone who signed in through another service (Google): the
	 * username and the password are generated (WooCommerce's "new account" e-mail then carries the
	 * link to set a password) and the name comes from the service. The caller signs the account in.
	 *
	 * Runs the same hooks as register(), with `source` set to the service.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $source Service id, e.g. `google`.
	 * @param string $email Verified e-mail address.
	 * @param array  $profile `first_name`, `last_name`.
	 * @return int|WP_Error New user id; 403 when registration is closed, 422 on invalid data.
	 */
	public function register_external( string $source, string $email, array $profile = array() ): int|WP_Error {
		if ( ! $this->settings()['registration_enabled'] ) {
			return new WP_Error( 'account_genius_forbidden', __( 'Registration is not available.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		$args = array_map( fn( $value ) => sanitize_text_field( (string) $value ), array_intersect_key( $profile, array_flip( array( 'first_name', 'last_name' ) ) ) );
		$yes  = fn() => 'yes';

		// Whatever the registration form asks for, these accounts get a generated username and password.
		add_filter( 'pre_option_woocommerce_registration_generate_username', $yes );
		add_filter( 'pre_option_woocommerce_registration_generate_password', $yes );

		$customer = $this->create_customer( sanitize_email( $email ), '', '', array_merge( $args, array( 'email' => $email, 'source' => $source ) ), $args );

		remove_filter( 'pre_option_woocommerce_registration_generate_username', $yes );
		remove_filter( 'pre_option_woocommerce_registration_generate_password', $yes );

		return $customer;
	}

	/**
	 * Create the account through WooCommerce, with the panel's registration hooks around it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail.
	 * @param string $username Username (empty: generated).
	 * @param string $password Password (empty: generated).
	 * @param array  $input Submitted fields, with `source`.
	 * @param array  $args User data for wc_create_new_customer() (first and last name).
	 * @return int|WP_Error New user id, or 422.
	 */
	private function create_customer( string $email, string $username, string $password, array $input, array $args = array() ): int|WP_Error {
		/**
		 * Filter the errors of a registration before the account is created. Give each error a `field`
		 * in its data to show it under that field.
		 *
		 * @since 3.0.0
		 * @param WP_Error $errors Errors (none by default).
		 * @param array    $input  Submitted fields; `source` is `form` or the sign in service.
		 */
		$errors = apply_filters( 'Account_Genius/Auth/Register_Errors', new WP_Error(), $input );

		if ( $errors instanceof WP_Error && $errors->has_errors() ) {
			$fields = array();

			foreach ( $errors->get_error_codes() as $code ) {
				$data = $errors->get_error_data( $code );
				$fields[ is_array( $data ) && ! empty( $data['field'] ) ? (string) $data['field'] : 'form' ] = Formatter::text( $errors->get_error_message( $code ) );
			}

			return new WP_Error( 'account_genius_validation_failed', Formatter::text( $errors->get_error_message() ), array( 'status' => 422, 'fields' => $fields ) );
		}

		/**
		 * Filter the user meta saved with a new account (WordPress `meta_input`: saved before
		 * `user_register` runs).
		 *
		 * @since 3.0.0
		 * @param array $meta  Meta key => value.
		 * @param array $input Submitted fields.
		 */
		$meta     = (array) apply_filters( 'Account_Genius/Auth/Register_Meta', array(), $input );
		$add_meta = function( $data ) use ( $meta ) {
			$data['meta_input'] = array_merge( (array) ( $data['meta_input'] ?? array() ), $meta );

			return $data;
		};

		/**
		 * Fires right before the account is created.
		 *
		 * @since 3.0.0
		 * @param array $input Submitted fields.
		 */
		do_action( 'Account_Genius/Auth/Before_Register', $input );

		if ( ! empty( $meta ) ) {
			add_filter( 'woocommerce_new_customer_data', $add_meta ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
		}

		$customer = wc_create_new_customer( $email, $username, $password, $args );

		remove_filter( 'woocommerce_new_customer_data', $add_meta );

		if ( is_wp_error( $customer ) ) {
			$field = match ( $customer->get_error_code() ) {
				'registration-error-invalid-email', 'registration-error-email-exists' => 'email',
				'registration-error-invalid-username', 'registration-error-username-exists' => 'username',
				'registration-error-missing-password' => 'password',
				default => 'form',
			};

			$message = Formatter::text( $customer->get_error_message() );

			return new WP_Error( 'account_genius_validation_failed', $message, array( 'status' => 422, 'fields' => array( $field => $message ) ) );
		}

		/**
		 * Fires after an account was created through the panel.
		 *
		 * @since 3.0.0
		 * @param int   $customer_id New user id.
		 * @param array $input       Submitted fields; `source` is `form` or the sign in service.
		 */
		do_action( 'Account_Genius/Auth/Registered', (int) $customer, $input );

		return (int) $customer;
	}

	/**
	 * Send the WooCommerce "Reset password" e-mail. Always answers the same way, whether the account
	 * exists or not, so the form cannot be used to find out which e-mails are registered.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $login Username or e-mail.
	 * @return array|WP_Error `{ sent: true }`, or 429 when rate limited.
	 */
	public function lost_password( string $login ): array|WP_Error {
		$login = trim( wp_unslash( $login ) );

		if ( ! Rate_Limiter::hit_subject( 'lost_password_user', strtolower( $login ), 3, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'account_genius_rate_limited', __( 'Too many attempts. Please wait a moment and try again.', 'wc-account-genius' ), array( 'status' => 429 ) );
		}

		$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );

		if ( $user instanceof WP_User && (bool) apply_filters( 'allow_password_reset', true, $user->ID ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
			$key = get_password_reset_key( $user );

			if ( ! is_wp_error( $key ) ) {
				WC()->mailer();

				do_action( 'woocommerce_reset_password_notification', $user->user_login, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook that sends the e-mail.
			}
		}

		Notices::take_all();

		return array( 'sent' => true );
	}

	/**
	 * Set a new password from a reset link (`?key=…&login=…` on the lost-password endpoint).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $login User login from the link.
	 * @param string $key Reset key from the link.
	 * @param string $password New password.
	 * @return array|WP_Error `{ reset: true }`, 422 on an invalid link or password.
	 */
	public function reset_password( string $login, string $key, string $password ): array|WP_Error {
		$user = check_password_reset_key( $key, $login );

		if ( ! $user instanceof WP_User ) {
			return new WP_Error( 'account_genius_invalid_key', __( 'This password reset link is invalid or has expired. Request a new one.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		if ( '' === $password ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Please enter your password.', 'wc-account-genius' ), array( 'status' => 422, 'fields' => array( 'password' => __( 'Please enter your password.', 'wc-account-genius' ) ) ) );
		}

		$errors = new WP_Error();

		do_action( 'validate_password_reset', $errors, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.

		if ( $errors->has_errors() ) {
			return new WP_Error( 'account_genius_validation_failed', Formatter::text( $errors->get_error_message() ), array( 'status' => 422, 'fields' => array( 'password' => Formatter::text( $errors->get_error_message() ) ) ) );
		}

		reset_password( $user, $password );

		do_action( 'woocommerce_customer_reset_password', $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		return array( 'reset' => true );
	}

	/**
	 * Sign the current user out.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{redirect: string}
	 */
	public function logout(): array {
		wp_logout();

		/** WooCommerce's logout redirect (filterable). */
		$redirect = (string) apply_filters( 'woocommerce_logout_default_redirect_url', Assets::account_url() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.

		return array( 'redirect' => $redirect );
	}
}
