<?php

namespace MeuMouse\Account_Genius\Modules\Whatsapp_Login;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Customer\Phone;
use MeuMouse\Account_Genius\Frontend\Preview;
use MeuMouse\Account_Genius\Modules\Abstract_Module;
use MeuMouse\Account_Genius\Rest\Routes\Auth\Whatsapp_Register_Code;
use MeuMouse\Account_Genius\Rest\Routes\Auth\Whatsapp_Request_Code;
use MeuMouse\Account_Genius\Rest\Routes\Auth\Whatsapp_Verify_Code;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Whatsapp_Code_Send;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Whatsapp_Number_Confirm;

defined( 'ABSPATH' ) || exit;

/**
 * Sign in with WhatsApp: the customer types their number, receives a code through Joinotify and
 * signs in with it, without a password. The e-mail and password form stays one click away.
 *
 * Codes go out through the OTP delivery channel configured in Joinotify (Integrations → OTP Login:
 * sender and an approved AUTHENTICATION template). Joinotify's own login form doesn't need to be
 * turned on.
 *
 * Registration asks for the WhatsApp number too (`register_phone`), saved as the customer's phone
 * (`user_phone`) and in Joinotify's copy (`joinotify_user_phone`) before `user_register` runs, so
 * Joinotify's workflows and contact sync see it; a phone changed in the profile updates the copy.
 * When Joinotify asks customers for marketing consent, the form shows its checkbox and Joinotify
 * records the answer.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Whatsapp_Login
 * @author MeuMouse.com
 */
