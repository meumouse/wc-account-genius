<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed appearance of the admin panel: the MeuMouse admin design system (shared with Joinotify).
 *
 * The admin reuses the customer components, which read the appearance tokens. Compiling these
 * overrides on `#ag-admin` gives them the admin look without touching the merchant's appearance,
 * which only ever reaches `#ag-customer`.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Admin_Theme {

	/**
	 * Global token overrides, keyed by token key (see Token_Schema).
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	private const TOKENS = array(
		'color.primary'            => '#0a8cff',
		'color.primary-hover'      => '#0267bf',
		'color.primary-contrast'   => '#ffffff',
		'color.secondary'          => '#e8eef8',
		'color.secondary-hover'    => '#cddcf1',
		'color.secondary-contrast' => '#102033',
		'color.background'         => '#f4f7fb',
		'color.surface'            => '#ffffff',
		'color.surface-muted'      => '#f1f5f9',
		'color.text'               => '#102033',
		'color.muted'              => '#64748b',
		'color.border'             => '#e2e8f0',
		'color.success'            => '#22c55e',
		'color.warning'            => '#f59e0b',
		'color.danger'             => '#ef4444',
		'color.info'               => '#0ea5e9',
		'font.family'              => 'system',
		'font.size-base'           => '14px',
		'font.heading-weight'      => '600',
		'radius.control'           => '0.5rem',
		'radius.card'              => '0.5rem',
		'radius.badge'             => '9999px',
		'shadow.card'              => 'none',
	);

	/**
	 * Component property overrides, keyed by `<component>.<property>` (see Component_Schema).
	 *
	 * @since 3.0.0
	 * @var array<string, string>
	 */
	private const COMPONENTS = array(
		'button.font-weight'    => '500',
		'button.outline.border' => '#e2e8f0',
		'button.outline.text'   => '#102033',
		'button.ghost.hover-bg' => '#f1f5f9',
		'input.text'            => '#334155',
		'input.placeholder'     => '#94a3b8',
		'input.label'           => '#1e293b',
		'card.border'           => '#f1f5f9',
		'card.padding'          => '1.5rem',
		'nav.bg'                => '#e7edf5',
		'nav.item-text'         => '#475569',
		'nav.item-hover-bg'     => '#e7edf5',
		'nav.item-hover-text'   => '#1e293b',
		'nav.item-active-bg'    => '#0a8cff',
		'nav.item-active-text'  => '#ffffff',
		'table.header-bg'       => '#f8fafc',
		'table.header-text'     => '#64748b',
		'modal.overlay'         => 'rgb(16 32 51 / 0.45)',
		'heading.color'         => '#102033',
		'toast.text'            => '#475569',
		'toast.radius'          => '0.5rem',
		'toast.width'           => '350px',
		'toast.shadow'          => '0 0.275rem 1.25rem rgb(11 15 25 / 0.05), 0 0.25rem 0.5625rem rgb(11 15 25 / 0.03)',
		'toast.success'         => '#16a34a',
		'toast.error'           => '#dc2626',
		'toast.info'            => '#0284c7',
		'toast.warning'         => '#d97706',
	);

	/**
	 * The admin appearance, in the shape Css_Compiler compiles.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{tokens: array<string, string>, tokens_dark: array<string, string>, components: array<string, string>}
	 */
	public static function appearance(): array {
		/**
		 * Filter the admin panel appearance (global tokens and component properties).
		 *
		 * @since 3.0.0
		 * @param array $appearance `tokens`, `tokens_dark` and `components` overrides.
		 */
		$appearance = (array) apply_filters( 'Account_Genius/Admin/Theme', array(
			'tokens'      => self::TOKENS,
			'tokens_dark' => array(),
			'components'  => self::COMPONENTS,
		) );

		return array(
			'tokens'      => (array) ( $appearance['tokens'] ?? array() ),
			'tokens_dark' => (array) ( $appearance['tokens_dark'] ?? array() ),
			'components'  => (array) ( $appearance['components'] ?? array() ),
		);
	}
}
