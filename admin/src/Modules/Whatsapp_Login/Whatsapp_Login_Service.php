<?php

namespace MeuMouse\Account_Genius\Modules\Whatsapp_Login;

use MeuMouse\Account_Genius\Auth\Registration_Phone;
use MeuMouse\Account_Genius\Core\Logger;
use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Phone;
use MeuMouse\Account_Genius\Security\Rate_Limiter;
use MeuMouse\Account_Genius\Settings\Repository;
use MeuMouse\Joinotify\Cloud_Sync\Cloud_Sync;
use MeuMouse\Joinotify\Cloud_Sync\Consent;
use MeuMouse\Joinotify\Otp_Login\Channel_Manager;
use MeuMouse\Joinotify\Otp_Login\Otp_Code;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Passwordless sign in with a code sent to the customer's WhatsApp through Joinotify.
 *
 * Joinotify owns the delivery (OTP channel, sender, approved AUTHENTICATION template) and the code
 * itself (`Otp_Code`: generation, expiry, attempts, its `Joinotify/Otp_Login/*` filters). Account
 * Genius owns the rest: finding the account by phone, the rate limits and the sign in. Every
 * Joinotify class is used only through this service, while the module's `joinotify` requirement is
 * met.
 *
 * The number is the customer's phone (`user_phone`, see `Phone`), kept in `joinotify_user_phone` too
 * for Joinotify's workflows and contact sync; the billing phone stays the address's. Accounts are
 * matched strictly: a stored number (`user_phone`, `billing_phone`, `joinotify_user_phone`), with its
 * formatting removed, must be the full international number, the national number, or the national
 * number with a leading trunk zero. A number shared by several accounts signs none of them in.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Whatsapp_Login
 * @author MeuMouse.com
 */
class Whatsapp_Login_Service {

	/**
	 * Seconds before another code can be sent to the same number.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const RESEND_AFTER = 60;

	/**
	 * Values of the General `register_phone` setting (Registration_Phone).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const PHONE_REQUIRED = Registration_Phone::REQUIRED;
	public const PHONE_OPTIONAL = Registration_Phone::OPTIONAL;
	public const PHONE_HIDDEN   = Registration_Phone::HIDDEN;

	/**
	 * User meta of a confirmed number: `{ phone, at }`.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const VERIFIED_META = 'account_genius_whatsapp_verified';

	/**
	 * Transient prefix of a number confirmed during a registration that hasn't finished yet (another
	 * field may still be wrong: the customer fixes it without a new code).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private const SIGNUP_PROOF = 'account_genius_wa_signup_';

	/**
	 * Joinotify's user meta of the number (its workflows and contact sync read it).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const JOINOTIFY_META = 'joinotify_user_phone';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Logger     $logger Logger (delivery failures go to the WooCommerce log, never to the customer).
	 * @param Repository              $settings Settings (`verify_register`).
	 * @param Registration_Phone|null $phone The phone of the registration form (none: not asked).
	 */
	public function __construct( private Logger $logger, private Repository $settings, private ?Registration_Phone $phone = null ) {}

	/**
	 * Whether the registration asks for the number: required, optional or hidden (General setting
	 * `register_phone`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function register_phone(): string {
		return $this->phone?->mode() ?? self::PHONE_HIDDEN;
	}

	/**
	 * Errors of the WhatsApp number of a registration: already used by another account (neither could
	 * then sign in with it), or not confirmed with a code when the setting asks for it. A missing or
	 * malformed number was already refused by Registration_Phone.
	 *
	 * Accounts created by a sign in through another service (Google) have no number to check: the
	 * dashboard asks for it afterwards.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Error $errors Errors so far.
	 * @param array    $input Submitted fields (`phone`, `phone_code`, `source`).
	 * @return WP_Error
	 */
	public function registration_errors( WP_Error $errors, array $input ): WP_Error {
		$phone = $this->phone?->number( $input ) ?? '';

		if ( '' === $phone || $this->has_field_error( $errors, 'phone' ) ) {
			return $errors;
		}

		if ( ! empty( $this->matching_users( $phone ) ) ) {
			$errors->add( 'account_genius_phone_exists', $this->taken_phone()->get_error_message(), array( 'field' => 'phone' ) );

			return $errors;
		}

		// Confirm the number with a code first (POST /auth/whatsapp/register-code), when asked to.
		if ( $this->verifies_signup() && ! $this->has_signup_proof( $phone ) ) {
			$code = trim( (string) ( $input['phone_code'] ?? '' ) );

			if ( '' === $code ) {
				$errors->add( 'account_genius_phone_code_required', __( 'Confirm your WhatsApp number with the code we sent to it.', 'wc-account-genius' ), array( 'field' => 'phone_code' ) );

				return $errors;
			}

			$checked = $this->check_code( $phone, $code );

			if ( is_wp_error( $checked ) ) {
				$errors->add( 'account_genius_phone_code_invalid', $checked->get_error_message(), array( 'field' => 'phone_code' ) );

				return $errors;
			}

			set_transient( $this->signup_proof_key( $phone ), 1, 30 * MINUTE_IN_SECONDS );
		}

		return $errors;
	}

