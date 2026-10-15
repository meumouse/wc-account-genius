<?php

namespace MeuMouse\Account_Genius\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * The Boxicons catalog built with the app (`app/dist/icons/boxicons.json`): every icon as raw SVG
 * data per pack, keyed by kebab-case name. Read once per request, only where icons are resolved
 * (settings saves, migrations, the admin); the customer panel gets resolved icons from a cache.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Icons
 * @author MeuMouse.com
 */
class Icon_Catalog {

	/**
	 * Parsed icons, null until read.
	 *
	 * @since 3.0.0
	 * @var array|null
	 */
	private ?array $icons = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $file Absolute path of the catalog JSON.
	 */
	public function __construct( private string $file ) {}

	/**
	 * Whether the catalog was built.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_available(): bool {
		return array() !== $this->icons();
	}

	/**
	 * Whether an icon exists, optionally in a pack.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string      $name Kebab-case name.
	 * @param string|null $pack Pack, or null for any.
	 * @return bool
	 */
	public function has( string $name, ?string $pack = null ): bool {
		$icon = $this->icons()[ $name ] ?? null;

		return is_array( $icon ) && ( null === $pack || isset( $icon[ $pack ] ) );
	}

	/**
	 * Packs available for an icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Kebab-case name.
	 * @return string[]
	 */
	public function packs( string $name ): array {
		return array_keys( (array) ( $this->icons()[ $name ] ?? array() ) );
	}

	/**
	 * SVG data of a Boxicons reference: array( viewBox, inner markup ), or null when unknown. A
	 * missing pack falls back to the first one the icon has.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Kebab-case name.
	 * @param string $pack Pack.
	 * @return array{0: string, 1: string}|null
	 */
	public function svg( string $name, string $pack = 'basic' ): ?array {
		$icon = $this->icons()[ $name ] ?? null;

		if ( ! is_array( $icon ) || empty( $icon ) ) {
			return null;
		}

		$data = $icon[ $pack ] ?? reset( $icon );

		return is_array( $data ) && 2 === count( $data ) ? array( (string) $data[0], (string) $data[1] ) : null;
	}

	/**
	 * Every icon name.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function names(): array {
		return array_keys( $this->icons() );
	}

	/**
	 * Read the catalog once.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	private function icons(): array {
		if ( null !== $this->icons ) {
			return $this->icons;
		}

		$this->icons = array();

		if ( is_readable( $this->file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			$data = json_decode( (string) file_get_contents( $this->file ), true );

			if ( is_array( $data['icons'] ?? null ) ) {
				$this->icons = $data['icons'];
			}
		}

		return $this->icons;
	}
}