class Whatsapp_Login_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'whatsapp_login';

	/**
	 * Id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function id(): string {
		return self::ID;
	}

	/**
	 * Label.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function label(): string {
		return __( 'Sign in with WhatsApp', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Customers sign in with a code sent to their WhatsApp by Joinotify, without a password. Codes use the sender and the AUTHENTICATION template set in Joinotify (Integrations → OTP Login).', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'message';
	}

	/**
	 * What the feature depends on: the Joinotify plugin and an active Joinotify account (it sends the
	 * codes). A warning while Joinotify is active but can't deliver yet.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function notice(): array {
		$service = $this->is_available() ? account_genius()?->container()->get( 'whatsapp_login' ) : null;

		if ( $service instanceof Whatsapp_Login_Service && ! $service->is_ready() ) {
			return array(
				'tone'    => 'warning',
				'message' => __( 'Joinotify is active but cannot send codes yet. Connect your Joinotify account and choose the sender and the AUTHENTICATION template in Joinotify (Integrations → OTP Login).', 'wc-account-genius' ),
			);
		}

		return array(
			'tone'    => 'info',
			'message' => __( 'Sign in with WhatsApp depends on the Joinotify plugin and an active Joinotify account: Joinotify sends the codes to your customers.', 'wc-account-genius' ),
		);
	}

	/**
	 * Requirements.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function requirements(): array {
		return array( 'joinotify' );
	}

	/**
	 * Settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'         => 'default_method',
				'type'        => 'select',
				'label'       => __( 'First sign in option', 'wc-account-genius' ),
				'description' => __( 'What the sign in screen shows first. The other option stays one click away.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => 'whatsapp',
				'options'     => array(
					'whatsapp' => __( 'WhatsApp code', 'wc-account-genius' ),
					'password' => __( 'Email and password', 'wc-account-genius' ),
				),
			),
			array(
				'key'         => 'register_phone',
				'type'        => 'select',
				'label'       => __( 'WhatsApp on registration', 'wc-account-genius' ),
				'description' => __( 'Ask for the WhatsApp number when a customer creates an account, so they can sign in with it and receive your Joinotify messages.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => Whatsapp_Login_Service::PHONE_REQUIRED,
				'options'     => array(
					Whatsapp_Login_Service::PHONE_REQUIRED => __( 'Required', 'wc-account-genius' ),
					Whatsapp_Login_Service::PHONE_OPTIONAL => __( 'Optional', 'wc-account-genius' ),
					Whatsapp_Login_Service::PHONE_HIDDEN   => __( 'Do not ask', 'wc-account-genius' ),
				),
			),
			array(
				'key'         => 'verify_register',
				'type'        => 'toggle',
				'label'       => __( 'Confirm the number on registration', 'wc-account-genius' ),
				'description' => __( 'Send a code to the WhatsApp number before creating the account, so only numbers the customer owns are saved. Customers can always confirm their number later in their profile.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => true,
			),
		);
	}

	/**
	 * Register the service.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set( 'whatsapp_login', fn( Container $c ) => new Whatsapp_Login_Service( $c->get( 'logger' ), $c->get( 'settings' ) ) );
	}

	/**
	 * Add the WhatsApp number (confirmed with a code, plus Joinotify's consent) to the registration,
	 * and its state to the account details.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {
		$service = fn() => account_genius()?->container()->get( 'whatsapp_login' );

		// The WhatsApp code form among the sign-in providers (Auth\Providers): the panel draws it.
		add_action( 'Account_Genius/Auth/Providers', function ( $providers ) use ( $service ) {
			$providers->register( 'whatsapp', array(
				'label'    => __( 'Sign in with WhatsApp', 'wc-account-genius' ),
				'mark'     => 'whatsapp',
				'type'     => 'component',
				'contexts' => array( 'login' ),
				'order'    => 20,
				'ready'    => fn() => (bool) $service()?->is_ready(),
			) );
		} );

		add_filter( 'Account_Genius/Auth/Register_Args', function( $args ) {
			return array_merge( (array) $args, array(
				'phone'             => array( 'type' => 'string', 'maxLength' => 40 ),
				'phone_code'        => array( 'type' => 'string', 'maxLength' => 12 ),
				'marketing_consent' => array( 'type' => 'boolean', 'default' => false ),
			) );
		} );

		add_filter( 'Account_Genius/Auth/Register_Errors', fn( $errors, $input ) => $service()?->registration_errors( $errors, (array) $input ) ?? $errors, 10, 2 );
		add_filter( 'Account_Genius/Auth/Register_Meta', fn( $meta, $input ) => array_merge( (array) $meta, $service()?->registration_meta( (array) $input ) ?? array() ), 10, 2 );
		add_action( 'Account_Genius/Auth/Before_Register', fn( $input ) => $service()?->pass_consent( (array) $input ) );
		add_action( 'Account_Genius/Auth/Registered', function( $user_id, $input ) use ( $service ) {
			$service()?->clear_consent();
			$service()?->after_registration( (int) $user_id, (array) $input );
		}, 10, 2 );

		// The appearance preview answers /customer/account with the same shape.
		add_filter( 'Account_Genius/Preview/Data', function( $data ) {
			$data = (array) $data;

			if ( isset( $data['routes']['customer/account'] ) && is_array( $data['routes']['customer/account'] ) ) {
				$data['routes']['customer/account']['whatsapp'] = array(
					'number'      => (string) ( $data['routes']['customer/account']['phone'] ?? '' ),
					'verified'    => true,
					'verified_at' => gmdate( DATE_ATOM ),
				);
			}

			return $data;
		} );

		// The WhatsApp logo of the buttons (a brand icon, sent with the panel).
		add_filter( 'Account_Genius/Customer/Icon_Refs', fn( $refs ) => array_merge( (array) $refs, array( array( 'source' => 'boxicons', 'name' => 'whatsapp', 'pack' => 'brands' ) ) ) );

		// The phone of the profile is the WhatsApp number: one account per number, Joinotify keeps a copy.
		add_filter( 'Account_Genius/Account/Save_Errors', fn( $errors, $input, $user_id ) => $service()?->account_errors( (array) $errors, (array) $input, (int) $user_id ) ?? $errors, 10, 3 );
		add_action( 'Account_Genius/Account/Phone_Changed', fn( $user_id, $phone ) => $service()?->sync_joinotify( (int) $user_id, (string) $phone ), 10, 2 );

		// Joinotify's own sign in finds customers by their phone too.
		add_filter( 'Joinotify/Otp_Login/Phone_Meta_Keys', fn( $keys ) => array_values( array_unique( array_merge( array( Phone::META ), (array) $keys ) ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Joinotify's filter.

		add_filter( 'Account_Genius/Account/Details', function( $details, $user_id ) use ( $service ) {
			$state = $service()?->whatsapp_state( (int) $user_id );

			return null === $state ? $details : array_merge( (array) $details, array( 'whatsapp' => $state ) );
		}, 10, 2 );
	}

	/**
	 * Routes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function routes(): array {
		return array( Whatsapp_Request_Code::class, Whatsapp_Verify_Code::class, Whatsapp_Register_Code::class, Whatsapp_Code_Send::class, Whatsapp_Number_Confirm::class );
	}

	/**
	 * What the panel needs: the sign in and registration screens (state, store country, code length,
	 * Joinotify's consent text) and, once signed in, the customer's number state (the dashboard asks
	 * to confirm it).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $settings Module settings.
	 * @return array
	 */
	public function customer_config( array $settings ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- the public settings reach the panel on their own.
		$service = account_genius()?->container()->get( 'whatsapp_login' );

		if ( ! $service instanceof Whatsapp_Login_Service ) {
			return array( 'ready' => false );
		}

		$config = array(
			'ready'           => $service->is_ready(),
			'default_country' => $service->default_country(),
			'code_length'     => $service->code_length(),
			'resend_after'    => $service->resend_after(),
		);

		if ( is_user_logged_in() && ! Preview::is_active() ) {
			return array_merge( $config, array( 'account' => $service->whatsapp_state( get_current_user_id() ) ) );
		}

		return array_merge( $config, array(
			'consent'       => $service->consent_label(),
			'verify_signup' => $service->verifies_signup(),
		) );
	}
}