	/**
	 * Whether an error of the registration already points at a field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Error $errors Errors so far.
	 * @param string   $field Field name.
	 * @return bool
	 */
	private function has_field_error( WP_Error $errors, string $field ): bool {
		foreach ( $errors->get_error_codes() as $code ) {
			$data = $errors->get_error_data( $code );

			if ( is_array( $data ) && ( $data['field'] ?? '' ) === $field ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a registration confirms the number with a code: when the setting asks for it and
	 * Joinotify can deliver the code.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function verifies_signup(): bool {
		return self::PHONE_HIDDEN !== $this->register_phone()
			&& (bool) $this->settings->get( Whatsapp_Login_Module::ID, 'verify_register', true )
			&& $this->is_ready();
	}

	/**
	 * After a registration: a number confirmed during it is marked verified on the new account.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id New account.
	 * @param array $input Submitted fields (`phone`).
	 * @return void
	 */
	public function after_registration( int $user_id, array $input ): void {
		$phone = $this->normalize( (string) ( $input['phone'] ?? '' ) );

		if ( '' === $phone || ! $this->has_signup_proof( $phone ) ) {
			return;
		}

		delete_transient( $this->signup_proof_key( $phone ) );
		$this->mark_verified( $user_id, $phone );
	}

	/**
	 * Whether this visitor confirmed this number in a registration that is still going on.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Normalized number.
	 * @return bool
	 */
	private function has_signup_proof( string $phone ): bool {
		return (bool) get_transient( $this->signup_proof_key( $phone ) );
	}

	/**
	 * Transient of a registration proof: the number and the visitor (salted IP hash).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Normalized number.
	 * @return string
	 */
	private function signup_proof_key( string $phone ): string {
		return self::SIGNUP_PROOF . substr( hash_hmac( 'sha256', $phone . '|' . Rate_Limiter::client_hash(), wp_salt( 'nonce' ) ), 0, 32 );
	}

	/**
	 * User meta of a registration: Joinotify's copy of the customer's phone (Registration_Phone saves
	 * the phone itself).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input Submitted fields (`phone`, already validated).
	 * @return array
	 */
	public function registration_meta( array $input ): array {
		$phone = $this->phone?->number( $input ) ?? '';

		return '' === $phone ? array() : array( self::JOINOTIFY_META => $phone );
	}

	/**
	 * Keep Joinotify's copy of the number in step with the customer's phone.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $phone International number; empty when removed.
	 * @return void
	 */
	public function sync_joinotify( int $user_id, string $phone ): void {
		if ( '' === $phone ) {
			delete_user_meta( $user_id, self::JOINOTIFY_META );
		} else {
			update_user_meta( $user_id, self::JOINOTIFY_META, $phone );
		}
	}

	/**
	 * Errors of a new phone saved with the account details: another account using it (neither could
	 * sign in with it). The number the customer already has passes (the other fields still save).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $errors Field => message.
	 * @param array $input Submitted fields (`phone` normalized, absent when not sent).
	 * @param int   $user_id Customer.
	 * @return array
	 */
	public function account_errors( array $errors, array $input, int $user_id ): array {
		$phone = (string) ( $input['phone'] ?? '' );

		if ( '' !== $phone && empty( $errors['phone'] ) && Phone::get( $user_id ) !== $phone && ! empty( array_diff( $this->matching_users( $phone ), array( $user_id ) ) ) ) {
			$errors['phone'] = __( 'Another account already uses this number.', 'wc-account-genius' );
		}

		return $errors;
	}

	/**
	 * Joinotify's marketing consent text, when the store asks for it (Joinotify → Cloud Sync); empty
	 * otherwise.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function consent_label(): string {
		if ( self::PHONE_HIDDEN === $this->register_phone() || ! class_exists( Consent::class ) || ! class_exists( Cloud_Sync::class ) ) {
			return '';
		}

		return Cloud_Sync::is_enabled() && Consent::asks() ? Formatter::text( (string) Consent::label() ) : '';
	}

	/**
	 * Hand a ticked consent to Joinotify, which records it on `user_register` with its own evidence
	 * (text, place, time). Joinotify reads its classic form field, so the value goes there for the
	 * length of the registration.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input Submitted fields (`marketing_consent`).
	 * @return void
	 */
	public function pass_consent( array $input ): void {
		if ( '' !== $this->consent_label() && ! empty( $input['marketing_consent'] ) ) {
			$_POST[ Consent::FIELD ] = '1'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- set, not read: the route checked the REST nonce.
		}
	}

	/**
	 * Take the consent field back out after the registration.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function clear_consent(): void {
		if ( class_exists( Consent::class ) ) {
			unset( $_POST[ Consent::FIELD ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- cleanup of the value set above.
		}
	}

	/**
	 * Whether codes can be sent: Joinotify is active and its OTP delivery channel is configured.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_ready(): bool {
		return class_exists( Otp_Code::class ) && class_exists( Channel_Manager::class ) && Channel_Manager::is_available();
	}

	/**
	 * Length of the codes Joinotify sends.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public function code_length(): int {
		return class_exists( Otp_Code::class ) ? max( 4, (int) ( new Otp_Code() )->otp_length ) : 6;
	}

	/**
	 * Seconds between two codes to the same number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public function resend_after(): int {
		/**
		 * Filter the wait between two codes sent to the same number.
		 *
		 * @since 3.0.0
		 * @param int $seconds Seconds (default 60).
		 */
		return max( 10, (int) apply_filters( 'Account_Genius/Whatsapp_Login/Resend_After', self::RESEND_AFTER ) );
	}

	/**
	 * Send a sign in code to the account that owns a number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone International number (`+5511961234567`; formatting is ignored).
	 * @return array|WP_Error `{ phone, expires_in, resend_in, code_length }` (masked number); 404 when no
	 *                        account has the number, 403 when the account can't use it, 422 on an invalid
	 *                        number, 429 while waiting, 503 when Joinotify can't deliver.
	 */
	public function request_code( string $phone ): array|WP_Error {
		if ( ! $this->is_ready() ) {
			return $this->unavailable();
		}

		$phone = $this->normalize( $phone );

		if ( '' === $phone ) {
			return $this->invalid_phone();
		}

		if ( ! Rate_Limiter::hit_subject( 'whatsapp_code_phone', $phone, 5, HOUR_IN_SECONDS ) ) {
			return $this->rate_limited();
		}

		$user = $this->find_user( $phone );

		if ( is_wp_error( $user ) ) {
			return $user;
		}

		return $this->send_code( $phone, $user, __( 'We could not send the code to your WhatsApp right now. Please try again or sign in with your email and password.', 'wc-account-genius' ) );
	}

	/**
	 * Send a code to confirm the number of a new account (registration). The number must be free.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone International number.
	 * @return array|WP_Error Same shape as `request_code()`; 422 when the number is invalid or taken.
	 */
	public function request_signup_code( string $phone ): array|WP_Error {
		if ( ! $this->is_ready() ) {
			return $this->unavailable();
		}

		$phone = $this->normalize( $phone );

		if ( '' === $phone ) {
			return $this->invalid_phone();
		}

		if ( ! empty( $this->matching_users( $phone ) ) ) {
			return $this->taken_phone();
		}

		if ( ! Rate_Limiter::hit_subject( 'whatsapp_code_phone', $phone, 5, HOUR_IN_SECONDS ) ) {
			return $this->rate_limited();
		}

		return $this->send_code( $phone, null, __( 'We could not send the code to your WhatsApp right now. Please try again in a moment.', 'wc-account-genius' ) );
	}

	/**
	 * Send a code to confirm a number of a signed-in customer: their current one, or a new one they
	 * want to use. A number another account uses is refused.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $phone International number.
	 * @return array|WP_Error Same shape as `request_code()`.
	 */
	public function request_account_code( int $user_id, string $phone ): array|WP_Error {
		if ( ! $this->is_ready() ) {
			return $this->unavailable();
		}

		$phone = $this->normalize( $phone );

		if ( '' === $phone ) {
			return $this->invalid_phone();
		}

		if ( ! empty( array_diff( $this->matching_users( $phone ), array( $user_id ) ) ) ) {
			return $this->taken_phone();
		}

		if ( ! Rate_Limiter::hit_subject( 'whatsapp_code_user', (string) $user_id, 5, HOUR_IN_SECONDS ) || ! Rate_Limiter::hit_subject( 'whatsapp_code_phone', $phone, 5, HOUR_IN_SECONDS ) ) {
			return $this->rate_limited();
		}

		$user = get_user_by( 'id', $user_id );

		return $this->send_code( $phone, $user instanceof WP_User ? $user : null, __( 'We could not send the code to your WhatsApp right now. Please try again in a moment.', 'wc-account-genius' ) );
	}

	/**
	 * Confirm a number of a signed-in customer with the code it received: the number becomes their
	 * phone (and Joinotify's copy) and is marked verified.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $phone International number.
	 * @param string $code Code received on WhatsApp.
	 * @return array|WP_Error The number's state (`whatsapp_state()`); 422 on a wrong code or a taken number.
	 */
	public function confirm_account_number( int $user_id, string $phone, string $code ): array|WP_Error {
		if ( ! $this->is_ready() ) {
			return $this->unavailable();
		}

		$phone = $this->normalize( $phone );

		if ( '' === $phone ) {
			return $this->invalid_phone();
		}

		if ( ! empty( array_diff( $this->matching_users( $phone ), array( $user_id ) ) ) ) {
			return $this->taken_phone();
		}

		$checked = $this->check_code( $phone, $code );

		if ( is_wp_error( $checked ) ) {
			return $checked;
		}

		Phone::set( $user_id, $phone );
		$this->sync_joinotify( $user_id, $phone );
		$this->mark_verified( $user_id, $phone );

		return $this->whatsapp_state( $user_id );
	}

	/**
	 * The number of a customer and whether they confirmed it: their phone (`user_phone`; before they
	 * ever saved one, Joinotify's copy or the billing phone). A confirmation counts while the number
	 * is still the confirmed one (a new phone in the profile needs a new confirmation).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array{number: string, verified: bool, verified_at: ?string}
	 */
	public function whatsapp_state( int $user_id ): array {
		$number = Phone::get( $user_id );

		if ( ! metadata_exists( 'user', $user_id, Phone::META ) ) {
			foreach ( array( self::JOINOTIFY_META, 'billing_phone' ) as $key ) {
				$value = trim( (string) get_user_meta( $user_id, $key, true ) );

				if ( '' !== $value ) {
					$number = $value;
					break;
				}
			}
		}

		$proof    = get_user_meta( $user_id, self::VERIFIED_META, true );
		$verified = '' !== $number && is_array( $proof ) && ! empty( $proof['phone'] ) && $this->same_number( $number, ltrim( (string) $proof['phone'], '+' ) );

		return array(
			'number'      => $verified ? (string) $proof['phone'] : $this->international( $number ),
			'verified'    => $verified,
			'verified_at' => $verified && ! empty( $proof['at'] ) ? gmdate( DATE_ATOM, (int) $proof['at'] ) : null,
		);
	}

	/**
	 * A stored number in international form. Numbers saved without their calling code (a checkout
	 * phone like "(11) 96123-4567") are read as numbers of the store's country.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $stored Stored value, formatted any way.
	 * @return string `+` and digits; empty when it can't be a number.
	 */
	public function international( string $stored ): string {
		return Phone::international( $stored );
	}

	/**
	 * Record that a customer proved they own a number (a code sent to it came back).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $phone Normalized number.
	 * @return void
	 */
	public function mark_verified( int $user_id, string $phone ): void {
		update_user_meta( $user_id, self::VERIFIED_META, array( 'phone' => $phone, 'at' => time() ) );

		/**
		 * Fires when a customer confirmed their WhatsApp number with a code (profile, registration or
		 * a WhatsApp sign in).
		 *
		 * @since 3.0.0
		 * @param int    $user_id Customer.
		 * @param string $phone   International number.
		 */
		do_action( 'Account_Genius/Whatsapp_Login/Verified', $user_id, $phone );
	}

	/**
	 * Send a code (Joinotify) to a number: one at a time per number, the delivery failure logged.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string       $phone Normalized number.
	 * @param WP_User|null $user Account it belongs to, when any.
	 * @param string       $failure Message for the customer when the delivery fails.
	 * @return array|WP_Error `{ phone, expires_in, resend_in, code_length }`; 429 while waiting, 503 on failure.
	 */
	private function send_code( string $phone, ?WP_User $user, string $failure ): array|WP_Error {
		// One code per number at a time; the client shows the same countdown.
		if ( ! Rate_Limiter::hit_subject( 'whatsapp_code_resend', $phone, 1, $this->resend_after() ) ) {
			return new WP_Error(
				'account_genius_rate_limited',
				__( 'We just sent you a code. Please wait a moment before asking for another one.', 'wc-account-genius' ),
				array( 'status' => 429, 'retry_after' => Rate_Limiter::retry_after() )
			);
		}

		$otp  = new Otp_Code();
		$sent = $otp->generate_and_send_otp( $phone, $user );

		if ( is_wp_error( $sent ) || true !== $sent ) {
			$this->logger->error( 'WhatsApp code not delivered.', array(
				'code'  => is_wp_error( $sent ) ? $sent->get_error_code() : 'unknown',
				'error' => is_wp_error( $sent ) ? $sent->get_error_message() : '',
			) );

			return new WP_Error( 'account_genius_whatsapp_failed', $failure, array( 'status' => 503 ) );
		}

		return array(
			'phone'       => $this->mask( $phone ),
			'expires_in'  => max( 60, (int) $otp->otp_expiry_time ),
			'resend_in'   => $this->resend_after(),
			'code_length' => (int) $otp->otp_length,
		);
	}

	/**
	 * Check a code a number received (Joinotify counts the attempts and drops the code after too many
	 * wrong ones). A right code works once.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Normalized number.
	 * @param string $code Submitted code.
	 * @return true|WP_Error 422 (`fields.code`) on a wrong or expired code, 429 after too many tries.
	 */
	private function check_code( string $phone, string $code ): bool|WP_Error {
		$code = (string) preg_replace( '/\D+/', '', $code );

		if ( ! Rate_Limiter::hit_subject( 'whatsapp_verify_phone', $phone, 10, 15 * MINUTE_IN_SECONDS ) ) {
			return $this->rate_limited();
		}

		if ( '' === $code || ! ( new Otp_Code() )->validate_otp( $phone, $code ) ) {
			$message = __( 'This code is wrong or has expired. Check the message or ask for a new code.', 'wc-account-genius' );

			return new WP_Error( 'account_genius_validation_failed', $message, array( 'status' => 422, 'fields' => array( 'code' => $message ) ) );
		}

		return true;
	}

	/**
	 * Check a code and sign the account that owns the number in.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone International number.
	 * @param string $code Code received on WhatsApp.
	 * @param bool   $remember Keep the session.
	 * @return array|WP_Error `{ user_id }`; 422 on a wrong or expired code.
	 */
	public function verify_code( string $phone, string $code, bool $remember ): array|WP_Error {
		if ( ! $this->is_ready() ) {
			return $this->unavailable();
		}

		$phone = $this->normalize( $phone );

		if ( '' === $phone ) {
			return $this->invalid_phone();
		}

		$user = $this->find_user( $phone );

		if ( is_wp_error( $user ) ) {
			return $user;
		}

		$checked = $this->check_code( $phone, $code );

		if ( is_wp_error( $checked ) ) {
			return $checked;
		}

		// The code came back from this number: it is the customer's.
		$this->mark_verified( $user->ID, $phone );

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, is_ssl() );

		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core login hook, fired because this flow replaces wp_signon().

		/**
		 * Fires after a customer signed in with a WhatsApp code.
		 *
		 * @since 3.0.0
		 * @param WP_User $user  The user.
		 * @param string  $phone The international number the code went to.
		 */
		do_action( 'Account_Genius/Whatsapp_Login/Signed_In', $user, $phone );

		return array( 'user_id' => $user->ID );
	}

	/**
	 * Countries with their calling codes (WooCommerce's list), for the number field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<int, array{code: string, name: string, dial: string}>
	 */
	public function countries(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return array();
		}

		$list = array();

		foreach ( WC()->countries->get_countries() as $code => $name ) {
			$dial = WC()->countries->get_country_calling_code( $code );
			$dial = (string) preg_replace( '/\D+/', '', (string) ( is_array( $dial ) ? reset( $dial ) : $dial ) );

			if ( '' !== $dial ) {
				$list[] = array(
					'code' => (string) $code,
					'name' => Formatter::text( (string) $name ),
					'dial' => $dial,
				);
			}
		}

		return $list;
	}

