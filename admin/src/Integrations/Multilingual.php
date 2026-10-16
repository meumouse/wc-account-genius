<?php

namespace MeuMouse\Account_Genius\Integrations;

use MeuMouse\Account_Genius\Account\Tab_Repository;
use MeuMouse\Account_Genius\Core\Dependencies;

defined( 'ABSPATH' ) || exit;

/**
 * WPML and Polylang: the texts the merchant writes for the navigation (tab labels, content and link
 * URLs) are registered as translatable strings and translated before they reach customers.
 * Endpoint slugs, the My Account page and WooCommerce strings are translated by the multilingual
 * plugin itself (WooCommerce Multilingual for WPML, Polylang for WooCommerce), and the panel reads
 * them as they come.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Integrations
 * @author MeuMouse.com
 */
class Multilingual {

	/**
	 * String group / context.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const CONTEXT = 'Account Genius';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Tab_Repository $tabs Navigation tabs.
	 */
	public function __construct( private Tab_Repository $tabs ) {}

	/**
	 * Register hooks when a multilingual plugin is active.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', function() {
			if ( ! Dependencies::is_active( 'wpml' ) && ! Dependencies::is_active( 'polylang' ) ) {
				return;
			}

			add_filter( 'Account_Genius/Tabs/Localize', array( $this, 'translate_tab' ) );
			add_action( 'Account_Genius/Tabs/Saved', array( $this, 'register_strings' ) );

			// Polylang lists strings registered on each admin load.
			if ( is_admin() ) {
				$this->register_strings( $this->tabs->all() );
			}
		}, 20 );
	}

	/**
	 * Translatable fields of a tab, keyed by string name.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Tab.
	 * @return array<string, array{field: string, value: string, multiline: bool}>
	 */
	public static function strings( array $tab ): array {
		$strings = array();

		foreach ( array( 'label' => false, 'content' => true, 'url' => false ) as $field => $multiline ) {
			$value = (string) ( $tab[ $field ] ?? '' );

			if ( '' !== $value ) {
				$strings[ "tab_{$tab['id']}_{$field}" ] = array( 'field' => $field, 'value' => $value, 'multiline' => $multiline );
			}
		}

		return $strings;
	}

	/**
	 * Register the tab texts with the multilingual plugin.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[] $tabs Tabs.
	 * @return void
	 */
	public function register_strings( $tabs ): void {
		foreach ( (array) $tabs as $tab ) {
			foreach ( self::strings( (array) $tab ) as $name => $string ) {
				if ( function_exists( 'pll_register_string' ) ) {
					pll_register_string( $name, $string['value'], self::CONTEXT, $string['multiline'] );
				}

				// WPML String Translation (no-op without it).
				do_action( 'wpml_register_single_string', self::CONTEXT, $name, $string['value'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
			}
		}
	}

	/**
	 * Translate the tab texts to the current language. Translations come from translators who may
	 * not be allowed unfiltered HTML, so a translated value is sanitized like its field.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Tab.
	 * @return array
	 */
	public function translate_tab( $tab ): array {
		$tab = (array) $tab;

		foreach ( self::strings( $tab ) as $name => $string ) {
			if ( function_exists( 'pll__' ) ) {
				$translated = (string) pll__( $string['value'] );
			} else {
				$translated = (string) apply_filters( 'wpml_translate_single_string', $string['value'], self::CONTEXT, $name ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
			}

			if ( $translated === $string['value'] || '' === $translated ) {
				continue;
			}

			$tab[ $string['field'] ] = match ( $string['field'] ) {
				'content' => wp_kses_post( $translated ),
				'url'     => esc_url_raw( $translated ),
				default   => sanitize_text_field( $translated ),
			};
		}

		return $tab;
	}
}
