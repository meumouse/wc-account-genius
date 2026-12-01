<?php

namespace MeuMouse\Account_Genius\Icons;

use DOMDocument;
use DOMElement;
use enshrined\svgSanitize\Sanitizer;
use Throwable;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API properties are camelCase.

/**
 * Cleans uploaded SVG icons so they can be inlined in the panels.
 *
 * enshrined/svg-sanitize removes scripts, event handlers, foreign objects and remote references; then
 * the root element is reduced to its viewBox and inner markup. Monochrome icons get their colors
 * replaced by currentColor, so they follow the text color of the component that shows them.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Icons
 * @author MeuMouse.com
 */
class Svg_Sanitizer {

	/**
	 * Largest accepted SVG, in bytes.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_BYTES = 204800;

	/**
	 * Sanitize SVG markup.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $markup Raw SVG.
	 * @param bool   $monochrome Replace fill and stroke colors with currentColor.
	 * @return array{0: string, 1: string}|null array( viewBox, inner markup ), or null when unusable.
	 */
	public function sanitize( string $markup, bool $monochrome = true ): ?array {
		if ( '' === trim( $markup ) || strlen( $markup ) > self::MAX_BYTES || false === stripos( $markup, '<svg' ) ) {
			return null;
		}

		$sanitizer = new Sanitizer();
		$sanitizer->removeRemoteReferences( true );
		$sanitizer->removeXMLTag( true );
		$sanitizer->minify( true );

		try {
			$clean = $sanitizer->sanitize( $markup );
		} catch ( Throwable $e ) {
			// The library throws on documents it can't walk (e.g. several root elements).
			return null;
		}

		if ( ! is_string( $clean ) || '' === $clean ) {
			return null;
		}

		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $document->loadXML( $clean, LIBXML_NONET );

		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$root = $loaded ? $document->documentElement : null;

		if ( ! $root instanceof DOMElement || 'svg' !== strtolower( $root->localName ) ) {
			return null;
		}

		$view_box = $this->view_box( $root );

		if ( null === $view_box ) {
			return null;
		}

		if ( $monochrome ) {
			$this->monochrome( $root );
		}

		$inner = '';

		foreach ( iterator_to_array( $root->childNodes ) as $child ) {
			$inner .= $document->saveXML( $child );
		}

		$inner = trim( (string) preg_replace( '/\s+xmlns(:\w+)?="[^"]*"/', '', $inner ) );

		return '' === $inner ? null : array( $view_box, $inner );
	}

	/**
	 * The viewBox, derived from width and height when missing.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param DOMElement $root SVG element.
	 * @return string|null
	 */
	private function view_box( DOMElement $root ): ?string {
		$view_box = trim( $root->getAttribute( 'viewBox' ) );

		if ( preg_match( '/^-?[\d.]+[\s,]+-?[\d.]+[\s,]+[\d.]+[\s,]+[\d.]+$/', $view_box ) ) {
			return (string) preg_replace( '/[\s,]+/', ' ', $view_box );
		}

		$width  = (float) $root->getAttribute( 'width' );
		$height = (float) $root->getAttribute( 'height' );

		return $width > 0 && $height > 0 ? "0 0 {$width} {$height}" : null;
	}

	/**
	 * Replace every fill and stroke color (except "none") with currentColor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param DOMElement $element Element.
	 * @return void
	 */
	private function monochrome( DOMElement $element ): void {
		foreach ( array( 'fill', 'stroke' ) as $attribute ) {
			if ( $element->hasAttribute( $attribute ) && 'none' !== strtolower( trim( $element->getAttribute( $attribute ) ) ) ) {
				$element->setAttribute( $attribute, 'currentColor' );
			}
		}

		if ( $element->hasAttribute( 'style' ) ) {
			$style = (string) preg_replace( '/\b(fill|stroke)\s*:\s*(?!none)[^;]+/i', '$1:currentColor', $element->getAttribute( 'style' ) );
			$element->setAttribute( 'style', $style );
		}

		foreach ( $element->childNodes as $child ) {
			if ( $child instanceof DOMElement ) {
				$this->monochrome( $child );
			}
		}
	}
}
