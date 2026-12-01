<?php

/**
 * Global helpers: the public PHP API for themes and add-ons.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */

use MeuMouse\Account_Genius\Core\Plugin;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'account_genius' ) ) {
	/**
	 * Get the booted plugin instance.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Plugin|null
	 */
	function account_genius(): ?Plugin {
		return Plugin::instance();
	}
}

if ( ! function_exists( 'account_genius_render_ui' ) ) {
	/**
	 * HTML of panel nodes (`MeuMouse\Account_Genius\Ui\Ui`) for markup a plugin prints itself: the
	 * content of its My Account endpoint, a shortcode. Inside the panel the element becomes the same
	 * Vue components the panel uses (an "island"); elsewhere it shows plain HTML of the nodes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $nodes Nodes (`Ui\Node` objects or arrays).
	 * @return string HTML, escaped.
	 */
	function account_genius_render_ui( array $nodes ): string {
		if ( ! account_genius() ) {
			return '';
		}

		$payload = MeuMouse\Account_Genius\Ui\Ui::payload( $nodes );

		if ( array() === $payload['nodes'] ) {
			return '';
		}

		return sprintf(
			'<div class="ag-ui-island" data-ag-ui="%s">%s</div>',
			esc_attr( (string) wp_json_encode( $payload ) ),
			MeuMouse\Account_Genius\Ui\Html::render( $payload['nodes'] )
		);
	}
}
