<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Ready-made looks for the customer panel. A preset is a starting point: applying it replaces the
 * token and component overrides (and merges its layout values), then the merchant keeps editing.
 * Preset values go through the same validation as anything the editor saves.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Preset_Registry {

	/**
	 * Every preset, keyed by id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{id: string, label: string, description: string, swatches: string[], values: array}>
	 */
	public function presets(): array {
		$presets = array(
			'default'   => array(
				'label'       => __( 'Genius', 'wc-account-genius' ),
				'description' => __( 'Dashboard look: light gray page, bordered cards without shadows and a blue accent. The default look.', 'wc-account-genius' ),
				'swatches'    => array( '#006ecc', '#f9fafb', '#ffffff', '#1d2939' ),
				'values'      => array(),
			),
			'modern'    => array(
				'label'       => __( 'Modern', 'wc-account-genius' ),
				'description' => __( 'Dashboard look: light gray page, bordered cards without shadows, soft tints.', 'wc-account-genius' ),
				'swatches'    => array( '#2f5bea', '#f9fafb', '#ffffff', '#101828' ),
				'values'      => array(
					'tokens'      => array(
						'color.primary'       => '#2f5bea',
						'color.primary-hover' => '#2449c7',
						'color.background'    => '#f9fafb',
						'color.surface-muted' => '#f2f4f7',
						'color.border'        => '#e4e7ec',
						'color.text'          => '#101828',
						'color.muted'         => '#667085',
						'font.family'         => 'system',
						'font.size-base'      => '14px',
						'radius.control'      => '0.5rem',
						'radius.card'         => '1rem',
						'shadow.card'         => 'none',
					),
					'tokens_dark' => array(
						'color.primary'       => '#6d8bff',
						'color.primary-hover' => '#8da5ff',
						'color.background'    => '#0c111d',
						'color.surface'       => '#161b26',
						'color.surface-muted' => '#1f242f',
						'color.border'        => '#2a303c',
						'color.text'          => '#f5f5f6',
						'color.muted'         => '#94969c',
					),
					'components'  => array(
						'nav.item-active-bg' => 'rgb(47 91 234 / 0.1)',
						'nav.count-bg'       => 'rgb(47 91 234 / 0.1)',
						'nav.count-text'     => '{color.primary}',
						'table.header-bg'    => 'transparent',
						'badge.success.bg'   => 'rgb(18 183 106 / 0.12)',
						'badge.success.text' => '#039855',
						'badge.info.bg'      => 'rgb(47 91 234 / 0.1)',
						'badge.info.text'    => '#2f5bea',
						'badge.warning.bg'   => 'rgb(247 144 9 / 0.14)',
						'badge.warning.text' => '#dc6803',
						'badge.danger.bg'    => 'rgb(240 68 56 / 0.12)',
						'badge.danger.text'  => '#d92d20',
					),
				),
			),
			'minimal'   => array(
				'label'       => __( 'Minimal', 'wc-account-genius' ),
				'description' => __( 'Monochrome, flat cards and tight corners.', 'wc-account-genius' ),
				'swatches'    => array( '#111827', '#ffffff', '#f9fafb', '#d1d5db' ),
				'values'      => array(
					'tokens'     => array(
						'color.primary'       => '#111827',
						'color.primary-hover' => '#374151',
						'color.background'    => '#ffffff',
						'color.surface-muted' => '#f9fafb',
						'color.border'        => '#e5e7eb',
						'radius.control'      => '0.25rem',
						'radius.card'         => '0.375rem',
						'radius.badge'        => '0.25rem',
						'shadow.card'         => 'none',
					),
					'components' => array(
						'nav.item-active-bg'   => 'transparent',
						'nav.item-active-text' => '{color.text}',
						'table.header-bg'      => 'transparent',
					),
				),
			),
			'soft'      => array(
				'label'       => __( 'Soft', 'wc-account-genius' ),
				'description' => __( 'Round shapes, pill buttons and a violet accent.', 'wc-account-genius' ),
				'swatches'    => array( '#7c3aed', '#f6f3ff', '#ffffff', '#2e1065' ),
				'values'      => array(
					'tokens'      => array(
						'color.primary'       => '#7c3aed',
						'color.primary-hover' => '#6d28d9',
						'color.background'    => '#f6f3ff',
						'color.surface-muted' => '#f3efff',
						'color.border'        => '#e9e3fb',
						'color.text'          => '#2e1065',
						'color.muted'         => '#6b5b95',
						'radius.control'      => '0.75rem',
						'radius.card'         => '1.25rem',
						'shadow.card'         => 'md',
					),
					'tokens_dark' => array(
						'color.primary'       => '#a78bfa',
						'color.primary-hover' => '#c4b5fd',
					),
					'components'  => array(
						'button.radius'        => '9999px',
						'nav.item-radius'      => '9999px',
						'nav.item-active-bg'   => '#ede9fe',
						'nav.item-active-text' => '{color.primary}',
					),
				),
			),
			'midnight'  => array(
				'label'       => __( 'Midnight', 'wc-account-genius' ),
				'description' => __( 'Dark by default, with a cyan accent.', 'wc-account-genius' ),
				'swatches'    => array( '#22d3ee', '#0b1220', '#111a2e', '#e5e7eb' ),
				'values'      => array(
					'tokens'      => array(
						'color.primary'          => '#0891b2',
						'color.primary-hover'    => '#0e7490',
						'color.primary-contrast' => '#ffffff',
					),
					'tokens_dark' => array(
						'color.primary'          => '#22d3ee',
						'color.primary-hover'    => '#67e8f9',
						'color.primary-contrast' => '#082f49',
						'color.background'       => '#070b14',
					),
					'layout'      => array(
						'color_scheme'      => 'dark',
						'canvas_background' => 'gradient',
					),
				),
			),
			'corporate' => array(
				'label'       => __( 'Corporate', 'wc-account-genius' ),
				'description' => __( 'Navy accent, square corners, strong headings.', 'wc-account-genius' ),
				'swatches'    => array( '#1d4ed8', '#f1f5f9', '#ffffff', '#0f172a' ),
				'values'      => array(
					'tokens'     => array(
						'color.primary'       => '#1d4ed8',
						'color.primary-hover' => '#1e40af',
						'color.background'    => '#f1f5f9',
						'color.text'          => '#0f172a',
						'color.muted'         => '#475569',
						'color.border'        => '#cbd5e1',
						'font.heading-weight' => '700',
						'radius.control'      => '0.125rem',
						'radius.card'         => '0.25rem',
						'radius.badge'        => '0.125rem',
					),
					'components' => array(
						'button.font-weight' => '600',
						'header.bg'          => '#0f172a',
						'header.text'        => '#ffffff',
						'header.border'      => '#0f172a',
					),
					'layout'     => array(
						'nav_position' => 'top',
						'nav_style'    => 'pills',
					),
				),
			),
			'boutique'  => array(
				'label'       => __( 'Boutique', 'wc-account-genius' ),
				'description' => __( 'Warm tones, serif type and uppercase buttons.', 'wc-account-genius' ),
				'swatches'    => array( '#9a3412', '#fdfaf6', '#ffffff', '#3f2d20' ),
				'values'      => array(
					'tokens'     => array(
						'color.primary'       => '#9a3412',
						'color.primary-hover' => '#7c2d12',
						'color.background'    => '#fdfaf6',
						'color.surface-muted' => '#f7f1ea',
						'color.border'        => '#eadfd2',
						'color.text'          => '#3f2d20',
						'color.muted'         => '#8a7362',
						'font.family'         => 'serif',
						'radius.control'      => '0',
						'radius.card'         => '0',
						'radius.badge'        => '0',
						'shadow.card'         => 'none',
					),
					'components' => array(
						'button.text-transform' => 'uppercase',
						'heading.weight'        => '400',
					),
				),
			),
			'fresh'     => array(
				'label'       => __( 'Fresh', 'wc-account-genius' ),
				'description' => __( 'Green accent on a light mint background.', 'wc-account-genius' ),
				'swatches'    => array( '#059669', '#f0fdf9', '#ffffff', '#064e3b' ),
				'values'      => array(
					'tokens'      => array(
						'color.primary'       => '#059669',
						'color.primary-hover' => '#047857',
						'color.background'    => '#f0fdf9',
						'color.surface-muted' => '#ecfdf5',
						'color.border'        => '#d1fae5',
						'radius.card'         => '1rem',
					),
					'tokens_dark' => array(
						'color.primary'       => '#34d399',
						'color.primary-hover' => '#6ee7b7',
					),
					'layout'      => array(
						'canvas_background' => 'slanted',
					),
				),
			),
		);

		/**
		 * Filter the appearance presets. Add-ons and themes add their own looks.
		 *
		 * @since 3.0.0
		 * @param array $presets Presets keyed by id: label, description, swatches and values (tokens,
		 *                       tokens_dark, components, layout).
		 */
		$presets = (array) apply_filters( 'Account_Genius/Appearance/Presets', $presets );
		$keyed   = array();

		foreach ( $presets as $id => $preset ) {
			$values = (array) ( $preset['values'] ?? array() );

			$keyed[ sanitize_key( (string) $id ) ] = array(
				'id'          => sanitize_key( (string) $id ),
				'label'       => (string) ( $preset['label'] ?? $id ),
				'description' => (string) ( $preset['description'] ?? '' ),
				'swatches'    => array_values( array_map( 'strval', (array) ( $preset['swatches'] ?? array() ) ) ),
				'values'      => array(
					'tokens'      => (object) ( $values['tokens'] ?? array() ),
					'tokens_dark' => (object) ( $values['tokens_dark'] ?? array() ),
					'components'  => (object) ( $values['components'] ?? array() ),
					'layout'      => (object) ( $values['layout'] ?? array() ),
				),
			);
		}

		return $keyed;
	}

	/**
	 * One preset.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Preset id.
	 * @return array|null
	 */
	public function get( string $id ): ?array {
		return $this->presets()[ $id ] ?? null;
	}
}
