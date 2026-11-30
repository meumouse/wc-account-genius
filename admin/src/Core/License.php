<?php

namespace MeuMouse\Account_Genius\Core;

use MeuMouse\Account_Genius\Admin\Menu;
use MeuMouse\Account_Genius\Migration\V2_Migrator;
use MeuMouse\MDS\SDK\Api\ApiException;
use MeuMouse\MDS\SDK\Config\Features;
use MeuMouse\MDS\SDK\Integration;
use MeuMouse\MDS\SDK\License\LicenseStatus;
use MeuMouse\MDS\SDK\SDK;
use MeuMouse\MDS\SDK\Support\Cache;
use MeuMouse\MDS\SDK\Updates\AbstractUpdater;
use Throwable;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Account Genius product on the Modular Distribution Service (MDS), through the MDS PHP SDK.
 *
 * The license gates updates and version downloads (rollback) only: every feature keeps working
 * without one. The SDK verifies every license and update response with the ed25519 public key
 * below, so the API key is a public, low-privilege product key, not a secret. Both keys come from
 * the MDS product page; `ACCOUNT_GENIUS_MDS_API_KEY` and `ACCOUNT_GENIUS_MDS_PUBLIC_KEY` in wp-config.php
 * override the bundled ones (staging servers, key rotation).
 * The SDK's own admin menu and panels stay off; the license screen lives in the Vue panel.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class License {

	/**
	 * MDS product slug. Also the prefix of the SDK options, transients and hooks (`mds_wc_account_genius_*`).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const PRODUCT_SLUG = 'wc-account-genius';

	/**
	 * MDS API base URL.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private const API_URL = 'https://cloud.meumouse.com';

	/**
	 * Public product API key (scopes: update checks, license activation and deactivation).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private const API_KEY = 'mds_3603e3d6f5d3b887bdb615894b83be6657190fa43cdecd5fae4e1e0a7348928f';

	/**
	 * Base64 ed25519 public key that verifies the MDS signed responses.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private const PUBLIC_KEY = 'fLpjcbSx1ccEDAYjf0BheQDhn9W+iBYaJAxT+eQ0Mac=';

	/**
	 * Option holding the outcome of the version 2 key activation (key hash, status, attempts).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LEGACY_STATE_OPTION = 'account_genius_legacy_license';

	/**
	 * Option where `V2_Migrator` queues the version 2 key.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const LEGACY_QUEUE_OPTION = 'account_genius_legacy_license_key';

	/**
	 * Seconds before a version 2 key that could not reach the server is tried again.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	private const LEGACY_RETRY_AFTER = 3600;

	/**
	 * Attempts made on a version 2 key that cannot reach the server before giving up.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	private const LEGACY_MAX_ATTEMPTS = 5;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Logger           $logger Logger.
	 * @param Integration|null $integration SDK integration; registered on `mds_sdk_loaded` when null.
	 */
	public function __construct( private Logger $logger, private ?Integration $integration = null ) {}

	/**
	 * Register the product once the newest embedded SDK copy has booted.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		// The SDK notice (Dashboard, Plugins and Updates screens) links to the panel's License screen,
		// uses the Account Genius wording and follows the Account Genius capability.
		add_filter( 'mds_wc_account_genius_capability', array( $this, 'filter_capability' ), 10, 2 );
		add_filter( 'mds_wc_account_genius_settings_url', array( $this, 'settings_url' ) );
		add_filter( 'mds_wc_account_genius_notice_message', array( $this, 'filter_notice_message' ) );
		add_filter( 'mds_wc_account_genius_notice_args', array( $this, 'filter_notice_args' ) );

		if ( did_action( 'mds_sdk_loaded' ) ) {
			$this->register_product();

			return;
		}

		add_action( 'mds_sdk_loaded', array( $this, 'register_product' ) );
	}

	/**
	 * Register Account Genius with the SDK. Skipped until the product keys are configured.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_product(): void {
		if ( null !== $this->integration || ! class_exists( SDK::class ) || ! $this->is_configured() ) {
			return;
		}

		try {
			$this->integration = SDK::register( $this->config() );
		} catch ( Throwable $e ) {
			$this->logger->error( 'MDS SDK registration failed.', array( 'error' => $e->getMessage() ) );
		}
	}

	/**
	 * SDK product configuration.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, mixed>
	 */
	public function config(): array {
		return array(
			'product_slug'    => self::PRODUCT_SLUG,
			'type'            => 'plugin',
			'file'            => ACCOUNT_GENIUS_BASENAME,
			'current_version' => ACCOUNT_GENIUS_VERSION,
			'api_base_url'    => self::API_URL,
			'api_key'         => self::api_key(),
			'public_key'      => self::public_key(),
			'item_name'       => 'Account Genius',
			'text_domain'     => 'wc-account-genius',
			'settings_parent' => null,
			'mode'            => Features::MODE_FULL,
			'features'        => array(
				Features::ADMIN_MENU           => false,
				Features::ADMIN_LICENSE_PANEL  => false,
				Features::ADMIN_ROLLBACK_PANEL => false,
			),
		);
	}

	/**
	 * Public product API key: the wp-config.php constant, else the bundled one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function api_key(): string {
		return defined( 'ACCOUNT_GENIUS_MDS_API_KEY' ) ? (string) ACCOUNT_GENIUS_MDS_API_KEY : self::API_KEY;
	}

	/**
	 * Base64 ed25519 public key: the wp-config.php constant, else the bundled one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function public_key(): string {
		return defined( 'ACCOUNT_GENIUS_MDS_PUBLIC_KEY' ) ? (string) ACCOUNT_GENIUS_MDS_PUBLIC_KEY : self::PUBLIC_KEY;
	}

	/**
	 * Whether both product keys are known. Without them the SDK is not registered and the license
	 * screen says licensing is unavailable.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_configured(): bool {
		return '' !== self::api_key() && '' !== self::public_key();
	}

	/**
	 * Version 2 license key this site may carry over: the key `V2_Migrator` queued, else the version
	 * 2 key while its options say the license is active (`valid` status, or the license file
	 * activation). Empty when there is none. The version 2 options are only read, never changed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function legacy_key(): string {
		$queued = (string) preg_replace( '/\s+/', '', (string) get_option( self::LEGACY_QUEUE_OPTION, '' ) );

		if ( '' !== $queued ) {
			return $queued;
		}

		$key    = (string) preg_replace( '/\s+/', '', (string) get_option( V2_Migrator::LEGACY_LICENSE_KEY, '' ) );
		$active = 'valid' === get_option( V2_Migrator::LEGACY_LICENSE_STATUS ) || 'active' === get_option( 'account_genius_alternative_license' );

		return $active ? $key : '';
	}

	/**
	 * Try the version 2 key on an admin load (`admin_init`), for the users who manage the license.
	 * Nothing is sent when there is no key to carry over or it was already tried.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function maybe_activate_legacy_key(): void {
		if ( wp_doing_ajax() || ! current_user_can( Capabilities::manage() ) ) {
			return;
		}

		$this->activate_legacy_key();
	}

	/**
	 * Activate the version 2 license key on MDS, so a site that had an active license keeps
	 * receiving updates after the update to version 3.
	 *
	 * Runs on admin loads, on the `account_genius_activate_legacy_license` cron event and from the
	 * License screen ("Try again"). The outcome is kept per key in `account_genius_legacy_license`:
	 * an activated or refused key is not sent again (so deactivating the license later sticks), a
	 * failure to reach the server is retried an hour later, up to five times. A site that already
	 * holds a version 3 key keeps it and the version 2 key is set aside.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param bool $force Retry now, whatever the previous outcome (the "Try again" button).
	 * @return string|null The outcome (`activated`, `refused`, `failed`, `skipped`), or null when
	 *                     nothing was tried.
	 */
	public function activate_legacy_key( bool $force = false ): ?string {
		$key = $this->legacy_key();

		if ( '' === $key || ! $this->is_available() ) {
			return null;
		}

		$hash  = hash( 'sha256', $key );
		$state = get_option( self::LEGACY_STATE_OPTION, array() );
		$state = is_array( $state ) && ( $state['key'] ?? '' ) === $hash ? $state : array();

		if ( $this->has_key() ) {
			// The site was licensed through version 3 already: that key wins, now and later.
			if ( empty( $state ) ) {
				$this->save_legacy_state( $hash, 'skipped', 0, '' );
			}

			delete_option( self::LEGACY_QUEUE_OPTION );

			return empty( $state ) ? 'skipped' : null;
		}

		if ( ! $force && ! empty( $state ) ) {
			$final    = in_array( $state['status'] ?? '', array( 'activated', 'refused', 'skipped' ), true );
			$waiting  = time() - (int) ( $state['attempted_at'] ?? 0 ) < self::LEGACY_RETRY_AFTER;
			$attempts = (int) ( $state['attempts'] ?? 0 );

			if ( $final || $waiting || $attempts >= self::LEGACY_MAX_ATTEMPTS ) {
				return null;
			}
		}

		$attempts = (int) ( $state['attempts'] ?? 0 ) + 1;

		// Written before the request: a parallel admin load sees a fresh attempt and waits.
		$this->save_legacy_state( $hash, 'pending', $attempts, '' );

		$result = $this->activate( $key );

		if ( ! is_wp_error( $result ) ) {
			$outcome = 'activated';
			$message = '';
		} else {
			$data    = $result->get_error_data();
			$outcome = 422 === (int) ( is_array( $data ) ? ( $data['status'] ?? 0 ) : 0 ) ? 'refused' : 'failed';
			$message = $result->get_error_message();
		}

		$this->save_legacy_state( $hash, $outcome, $attempts, $message );

		if ( 'failed' !== $outcome ) {
			delete_option( self::LEGACY_QUEUE_OPTION );
		}

		$this->logger->info( 'Version 2 license key activation tried.', array(
			'outcome'  => $outcome,
			'attempts' => $attempts,
			'message'  => $message,
		) );

		return $outcome;
	}

	/**
	 * What became of the version 2 key, for the License screen: null when there is nothing to say
	 * (no version 2 key, or a version 3 key was already there).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{status: string, message: string, attempted_at: string|null, retries: bool}|null
	 */
	public function legacy_migration(): ?array {
		$state = get_option( self::LEGACY_STATE_OPTION, array() );

		if ( ! is_array( $state ) || ! in_array( $state['status'] ?? '', array( 'activated', 'refused', 'failed', 'pending' ), true ) ) {
			return null;
		}

		$status = (string) $state['status'];

		// The note about an automatic activation lasts while that key is the active one.
		if ( 'activated' === $status ) {
			$current = $this->integration ? (string) $this->integration->license()->get_key() : '';

			if ( '' === $current || hash( 'sha256', $current ) !== ( $state['key'] ?? '' ) ) {
				return null;
			}
		} elseif ( $this->has_key() ) {
			return null;
		}

		return array(
			'status'       => $status,
			'message'      => (string) ( $state['message'] ?? '' ),
			'attempted_at' => ! empty( $state['attempted_at'] ) ? gmdate( 'c', (int) $state['attempted_at'] ) : null,
			'retries'      => 'failed' === $status && (int) ( $state['attempts'] ?? 0 ) < self::LEGACY_MAX_ATTEMPTS,
		);
	}

	/**
	 * Store the outcome of a version 2 key activation.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $hash SHA-256 of the key (the key itself is never stored again).
	 * @param string $status pending, activated, refused, failed or skipped.
	 * @param int    $attempts Attempts so far.
	 * @param string $message Server or transport message of the last attempt.
	 * @return void
	 */
	private function save_legacy_state( string $hash, string $status, int $attempts, string $message ): void {
		update_option( self::LEGACY_STATE_OPTION, array(
			'key'          => $hash,
			'status'       => $status,
			'attempts'     => $attempts,
			'attempted_at' => time(),
			'message'      => $message,
		), false );
	}

	/**
	 * Unschedule the SDK heartbeat (plugin deactivation).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function shutdown(): void {
		$integration = class_exists( SDK::class ) ? SDK::get( self::PRODUCT_SLUG ) : null;

		if ( $integration ) {
			$integration->shutdown();
		} else {
			wp_clear_scheduled_hook( 'mds_wc_account_genius_heartbeat' );
		}
	}

	/**
	 * SDK integration, or null when the SDK is not loaded or the registration failed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Integration|null
	 */
	public function integration(): ?Integration {
		return $this->integration;
	}

	/**
	 * Whether the SDK integration is available.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_available(): bool {
		return null !== $this->integration;
	}

	/**
	 * Last verified license status (no network call).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return LicenseStatus|null Null when the SDK integration is unavailable.
	 */
	public function status(): ?LicenseStatus {
		return $this->integration?->license()->status();
	}

	/**
	 * Whether the license is active, honoring its expiry and the SDK grace period.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_active(): bool {
		return (bool) $this->integration?->is_licensed();
	}

	/**
	 * Whether this site may receive new versions (the server may waive an expired license).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function allows_updates(): bool {
		return (bool) $this->integration?->allows_updates();
	}

	/**
	 * Whether this site may download version packages (updates and rollback).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function allows_downloads(): bool {
		return (bool) $this->integration?->allows_downloads();
	}

	/**
	 * Activate a license key on this site.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key License key.
	 * @return array|WP_Error The license summary; 422 when the server refuses the key, 502 when it
	 *                        cannot be reached.
	 */
	public function activate( string $key ): array|WP_Error {
		if ( null === $this->integration ) {
			return self::unavailable();
		}

		if ( '' === (string) preg_replace( '/\s+/', '', $key ) ) {
			return new WP_Error( 'account_genius_invalid_param', __( 'Enter a license key.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		try {
			$status = $this->integration->license()->activate( $key );
		} catch ( ApiException $e ) {
			return self::upstream_error( $e );
		}

		$this->clear_caches();

		// The SDK stores the key (whitespace removed, as here) only after a signed success; a refusal
		// keeps whatever key was there before.
		if ( $this->integration->license()->get_key() !== (string) preg_replace( '/\s+/', '', $key ) ) {
			return new WP_Error(
				'account_genius_license_invalid',
				'' !== $status->message() ? $status->message() : __( 'The license key was refused.', 'wc-account-genius' ),
				array(
					'status'  => 422,
					'license' => $this->summary(),
				)
			);
		}

		return $this->summary();
	}

	/**
	 * Release this site's activation and forget the key. Best effort: local state is cleared even
	 * when the server cannot be reached.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array|WP_Error The license summary.
	 */
	public function deactivate(): array|WP_Error {
		if ( null === $this->integration ) {
			return self::unavailable();
		}

		$this->integration->license()->deactivate();
		$this->clear_caches();

		return $this->summary();
	}

	/**
	 * Re-validate the license now and drop the cached update check and version list.
	 *
	 * A transport failure keeps the last valid status during the SDK grace period.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array|WP_Error The license summary.
	 */
	public function check(): array|WP_Error {
		if ( null === $this->integration ) {
			return self::unavailable();
		}

		$this->integration->license()->validate();
		$this->clear_caches();

		return $this->summary();
	}

	/**
	 * Ask the MDS for a new version now, as WordPress's own update scan would, and refresh the
	 * plugin update transient with the answer. Only the Account Genius entry is refreshed: the other
	 * plugins keep their last check and nothing is asked of WordPress.org.
	 *
	 * Without update rights (`allows_updates`) no request is sent and `notice` says why.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array|WP_Error `{ current_version, latest_version, update_available, package_available,
	 *                        allows_updates, update_url, checked_at, notice }`.
	 */
	public function check_updates(): array|WP_Error {
		if ( null === $this->integration ) {
			return self::unavailable();
		}

		$this->clear_update_cache();

		// Saving the transient runs the SDK's `pre_set_site_transient_update_plugins` filter, which
		// asks the MDS again now that its cache is empty. The previous Account Genius entry goes first:
		// the SDK only adds one, so a stale offer would otherwise survive an "up to date" answer.
		$transient = get_site_transient( 'update_plugins' );
		$transient = is_object( $transient ) ? $transient : new \stdClass();

		unset( $transient->response[ ACCOUNT_GENIUS_BASENAME ], $transient->no_update[ ACCOUNT_GENIUS_BASENAME ] );
		set_site_transient( 'update_plugins', $transient );

		$transient = get_site_transient( 'update_plugins' );
		$update    = is_object( $transient ) && isset( $transient->response[ ACCOUNT_GENIUS_BASENAME ] ) ? (object) $transient->response[ ACCOUNT_GENIUS_BASENAME ] : null;
		$latest    = $update && ! empty( $update->new_version ) ? (string) $update->new_version : null;
		$available = null !== $latest && version_compare( $latest, ACCOUNT_GENIUS_VERSION, '>' );
		$package   = $available && ! empty( $update->package );

		return array(
			'current_version'   => ACCOUNT_GENIUS_VERSION,
			'latest_version'    => $available ? $latest : null,
			'update_available'  => $available,
			'package_available' => $package,
			'allows_updates'    => $this->allows_updates(),
			'update_url'        => $package ? self::update_url() : null,
			'checked_at'        => gmdate( 'c' ),
			'notice'            => $this->notice(),
		);
	}

	/**
	 * Nonced core URL that installs the announced Account Genius update.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function update_url(): string {
		// Not wp_nonce_url(): it HTML-escapes the separators, and this URL travels in JSON.
		$url = add_query_arg(
			array(
				'action'   => 'upgrade-plugin',
				'plugin'   => rawurlencode( ACCOUNT_GENIUS_BASENAME ),
				'_wpnonce' => wp_create_nonce( 'upgrade-plugin_' . ACCOUNT_GENIUS_BASENAME ),
			),
			is_multisite() ? network_admin_url( 'update.php' ) : admin_url( 'update.php' )
		);

		return esc_url_raw( $url );
	}

	/**
	 * Published versions this site may install (no download token is minted).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param bool $refresh Bypass the cached list.
	 * @return array|WP_Error Version rows, newest first; 403 without download rights.
	 */
	public function versions( bool $refresh = false ): array|WP_Error {
		if ( null === $this->integration ) {
			return self::unavailable();
		}

		if ( ! $this->allows_downloads() ) {
			return self::license_required();
		}

		$rows = array();

		foreach ( $this->integration->rollback()->list_versions( $refresh ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['version'] ) ) {
				continue;
			}

			$version = (string) $row['version'];
			$rows[]  = array(
				'version'      => $version,
				'channel'      => (string) ( $row['channel'] ?? 'stable' ),
				'published_at' => self::string_or_null( $row['published_at'] ?? null ),
				'requires'     => self::string_or_null( $row['requires'] ?? null ),
				'requires_php' => self::string_or_null( $row['requires_php'] ?? null ),
				'size'         => is_numeric( $row['size'] ?? null ) ? (int) $row['size'] : null,
				'is_latest'    => ! empty( $row['is_latest'] ),
				'is_installed' => version_compare( $version, ACCOUNT_GENIUS_VERSION, '==' ),
			);
		}

		return $rows;
	}

	/**
	 * Reinstall a published version (rollback) through the WordPress upgrader. The package URL is
	 * single-use and minted by the server only now.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $version Target version.
	 * @return array|WP_Error `{ version }` once installed.
	 */
	public function rollback( string $version ): array|WP_Error {
		if ( null === $this->integration ) {
			return self::unavailable();
		}

		$result = $this->integration->rollback()->rollback( $version );

		if ( is_wp_error( $result ) ) {
			return self::rollback_error( $result );
		}

		$this->clear_caches();

		return array( 'version' => $version );
	}

	/**
	 * Drop the SDK caches (update check and version list) and WordPress's plugin update transient,
	 * so the next check reflects the current license.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	private function clear_caches(): void {
		if ( null === $this->integration ) {
			return;
		}

		$this->clear_update_cache();
		$this->integration->rollback()->clear_cache();
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * Drop the SDK's cached update check.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	private function clear_update_cache(): void {
		// The SDK does not expose its updater; its cache is keyed by product and name.
		( new Cache( $this->integration->product() ) )->delete( AbstractUpdater::CACHE_UPDATE );
	}

	/**
	 * Map an SDK rollback error to an Account Genius REST error.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Error $error SDK error.
	 * @return WP_Error
	 */
	private static function rollback_error( WP_Error $error ): WP_Error {
		$map = array(
			'mds_rollback_unlicensed' => array( 'account_genius_license_required', 403 ),
			'mds_rollback_invalid'    => array( 'account_genius_invalid_param', 400 ),
			'mds_rollback_not_found'  => array( 'account_genius_not_found', 404 ),
			'mds_rollback_no_package' => array( 'account_genius_conflict', 409 ),
			'mds_rollback_api'        => array( 'account_genius_upstream_error', 502 ),
		);

		[ $code, $status ] = $map[ $error->get_error_code() ] ?? array( 'account_genius_rollback_failed', 500 );

		return new WP_Error( $code, $error->get_error_message(), array( 'status' => $status ) );
	}

	/**
	 * 424: the SDK is not loaded or the product could not be registered.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private static function unavailable(): WP_Error {
		return new WP_Error( 'account_genius_integration_unavailable', __( 'Licensing is unavailable on this site.', 'wc-account-genius' ), array( 'status' => 424 ) );
	}

	/**
	 * 403: downloading versions needs an active license.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return WP_Error
	 */
	private static function license_required(): WP_Error {
		return new WP_Error( 'account_genius_license_required', __( 'Downloading versions needs an active license.', 'wc-account-genius' ), array( 'status' => 403 ) );
	}

	/**
	 * 502: the licensing server could not be reached or its answer could not be trusted. The message
	 * names the likely cause (blocked HTTP, wrong site clock, missing CA certificates, timeout…), as
	 * the SDK words it since 1.4.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param ApiException $e Transport failure.
	 * @return WP_Error
	 */
	private static function upstream_error( ApiException $e ): WP_Error {
		$message = method_exists( $e, 'user_message' ) ? (string) $e->user_message() : '';

		return new WP_Error(
			'account_genius_upstream_error',
			'' !== $message ? $message : __( 'Could not reach the licensing server. Please try again.', 'wc-account-genius' ),
			array(
				'status' => 502,
				'reason' => method_exists( $e, 'reason' ) ? $e->reason() : $e->error_code(),
				'code'   => $e->error_code(),
			)
		);
	}

	/**
	 * License state for the admin panel: the last verified status, the masked key and the notice.
	 *
	 * Server fields (plan, renewal URL, activations, bundle) come from the last validation and stay
	 * available during an outage.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, mixed>
	 */
	public function summary(): array {
		$status = $this->status();
		$bundle = $status ? $status->get( 'bundle' ) : null;

		return array(
			'available'          => $this->is_available(),
			'configured'         => $this->is_configured(),
			'status'             => $status ? $status->status() : LicenseStatus::STATUS_UNKNOWN,
			'active'             => $this->is_active(),
			'has_key'            => $this->has_key(),
			'key'                => self::mask( $this->integration ? $this->integration->license()->get_key() : '' ),
			'domain'             => $status ? $status->domain() : '',
			'expires_at'         => $status ? self::string_or_null( $status->expires_at() ) : null,
			'support_expires_at' => $status ? self::string_or_null( $status->get( 'support_expires_at' ) ) : null,
			'checked_at'         => $status ? self::iso_date( $status->checked_at() ) : null,
			'last_success_at'    => $status ? self::iso_date( $status->last_success_at() ) : null,
			'message'            => $status ? $status->message() : '',
			'reason'             => $status ? self::string_or_null( $status->get( 'reason' ) ) : null,
			'plan'               => $status ? self::string_or_null( $status->get( 'plan_name' ) ?? $status->get( 'plan' ) ) : null,
			'renew_url'          => $this->renew_url(),
			'activations'        => array(
				'used' => $status && is_numeric( $status->get( 'used_activations' ) ) ? (int) $status->get( 'used_activations' ) : null,
				'max'  => $status && is_numeric( $status->get( 'max_activations' ) ) ? (int) $status->get( 'max_activations' ) : null,
			),
			'bundle'             => is_array( $bundle ) && ! empty( $bundle['name'] ) ? array(
				'name' => (string) $bundle['name'],
				'slug' => (string) ( $bundle['slug'] ?? '' ),
			) : null,
			'allows_updates'     => $this->allows_updates(),
			'allows_downloads'   => $this->allows_downloads(),
			'notice'             => $this->notice(),
			'legacy'             => $this->legacy_migration(),
		);
	}

	/**
	 * Notice shown while the license is not active, or null when there is nothing to say.
	 *
	 * Every feature keeps working without a license; the notice says what is paused (updates and
	 * version downloads) and links to the License screen, or to the renewal page when the server
	 * sent one for an expired license.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{code: string, message: string, link_text: string, link_url: string}|null
	 */
	public function notice(): ?array {
		if ( $this->is_active() ) {
			return null;
		}

		$status = $this->status();
		$renew  = $this->renew_url();

		if ( null === $status ) {
			$code    = 'unavailable';
			$message = __( 'Licensing is unavailable on this site, so updates are paused. Every feature keeps working.', 'wc-account-genius' );
		} elseif ( ! $this->has_key() ) {
			$code    = 'missing';
			$message = __( 'Activate your license to receive updates and version downloads. Every feature keeps working without one.', 'wc-account-genius' );
		} elseif ( $this->allows_updates() ) {
			// A license the server still serves (a waiver) needs its own wording: updates are not paused.
			$code    = 'expired';
			$message = $this->allows_downloads()
				? __( 'Your license has expired, but this site is still receiving updates. Renew it to keep them coming.', 'wc-account-genius' )
				: __( 'Your license has expired. New versions are still announced here, but installing them needs an active license.', 'wc-account-genius' );
		} elseif ( LicenseStatus::STATUS_EXPIRED === $status->status() ) {
			$code    = 'expired';
			$message = __( 'Your license has expired. Renew it to receive updates again; every feature keeps working.', 'wc-account-genius' );
		} elseif ( LicenseStatus::STATUS_UNKNOWN === $status->status() ) {
			$code    = 'unverified';
			$message = __( 'Your license could not be verified. Updates are paused until the next successful check.', 'wc-account-genius' );
		} else {
			$code    = 'invalid';
			$message = __( 'Your license is not valid for this site. Check the key to receive updates again.', 'wc-account-genius' );
		}

		$renewal = 'expired' === $code && '' !== $renew;

		return array(
			'code'      => $code,
			'message'   => $message,
			'link_text' => $renewal ? __( 'Renew license', 'wc-account-genius' ) : __( 'Manage license', 'wc-account-genius' ),
			'link_url'  => $renewal ? $renew : $this->settings_url(),
		);
	}

	/**
	 * Whether a license key is stored for this site.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function has_key(): bool {
		return (bool) $this->integration?->license()->has_key();
	}

	/**
	 * Renewal URL sent by the server with the last validation, or an empty string.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function renew_url(): string {
		$url = $this->status()?->get( 'renew_url' );

		return is_string( $url ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Admin URL of the License screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function settings_url(): string {
		return Menu::url( 'license' );
	}

	/**
	 * Map the SDK capability contexts to Account Genius: the license screen and its notice follow
	 * `manage_account_genius`; rollback keeps `update_plugins`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $capability Capability.
	 * @param string $context SDK context: settings, notices or rollback.
	 * @return string
	 */
	public function filter_capability( $capability, $context = '' ): string {
		return in_array( $context, array( 'settings', 'notices' ), true ) ? Capabilities::manage() : (string) $capability;
	}

	/**
	 * Account Genius wording for the SDK notice.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $message SDK message.
	 * @return string
	 */
	public function filter_notice_message( $message ): string {
		return $this->notice()['message'] ?? (string) $message;
	}

	/**
	 * Account Genius link for the SDK notice.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $args Notice arguments: type, dismissible, link_text, link_url.
	 * @return array
	 */
	public function filter_notice_args( $args ): array {
		$notice = $this->notice();

		if ( null === $notice ) {
			return (array) $args;
		}

		return array_merge(
			(array) $args,
			array(
				'type'      => 'invalid' === $notice['code'] ? 'error' : 'warning',
				'link_text' => $notice['link_text'],
				'link_url'  => $notice['link_url'],
			)
		);
	}

	/**
	 * Mask a license key, keeping its last four characters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key License key.
	 * @return string Empty string when there is no key.
	 */
	public static function mask( string $key ): string {
		if ( '' === $key ) {
			return '';
		}

		return str_repeat( '•', 8 ) . substr( $key, -min( 4, (int) floor( strlen( $key ) / 2 ) ) );
	}

	/**
	 * ISO 8601 date of a timestamp, or null when unset.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $timestamp Unix timestamp.
	 * @return string|null
	 */
	private static function iso_date( int $timestamp ): ?string {
		return $timestamp > 0 ? gmdate( 'c', $timestamp ) : null;
	}

	/**
	 * Non-empty string or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @return string|null
	 */
	private static function string_or_null( $value ): ?string {
		return is_string( $value ) && '' !== $value ? $value : null;
	}
}
