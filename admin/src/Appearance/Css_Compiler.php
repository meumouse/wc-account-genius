<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the stored appearance into the CSS variables the components read.
 *
 * Every token and component property is emitted (defaults included), scoped to the mount point:
 *
 *     #ag-customer{--ag-color-primary:#006ad4;…;--ag-button-primary-bg:var(--ag-color-primary)}
 *     #ag-customer[data-ag-theme="dark"]{…dark colors…}
 *     @media (prefers-color-scheme:dark){#ag-customer[data-ag-theme="auto"]{…}}
 *
 * References to global tokens compile to var(), so a live override of a global token (the editor
 * preview) cascades to every component property that still points at it.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Css_Compiler {

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Token_Schema     $tokens Global tokens.
	 * @param Component_Schema $components Component tokens.
	 */
	public function __construct( private Token_Schema $tokens, private Component_Schema $components ) {}

	/**
	 * Every variable with its resolved value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $appearance Stored appearance (Repository::get()).
	 * @return array{light: array<string, string>, dark: array<string, string>}
	 */
	public function variables( array $appearance ): array {
		$tokens = $this->tokens->tokens();
		$light  = array();
		$dark   = array();

		foreach ( $tokens as $key => $token ) {
			$value                  = (string) ( $appearance['tokens'][ $key ] ?? $token['default'] );
			$light[ $token['var'] ] = $this->resolve( $token, $value, $tokens );

			if ( null !== $token['dark'] ) {
				$dark[ $token['var'] ] = $this->resolve( $token, (string) ( $appearance['tokens_dark'][ $key ] ?? $token['dark'] ), $tokens );
			}
		}

		foreach ( $this->components->components() as $id => $component ) {
			foreach ( $component['properties'] as $key => $property ) {
				$value                     = (string) ( $appearance['components'][ $id . '.' . $key ] ?? $property['default'] );
				$light[ $property['var'] ] = $this->resolve( $property, $value, $tokens );
			}
		}

		return array( 'light' => $light, 'dark' => $dark );
	}

	/**
	 * Compile the stylesheet for a scope selector.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $appearance Stored appearance.
	 * @param string $selector Scope selector, e.g. "#ag-customer".
	 * @return string
	 */
	public function compile( array $appearance, string $selector ): string {
		$variables = $this->variables( $appearance );
		$dark      = self::declarations( $variables['dark'] );

		return $selector . '{' . self::declarations( $variables['light'] ) . '}'
			. $selector . '[data-ag-theme="dark"]{' . $dark . '}'
			. '@media (prefers-color-scheme:dark){' . $selector . '[data-ag-theme="auto"]{' . $dark . '}}';
	}

	/**
	 * Resolve a value: references become var() of the referenced token, presets their CSS.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $definition Token or property definition.
	 * @param string $value Value.
	 * @param array  $tokens Global tokens.
	 * @return string
	 */
	private function resolve( array $definition, string $value, array $tokens ): string {
		if ( preg_match( '/^\{([a-z0-9.-]+)\}$/', $value, $match ) ) {
			$target = $tokens[ $match[1] ] ?? null;

			return $target ? 'var(' . $target['var'] . ')' : (string) $definition['default'];
		}

		return $this->tokens->css_value( $definition, $value );
	}

	/**
	 * Declaration block from variables. Characters that could end the declaration or the rule are
	 * stripped (values are validated on save; this is the last line of defense).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array<string, string> $variables Variable => value.
	 * @return string
	 */
	private static function declarations( array $variables ): string {
		$css = '';

		foreach ( $variables as $name => $value ) {
			$css .= $name . ':' . str_replace( array( ';', '{', '}', '<', '>' ), '', $value ) . ';';
		}

		return $css;
	}
}
