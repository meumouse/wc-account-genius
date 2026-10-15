<?php

namespace MeuMouse\Account_Genius\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Icon references as stored in the settings and sent to the panels (TypeScript `IconRef`):
 * `{ source: 'boxicons', name: 'cart', pack: 'basic' }` or `{ source: 'custom', id: 12 }`.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Icons
 * @author MeuMouse.com
 */
final class Icon_Ref {

	/**
	 * Boxicons packs.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const PACKS = array( 'basic', 'filled', 'brands' );

	/**
	 * Whether a value is a well-formed reference.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function is_valid( mixed $value ): bool {
		return array() !== self::sanitize( $value );
	}

	/**
	 * Normalize a reference; an empty array when the value is not one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public static function sanitize( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$source = (string) ( $value['source'] ?? '' );

		if ( 'boxicons' === $source ) {
			$name = (string) ( $value['name'] ?? '' );
			$pack = (string) ( $value['pack'] ?? 'basic' );

			if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $name ) ) {
				return array();
			}

			return array(
				'source' => 'boxicons',
				'name'   => $name,
				'pack'   => in_array( $pack, self::PACKS, true ) ? $pack : 'basic',
			);
		}

		if ( 'custom' === $source && is_numeric( $value['id'] ?? null ) && (int) $value['id'] > 0 ) {
			return array(
				'source' => 'custom',
				'id'     => (int) $value['id'],
			);
		}

		return array();
	}

	/**
	 * Boxicons reference.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Kebab-case catalog name.
	 * @param string $pack Pack.
	 * @return array
	 */
	public static function boxicons( string $name, string $pack = 'basic' ): array {
		return self::sanitize( array( 'source' => 'boxicons', 'name' => $name, 'pack' => $pack ) );
	}

	/**
	 * Key of a reference in the boot payload icon map (TypeScript `iconKey()`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $ref Sanitized reference.
	 * @return string Empty for an invalid reference.
	 */
	public static function key( array $ref ): string {
		$ref = self::sanitize( $ref );

		if ( array() === $ref ) {
			return '';
		}

		return 'custom' === $ref['source'] ? 'custom:' . $ref['id'] : 'boxicons:' . $ref['name'] . ':' . $ref['pack'];
	}
}
