<?php

namespace MeuMouse\Account_Genius\Frontend;

use MeuMouse\Account_Genius\Modules\General\General_Module;
use MeuMouse\Account_Genius\Settings\Repository;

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
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository $settings Settings repository.
	 */
	public function __construct( private Repository $settings ) {}

	/**
	 * Whether the panel replaces the My Account page. Always, unless a filter turns it off.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_panel_enabled(): bool {
		/**
		 * Filter whether the customer panel replaces the My Account page (false brings the WooCommerce
		 * templates back).
		 *
		 * @since 3.0.0
		 * @param bool $enabled True by default.
		 */
		return (bool) apply_filters( 'Account_Genius/Frontend/Panel_Enabled', true );
	}

	/**
	 * Current mode.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string One of the class constants.
	 */
	public function current(): string {
		$mode = (string) $this->settings->get( General_Module::ID, 'render_mode', self::CLASSIC );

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

	/**
	 * Whether the Classic panel spans the full page width.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_full_width(): bool {
		return ! $this->is_canvas() && (bool) $this->settings->get( General_Module::ID, 'full_width', false );
	}
}