	/**
	 * The store's country, preselected in the number field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function default_country(): string {
		return Phone::store_country();
	}

	/**
	 * The one account a number signs in.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Normalized number (`+` and digits).
	 * @return WP_User|WP_Error 404 when none or several accounts have it, 403 when the account may not use it.
	 */
	public function find_user( string $phone ): WP_User|WP_Error {
		$matches = $this->matching_users( $phone );
		$user    = 1 === count( $matches ) ? get_user_by( 'id', $matches[0] ) : false;

		if ( ! $user instanceof WP_User ) {
			$message = count( $matches ) > 1
				? __( 'More than one account uses this number. Please sign in with your email and password.', 'wc-account-genius' )
				: __( 'We could not find an account with this WhatsApp number. Check the number or sign in with your email and password.', 'wc-account-genius' );

			return new WP_Error( 'account_genius_whatsapp_not_found', $message, array( 'status' => 404, 'fields' => array( 'phone' => $message ) ) );
		}

		/**
		 * Filter whether an account may sign in with a WhatsApp code. Accounts that manage the site
		 * (`manage_options`) keep their password (and any second factor) by default.
		 *
		 * @since 3.0.0
		 * @param bool    $allowed Whether the account may use it.
		 * @param WP_User $user    The account.
		 */
		if ( ! (bool) apply_filters( 'Account_Genius/Whatsapp_Login/Allow_User', ! user_can( $user, 'manage_options' ), $user ) ) {
			$message = __( 'This account cannot sign in with WhatsApp. Please use your email and password.', 'wc-account-genius' );

			return new WP_Error( 'account_genius_forbidden', $message, array( 'status' => 403, 'fields' => array( 'phone' => $message ) ) );
		}

		return $user;
	}

