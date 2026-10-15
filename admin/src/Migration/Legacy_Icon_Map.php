<?php

namespace MeuMouse\Account_Genius\Migration;

use MeuMouse\Account_Genius\Icons\Icon_Catalog;
use MeuMouse\Account_Genius\Icons\Icon_Ref;

defined( 'ABSPATH' ) || exit;

/**
 * Converts the Boxicons 2 classes version 2 stored ("bx bx-cart", "bx bxs-heart", "bx bxl-whatsapp")
 * into Boxicons 3 references. Most names are the same; the renamed ones are listed by hand.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Migration
 * @author MeuMouse.com
 */
class Legacy_Icon_Map {

	/**
	 * Boxicons 2 names without a Boxicons 3 icon of the same name.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const ALIASES = array(
		'log-out'        => 'arrow-out-right-square-half',
		'log-out-circle' => 'arrow-out-right-square-half',
		'log-in'         => 'arrow-in-right-square-half',
		'log-in-circle'  => 'arrow-in-right-square-half',
		'exit'           => 'arrow-out-right-square-half',
		'cloud-download' => 'arrow-in-down-square-half',
		'download'       => 'arrow-in-down-square-half',
		'cloud-upload'   => 'arrow-out-up-square-half',
		'upload'         => 'arrow-out-up-square-half',
		'support'        => 'help-circle',
		'chat'           => 'message',
		'user-pin'       => 'user',
		'id-card'        => 'user',
		'map-pin'        => 'map',
		'award'          => 'star',
		'graduation'     => 'school',
		'book-reader'    => 'book-open',
	);

	/**
	 * Icon used when a class can't be mapped.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const FALLBACK = 'extension';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Icon_Catalog $catalog Boxicons catalog.
	 */
	public function __construct( private Icon_Catalog $catalog ) {}

	/**
	 * Map a version 2 class string.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $classes Class attribute, e.g. "bx bx-cart".
	 * @return array{ref: array, exact: bool} The reference and whether it was found (false: fallback).
	 */
	public function map( string $classes ): array {
		if ( ! preg_match( '/\bbx(s|l)?-([a-z0-9-]+)\b/', strtolower( $classes ), $match ) ) {
			return array( 'ref' => array(), 'exact' => '' === trim( $classes ) );
		}

		$pack = match ( $match[1] ) {
			's'     => 'filled',
			'l'     => 'brands',
			default => 'basic',
		};

		foreach ( array( $match[2], self::ALIASES[ $match[2] ] ?? '' ) as $name ) {
			if ( '' === $name || ! $this->catalog->has( $name ) ) {
				continue;
			}

			$packs = $this->catalog->packs( $name );

			return array(
				'ref'   => Icon_Ref::boxicons( $name, in_array( $pack, $packs, true ) ? $pack : (string) ( $packs[0] ?? 'basic' ) ),
				'exact' => true,
			);
		}

		return array( 'ref' => Icon_Ref::boxicons( self::FALLBACK ), 'exact' => false );
	}
}
