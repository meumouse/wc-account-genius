<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Moves the vault key out of the database: writes `ACCOUNT_GENIUS_VAULT_KEY` into wp-config.php,
 * with the key the vault already uses (vaults created with the generated key keep opening), when
 * the file is writable.
 *
 * It runs from wp-admin for administrators while the module is on, at most once a day after a
 * failure. It never writes when the constant is already in the file, when the file has neither of
 * WordPress's standard insertion points, on multisite (each site has its own key in the database,
 * and one constant would replace them all), when `DISALLOW_FILE_MODS` is on, or when
 * `Account_Genius/Card_Vault/Write_Config` returns false. The new file is written next to the old
 * one and renamed over it, so a failed write never leaves half a wp-config.php.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Config_Writer {

	/**
	 * Option with the result of the last attempt (`status`: written or failed, `time`, `reason`).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const STATE_OPTION = 'account_genius_vault_key_config';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Vault_Crypto $crypto Server cryptography (the current key).
	 */
	public function __construct( private Vault_Crypto $crypto ) {}

	/**
	 * Hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'maybe_write' ) );
	}

	/**
	 * Write the key into wp-config.php when it is still only in the database.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function maybe_write(): void {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || ! $this->crypto->is_supported() || $this->crypto->key_in_config() ) {
			return;
		}

		$state = (array) get_option( self::STATE_OPTION, array() );

		if ( 'written' === ( $state['status'] ?? '' ) || ( 'failed' === ( $state['status'] ?? '' ) && time() - (int) ( $state['time'] ?? 0 ) < DAY_IN_SECONDS ) ) {
			return;
		}

		$allowed = $this->can_write();
		$result  = is_wp_error( $allowed ) ? $allowed : $this->write( $this->crypto->config_value(), $this->config_path() );

		update_option( self::STATE_OPTION, array(
			'status' => is_wp_error( $result ) ? 'failed' : 'written',
			'time'   => time(),
			'reason' => is_wp_error( $result ) ? $result->get_error_message() : '',
		), false );
	}

	/**
	 * The last attempt, or null before the first one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{status: string, time: int, reason: string}|null
	 */
	public function state(): ?array {
		$state = get_option( self::STATE_OPTION, null );

		return is_array( $state ) ? array_merge( array( 'status' => '', 'time' => 0, 'reason' => '' ), $state ) : null;
	}

	/**
	 * The line to add to wp-config.php by hand (with the key the vault uses now).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Base64 key.
	 * @return string
	 */
	public static function line( string $key ): string {
		return "define( 'ACCOUNT_GENIUS_VAULT_KEY', '" . $key . "' ); // Account Genius card vault key: never change or remove it, or saved cards can't be opened.";
	}

	/**
	 * Whether this site may write wp-config.php.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return true|WP_Error
	 */
	public function can_write(): bool|WP_Error {
		if ( is_multisite() ) {
			return new WP_Error( 'account_genius_vault_config_multisite', __( 'On multisite each site keeps its own vault key, so wp-config.php is not changed.', 'wc-account-genius' ) );
		}

		if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) {
			return new WP_Error( 'account_genius_vault_config_disallowed', __( 'File changes are disabled on this site (DISALLOW_FILE_MODS).', 'wc-account-genius' ) );
		}

		/**
		 * Filter whether Account Genius may write ACCOUNT_GENIUS_VAULT_KEY into wp-config.php.
		 *
		 * @since 3.0.0
		 * @param bool $allowed Whether to write it.
		 */
		if ( ! apply_filters( 'Account_Genius/Card_Vault/Write_Config', true ) ) {
			return new WP_Error( 'account_genius_vault_config_filtered', __( 'Writing wp-config.php was turned off by a filter.', 'wc-account-genius' ) );
		}

		return true;
	}

	/**
	 * Where WordPress loads wp-config.php from: the WordPress folder, or the one above it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function config_path(): string {
		if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
			return ABSPATH . 'wp-config.php';
		}

		$parent = dirname( ABSPATH ) . '/wp-config.php';

		return file_exists( $parent ) && ! file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ? $parent : '';
	}

	/**
	 * Add the constant to a wp-config.php file, before WordPress's "stop editing" comment (or the
	 * line that loads wp-settings.php).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Base64 key (32 bytes).
	 * @param string $path File.
	 * @return true|WP_Error
	 */
	public function write( string $key, string $path ): bool|WP_Error {
		if ( ! preg_match( '/^[A-Za-z0-9+\/]{43}=$/', $key ) ) {
			return new WP_Error( 'account_genius_vault_config_key', __( 'The vault key has an unexpected format.', 'wc-account-genius' ) );
		}

		if ( '' === $path || ! is_file( $path ) ) {
			return new WP_Error( 'account_genius_vault_config_missing', __( 'wp-config.php was not found.', 'wc-account-genius' ) );
		}

		if ( ! wp_is_writable( $path ) || ! wp_is_writable( dirname( $path ) ) ) {
			return new WP_Error( 'account_genius_vault_config_readonly', __( 'wp-config.php (or its folder) is not writable.', 'wc-account-genius' ) );
		}

		$content = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.

		if ( preg_match( '/define\s*\(\s*[\'"]ACCOUNT_GENIUS_VAULT_KEY[\'"]/', $content ) ) {
			return new WP_Error( 'account_genius_vault_config_exists', __( 'wp-config.php already defines ACCOUNT_GENIUS_VAULT_KEY.', 'wc-account-genius' ) );
		}

		// WordPress's own markers, in order of preference: the "stop editing" comment, then the line that
		// loads wp-settings.php. Without either, the file is not touched.
		$anchors = array( '#^/\*\s*That\'s all, stop editing!#mi', '#^\s*require_once\s*\(?\s*ABSPATH\s*\.\s*[\'"]wp-settings\.php[\'"]#mi' );
		$offset  = null;

		foreach ( $anchors as $anchor ) {
			if ( preg_match( $anchor, $content, $match, PREG_OFFSET_CAPTURE ) ) {
				$offset = (int) $match[0][1];
				break;
			}
		}

		if ( null === $offset ) {
			return new WP_Error( 'account_genius_vault_config_anchor', __( 'wp-config.php has no standard place to add the constant.', 'wc-account-genius' ) );
		}

		$eol     = str_contains( $content, "\r\n" ) ? "\r\n" : "\n";
		$updated = substr( $content, 0, $offset ) . self::line( $key ) . $eol . $eol . substr( $content, $offset );
		$temp    = $path . '.account-genius-' . wp_generate_password( 8, false );

		// phpcs:disable WordPress.WP.AlternativeFunctions -- an atomic replacement of a local file (temporary file, then rename).
		if ( strlen( $updated ) !== (int) file_put_contents( $temp, $updated, LOCK_EX ) ) {
			wp_delete_file( $temp );

			return new WP_Error( 'account_genius_vault_config_write', __( 'wp-config.php could not be written.', 'wc-account-genius' ) );
		}

		$perms = fileperms( $path );

		if ( false !== $perms ) {
			chmod( $temp, $perms & 0777 );
		}

		if ( ! rename( $temp, $path ) ) {
			wp_delete_file( $temp );

			return new WP_Error( 'account_genius_vault_config_write', __( 'wp-config.php could not be written.', 'wc-account-genius' ) );
		}
		// phpcs:enable

		clearstatcache( true, $path );

		if ( function_exists( 'opcache_invalidate' ) ) {
			opcache_invalidate( $path, true );
		}

		return str_contains( (string) file_get_contents( $path ), self::line( $key ) ) // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			? true
			: new WP_Error( 'account_genius_vault_config_write', __( 'wp-config.php could not be written.', 'wc-account-genius' ) );
	}
}
