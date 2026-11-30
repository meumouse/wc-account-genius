<?php

namespace MeuMouse\Account_Genius\Ui;

defined( 'ABSPATH' ) || exit;

/**
 * Plain HTML of validated nodes, for places the panel doesn't draw: the WooCommerce templates (panel
 * off), and the content of an island until the panel mounts it. Text, headings, lists, links and
 * images keep their meaning; interactive actions other than links are left out.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
final class Html {

	/**
	 * HTML of validated nodes (`Sanitizer::sanitize()['nodes']`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $nodes Nodes.
	 * @return string
	 */
	public static function render( array $nodes ): string {
		return implode( '', array_map( array( self::class, 'node' ), $nodes ) );
	}

	/**
	 * HTML of one node.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $node Node.
	 * @return string
	 */
	private static function node( array $node ): string {
		$props    = (array) ( $node['props'] ?? array() );
		$children = self::render( (array) ( $node['children'] ?? array() ) );
		$text     = fn( string $key ) => esc_html( (string) ( $props[ $key ] ?? '' ) );
		$url      = 'link' === ( $node['action']['type'] ?? '' ) ? (string) $node['action']['url'] : '';

		switch ( $node['component'] ) {
			case 'stack':
			case 'grid':
			case 'section':
			case 'empty_state':
				$title = isset( $props['title'] ) ? '<h3>' . $text( 'title' ) . '</h3>' : '';
				$intro = isset( $props['description'] ) ? '<p>' . $text( 'description' ) . '</p>' : '';

				return '<div>' . $title . $intro . $children . '</div>';

			case 'card':
				$title = isset( $props['title'] ) ? '<h3>' . $text( 'title' ) . '</h3>' : '';
				$intro = isset( $props['description'] ) ? '<p>' . $text( 'description' ) . '</p>' : '';

				return '<section>' . $title . $intro . $children . self::render( (array) ( $props['footer'] ?? array() ) ) . '</section>';

			case 'heading':
				$level = (int) ( $props['level'] ?? 3 );

				return sprintf( '<h%1$d>%2$s</h%1$d>', $level, $text( 'text' ) );

			case 'text':
				return '<p>' . nl2br( $text( 'text' ) ) . '</p>';

			case 'notice':
				$title = isset( $props['title'] ) ? '<strong>' . $text( 'title' ) . '</strong> ' : '';

				return '<div class="woocommerce-info">' . $title . nl2br( $text( 'text' ) ) . $children . '</div>';

			case 'badge':
				return '<mark>' . $text( 'text' ) . '</mark> ';

			case 'button':
			case 'link':
				$label = $text( 'label' );

				return '' !== $url ? '<a href="' . esc_url( $url ) . '"' . ( 'button' === $node['component'] ? ' class="button"' : '' ) . '>' . $label . '</a> ' : '';

			case 'metric':
			case 'stat_tile':
				return '<p><strong>' . $text( 'value' ) . '</strong> ' . $text( 'label' ) . '</p>';

			case 'progress':
				return '<p>' . $text( 'label' ) . ': ' . esc_html( (string) ( $props['display'] ?? round( (float) ( $props['value'] ?? 0 ) ) . '%' ) ) . '</p>';

			case 'copy_field':
				return '<p>' . ( isset( $props['label'] ) ? $text( 'label' ) . ' ' : '' ) . '<code>' . $text( 'value' ) . '</code></p>';

			case 'description_list':
				$items = '';

				foreach ( (array) ( $props['items'] ?? array() ) as $item ) {
					$items .= '<dt>' . esc_html( (string) $item['label'] ) . '</dt><dd>' . esc_html( (string) ( $item['value'] ?? '—' ) ) . '</dd>';
				}

				return '<dl>' . $items . '</dl>';

			case 'list':
			case 'timeline':
				$items = '';

				foreach ( (array) ( $props['items'] ?? array() ) as $item ) {
					$link   = (array) ( $item['link'] ?? array() );
					$extra  = isset( $item['description'] ) ? ' — ' . esc_html( (string) $item['description'] ) : ( isset( $item['text'] ) ? ' — ' . esc_html( (string) $item['text'] ) : '' );
					$extra .= isset( $item['meta'] ) ? ' (' . esc_html( (string) $item['meta'] ) . ')' : ( isset( $item['date'] ) ? ' (' . esc_html( (string) $item['date'] ) . ')' : '' );
					$extra .= isset( $link['url'] ) ? ' <a href="' . esc_url( (string) $link['url'] ) . '">' . esc_html( (string) $link['label'] ) . '</a>' : '';
					$items .= '<li>' . esc_html( (string) $item['title'] ) . $extra . '</li>';
				}

				return '<ul>' . $items . '</ul>';

			case 'divider':
				return '<hr />';

			case 'image':
				return '<img src="' . esc_url( (string) $props['src'] ) . '" alt="' . esc_attr( (string) ( $props['alt'] ?? '' ) ) . '" loading="lazy" />';

			case 'html':
				return wp_kses_post( (string) $props['html'] );
		}

		return $children;
	}
}
