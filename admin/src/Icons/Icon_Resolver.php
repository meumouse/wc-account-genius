<?php

namespace MeuMouse\Account_Genius\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves icon references to the data the panels render, keyed like TypeScript `iconKey()`:
 * `boxicons:cart:basic` => array( viewBox, markup ), `custom:12` => array( viewBox, markup ) or
 * array( 'url' => … ).
 *
 * Boxicons data is copied from the 1.7 MB catalog into a small cache option the first time an icon
 * is asked for, so front-end requests never read the catalog once the icons in use are cached.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Icons
 * @author MeuMouse.com
 */
class Icon_Resolver {

	/**
	 * Cache option: array( key => array( viewBox, markup ) ).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CACHE_OPTION = 'account_genius_icon_cache';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Icon_Catalog           $catalog Boxicons catalog.
	 * @param Custom_Icon_Repository $custom Uploaded icons.
	 */
	public function __construct( private Icon_Catalog $catalog, private Custom_Icon_Repository $custom ) {}

	/**
	 * Resolve references; unknown ones are left out (AgIcon shows its fallback).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[] $refs Icon references.
	 * @return array<string, array>
	 */
	public function resolve( array $refs ): array {
		$cache   = get_option( self::CACHE_OPTION, array() );
		$cache   = is_array( $cache ) ? $cache : array();
		$changed = false;
		$icons   = array();

		foreach ( $refs as $ref ) {
			$ref = Icon_Ref::sanitize( $ref );
			$key = Icon_Ref::key( $ref );

			if ( '' === $key || isset( $icons[ $key ] ) ) {
				continue;
			}

			if ( 'custom' === $ref['source'] ) {
				$data = $this->custom->data( $ref['id'] );

				if ( null !== $data ) {
					$icons[ $key ] = $data;
				}

				continue;
			}

			if ( ! isset( $cache[ $key ] ) ) {
				$svg = $this->catalog->svg( $ref['name'], $ref['pack'] );

				if ( null === $svg ) {
					continue;
				}

				$cache[ $key ] = $svg;
				$changed       = true;
			}

			$icons[ $key ] = $cache[ $key ];
		}

		if ( $changed ) {
			update_option( self::CACHE_OPTION, $cache, false );
		}

		return $icons;
	}

	/**
	 * Empty the cache (the catalog changed with a plugin update).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function flush(): void {
		delete_option( self::CACHE_OPTION );
	}
}
