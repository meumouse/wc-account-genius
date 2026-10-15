<?php

namespace MeuMouse\Account_Genius\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * How the customer panel is rendered: Canvas (own document, without the theme header and footer)
 * or Classic (inside the theme template, in place of the My Account shortcode).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Frontend
 * @author MeuMouse.com
 */
class Render_Mode {

	/**
	 * Own document: wp_head() and wp_footer() without the theme header and footer.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CANVAS = 'canvas';

	/**
	 * Inside the theme template.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CLASSIC = 'classic';

	/**
	 * Settings option (module => key => value). The settings repository takes it over in phase 1.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const OPTION = 'account_genius_settings';

	/**
	 * Current mode.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string One of the class constants.
	 */
	public function current(): string {
		$settings = get_option( self::OPTION, array() );
		$mode     = is_array( $settings ) ? (string) ( $settings['general']['render_mode'] ?? self::CLASSIC ) : self::CLASSIC;

		/**
		 * Filter the customer panel render mode.
		 *
		 * @since 3.0.0
		 * @param string $mode "canvas" or "classic".
		 */
		$mode = (string) apply_filters( 'Account_Genius/Frontend/Render_Mode', $mode );

		return in_array( $mode, array( self::CANVAS, self::CLASSIC ), true ) ? $mode : self::CLASSIC;
	}

	/**
	 * Whether the panel renders as its own document.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_canvas(): bool {
		return self::CANVAS === $this->current();
	}
}
