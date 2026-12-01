<?php

namespace MeuMouse\Account_Genius\Modules\Google_Login;

use MeuMouse\Account_Genius\Auth\Auth_Service;
use MeuMouse\Account_Genius\Core\Logger;
use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Notices;
use MeuMouse\Account_Genius\Frontend\Assets;
use MeuMouse\Account_Genius\Security\Rate_Limiter;
use MeuMouse\Account_Genius\Settings\Repository;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Sign in with Google: OAuth 2.0 / OpenID Connect authorization code flow with PKCE, run on the
 * server.
 *
 * 1. start() keeps the flow (PKCE verifier, nonce, intent) in a single-use transient keyed by the
 *    `state`, binds it to the browser with a short HTTP-only cookie and returns Google's URL.
 * 2. Google sends the browser to the callback route; callback() checks the state against the cookie,
 *    exchanges the code (Google_Client), checks the ID token's claims and signs the customer in (or
 *    links the Google account to the signed-in customer), then answers with the URL to redirect to,
 *    carrying a notice code (Customer\Notices::url()).
 *
 * Accounts are found by the Google account id (`sub`), then by the verified e-mail (`link_existing`),
 * or created (`allow_register`, WooCommerce's registration setting). Accounts that manage the site
 * are refused by default. No Google token is kept.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Google_Login
 * @author MeuMouse.com
 */
class Google_Login_Service {

	/**
	 * User meta: the Google account id (`sub`) linked to the account.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SUB_META = 'account_genius_google_sub';

	/**
	 * User meta: details of the link (`email`, `linked_at`).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const DATA_META = 'account_genius_google';

	/**
	 * Transient prefix of a sign in in progress.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const STATE_PREFIX = 'account_genius_google_';

	/**
	 * Cookie that binds a sign in in progress to the browser that started it.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const COOKIE = 'account_genius_google';

	/**
	 * How long a sign in may take, in seconds.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const STATE_TTL = 600;

	/**
	 * `link_existing`: link an account with the same verified e-mail.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LINK_AUTO = 'auto';

	/**
	 * `link_existing`: the customer signs in with the password and links Google in the profile.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LINK_PASSWORD = 'password';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Logger        $logger Logger.
	 * @param Repository    $settings Settings.
	 * @param Auth_Service  $auth Registration.
	 * @param Google_Client $client Google endpoints.
	 */
	public function __construct( private Logger $logger, private Repository $settings, private Auth_Service $auth, private Google_Client $client ) {}

	/**
	 * OAuth client id: the `ACCOUNT_GENIUS_GOOGLE_CLIENT_ID` constant, or the setting.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function client_id(): string {
		return defined( 'ACCOUNT_GENIUS_GOOGLE_CLIENT_ID' ) ? trim( (string) ACCOUNT_GENIUS_GOOGLE_CLIENT_ID ) : trim( (string) $this->settings->get( Google_Login_Module::ID, 'client_id', '' ) );
	}

	/**
	 * OAuth client secret: the `ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET` constant, or the setting.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function client_secret(): string {
		return defined( 'ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET' ) ? trim( (string) ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET ) : trim( (string) $this->settings->get( Google_Login_Module::ID, 'client_secret', '' ) );
	}

	/**
	 * Redirect URI registered in Google Cloud: the callback route.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function redirect_uri(): string {
		/**
		 * Filter the redirect URI sent to Google (it must match the one registered in Google Cloud).
		 *
		 * @since 3.0.0
		 * @param string $uri Callback route URL.
		 */
		return (string) apply_filters( 'Account_Genius/Google_Login/Redirect_Uri', rest_url( ACCOUNT_GENIUS_REST_NAMESPACE . '/auth/google/callback' ) );
	}

	/**
	 * Whether the client id and secret are set.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_configured(): bool {
		return '' !== $this->client_id() && '' !== $this->client_secret();
	}

	/**
	 * Whether customers can sign in with Google: credentials set and a redirect URI Google accepts
	 * (HTTPS, or a local development host).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_ready(): bool {
		if ( ! $this->is_configured() ) {
			return false;
		}

		$parts = wp_parse_url( $this->redirect_uri() );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );

		return 'https' === strtolower( (string) ( $parts['scheme'] ?? '' ) ) || in_array( $host, array( 'localhost', '127.0.0.1', '[::1]' ), true ) || str_ends_with( $host, '.localhost' );
	}

	/**
	 * Start a sign in (`login`) or the link of a Google account to the signed-in customer (`link`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $intent `login` or `link`.
	 * @param bool   $remember Keep the session (login).
	 * @param int    $user_id Signed-in customer (link).
	 * @return array|WP_Error `{ url }` of Google's consent screen; 503 when not configured, 403 when the account may not use it.
	 */
	public function start( string $intent, bool $remember = false, int $user_id = 0 ): array|WP_Error {
		if ( ! $this->is_ready() ) {
			return new WP_Error( 'account_genius_unavailable', __( 'Sign in with Google is not available right now.', 'wc-account-genius' ), array( 'status' => 503 ) );
		}

		$intent = 'link' === $intent ? 'link' : 'login';
		$user   = 'link' === $intent ? get_user_by( 'id', $user_id ) : null;

		if ( 'link' === $intent && ( ! $user instanceof WP_User || ! $this->allows( $user ) ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'This account cannot sign in with Google.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		$state    = Google_Client::random();
		$verifier = Google_Client::random( 48 );
		$nonce    = Google_Client::random();
		$binding  = Google_Client::random();

		set_transient( $this->state_key( $state ), array(
			'intent'   => $intent,
			'remember' => $remember,
			'user_id'  => $user instanceof WP_User ? $user->ID : 0,
			'verifier' => $verifier,
			'nonce'    => $nonce,
			'binding'  => hash( 'sha256', $binding ),
		), self::STATE_TTL );

		$this->set_cookie( $binding, time() + self::STATE_TTL );

		$domains = $this->allowed_domains();

		return array(
			'url' => $this->client->authorize_url( array(
				'client_id'      => $this->client_id(),
				'redirect_uri'   => $this->redirect_uri(),
				'state'          => $state,
				'nonce'          => $nonce,
				'code_challenge' => Google_Client::challenge( $verifier ),
				// Hints only: the claims are checked on the way back.
				'hd'             => 1 === count( $domains ) ? $domains[0] : '',
				'login_hint'     => $user instanceof WP_User ? $user->user_email : '',
			) ),
		);
	}

	/**
	 * Finish a sign in or a link: the browser came back from Google with `code` and `state` (or
	 * `error`). Signs the customer in when everything checks out.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $params Query parameters of the callback.
	 * @return string URL to redirect the browser to, with a notice code when there is something to say.
	 */
	public function callback( array $params ): string {
		$account = Assets::account_url();
		$account = '' !== $account ? $account : home_url( '/' );
		$state   = $this->take_state( (string) ( $params['state'] ?? '' ) );

		if ( null === $state ) {
			return Notices::url( $account, 'google_expired' );
		}

		$back = 'link' === $state['intent'] ? $this->profile_url( $account ) : $account;

		if ( ! empty( $params['error'] ) ) {
			return Notices::url( $back, 'access_denied' === $params['error'] ? 'google_canceled' : 'google_failed' );
		}

		if ( ! Rate_Limiter::hit( 'google_callback', 20, 5 * MINUTE_IN_SECONDS ) ) {
			return Notices::url( $back, 'google_rate_limited' );
		}

		if ( ! $this->is_ready() || empty( $params['code'] ) ) {
			return Notices::url( $back, 'google_failed' );
		}

		$claims = $this->client->exchange( array(
			'code'          => (string) $params['code'],
			'client_id'     => $this->client_id(),
			'client_secret' => $this->client_secret(),
			'redirect_uri'  => $this->redirect_uri(),
			'code_verifier' => (string) $state['verifier'],
		) );

		if ( is_wp_error( $claims ) ) {
			$this->logger->warning( 'Google sign in: the code exchange failed.', array( 'error' => $claims->get_error_message() ) );

			return Notices::url( $back, 'google_failed' );
		}

		$identity = $this->identity( $claims, (string) $state['nonce'] );

		if ( is_wp_error( $identity ) ) {
			$this->logger->warning( 'Google sign in: the ID token was refused.', array( 'reason' => $identity->get_error_message() ) );

			return Notices::url( $back, (string) $identity->get_error_code() );
		}

		return 'link' === $state['intent'] ? $this->finish_link( $state, $identity, $back ) : $this->finish_login( $state, $identity, $back );
	}

	/**
	 * Check the claims of the ID token.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $claims Claims.
	 * @param string $nonce Nonce sent with the request.
	 * @return array|WP_Error `{ sub, email, email_verified, given_name, family_name, picture, hd }`; the error code is a notice code.
	 */
	public function identity( array $claims, string $nonce ): array|WP_Error {
		$client_id = $this->client_id();
		$audience  = $claims['aud'] ?? '';
		$now       = time();

		if ( ! in_array( (string) ( $claims['iss'] ?? '' ), Google_Client::ISSUERS, true ) ) {
			return new WP_Error( 'google_failed', 'Unexpected issuer' );
		}

		$party       = (string) ( $claims['azp'] ?? '' );
		$audience_ok = is_array( $audience )
			? in_array( $client_id, $audience, true ) && $party === $client_id
			: in_array( $client_id, array( (string) $audience ), true );

		if ( '' === $client_id || ! $audience_ok ) {
			return new WP_Error( 'google_failed', 'The token is for another client' );
		}

		if ( (int) ( $claims['exp'] ?? 0 ) < $now - MINUTE_IN_SECONDS || (int) ( $claims['iat'] ?? 0 ) > $now + 5 * MINUTE_IN_SECONDS ) {
			return new WP_Error( 'google_expired', 'Expired token' );
		}

		if ( '' === $nonce || ! hash_equals( $nonce, (string) ( $claims['nonce'] ?? '' ) ) ) {
			return new WP_Error( 'google_expired', 'Nonce mismatch' );
		}

		$sub = (string) ( $claims['sub'] ?? '' );

		if ( '' === $sub || strlen( $sub ) > 255 ) {
			return new WP_Error( 'google_failed', 'Missing subject' );
		}

		$domains = $this->allowed_domains();
		$hd      = strtolower( (string) ( $claims['hd'] ?? '' ) );

		if ( ! empty( $domains ) && ! in_array( $hd, $domains, true ) ) {
			return new WP_Error( 'google_domain', 'Domain not allowed' );
		}

		return array(
			'sub'            => $sub,
			'email'          => sanitize_email( (string) ( $claims['email'] ?? '' ) ),
			'email_verified' => true === ( $claims['email_verified'] ?? false ) || 'true' === ( $claims['email_verified'] ?? '' ),
			'given_name'     => sanitize_text_field( (string) ( $claims['given_name'] ?? '' ) ),
			'family_name'    => sanitize_text_field( (string) ( $claims['family_name'] ?? '' ) ),
			'picture'        => esc_url_raw( (string) ( $claims['picture'] ?? '' ) ),
			'hd'             => $hd,
		);
	}

	/**
	 * Sign in: the linked account, else the account with the verified e-mail, else a new account.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $state Flow state.
	 * @param array  $identity Checked claims.
	 * @param string $back Where to send the browser.
	 * @return string Redirect URL.
	 */
	private function finish_login( array $state, array $identity, string $back ): string {
		$user    = $this->user_by_sub( $identity['sub'] );
		$created = false;

		if ( ! $user instanceof WP_User ) {
			if ( ! $identity['email_verified'] || '' === $identity['email'] ) {
				return Notices::url( $back, 'google_unverified' );
			}

			$user = get_user_by( 'email', $identity['email'] );

			if ( $user instanceof WP_User ) {
				if ( '' !== (string) get_user_meta( $user->ID, self::SUB_META, true ) ) {
					return Notices::url( $back, 'google_mismatch' );
				}

				if ( ! $this->allows( $user ) ) {
					return Notices::url( $back, 'google_forbidden' );
				}

				if ( self::LINK_PASSWORD === $this->link_existing() ) {
					return Notices::url( $back, 'google_link_password' );
				}
			} else {
				if ( ! (bool) $this->settings->get( Google_Login_Module::ID, 'allow_register', true ) ) {
					return Notices::url( $back, 'google_no_account' );
				}

				$profile = (bool) $this->settings->get( Google_Login_Module::ID, 'import_name', true )
					? array( 'first_name' => $identity['given_name'], 'last_name' => $identity['family_name'] )
					: array();
				$user_id = $this->auth->register_external( 'google', $identity['email'], $profile );

				if ( is_wp_error( $user_id ) ) {
					$closed = 403 === (int) ( $user_id->get_error_data()['status'] ?? 0 );

					if ( ! $closed ) {
						$this->logger->warning( 'Google sign in: the account could not be created.', array( 'error' => $user_id->get_error_message() ) );
					}

					return Notices::url( $back, $closed ? 'google_no_account' : 'google_failed' );
				}

				$user    = get_user_by( 'id', $user_id );
				$created = true;
			}

			if ( ! $user instanceof WP_User ) {
				return Notices::url( $back, 'google_failed' );
			}

			$this->link( $user->ID, $identity );
		}

		if ( ! $this->allows( $user ) ) {
			return Notices::url( $back, 'google_forbidden' );
		}

		$this->refresh_link( $user->ID, $identity );

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, ! empty( $state['remember'] ), is_ssl() );

		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core login hook, fired because this flow replaces wp_signon().

		/**
		 * Fires after a customer signed in with Google.
		 *
		 * @since 3.0.0
		 * @param WP_User $user     The account.
		 * @param array   $identity Checked claims of the ID token (sub, email, email_verified, given_name, family_name, picture, hd).
		 * @param bool    $created  Whether the account was created by this sign in.
		 */
		do_action( 'Account_Genius/Google_Login/Signed_In', $user, $identity, $created );

		return $back;
	}

	/**
	 * Link the Google account to the customer who started the flow (still signed in in this browser).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $state Flow state.
	 * @param array  $identity Checked claims.
	 * @param string $back Where to send the browser.
	 * @return string Redirect URL.
	 */
	private function finish_link( array $state, array $identity, string $back ): string {
		$user_id = (int) $state['user_id'];

		// The REST request has no nonce, so WordPress doesn't read the session cookie: check it here.
		$signed_in = (int) wp_validate_auth_cookie( '', 'logged_in' );

		if ( $user_id <= 0 || $signed_in !== $user_id ) {
			return Notices::url( $back, 'google_expired' );
		}

		$owner = $this->user_by_sub( $identity['sub'] );

		if ( $owner instanceof WP_User && $owner->ID !== $user_id ) {
			return Notices::url( $back, 'google_taken' );
		}

		$user = get_user_by( 'id', $user_id );

		if ( ! $user instanceof WP_User || ! $this->allows( $user ) ) {
			return Notices::url( $back, 'google_forbidden' );
		}

		$this->link( $user_id, $identity );

		return Notices::url( $back, 'google_linked' );
	}

	/**
	 * Link a Google account to a customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id Customer.
	 * @param array $identity Checked claims.
	 * @return void
	 */
	public function link( int $user_id, array $identity ): void {
		update_user_meta( $user_id, self::SUB_META, $identity['sub'] );
		update_user_meta( $user_id, self::DATA_META, array( 'email' => (string) ( $identity['email'] ?? '' ), 'linked_at' => time() ) );

		/**
		 * Fires after a Google account was linked to a customer.
		 *
		 * @since 3.0.0
		 * @param int   $user_id  Customer.
		 * @param array $identity Checked claims of the ID token.
		 */
		do_action( 'Account_Genius/Google_Login/Linked', $user_id, $identity );
	}

	/**
	 * Keep the e-mail of the link in step with the Google account.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id Customer.
	 * @param array $identity Checked claims.
	 * @return void
	 */
	private function refresh_link( int $user_id, array $identity ): void {
		$data = (array) get_user_meta( $user_id, self::DATA_META, true );

		if ( '' !== $identity['email'] && ( $data['email'] ?? '' ) !== $identity['email'] ) {
			update_user_meta( $user_id, self::DATA_META, array_merge( $data, array( 'email' => $identity['email'] ) ) );
		}
	}

	/**
	 * Remove the Google account of a customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array{google: null}
	 */
	public function unlink( int $user_id ): array {
		$linked = '' !== (string) get_user_meta( $user_id, self::SUB_META, true );

		delete_user_meta( $user_id, self::SUB_META );
		delete_user_meta( $user_id, self::DATA_META );

		if ( $linked ) {
			/**
			 * Fires after a customer removed their Google account.
			 *
			 * @since 3.0.0
			 * @param int $user_id Customer.
			 */
			do_action( 'Account_Genius/Google_Login/Unlinked', $user_id );
		}

		return array( 'google' => null );
	}

	/**
	 * Make the picture of the Google account the customer's profile picture (`import_avatar`, with
	 * the avatar module on). Only Google's image hosts are fetched.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param string $url `picture` claim.
	 * @return bool Whether the picture was saved.
	 */
	public function import_picture( int $user_id, string $url ): bool {
		$plugin = account_genius();
		$parts  = wp_parse_url( $url );
		$host   = strtolower( (string) ( $parts['host'] ?? '' ) );

		if (
			! (bool) $this->settings->get( Google_Login_Module::ID, 'import_avatar', false )
			|| ! $plugin
			|| ! $plugin->container()->get( 'modules' )->is_active( 'avatar' )
			|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
			|| ! str_ends_with( '.' . $host, '.googleusercontent.com' ) // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- checks the host before copying the picture to the media library; it is never served from Google.
		) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		// Google serves the picture at the size after "=s"; 256 px covers the panel's largest avatar.
		$tmp = download_url( (string) preg_replace( '/=s\d+(-c)?$/', '=s256-c', $url ), 10 );

		if ( is_wp_error( $tmp ) ) {
			$this->logger->warning( 'Google sign in: the profile picture could not be downloaded.', array( 'error' => $tmp->get_error_message() ) );

			return false;
		}

		$saved = $plugin->container()->get( 'avatar' )->upload( $user_id, array(
			'name'     => 'google-' . $user_id . '.jpg',
			'type'     => 'image/jpeg',
			'tmp_name' => $tmp,
			'error'    => UPLOAD_ERR_OK,
			'size'     => (int) filesize( $tmp ),
		), true );

		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return ! is_wp_error( $saved );
	}

	/**
	 * The Google account linked to a customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array{email: string, linked_at: array{iso: string, formatted: string}|null}|null
	 */
	public function linked( int $user_id ): ?array {
		if ( '' === (string) get_user_meta( $user_id, self::SUB_META, true ) ) {
			return null;
		}

		$data = (array) get_user_meta( $user_id, self::DATA_META, true );

		return array(
			'email'     => (string) ( $data['email'] ?? '' ),
			'linked_at' => empty( $data['linked_at'] ) ? null : Formatter::date( wc_string_to_datetime( '@' . (int) $data['linked_at'] ) ),
		);
	}

	/**
	 * The account linked to a Google account id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $sub Google account id.
	 * @return WP_User|null
	 */
	public function user_by_sub( string $sub ): ?WP_User {
		if ( '' === $sub ) {
			return null;
		}

		$users = get_users( array(
			'meta_key'    => self::SUB_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one indexed lookup per sign in.
			'meta_value'  => $sub, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
			'number'      => 2,
			'count_total' => false,
		) );

		return 1 === count( $users ) && $users[0] instanceof WP_User ? $users[0] : null;
	}

	/**
	 * Whether an account may sign in with Google.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_User $user Account.
	 * @return bool
	 */
	public function allows( WP_User $user ): bool {
		/**
		 * Filter whether an account may sign in with Google. Accounts that manage the site
		 * (`manage_options`) keep their password (and any second factor) by default.
		 *
		 * @since 3.0.0
		 * @param bool    $allowed Whether the account may use it.
		 * @param WP_User $user    The account.
		 */
		return (bool) apply_filters( 'Account_Genius/Google_Login/Allow_User', ! user_can( $user, 'manage_options' ), $user );
	}

	/**
	 * Google Workspace domains allowed to sign in (empty: any Google account).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function allowed_domains(): array {
		$domains = array_map( fn( $domain ) => strtolower( trim( (string) $domain, " \t@" ) ), (array) $this->settings->get( Google_Login_Module::ID, 'allowed_domains', array() ) );

		return array_values( array_unique( array_filter( $domains ) ) );
	}

	/**
	 * What to do with an account that has the same verified e-mail.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function link_existing(): string {
		return self::LINK_PASSWORD === $this->settings->get( Google_Login_Module::ID, 'link_existing', self::LINK_AUTO ) ? self::LINK_PASSWORD : self::LINK_AUTO;
	}

	/**
	 * Messages of the notice codes callback() redirects with.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{tone: string, message: string}>
	 */
	public function notices(): array {
		$error = fn( string $message ) => array( 'tone' => 'error', 'message' => $message );

		return array(
			'google_linked'        => array( 'tone' => 'success', 'message' => __( 'Your Google account is linked. You can now sign in with it.', 'wc-account-genius' ) ),
			'google_canceled'      => array( 'tone' => 'info', 'message' => __( 'Sign in with Google was canceled.', 'wc-account-genius' ) ),
			'google_expired'       => $error( __( 'The sign in with Google took too long or was opened in another browser. Please try again.', 'wc-account-genius' ) ),
			'google_failed'        => $error( __( 'We could not sign you in with Google. Please try again or use your email and password.', 'wc-account-genius' ) ),
			'google_rate_limited'  => $error( __( 'Too many attempts. Please wait a moment and try again.', 'wc-account-genius' ) ),
			'google_unverified'    => $error( __( 'Google has not verified the email address of this account. Please sign in with your email and password.', 'wc-account-genius' ) ),
			'google_domain'        => $error( __( 'Only accounts of the allowed Google Workspace domains can sign in here.', 'wc-account-genius' ) ),
			'google_forbidden'     => $error( __( 'This account cannot sign in with Google. Please use your email and password.', 'wc-account-genius' ) ),
			'google_no_account'    => $error( __( 'There is no account with this Google email address, and new accounts cannot be created this way.', 'wc-account-genius' ) ),
			'google_link_password' => $error( __( 'An account with this email address already exists. Sign in with your password, then link your Google account in your account details.', 'wc-account-genius' ) ),
			'google_mismatch'      => $error( __( 'The account with this email address is linked to another Google account. Sign in with that Google account or with your password.', 'wc-account-genius' ) ),
			'google_taken'         => $error( __( 'This Google account is already linked to another account.', 'wc-account-genius' ) ),
		);
	}

	/**
	 * Personal data exporter: the linked Google account.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail of the request.
	 * @return array{data: array, done: bool}
	 */
	public function export_personal_data( string $email ): array {
		$user   = get_user_by( 'email', $email );
		$linked = $user ? $this->linked( $user->ID ) : null;

		if ( null === $linked ) {
			return array( 'data' => array(), 'done' => true );
		}

		return array(
			'data' => array(
				array(
					'group_id'    => 'user',
					'group_label' => __( 'User', 'wc-account-genius' ),
					'item_id'     => 'user-' . $user->ID,
					'data'        => array(
						array( 'name' => __( 'Google account ID', 'wc-account-genius' ), 'value' => (string) get_user_meta( $user->ID, self::SUB_META, true ) ),
						array( 'name' => __( 'Google account email', 'wc-account-genius' ), 'value' => $linked['email'] ),
						array( 'name' => __( 'Google account linked on', 'wc-account-genius' ), 'value' => (string) ( $linked['linked_at']['formatted'] ?? '' ) ),
					),
				),
			),
			'done' => true,
		);
	}

	/**
	 * Personal data eraser: removes the link to the Google account.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $email E-mail of the request.
	 * @return array{items_removed: bool, items_retained: bool, messages: array, done: bool}
	 */
	public function erase_personal_data( string $email ): array {
		$user    = get_user_by( 'email', $email );
		$removed = $user && null !== $this->linked( $user->ID );

		if ( $removed ) {
			$this->unlink( $user->ID );
		}

		return array( 'items_removed' => $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	/**
	 * Account details page (where the Google account is linked).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $account My Account URL.
	 * @return string
	 */
	private function profile_url( string $account ): string {
		return function_exists( 'wc_get_endpoint_url' ) ? (string) wc_get_endpoint_url( 'edit-account', '', $account ) : $account;
	}

	/**
	 * Take (and forget) the flow of a state, when this browser started it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $state State sent back by Google.
	 * @return array|null
	 */
	private function take_state( string $state ): ?array {
		$binding = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';

		$this->set_cookie( '', time() - YEAR_IN_SECONDS );

		if ( '' === $state || strlen( $state ) > 128 ) {
			return null;
		}

		$key  = $this->state_key( $state );
		$data = get_transient( $key );

		delete_transient( $key );

		if ( ! is_array( $data ) || '' === $binding || ! hash_equals( (string) ( $data['binding'] ?? '' ), hash( 'sha256', $binding ) ) ) {
			return null;
		}

		return $data;
	}

	/**
	 * Transient of a state.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $state State.
	 * @return string
	 */
	private function state_key( string $state ): string {
		return self::STATE_PREFIX . substr( hash( 'sha256', $state ), 0, 40 );
	}

	/**
	 * Set (or clear) the binding cookie. Lax, so it comes back on the top-level redirect from Google.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Value (empty: clear).
	 * @param int    $expires Expiry timestamp.
	 * @return void
	 */
	private function set_cookie( string $value, int $expires ): void {
		if ( ! headers_sent() ) {
			setcookie( self::COOKIE, $value, array(
				'expires'  => $expires,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			) );
		}

		// The rest of this request sees what the browser will send.
		if ( '' === $value ) {
			unset( $_COOKIE[ self::COOKIE ] );
		} else {
			$_COOKIE[ self::COOKIE ] = $value;
		}
	}
}
