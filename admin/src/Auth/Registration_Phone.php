<?php

namespace MeuMouse\Account_Genius\Auth;

use MeuMouse\Account_Genius\Customer\Phone;
use MeuMouse\Account_Genius\Modules\General\General_Module;
use MeuMouse\Account_Genius\Modules\Module_Registry;
use MeuMouse\Account_Genius\Settings\Repository;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * The phone number of the registration form (General setting `register_phone`: required, optional or
 * not asked), with or without Joinotify. The number is typed with its country (international format)
 * and saved as the account phone (`Phone::META`, E.164) before `user_register` runs.
 *
 * Accounts created by a sign in through another service (`source` other than `form`) have no number to
 * check. Sign in with WhatsApp adds its own checks on top (one account per number, the code).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Auth
 * @author MeuMouse.com
 */
class Registration_Phone {

	/**
	 * Values of the `register_phone` setting.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const REQUIRED = 'required';
	public const OPTIONAL = 'optional';
	public const HIDDEN   = 'hidden';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository $settings Settings (`general.register_phone`).
	 */
	public function __construct( private Repository $settings ) {}

	/**
	 * Wire the registration hooks of Auth_Service::register().
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'Account_Genius/Auth/Register_Args', fn( $args ) => array_merge( (array) $args, array( 'phone' => array( 'type' => 'string', 'maxLength' => 40 ) ) ) );
		add_filter( 'Account_Genius/Auth/Register_Errors', fn( $errors, $input ) => $errors instanceof WP_Error ? $this->errors( $errors, (array) $input ) : $errors, 5, 2 );
		add_filter( 'Account_Genius/Auth/Register_Meta', fn( $meta, $input ) => array_merge( (array) $meta, $this->meta( (array) $input ) ), 5, 2 );
	}

	/**
	 * Whether the registration asks for the number: required, optional or hidden.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function mode(): string {
		$mode = (string) $this->settings->get( General_Module::ID, 'register_phone', self::HIDDEN );

		return in_array( $mode, array( self::REQUIRED, self::OPTIONAL, self::HIDDEN ), true ) ? $mode : self::HIDDEN;
	}

	/**
	 * Errors of the number of a registration: missing (when required) or not an international number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Error $errors Errors so far.
	 * @param array    $input Submitted fields (`phone`, `source`).
	 * @return WP_Error
	 */
	public function errors( WP_Error $errors, array $input ): WP_Error {
		$mode = $this->mode();
		$raw  = trim( (string) ( $input['phone'] ?? '' ) );

		if ( 'form' !== ( $input['source'] ?? 'form' ) || self::HIDDEN === $mode || ( '' === $raw && self::OPTIONAL === $mode ) ) {
			return $errors;
		}

		if ( '' === $raw ) {
			$errors->add( 'account_genius_phone_required', __( 'Enter your phone number.', 'wc-account-genius' ), array( 'field' => 'phone' ) );
		} elseif ( '' === $this->number( $input ) ) {
			$errors->add( 'account_genius_phone_invalid', __( 'Enter a valid phone number, with the country code.', 'wc-account-genius' ), array( 'field' => 'phone' ) );
		}

		return $errors;
	}

	/**
	 * User meta of a registration: the account phone.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input Submitted fields (`phone`, already validated).
	 * @return array
	 */
	public function meta( array $input ): array {
		$phone = $this->number( $input );

		return '' === $phone ? array() : array( Phone::META => $phone );
	}

	/**
	 * The submitted number in international form (`+` and digits); empty when not asked, not sent or
	 * not a number. Only numbers typed with their country count: the field sends them that way.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input Submitted fields (`phone`, `source`).
	 * @return string
	 */
	public function number( array $input ): string {
		$raw = trim( (string) ( $input['phone'] ?? '' ) );

		if ( '' === $raw || self::HIDDEN === $this->mode() || 'form' !== ( $input['source'] ?? 'form' ) || ! str_starts_with( $raw, '+' ) ) {
			return '';
		}

		return Phone::normalize( $raw );
	}

	/**
	 * Move the choice of version 3.0.0, a setting of Sign in with WhatsApp, to the General settings:
	 * the stored value, or "required" (its default) while that module is on. Runs once per upgrade and
	 * never replaces a General value already saved.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function migrate(): void {
		$stored  = (array) get_option( Repository::OPTION, array() );
		$general = (array) ( $stored[ General_Module::ID ] ?? array() );

		if ( array_key_exists( 'register_phone', $general ) ) {
			return;
		}

		$whatsapp = (array) ( $stored['whatsapp_login'] ?? array() );
		$modules  = (array) get_option( Module_Registry::OPTION, array() );
		$mode     = $whatsapp['register_phone'] ?? ( ! empty( $modules['whatsapp_login'] ) ? self::REQUIRED : null );

		if ( ! in_array( $mode, array( self::REQUIRED, self::OPTIONAL, self::HIDDEN ), true ) ) {
			return;
		}

		$general['register_phone']    = $mode;
		$stored[ General_Module::ID ] = $general;

		update_option( Repository::OPTION, $stored, true );
	}
}
