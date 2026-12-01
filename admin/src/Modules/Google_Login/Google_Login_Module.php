<?php

namespace MeuMouse\Account_Genius\Modules\Google_Login;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Frontend\Preview;
use MeuMouse\Account_Genius\Modules\Abstract_Module;
use MeuMouse\Account_Genius\Rest\Routes\Auth\Google_Callback;
use MeuMouse\Account_Genius\Rest\Routes\Auth\Google_Start;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Google_Link;
use MeuMouse\Account_Genius\Rest\Routes\Customer\Google_Unlink;

defined( 'ABSPATH' ) || exit;

/**
 * Sign in with Google: a "Continue with Google" button on the sign in and registration screens
 * (OAuth 2.0 / OpenID Connect, run on the server: Google_Login_Service), and the link to a Google
 * account in the account details.
 *
 * The store creates an OAuth client in Google Cloud (APIs & Services → Credentials, type "Web
 * application"), adds the redirect URI shown in the settings and pastes the client id and secret
 * here, or defines `ACCOUNT_GENIUS_GOOGLE_CLIENT_ID` and `ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET` in
 * wp-config.php. Nothing is requested from Google until a customer presses the button.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Google_Login
 * @author MeuMouse.com
 */
class Google_Login_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'google_login';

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
		return __( 'Sign in with Google', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Customers sign in or create their account with their Google account, and link it in their account details. Needs an OAuth client from Google Cloud (APIs & Services → Credentials).', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'key';
	}

	/**
	 * Sections.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function sections(): array {
		return array(
			'credentials' => array(
				'label'       => __( 'Google Cloud credentials', 'wc-account-genius' ),
				'description' => __( 'Create an OAuth client of type "Web application" in Google Cloud (APIs & Services → Credentials), add the redirect URI below to it and paste its client ID and secret here.', 'wc-account-genius' ),
			),
			'general'     => array(
				'label'       => __( 'Sign in and accounts', 'wc-account-genius' ),
				'description' => '',
			),
		);
	}

	/**
	 * Settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		/* translators: %s: name of a PHP constant. */
		$in_config = __( 'Defined in wp-config.php (%s): this field is ignored.', 'wc-account-genius' );

		return array(
			array(
				'key'         => 'client_id',
				'type'        => 'text',
				'section'     => 'credentials',
				'label'       => __( 'Client ID', 'wc-account-genius' ),
				'description' => defined( 'ACCOUNT_GENIUS_GOOGLE_CLIENT_ID' ) ? sprintf( $in_config, 'ACCOUNT_GENIUS_GOOGLE_CLIENT_ID' ) : __( 'Ends in .apps.googleusercontent.com.', 'wc-account-genius' ), // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- describes the client ID format; nothing is loaded.
				'placeholder' => '1234567890-abc.apps.googleusercontent.com', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- the format of a Google client ID, shown as an example; nothing is loaded.
				'pattern'     => '^\S+\.apps\.googleusercontent\.com$', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- validates the client ID format; nothing is loaded.
			),
			array(
				'key'         => 'client_secret',
				'type'        => 'secret',
				'section'     => 'credentials',
				'label'       => __( 'Client secret', 'wc-account-genius' ),
				'description' => defined( 'ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET' ) ? sprintf( $in_config, 'ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET' ) : __( 'Kept on the server: it is never shown again nor exported.', 'wc-account-genius' ),
			),
			array(
				'key'            => 'redirect_uri',
				'type'           => 'copy',
				'section'        => 'credentials',
				'label'          => __( 'Authorized redirect URI', 'wc-account-genius' ),
				'description'    => __( 'Add this address to "Authorized redirect URIs" in the OAuth client. Google requires HTTPS (except on localhost).', 'wc-account-genius' ),
				'value_callback' => fn() => account_genius()?->container()->get( 'google_login' )->redirect_uri() ?? '',
			),
			array(
				'key'         => 'button_position',
				'type'        => 'select',
				'label'       => __( 'Button position', 'wc-account-genius' ),
				'description' => __( 'Where the "Continue with Google" button shows on the sign in and registration screens.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => 'top',
				'options'     => array(
					'top'    => __( 'Above the form', 'wc-account-genius' ),
					'bottom' => __( 'Below the form', 'wc-account-genius' ),
				),
			),
			array(
				'key'         => 'allow_register',
				'type'        => 'toggle',
				'label'       => __( 'Create accounts', 'wc-account-genius' ),
				'description' => __( 'Create an account when someone signs in with a Google account the store does not know yet (while WooCommerce allows registration on the My Account page).', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'link_existing',
				'type'        => 'select',
				'label'       => __( 'Existing account with the same email', 'wc-account-genius' ),
				'description' => __( 'When the Google email belongs to an account that is not linked yet. Google confirms the address before this happens.', 'wc-account-genius' ),
				'default'     => Google_Login_Service::LINK_AUTO,
				'options'     => array(
					Google_Login_Service::LINK_AUTO     => __( 'Link it and sign in', 'wc-account-genius' ),
					Google_Login_Service::LINK_PASSWORD => __( 'Ask to sign in with the password and link it in the account details', 'wc-account-genius' ),
				),
			),
			array(
				'key'         => 'allowed_domains',
				'type'        => 'list',
				'label'       => __( 'Allowed Google Workspace domains', 'wc-account-genius' ),
				'description' => __( 'Only accounts of these domains (e.g. example.com) can sign in with Google. Leave empty to accept any Google account.', 'wc-account-genius' ),
				'item_label'  => __( 'Domain', 'wc-account-genius' ),
			),
			array(
				'key'         => 'import_name',
				'type'        => 'toggle',
				'label'       => __( 'Use the name from Google', 'wc-account-genius' ),
				'description' => __( 'Fill in the first and last name of accounts created with Google.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'import_avatar',
				'type'        => 'toggle',
				'label'       => __( 'Use the Google profile picture', 'wc-account-genius' ),
				'description' => __( 'Download the picture of accounts created with Google as their profile picture (with the Profile picture module on). The store makes one more request to Google when the account is created.', 'wc-account-genius' ),
				'default'     => false,
			),
		);
	}

	/**
	 * Register the services.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set( 'google_login.client', fn() => new Google_Client() );
		$container->set( 'google_login', fn( Container $c ) => new Google_Login_Service( $c->get( 'logger' ), $c->get( 'settings' ), $c->get( 'auth' ), $c->get( 'google_login.client' ) ) );
	}

	/**
	 * Messages of the callback redirects, the linked account in the account details (and the
	 * preview), personal data tools.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {
		$service = fn() => account_genius()?->container()->get( 'google_login' );

		add_filter( 'Account_Genius/Customer/Url_Notices', fn( $notices ) => array_merge( (array) $notices, $service()?->notices() ?? array() ) );

		// New accounts may take the Google picture (import_avatar).
		add_action( 'Account_Genius/Google_Login/Signed_In', function( $user, $identity, $created ) use ( $service ) {
			if ( $created ) {
				$service()?->import_picture( (int) $user->ID, (string) ( $identity['picture'] ?? '' ) );
			}
		}, 10, 3 );

		// "Continue with Google" among the sign-in providers (Auth\Providers), where the setting puts it.
		add_action( 'Account_Genius/Auth/Providers', function ( $providers ) use ( $service ) {
			$providers->register( 'google', array(
				'label'    => __( 'Continue with Google', 'wc-account-genius' ),
				'labels'   => array( 'register' => __( 'Sign up with Google', 'wc-account-genius' ) ),
				'mark'     => 'google',
				'start'    => ACCOUNT_GENIUS_REST_NAMESPACE . '/auth/google/start',
				'position' => 'bottom' === account_genius()?->container()->get( 'settings' )->get( self::ID, 'button_position', 'top' ) ? 'below' : 'above',
				'order'    => 10,
				'ready'    => fn() => (bool) $service()?->is_ready(),
			) );
		} );

		// The account details say which Google account is linked (null: none).
		add_filter( 'Account_Genius/Account/Details', function( $details, $user_id ) use ( $service ) {
			return array_merge( (array) $details, array( 'google' => $service()?->linked( (int) $user_id ) ) );
		}, 10, 2 );

		// The appearance preview answers /customer/account with the same shape.
		add_filter( 'Account_Genius/Preview/Data', function( $data ) {
			$data = (array) $data;

			if ( isset( $data['routes']['customer/account'] ) && is_array( $data['routes']['customer/account'] ) ) {
				$data['routes']['customer/account']['google'] = array(
					'email'     => (string) ( $data['routes']['customer/account']['email'] ?? '' ),
					'linked_at' => $data['routes']['customer/account']['registered'] ?? null,
				);
			}

			return $data;
		} );

		add_filter( 'wp_privacy_personal_data_exporters', function( $exporters ) use ( $service ) {
			$exporters['account-genius-google'] = array(
				'exporter_friendly_name' => __( 'Linked Google account', 'wc-account-genius' ),
				'callback'               => fn( $email ) => $service()?->export_personal_data( (string) $email ) ?? array( 'data' => array(), 'done' => true ),
			);

			return $exporters;
		} );

		add_filter( 'wp_privacy_personal_data_erasers', function( $erasers ) use ( $service ) {
			$erasers['account-genius-google'] = array(
				'eraser_friendly_name' => __( 'Linked Google account', 'wc-account-genius' ),
				'callback'             => fn( $email ) => $service()?->erase_personal_data( (string) $email ) ?? array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ),
			);

			return $erasers;
		} );
	}

	/**
	 * Routes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function routes(): array {
		return array( Google_Start::class, Google_Callback::class, Google_Link::class, Google_Unlink::class );
	}

	/**
	 * What the panel needs: whether the button can show and, once signed in, the linked account.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $settings Module settings.
	 * @return array
	 */
	public function customer_config( array $settings ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- the public settings reach the panel on their own.
		$service = account_genius()?->container()->get( 'google_login' );

		if ( ! $service instanceof Google_Login_Service ) {
			return array( 'ready' => false );
		}

		$config = array( 'ready' => $service->is_ready() );

		if ( is_user_logged_in() && ! Preview::is_active() ) {
			$user = wp_get_current_user();

			return array_merge( $config, array(
				'account' => $service->linked( $user->ID ),
				'allowed' => $service->allows( $user ),
			) );
		}

		return $config;
	}
}
