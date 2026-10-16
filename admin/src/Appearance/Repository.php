<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Appearance of the customer panel, stored in `account_genius_appearance`:
 *
 *     array(
 *         'schema_version' => 1,
 *         'preset'         => 'default',
 *         'tokens'         => array( 'color.primary' => '#008aff', … ),       // global tokens (light)
 *         'tokens_dark'    => array( 'color.primary' => '#3ba2ff', … ),       // global tokens (dark)
 *         'components'     => array( 'button.primary.bg' => '{color.primary}', … ),
 *         'layout'         => array( 'color_scheme' => 'light', 'canvas_background' => 'plain', … ),
 *     )
 *
 * Only the values the merchant changed are stored; Token_Schema and Component_Schema supply the
 * defaults, Layout_Schema the layout defaults.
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
			'tokens_dark'    => (array) ( $stored['tokens_dark'] ?? array() ),
			'components'     => (array) ( $stored['components'] ?? array() ),
			'layout'         => (array) ( $stored['layout'] ?? array() ),
		);
	}

	/**
	 * Replace the stored appearance (keys not given keep their value). Values are validated by the
	 * caller (Appearance_Service).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $appearance Appearance with preset, tokens, tokens_dark, components and layout.
	 * @return array The stored appearance.
	 */
	public function put( array $appearance ): array {
		$current = $this->get();
		$data    = array( 'schema_version' => self::SCHEMA_VERSION );

		foreach ( array( 'preset', 'tokens', 'tokens_dark', 'components', 'layout' ) as $key ) {
			$data[ $key ] = array_key_exists( $key, $appearance ) ? $appearance[ $key ] : $current[ $key ];
		}

		$data['preset'] = sanitize_key( (string) $data['preset'] );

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
