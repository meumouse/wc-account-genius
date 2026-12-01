<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the Vite manifest (app/dist/manifest.json) and enqueues its entries as ES modules.
 *
 * Shared by the admin panel and the customer panel: both are entries of the same build, so they
 * share chunks (the component library, the API client) and each chunk's CSS.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Vite_Manifest {

	/**
	 * Parsed manifest, null until read.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $manifest = null;

	/**
	 * Script handles that load as ES modules.
	 *
	 * @since 3.0.0
	 * @var array<string, true>
	 */
	private array $module_handles = array();

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $dir Absolute path of the build directory, with a trailing slash.
	 * @param string $url URL of the build directory, with a trailing slash.
	 */
	public function __construct( private string $dir, private string $url ) {}

	/**
	 * Get a manifest entry.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Source path of the entry, e.g. "src/admin/main.ts".
	 * @return array|null
	 */
	public function entry( string $key ): ?array {
		$manifest = $this->manifest();

		return isset( $manifest[ $key ]['file'] ) ? $manifest[ $key ] : null;
	}

	/**
	 * Whether an entry was built.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Source path of the entry.
	 * @return bool
	 */
	public function is_built( string $key ): bool {
		return null !== $this->entry( $key );
	}

	/**
	 * Enqueue an entry script (as an ES module) and every stylesheet it pulls in through its imports.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Source path of the entry.
	 * @param string $handle Script handle.
	 * @param array  $deps Classic script dependencies (e.g. wp-i18n).
	 * @return bool False when the entry was not built.
	 */
	public function enqueue( string $key, string $handle, array $deps = array() ): bool {
		$styles = $this->register( $key, $handle, $deps );

		if ( null === $styles ) {
			return false;
		}

		wp_enqueue_script( $handle );

		foreach ( $styles as $style ) {
			wp_enqueue_style( $style );
		}

		return true;
	}

	/**
	 * Register an entry script (as an ES module) and its stylesheets without enqueueing them.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Source path of the entry.
	 * @param string $handle Script handle; stylesheets get "<handle>-<index>".
	 * @param array  $deps Classic script dependencies (e.g. wp-i18n).
	 * @return string[]|null Stylesheet handles; null when the entry was not built.
	 */
	public function register( string $key, string $handle, array $deps = array() ): ?array {
		$entry = $this->entry( $key );

		if ( null === $entry ) {
			return null;
		}

		// No version query: the file name carries the build hash, and lazy chunks import the entry by
		// its bare URL. With "?ver=" the browser would evaluate a second copy of the app on navigation.
		wp_register_script( $handle, $this->url . $entry['file'], $deps, null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- hashed file name.

		$styles = array();

		foreach ( $this->stylesheets( $key ) as $index => $css ) {
			$styles[] = $handle . '-' . $index;
			wp_register_style( $handle . '-' . $index, $this->url . $css, array(), (string) filemtime( $this->dir . $css ) );
		}

		$this->module_handles[ $handle ] = true;

		if ( ! has_filter( 'script_loader_tag', array( $this, 'module_type' ) ) ) {
			add_filter( 'script_loader_tag', array( $this, 'module_type' ), 10, 2 );
		}

		return $styles;
	}

	/**
	 * Load the enqueued entries as ES modules.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $tag Script tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function module_type( $tag, $handle ): string {
		if ( ! isset( $this->module_handles[ $handle ] ) ) {
			return (string) $tag;
		}

		// Only the tag that loads the file: the inline scripts printed around it (translations,
		// bootstrap data) stay classic.
		return (string) preg_replace( '/<script\s(?![^>]*\btype=)(?=[^>]*\bsrc=)/', '<script type="module" ', (string) $tag, 1 );
	}

	/**
	 * Stylesheets of an entry and of the chunks it imports statically, in load order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Manifest key.
	 * @param array  $seen Keys already visited.
	 * @return string[] Paths relative to the build directory.
	 */
	private function stylesheets( string $key, array &$seen = array() ): array {
		$manifest = $this->manifest();

		if ( isset( $seen[ $key ] ) || ! isset( $manifest[ $key ] ) ) {
			return array();
		}

		$seen[ $key ] = true;
		$css          = array();

		foreach ( (array) ( $manifest[ $key ]['imports'] ?? array() ) as $import ) {
			$css = array_merge( $css, $this->stylesheets( (string) $import, $seen ) );
		}

		return array_values( array_unique( array_merge( $css, (array) ( $manifest[ $key ]['css'] ?? array() ) ) ) );
	}

	/**
	 * Read the manifest once.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	private function manifest(): array {
		if ( null !== $this->manifest ) {
			return $this->manifest;
		}

		$this->manifest = array();
		$file           = $this->dir . 'manifest.json';

		if ( is_readable( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			$data = json_decode( (string) file_get_contents( $file ), true );

			if ( is_array( $data ) ) {
				$this->manifest = $data;
			}
		}

		return $this->manifest;
	}
}
