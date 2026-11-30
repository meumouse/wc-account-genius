<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Global design tokens of the customer panel: the single source of truth for their CSS variables,
 * defaults (light and dark) and editor controls.
 *
 * Variable names follow the Tailwind theme of the app (`--ag-color-primary` backs `ag:bg-primary`,
 * `--ag-spacing` scales every spacing utility), so overriding a token restyles every utility that
 * reads it. The `@theme` block of `app/src/styles/tailwind.css` repeats the light defaults as build
 * fallbacks; tests/appearance-test.php keeps both in sync.
 *
 * Token types: color, length, select, font, shadow.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Token_Schema {

	/**
	 * Shadow presets.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const SHADOWS = array(
		'none' => 'none',
		'sm'   => '0 1px 2px rgb(16 24 40 / 0.06), 0 1px 3px rgb(16 24 40 / 0.1)',
		'md'   => '0 4px 8px -2px rgb(16 24 40 / 0.1), 0 2px 4px -2px rgb(16 24 40 / 0.06)',
		'lg'   => '0 12px 16px -4px rgb(16 24 40 / 0.08), 0 4px 6px -2px rgb(16 24 40 / 0.03)',
	);

	/**
	 * Font presets.
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	public const FONTS = array(
		'inherit' => 'inherit',
		'system'  => 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
		'serif'   => 'ui-serif, Georgia, Cambria, "Times New Roman", Times, serif',
		'mono'    => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
	);

	/**
	 * Groups shown by the editor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Group id => label.
	 */
	public function groups(): array {
		return array(
			'colors'     => __( 'Colors', 'wc-account-genius' ),
			'typography' => __( 'Typography', 'wc-account-genius' ),
			'shape'      => __( 'Shape', 'wc-account-genius' ),
			'spacing'    => __( 'Spacing', 'wc-account-genius' ),
			'effects'    => __( 'Effects', 'wc-account-genius' ),
		);
	}

	/**
	 * Every token, keyed by token key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{key: string, var: string, type: string, group: string, label: string, default: string, dark: string|null, options: array}>
	 */
	public function tokens(): array {
		$tokens = array(
			// #006ecc / #005ba8: the brand blue (#008aff) darkened to 4.5:1 with white text and as link or
			// active-item text (WCAG AA); the dark colors already pass.
			$this->color( 'color.primary', __( 'Primary', 'wc-account-genius' ), '#006ecc', '#3ba2ff' ),
			$this->color( 'color.primary-hover', __( 'Primary (hover)', 'wc-account-genius' ), '#005ba8', '#70bcff' ),
			$this->color( 'color.primary-contrast', __( 'Text on primary', 'wc-account-genius' ), '#ffffff', '#0b1220' ),
			$this->color( 'color.secondary', __( 'Secondary', 'wc-account-genius' ), '#1f2937', '#e5e7eb' ),
			$this->color( 'color.secondary-hover', __( 'Secondary (hover)', 'wc-account-genius' ), '#111827', '#f9fafb' ),
			$this->color( 'color.secondary-contrast', __( 'Text on secondary', 'wc-account-genius' ), '#ffffff', '#111827' ),
			$this->color( 'color.background', __( 'Page background', 'wc-account-genius' ), '#f9fafb', '#101828' ),
			$this->color( 'color.surface', __( 'Surface', 'wc-account-genius' ), '#ffffff', '#171f2f' ),
			$this->color( 'color.surface-muted', __( 'Muted surface', 'wc-account-genius' ), '#f2f4f7', '#1d2939' ),
			$this->color( 'color.text', __( 'Text', 'wc-account-genius' ), '#1d2939', '#e4e7ec' ),
			$this->color( 'color.muted', __( 'Muted text', 'wc-account-genius' ), '#667085', '#98a2b3' ),
			$this->color( 'color.border', __( 'Borders', 'wc-account-genius' ), '#e4e7ec', '#1d2939' ),
			$this->color( 'color.success', __( 'Success', 'wc-account-genius' ), '#16a34a', '#4ade80' ),
			$this->color( 'color.warning', __( 'Warning', 'wc-account-genius' ), '#d97706', '#fbbf24' ),
			$this->color( 'color.danger', __( 'Danger', 'wc-account-genius' ), '#dc2626', '#f87171' ),
			$this->color( 'color.info', __( 'Information', 'wc-account-genius' ), '#0284c7', '#38bdf8' ),
			// Soft backgrounds of messages (notices, banners): pale in the light theme, tinted dark in the dark one.
			$this->color( 'color.success-soft', __( 'Success background', 'wc-account-genius' ), '#f0fdf4', '#0f2b1d' ),
			$this->color( 'color.warning-soft', __( 'Warning background', 'wc-account-genius' ), '#fffbeb', '#2d2310' ),
			$this->color( 'color.danger-soft', __( 'Danger background', 'wc-account-genius' ), '#fef2f2', '#2f171a' ),
			$this->color( 'color.info-soft', __( 'Information background', 'wc-account-genius' ), '#f0f9ff', '#0b2536' ),
			array(
				'key'     => 'font.family',
				'var'     => '--ag-font-panel',
				'type'    => 'font',
				'group'   => 'typography',
				'label'   => __( 'Font family', 'wc-account-genius' ),
				'default' => 'inherit',
				'options' => array(
					'inherit' => __( 'Inherit from the theme', 'wc-account-genius' ),
					'system'  => __( 'System sans-serif', 'wc-account-genius' ),
					'serif'   => __( 'Serif', 'wc-account-genius' ),
					'mono'    => __( 'Monospace', 'wc-account-genius' ),
				),
			),
			array(
				'key'     => 'font.size-base',
				'var'     => '--ag-font-size-base',
				'type'    => 'length',
				'group'   => 'typography',
				'label'   => __( 'Base font size', 'wc-account-genius' ),
				'default' => '15px',
			),
			array(
				'key'     => 'font.heading-weight',
				'var'     => '--ag-font-heading-weight',
				'type'    => 'select',
				'group'   => 'typography',
				'label'   => __( 'Heading weight', 'wc-account-genius' ),
				'default' => '600',
				'options' => array( '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800' ),
			),
			array(
				'key'     => 'radius.control',
				'var'     => '--ag-radius-control',
				'type'    => 'length',
				'group'   => 'shape',
				'label'   => __( 'Control corners', 'wc-account-genius' ),
				'default' => '0.5rem',
			),
			array(
				'key'     => 'radius.card',
				'var'     => '--ag-radius-card',
				'type'    => 'length',
				'group'   => 'shape',
				'label'   => __( 'Card corners', 'wc-account-genius' ),
				'default' => '1rem',
			),
			array(
				'key'     => 'radius.badge',
				'var'     => '--ag-radius-badge',
				'type'    => 'length',
				'group'   => 'shape',
				'label'   => __( 'Badge corners', 'wc-account-genius' ),
				'default' => '9999px',
			),
			array(
				'key'     => 'spacing.base',
				'var'     => '--ag-spacing',
				'type'    => 'length',
				'group'   => 'spacing',
				'label'   => __( 'Spacing scale', 'wc-account-genius' ),
				'default' => '0.25rem',
			),
			array(
				'key'     => 'shadow.card',
				'var'     => '--ag-shadow-card',
				'type'    => 'shadow',
				'group'   => 'effects',
				'label'   => __( 'Card shadow', 'wc-account-genius' ),
				'default' => 'none',
				'options' => array(
					'none' => __( 'None', 'wc-account-genius' ),
					'sm'   => __( 'Small', 'wc-account-genius' ),
					'md'   => __( 'Medium', 'wc-account-genius' ),
					'lg'   => __( 'Large', 'wc-account-genius' ),
				),
			),
			array(
				'key'     => 'motion.duration',
				'var'     => '--ag-duration',
				'type'    => 'length',
				'group'   => 'effects',
				'label'   => __( 'Transition duration', 'wc-account-genius' ),
				'default' => '150ms',
			),
		);

		$keyed = array();

		foreach ( $tokens as $token ) {
			$keyed[ $token['key'] ] = array_merge( array( 'dark' => null, 'options' => array() ), $token );
		}

		/**
		 * Filter the global design tokens. Add-ons add tokens their components read.
		 *
		 * @since 3.0.0
		 * @param array $keyed Tokens keyed by token key.
		 */
		return (array) apply_filters( 'Account_Genius/Appearance/Tokens', $keyed );
	}

	/**
	 * CSS value of a token value: presets resolve to their CSS, references to var().
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $token Token definition.
	 * @param string $value Stored or default value.
	 * @return string
	 */
	public function css_value( array $token, string $value ): string {
		return match ( $token['type'] ) {
			'shadow' => self::SHADOWS[ $value ] ?? $value,
			'font'   => self::FONTS[ $value ] ?? $value,
			default  => $value,
		};
	}

	/**
	 * Validate and normalize a value for a token type; null when invalid.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $token Token or component property definition.
	 * @param mixed $value Raw value.
	 * @return string|null
	 */
	public static function sanitize_value( array $token, mixed $value ): ?string {
		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$value = trim( (string) $value );

		// A reference to a global token: "{color.primary}".
		if ( preg_match( '/^\{[a-z0-9.-]+\}$/', $value ) ) {
			return $value;
		}

		return match ( $token['type'] ) {
			'color'  => ( self::is_color( $value ) ? strtolower( $value ) : null ),
			'length' => ( preg_match( '/^(0|-?\d*\.?\d+(px|rem|em|%|ms|s|vh|vw))$/', $value ) ? $value : null ),
			'number' => ( is_numeric( $value ) ? $value : null ),
			'select' => ( array_key_exists( $value, (array) $token['options'] ) ? $value : null ),
			'shadow' => ( array_key_exists( $value, self::SHADOWS ) ? $value : null ),
			'font'   => ( array_key_exists( $value, self::FONTS ) || preg_match( '/^[\w\s",\'-]{1,200}$/u', $value ) ? $value : null ),
			default  => null,
		};
	}

	/**
	 * Whether a value is a CSS color the editor produces: hex, rgb(a) or transparent.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Value.
	 * @return bool
	 */
	public static function is_color( string $value ): bool {
		return 'transparent' === $value
			|| 1 === preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value )
			|| 1 === preg_match( '/^rgba?\(\s*\d{1,3}\s*,?\s*\d{1,3}\s*,?\s*\d{1,3}\s*([,\/]\s*(0|1|0?\.\d+|\d{1,3}%))?\s*\)$/i', $value );
	}

	/**
	 * Color token definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Token key.
	 * @param string $label Label.
	 * @param string $light Light default.
	 * @param string $dark Dark default.
	 * @return array
	 */
	private function color( string $key, string $label, string $light, string $dark ): array {
		return array(
			'key'     => $key,
			'var'     => '--ag-' . str_replace( '.', '-', $key ),
			'type'    => 'color',
			'group'   => 'colors',
			'label'   => $label,
			'default' => $light,
			'dark'    => $dark,
		);
	}
}
