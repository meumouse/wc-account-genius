<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Appearance of the customer panel, stored in `account_genius_appearance`:
 *
 *     array(
 *         'schema_version' => 1,
 *         'preset'         => 'default',
 *         'tokens'         => array( 'color.primary' => '#008aff', … ),   // global tokens
 *         'components'     => array( 'button.primary.bg' => '{color.primary}', … ),
 *         'layout'         => array( 'canvas_background' => 'plain', … ),
 *     )
 *
 * Only the values the merchant changed are stored; the token schema (phase 2) supplies the defaults.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Repository {

	/**
	 * Option name.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const OPTION = 'account_genius_appearance';

	/**
	 * Current schema version of the stored data.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const SCHEMA_VERSION = 1;

	/**
	 * Stored appearance with every key present.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function get(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		return array(
			'schema_version' => (int) ( $stored['schema_version'] ?? self::SCHEMA_VERSION ),
			'preset'         => (string) ( $stored['preset'] ?? 'default' ),
			'tokens'         => (array) ( $stored['tokens'] ?? array() ),
			'components'     => (array) ( $stored['components'] ?? array() ),
			'layout'         => (array) ( $stored['layout'] ?? array() ),
		);
	}

	/**
	 * Replace the stored appearance. Values are validated by the caller (token schema).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $appearance Appearance with tokens, components and layout.
	 * @return array The stored appearance.
	 */
	public function put( array $appearance ): array {
		$current = $this->get();
		$data    = array(
			'schema_version' => self::SCHEMA_VERSION,
			'preset'         => sanitize_key( (string) ( $appearance['preset'] ?? $current['preset'] ) ),
			'tokens'         => (array) ( $appearance['tokens'] ?? $current['tokens'] ),
			'components'     => (array) ( $appearance['components'] ?? $current['components'] ),
			'layout'         => (array) ( $appearance['layout'] ?? $current['layout'] ),
		);

		update_option( self::OPTION, $data, true );

		/**
		 * Fires after the appearance was saved.
		 *
		 * @since 3.0.0
		 * @param array $data Stored appearance.
		 */
		do_action( 'Account_Genius/Appearance/Saved', $data );

		return $data;
	}
}
