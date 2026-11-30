<?php

namespace MeuMouse\Account_Genius\Appearance;

use MeuMouse\Account_Genius\Frontend\Preview;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and saves the appearance, and serves the compiled stylesheet (cached).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Appearance_Service {

	/**
	 * Option caching the compiled customer stylesheet: array( hash, css ).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CSS_CACHE_OPTION = 'account_genius_appearance_css';

	/**
	 * Scope selector of the customer panel.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CUSTOMER_SELECTOR = '#ag-customer';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository       $repository Stored appearance.
	 * @param Token_Schema     $tokens Global tokens.
	 * @param Component_Schema $components Component tokens.
	 * @param Layout_Schema    $layout Layout options.
	 * @param Css_Compiler     $compiler Stylesheet compiler.
	 * @param Preset_Registry  $presets Ready-made looks.
	 */
	public function __construct(
		private Repository $repository,
		private Token_Schema $tokens,
		private Component_Schema $components,
		private Layout_Schema $layout,
		private Css_Compiler $compiler,
		private Preset_Registry $presets
	) {}

	/**
	 * Stored appearance.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function get(): array {
		return $this->repository->get();
	}

	/**
	 * Layout values with defaults applied.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function layout(): array {
		return $this->layout->values( $this->repository->get()['layout'] );
	}

	/**
	 * Compiled stylesheet of the customer panel (cached until the appearance, the schemas — add-ons
	 * add tokens and components — or the plugin change).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function customer_css(): string {
		$appearance = $this->repository->get();
		$schemas    = wp_json_encode( array( $this->tokens->tokens(), $this->components->components() ) );
		$hash       = md5( (string) wp_json_encode( $appearance ) . $schemas . ACCOUNT_GENIUS_VERSION . determine_locale() );
		$cache      = get_option( self::CSS_CACHE_OPTION, array() );

		if ( is_array( $cache ) && ( $cache['hash'] ?? '' ) === $hash ) {
			return (string) $cache['css'];
		}

		$css = $this->compiler->compile( $appearance, self::CUSTOMER_SELECTOR );

		update_option( self::CSS_CACHE_OPTION, array( 'hash' => $hash, 'css' => $css ), false );

		return $css;
	}

	/**
	 * The customer stylesheet for another scope (the site menu widget, `.ag-site-menu`): the same
	 * cached variables, under that selector.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $selector Scope selector.
	 * @return string
	 */
	public function scoped_css( string $selector ): string {
		return str_replace( self::CUSTOMER_SELECTOR, $selector, $this->customer_css() );
	}

	/**
	 * Stylesheet of the admin panel: the fixed admin theme (Admin_Theme), never the merchant's appearance.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function admin_css(): string {
		return $this->compiler->compile( Admin_Theme::appearance(), '#ag-admin' );
	}

	/**
	 * Everything the editor needs: schemas, groups, presets, stored values, the resolved variables, the
	 * CSS of the shadow and font presets (to compile the live preview), the preview URL and the site brand.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function for_client(): array {
		$appearance = $this->repository->get();

		return array(
			'groups'        => $this->tokens->groups(),
			'tokens'        => array_values( $this->tokens->tokens() ),
			'components'    => array_values( array_map( function( $component ) {
				$component['properties'] = array_values( $component['properties'] );

				return $component;
			}, $this->components->components() ) ),
			'layout'        => array_values( $this->layout->options() ),
			'layout_groups' => $this->layout->groups(),
			'presets'       => array_values( $this->presets->presets() ),
			'css'           => array(
				'shadow' => Token_Schema::SHADOWS,
				'font'   => Token_Schema::FONTS,
			),
			'values'        => array(
				'preset'      => $appearance['preset'],
				'tokens'      => (object) $appearance['tokens'],
				'tokens_dark' => (object) $appearance['tokens_dark'],
				'components'  => (object) $appearance['components'],
				'layout'      => (object) $this->layout->values( $appearance['layout'] ),
			),
			'variables'     => $this->compiler->variables( $appearance ),
			'preview'       => array(
				'url'      => Preview::url(),
				'selector' => self::CUSTOMER_SELECTOR,
			),
			// What empty brand options fall back to (the editor shows it as placeholders and hints).
			'site'          => Site_Brand::get(),
		);
	}

	/**
	 * Validate and save the appearance. Every given map replaces the stored one (the editor sends
	 * the full state); values equal to the default are dropped, so only overrides are stored.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $input Keys preset, tokens, tokens_dark, components, layout.
	 * @return array|WP_Error The editor payload, or 422 with the invalid fields.
	 */
	public function save( array $input ): array|WP_Error {
		$errors = array();
		$data   = array();
		$tokens = $this->tokens->tokens();

		foreach ( array( 'tokens', 'tokens_dark' ) as $map ) {
			if ( ! isset( $input[ $map ] ) ) {
				continue;
			}

			$data[ $map ] = array();

			foreach ( (array) $input[ $map ] as $key => $value ) {
				$token = $tokens[ $key ] ?? null;
				$clean = $token ? Token_Schema::sanitize_value( $token, $value ) : null;

				if ( null === $clean ) {
					$errors[ "{$map}.{$key}" ] = __( 'Invalid value.', 'wc-account-genius' );
					continue;
				}

				$default = 'tokens' === $map ? $token['default'] : $token['dark'];

				if ( $clean !== $default ) {
					$data[ $map ][ $key ] = $clean;
				}
			}
		}

		if ( isset( $input['components'] ) ) {
			$data['components'] = array();
			$components         = $this->components->components();

			foreach ( (array) $input['components'] as $key => $value ) {
				[ $component, $property ] = array_pad( explode( '.', (string) $key, 2 ), 2, '' );

				$definition = $components[ $component ]['properties'][ $property ] ?? null;
				$clean      = $definition ? Token_Schema::sanitize_value( $definition, $value ) : null;

				if ( null === $clean ) {
					$errors[ "components.{$key}" ] = __( 'Invalid value.', 'wc-account-genius' );
					continue;
				}

				if ( $clean !== $definition['default'] ) {
					$data['components'][ $key ] = $clean;
				}
			}
		}

		if ( isset( $input['layout'] ) ) {
			// Layout values are merged: screens save the options they show (the dashboard its widgets).
			$data['layout'] = $this->repository->get()['layout'];
			$options        = $this->layout->options();

			foreach ( (array) $input['layout'] as $key => $value ) {
				$option = $options[ $key ] ?? null;
				$clean  = $option ? Layout_Schema::sanitize_value( $option, $value ) : null;

				if ( null === $clean ) {
					$errors[ "layout.{$key}" ] = __( 'Invalid value.', 'wc-account-genius' );
					continue;
				}

				$data['layout'][ $key ] = $clean;
			}
		}

		if ( isset( $input['preset'] ) ) {
			$data['preset'] = sanitize_key( (string) $input['preset'] );
		}

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Some appearance values are invalid.', 'wc-account-genius' ), array(
				'status' => 422,
				'fields' => $errors,
			) );
		}

		$this->repository->put( $data );

		return $this->for_client();
	}

	/**
	 * Back to the defaults (layout included).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array The editor payload.
	 */
	public function reset(): array {
		$this->repository->put( array(
			'preset'      => 'default',
			'tokens'      => array(),
			'tokens_dark' => array(),
			'components'  => array(),
			'layout'      => array(),
		) );

		return $this->for_client();
	}
}
