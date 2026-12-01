<?php

namespace MeuMouse\Account_Genius\Admin;

use MeuMouse\Account_Genius\Core\Capabilities;
use MeuMouse\Account_Genius\Core\License;
use MeuMouse\Account_Genius\Core\Vite_Manifest;
use MeuMouse\Account_Genius\Rest\Routes\Admin\Updates_Check;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * "Check for updates" on the Account Genius row of the plugins list.
 *
 * WordPress looks for updates twice a day. After a release, a store owner who knows there is one
 * should not have to wait for the schedule. The link sits in the row meta (beside the version and
 * author), not in the action links: it is about the plugin, not something done to it, and the
 * filter serves the network plugins list as well.
 *
 * The link points at an admin-post handler, which is what runs without JavaScript: it checks, then
 * returns to the plugins list with the outcome in the address and a notice. With JavaScript, the
 * `plugin-row` entry (app/src/plugin-row) asks POST /admin/updates/check instead and answers below
 * the row, the way core shows an update, without a reload. Both paths share the check
 * (License::check_updates()) and the wording (outcome()). Everything the script shows travels on
 * the link or in the route's answer, so the script needs no catalog of its own.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Admin
 * @author MeuMouse.com
 */
class Plugin_Row {

	/**
	 * admin-post action behind the link.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ACTION = 'account_genius_check_updates';

	/**
	 * Query argument that carries the outcome of the no-JavaScript check back to the plugins list.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const RESULT_ARG = 'account-genius-update-check';

	/**
	 * Script handle.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const HANDLE = 'account-genius-plugin-row';

	/**
	 * Vite entry key in the manifest.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ENTRY = 'src/plugin-row/main.ts';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param License       $license MDS license.
	 * @param Vite_Manifest $vite Build manifest.
	 */
	public function __construct( private License $license, private Vite_Manifest $vite ) {}

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'network_admin_notices', array( $this, 'notice' ) );
		add_filter( 'removable_query_args', array( $this, 'removable_query_args' ) );
	}

	/**
	 * Whether the current user may check: update rights, and the Account Genius capability the
	 * REST route asks for.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public static function can_check(): bool {
		return current_user_can( 'update_plugins' ) && Capabilities::current_user_can_manage();
	}

	/**
	 * Add the "Check for updates" link to the Account Genius row meta.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $links Row meta links.
	 * @param string $plugin_file Plugin file of the row being rendered.
	 * @return array
	 */
	public function row_meta( $links, $plugin_file ): array {
		$links = (array) $links;

		if ( ACCOUNT_GENIUS_BASENAME !== $plugin_file || ! self::can_check() ) {
			return $links;
		}

		$url = wp_nonce_url( add_query_arg( 'action', self::ACTION, admin_url( 'admin-post.php' ) ), self::ACTION );

		$links['account_genius_check_updates'] = sprintf(
			'<a href="%1$s" data-account-genius-update-check data-path="%2$s" data-checking="%3$s" data-failed="%4$s">%5$s</a>',
			esc_url( $url ),
			esc_attr( '/' . ACCOUNT_GENIUS_REST_NAMESPACE . Updates_Check::PATH ),
			esc_attr__( 'Checking for updates…', 'wc-account-genius' ),
			esc_attr( self::outcome( 'error', $this->license )['message'] ),
			esc_html__( 'Check for updates', 'wc-account-genius' )
		);

		return $links;
	}

	/**
	 * Enqueue the in-place check on the plugins list. Core's api-fetch carries the REST nonce and
	 * a11y announces the answer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ): void {
		if ( 'plugins.php' !== $hook_suffix || ! self::can_check() ) {
			return;
		}

		$this->vite->enqueue( self::ENTRY, self::HANDLE, array( 'wp-api-fetch', 'wp-a11y' ) );
	}

	/**
	 * The no-JavaScript path: check now, then return to the plugins list with the outcome.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function handle(): void {
		if ( ! self::can_check() ) {
			wp_die( esc_html__( 'You cannot update plugins.', 'wc-account-genius' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ACTION );

		$result = self::result( $this->license->check_updates() );
		$back   = wp_get_referer();

		if ( ! $back || ! str_contains( $back, 'plugins.php' ) ) {
			$back = is_multisite() && is_network_admin() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' );
		}

		wp_safe_redirect( add_query_arg( self::RESULT_ARG, $result, $back ) );
		exit;
	}

	/**
	 * Outcome of a check: available, current, unlicensed or error.
	 *
	 * Without update rights the SDK does not even ask the MDS, so "up to date" would be a claim
	 * nobody checked: that answer is `unlicensed`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array|WP_Error $check Answer of License::check_updates().
	 * @return string
	 */
	public static function result( array|WP_Error $check ): string {
		if ( is_wp_error( $check ) ) {
			return 'error';
		}

		if ( ! empty( $check['update_available'] ) ) {
			return 'available';
		}

		return empty( $check['allows_updates'] ) ? 'unlicensed' : 'current';
	}

	/**
	 * What to tell the reader about an outcome, shared by the notice of the no-JavaScript path and
	 * the REST route. The message is plain text; whoever prints it escapes it. An installable update
	 * comes with core's nonced "update now" address (`update: true`), which the script turns into
	 * core's in-place update.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string  $result Outcome from result().
	 * @param License $license MDS license.
	 * @return array{result: string, type: string, message: string, action: array{url: string, label: string, update: bool}|null}
	 */
	public static function outcome( string $result, License $license ): array {
		$manage = self::license_action( $license );

		switch ( $result ) {
			case 'available':
				$transient = get_site_transient( 'update_plugins' );
				$offer     = is_object( $transient ) && isset( $transient->response[ ACCOUNT_GENIUS_BASENAME ] ) ? (object) $transient->response[ ACCOUNT_GENIUS_BASENAME ] : null;
				$version   = $offer && ! empty( $offer->new_version ) ? (string) $offer->new_version : '';

				if ( $offer && ! empty( $offer->package ) ) {
					return array(
						'result'  => 'available',
						'type'    => 'warning',
						'message' => __( 'A new version of Account Genius is available.', 'wc-account-genius' ),
						'action'  => array(
							'url'    => License::update_url(),
							/* translators: %s: version number */
							'label'  => '' !== $version ? sprintf( __( 'Update to version %s', 'wc-account-genius' ), $version ) : __( 'Update now', 'wc-account-genius' ),
							'update' => true,
						),
					);
				}

				return array(
					'result'  => 'available',
					'type'    => 'warning',
					'message' => '' !== $version
						/* translators: %s: version number */
						? sprintf( __( 'Account Genius %s is available, but installing it needs an active license.', 'wc-account-genius' ), $version )
						: __( 'A new version of Account Genius is available, but installing it needs an active license.', 'wc-account-genius' ),
					'action'  => $manage,
				);

			case 'current':
				return array(
					'result'  => 'current',
					'type'    => 'info',
					'message' => __( 'Account Genius is already on the latest version.', 'wc-account-genius' ),
					'action'  => null,
				);

			case 'unlicensed':
				return array(
					'result'  => 'unlicensed',
					'type'    => 'warning',
					'message' => __( 'No update was found: Account Genius updates need an active license.', 'wc-account-genius' ),
					'action'  => $manage,
				);

			default:
				return array(
					'result'  => 'error',
					'type'    => 'error',
					'message' => __( 'Could not check for updates right now. Please try again in a moment.', 'wc-account-genius' ),
					'action'  => null,
				);
		}
	}

	/**
	 * Report the outcome of the no-JavaScript check on the plugins list.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function notice(): void {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of an outcome the nonce-checked handler produced.
		$result = isset( $_GET[ self::RESULT_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::RESULT_ARG ] ) ) : '';

		if ( 'plugins.php' !== $pagenow || '' === $result || ! self::can_check() ) {
			return;
		}

		$outcome = self::outcome( $result, $this->license );
		$message = esc_html( $outcome['message'] );

		if ( $outcome['action'] ) {
			$message .= sprintf( ' <a href="%s">%s</a>', esc_url( $outcome['action']['url'] ), esc_html( $outcome['action']['label'] ) );
		}

		wp_admin_notice( $message, array(
			'type'        => $outcome['type'],
			'dismissible' => true,
		) );
	}

	/**
	 * Strip the outcome from the address once the notice has shown: a reload would otherwise repeat a
	 * notice about a check nobody ran again.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $args Query arguments WordPress removes.
	 * @return array
	 */
	public function removable_query_args( $args ): array {
		$args   = (array) $args;
		$args[] = self::RESULT_ARG;

		return $args;
	}

	/**
	 * Link to the license: the renewal page of an expired license when the server sent one, else the
	 * License screen (the license notice already makes that choice).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param License $license MDS license.
	 * @return array{url: string, label: string, update: bool}
	 */
	private static function license_action( License $license ): array {
		$notice = $license->notice();

		return array(
			'url'    => (string) ( $notice['link_url'] ?? Menu::url( 'license' ) ),
			'label'  => (string) ( $notice['link_text'] ?? __( 'Manage license', 'wc-account-genius' ) ),
			'update' => false,
		);
	}
}