	/**
	 * Ids of the accounts whose stored number is this one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Normalized number (`+` and digits).
	 * @return int[]
	 */
	public function matching_users( string $phone ): array {
		global $wpdb;

		$digits = ltrim( $phone, '+' );
		$keys   = $this->meta_keys();

		// Candidates share the last four digits (rarely split by formatting); the comparison is below.
		$placeholders = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$like         = '%' . $wpdb->esc_like( substr( $digits, -4 ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- a lookup by meta value across several keys has no API; $placeholders is a list of %s, every value is bound.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key IN ( {$placeholders} ) AND meta_value LIKE %s", array_merge( $keys, array( $like ) ) ) );

		$matches = array();

		foreach ( (array) $rows as $row ) {
			if ( $this->same_number( (string) $row->meta_value, $digits ) ) {
				$matches[ (int) $row->user_id ] = true;
			}
		}

		return array_keys( $matches );
	}

	/**
	 * `+` followed by the digits of an international number; empty when it can't be one (E.164: 8 to
	 * 15 digits).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Number as typed.
	 * @return string
	 */
	public function normalize( string $phone ): string {
		return Phone::normalize( $phone );
	}

	/**
	 * Whether a stored number is the international number typed: the same digits, the national
	 * number (without the calling code) or the national number after a trunk zero.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $stored Stored value, formatted any way.
	 * @param string $digits International number, digits only.
	 * @return bool
	 */
	public function same_number( string $stored, string $digits ): bool {
		$stored = (string) preg_replace( '/\D+/', '', $stored );

		if ( strlen( $stored ) < 6 ) {
			return false;
		}

		if ( $stored === $digits ) {
			return true;
		}

		$national = ltrim( $stored, '0' );
		$prefix   = strlen( $digits ) - strlen( $national );

		// What the typed number has in front of the national number must be a calling code.
		return strlen( $national ) >= 6 && $prefix >= 1 && $prefix <= 3 && str_ends_with( $digits, $national ) && in_array( substr( $digits, 0, $prefix ), $this->calling_codes(), true );
	}

	/**
	 * Every calling code (digits), from WooCommerce's list.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	private function calling_codes(): array {
		static $codes = null;

		$codes ??= array_values( array_unique( array_column( $this->countries(), 'dial' ) ) );

		return $codes;
	}

	/**
	 * Number with the middle digits hidden, to tell the customer where the code went.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $phone Normalized number.
	 * @return string
	 */
	public function mask( string $phone ): string {
		$digits = ltrim( $phone, '+' );

		return '+' . substr( $digits, 0, 4 ) . str_repeat( '•', max( 2, strlen( $digits ) - 6 ) ) . substr( $digits, -2 );
	}

	/**
	 * User meta keys an account is found by: the customer's phone, then Joinotify's list (the billing
	 * phone and its own copy), then ours.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	private function meta_keys(): array {
		$keys = (array) apply_filters( 'Joinotify/Otp_Login/Phone_Meta_Keys', array( 'billing_phone', self::JOINOTIFY_META ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Joinotify's own filter, so both plugins look in the same places.
		$keys = array_merge( array( Phone::META ), $keys );

		/**
		 * Filter the user meta keys that hold a customer's WhatsApp number.
		 *
		 * @since 3.0.0
		 * @param string[] $keys Meta keys.
		 */
		$keys = array_values( array_unique( array_filter( array_map( 'strval', (array) apply_filters( 'Account_Genius/Whatsapp_Login/Phone_Meta_Keys', $keys ) ) ) ) );

		return empty( $keys ) ? array( 'billing_phone' ) : $keys;
	}

	/**
	 * 503: Joinotify is inactive or can't deliver codes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function unavailable(): WP_Error {
		return new WP_Error( 'account_genius_whatsapp_unavailable', __( 'Signing in with WhatsApp is not available right now. Please sign in with your email and password.', 'wc-account-genius' ), array( 'status' => 503 ) );
	}

	/**
	 * 422 on the number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function invalid_phone(): WP_Error {
		$message = __( 'Enter a valid WhatsApp number.', 'wc-account-genius' );

		return new WP_Error( 'account_genius_validation_failed', $message, array( 'status' => 422, 'fields' => array( 'phone' => $message ) ) );
	}

	/**
	 * 422: another account uses the number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function taken_phone(): WP_Error {
		$message = __( 'An account already uses this WhatsApp number. Sign in instead.', 'wc-account-genius' );

		return new WP_Error( 'account_genius_validation_failed', $message, array( 'status' => 422, 'fields' => array( 'phone' => $message ) ) );
	}

	/**
	 * 429 for a number.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private function rate_limited(): WP_Error {
		return new WP_Error( 'account_genius_rate_limited', __( 'Too many attempts. Please wait a moment and try again.', 'wc-account-genius' ), array( 'status' => 429, 'retry_after' => Rate_Limiter::retry_after() ) );
	}
}
