<?php

namespace MeuMouse\Account_Genius\Account;

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Navigation tabs of the customer panel, stored in `account_genius_tabs` as an ordered list.
 *
 * Tab shape:
 * - id:        unique slug (also the URL endpoint of content tabs);
 * - type:      "endpoint" (a WooCommerce or third-party My Account endpoint, by menu key),
 *              "content" (a page of HTML or shortcodes), "sections" (a page built from blocks:
 *              text, cards, FAQ, call to action, links), "link" (an external URL) or "heading"
 *              (the title of a navigation group: the tabs after it, up to the next heading, belong
 *              to that group);
 * - label, icon (IconRef or empty), enabled, css_class, roles (empty: everyone);
 * - endpoint:  menu key of endpoint tabs (orders, downloads, subscriptions…);
 * - url, new_tab: link tabs; content: content tabs;
 * - parent:    id of the tab this one nests under (one level, shown as a submenu);
 * - badge:     short text next to the label ("New"); count: counter source (Navigation_Counts);
 * - condition: extra visibility rule (Navigation_Counts::conditions()); highlight: accent style;
 * - native:    WooCommerce core endpoints, which can be hidden but never deleted;
 * - module:    id of the active module that provides the endpoint of the tab (Subscriptions), empty
 *              otherwise. Module tabs join the navigation on their own, like the WooCommerce ones,
 *              and come back while the module is active if they are removed.
 *
 * Endpoint slugs are resolved from the WooCommerce settings at runtime, so renaming an endpoint in
 * WooCommerce keeps working; the admin edits them through `Endpoints::save_slugs()`, never here.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Account
 * @author MeuMouse.com
 */
class Tab_Repository {

	/**
	 * Option name.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const OPTION = 'account_genius_tabs';

	/**
	 * Tab types.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const TYPES = array( 'endpoint', 'content', 'link', 'heading', 'sections' );

	/**
	 * Blocks of a "sections" tab, with their list fields and the most items each list keeps.
	 *
	 * @since 3.0.0
	 * @var array<string, int>
	 */
	public const BLOCKS = array(
		'text'  => 0,
		'cards' => 12,
		'faq'   => 30,
		'cta'   => 0,
		'links' => 20,
	);

	/**
	 * WooCommerce core menu keys with their default label and icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{label: string, icon: string}>
	 */
	public static function native_endpoints(): array {
		return array(
			'dashboard'       => array( 'label' => __( 'Dashboard', 'wc-account-genius' ), 'icon' => 'home' ),
			'orders'          => array( 'label' => __( 'Orders', 'wc-account-genius' ), 'icon' => 'cart' ),
			'downloads'       => array( 'label' => __( 'Downloads', 'wc-account-genius' ), 'icon' => 'arrow-in-down-square-half' ),
			'edit-address'    => array( 'label' => __( 'Addresses', 'wc-account-genius' ), 'icon' => 'map' ),
			'payment-methods' => array( 'label' => __( 'Payment methods', 'wc-account-genius' ), 'icon' => 'credit-card' ),
			'edit-account'    => array( 'label' => __( 'Account details', 'wc-account-genius' ), 'icon' => 'user' ),
			'customer-logout' => array( 'label' => __( 'Log out', 'wc-account-genius' ), 'icon' => 'arrow-out-right-square-half' ),
		);
	}

	/**
	 * Endpoints the active modules bring to the navigation (WooCommerce Subscriptions), keyed by menu
	 * key, with their default label and icon, the module and the WooCommerce option of their URL slug.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{label: string, icon: string, module: string, slug_option: string, count: string}>
	 */
	public static function module_endpoints(): array {
		/**
		 * Filter the endpoints the active modules bring to the navigation. Each one gets a tab of its
		 * own (before "Log out") that the merchant edits on the Navigation screen like the WooCommerce
		 * tabs: label, icon, URL slug (saved in `slug_option`), visibility, counter and position.
		 * `count` is the counter source the new tab starts with (`Navigation_Counts`).
		 *
		 * @since 3.0.0
		 * @param array $endpoints Menu key => array( label, icon (Boxicons name), module, slug_option, count ).
		 */
		$endpoints = (array) apply_filters( 'Account_Genius/Tabs/Module_Endpoints', array() );
		$clean     = array();

		foreach ( $endpoints as $key => $endpoint ) {
			$key      = sanitize_title( (string) $key );
			$endpoint = (array) $endpoint;

			if ( '' === $key || isset( self::native_endpoints()[ $key ] ) ) {
				continue;
			}

			$clean[ $key ] = array(
				'label'       => (string) ( $endpoint['label'] ?? $key ),
				'icon'        => (string) ( $endpoint['icon'] ?? '' ),
				'module'      => sanitize_key( (string) ( $endpoint['module'] ?? $key ) ),
				'slug_option' => (string) ( $endpoint['slug_option'] ?? '' ),
				'count'       => sanitize_key( (string) ( $endpoint['count'] ?? '' ) ),
			);
		}

		return $clean;
	}

	/**
	 * Default tabs: the WooCommerce core endpoints, with the module ones before "Log out".
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function defaults(): array {
		$tabs = array();

		foreach ( self::native_endpoints() as $key => $native ) {
			$tabs[] = $this->normalize( array(
				'id'       => $key,
				'type'     => 'endpoint',
				'endpoint' => $key,
				'label'    => $native['label'],
				'icon'     => Icon_Ref::boxicons( $native['icon'] ),
				'native'   => true,
			) );
		}

		return $this->with_module_tabs( $tabs );
	}

	/**
	 * Add the tabs of the module endpoints no tab opens yet, before "Log out".
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[] $tabs Normalized tabs.
	 * @return array[]
	 */
	private function with_module_tabs( array $tabs ): array {
		$ids     = array_column( $tabs, 'id', 'id' );
		$covered = array();
		$missing = array();

		foreach ( $tabs as $tab ) {
			if ( 'endpoint' === $tab['type'] ) {
				$covered[ $tab['endpoint'] ] = true;
			}
		}

		foreach ( self::module_endpoints() as $key => $endpoint ) {
			if ( isset( $covered[ $key ] ) || isset( $ids[ $key ] ) ) {
				continue;
			}

			$missing[] = $this->normalize( array(
				'id'       => $key,
				'type'     => 'endpoint',
				'endpoint' => $key,
				'label'    => $endpoint['label'],
				'icon'     => '' !== $endpoint['icon'] ? Icon_Ref::boxicons( $endpoint['icon'] ) : array(),
				'count'    => $endpoint['count'],
			) );
		}

		if ( empty( $missing ) ) {
			return $tabs;
		}

		$position = array_search( 'customer-logout', array_column( $tabs, 'id' ), true );

		array_splice( $tabs, false === $position ? count( $tabs ) : $position, 0, $missing );

		return $tabs;
	}

	/**
	 * Every tab, in order. Native tabs missing from the stored list are appended, so they can't be lost;
	 * module tabs missing from it are added before "Log out".
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, null );

		if ( ! is_array( $stored ) ) {
			return $this->defaults();
		}

		$tabs = array();
		$ids  = array();

		foreach ( $stored as $tab ) {
			$tab = $this->normalize( (array) $tab );

			if ( '' === $tab['id'] || isset( $ids[ $tab['id'] ] ) ) {
				continue;
			}

			$ids[ $tab['id'] ] = true;
			$tabs[]            = $tab;
		}

		foreach ( $this->defaults() as $default ) {
			if ( $default['native'] && ! isset( $ids[ $default['id'] ] ) ) {
				$tabs[] = $default;
			}
		}

		return $this->with_module_tabs( $tabs );
	}

	/**
	 * Get one tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Tab id.
	 * @return array|null
	 */
	public function get( string $id ): ?array {
		foreach ( $this->all() as $tab ) {
			if ( $tab['id'] === $id ) {
				return $tab;
			}
		}

		return null;
	}

	/**
	 * Every tab as customers see it: label and content pass through `Account_Genius/Tabs/Localize`
	 * (multilingual plugins translate them there).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function display(): array {
		return array_map( array( $this, 'localize' ), $this->all() );
	}

	/**
	 * One tab as customers see it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Tab id.
	 * @return array|null
	 */
	public function display_one( string $id ): ?array {
		$tab = $this->get( $id );

		return $tab ? $this->localize( $tab ) : null;
	}

	/**
	 * Localize a tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Tab.
	 * @return array
	 */
	public function localize( array $tab ): array {
		/**
		 * Filter a tab before it reaches customers (label, content, url). Multilingual integrations
		 * translate the merchant's texts here.
		 *
		 * @since 3.0.0
		 * @param array $tab Tab.
		 */
		return array_merge( $tab, (array) apply_filters( 'Account_Genius/Tabs/Localize', $tab ) );
	}

	/**
	 * Validate and replace the whole list (order included).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tabs Raw tabs.
	 * @return array[]|WP_Error The saved tabs, or a validation error.
	 */
	public function save( array $tabs ): array|WP_Error {
		$errors = array();
		$clean  = array();
		$ids    = array();

		foreach ( array_values( $tabs ) as $index => $raw ) {
			$tab   = $this->normalize( (array) $raw );
			$error = $this->validate( $tab );

			if ( '' === $error && isset( $ids[ $tab['id'] ] ) ) {
				$error = __( 'Another tab already uses this id.', 'wc-account-genius' );
			}

			if ( '' !== $error ) {
				$errors[ "tabs.{$index}" ] = $error;
				continue;
			}

			$ids[ $tab['id'] ] = true;
			$clean[]           = $tab;
		}

		$errors = array_merge( $errors, $this->validate_parents( $clean ) );

		foreach ( self::native_endpoints() as $key => $native ) {
			if ( ! isset( $ids[ $key ] ) ) {
				/* translators: %s: tab label */
				$errors['tabs'] = sprintf( __( 'The "%s" tab can be hidden but not removed.', 'wc-account-genius' ), $native['label'] );
			}
		}

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Some tabs are invalid.', 'wc-account-genius' ), array(
				'status' => 422,
				'fields' => $errors,
			) );
		}

		update_option( self::OPTION, $clean, true );

		/**
		 * Fires after the navigation tabs were saved.
		 *
		 * @since 3.0.0
		 * @param array[] $tabs Saved tabs.
		 */
		do_action( 'Account_Genius/Tabs/Saved', $clean );

		return $clean;
	}

	/**
	 * Normalize and sanitize a raw tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Raw tab.
	 * @return array
	 */
	public function normalize( array $tab ): array {
		$type = in_array( $tab['type'] ?? '', self::TYPES, true ) ? (string) $tab['type'] : 'content';
		$id   = sanitize_title( (string) ( $tab['id'] ?? '' ) );

		$normalized = array(
			'id'        => $id,
			'type'      => $type,
			'label'     => sanitize_text_field( (string) ( $tab['label'] ?? '' ) ),
			'icon'      => Icon_Ref::sanitize( $tab['icon'] ?? array() ),
			'enabled'   => ! isset( $tab['enabled'] ) || (bool) $tab['enabled'],
			'native'    => isset( self::native_endpoints()[ $id ] ) && 'endpoint' === $type,
			'module'    => '',
			'css_class' => implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) ( $tab['css_class'] ?? '' ) ) ) ) ),
			'roles'     => array_values( array_filter( array_map( 'sanitize_key', (array) ( $tab['roles'] ?? array() ) ) ) ),
			'endpoint'  => 'endpoint' === $type ? sanitize_title( (string) ( $tab['endpoint'] ?? $id ) ) : '',
			'url'       => 'link' === $type ? esc_url_raw( trim( (string) ( $tab['url'] ?? '' ) ) ) : '',
			'new_tab'   => 'link' === $type && ! empty( $tab['new_tab'] ),
			'content'   => 'content' === $type ? self::sanitize_content( (string) ( $tab['content'] ?? '' ) ) : '',
			'sections'  => 'sections' === $type ? self::sanitize_sections( (array) ( $tab['sections'] ?? array() ) ) : array(),
			'parent'    => 'heading' === $type ? '' : sanitize_title( (string) ( $tab['parent'] ?? '' ) ),
			'badge'     => 'heading' === $type ? '' : mb_substr( sanitize_text_field( (string) ( $tab['badge'] ?? '' ) ), 0, 20 ),
			'count'     => 'heading' === $type ? '' : sanitize_key( (string) ( $tab['count'] ?? '' ) ),
			'condition' => sanitize_key( (string) ( $tab['condition'] ?? '' ) ),
			'highlight' => 'heading' !== $type && ! empty( $tab['highlight'] ),
		);

		if ( 'endpoint' === $type && ! $normalized['native'] ) {
			$normalized['module'] = self::module_endpoints()[ $normalized['endpoint'] ]['module'] ?? '';
		}

		if ( ! empty( $tab['legacy_icon'] ) ) {
			$normalized['legacy_icon'] = sanitize_text_field( (string) $tab['legacy_icon'] );
		}

		return $normalized;
	}

	/**
	 * Submenus are one level deep: a parent must exist, can't be a heading and can't be a child itself.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array[] $tabs Normalized tabs.
	 * @return array<string, string> Field errors.
	 */
	private function validate_parents( array $tabs ): array {
		$by_id  = array_column( $tabs, null, 'id' );
		$errors = array();

		foreach ( $tabs as $index => $tab ) {
			if ( '' === $tab['parent'] ) {
				continue;
			}

			$parent = $by_id[ $tab['parent'] ] ?? null;

			if ( null === $parent || 'heading' === $parent['type'] || $parent['id'] === $tab['id'] ) {
				$errors[ "tabs.{$index}" ] = __( 'Choose a tab of the menu as the parent.', 'wc-account-genius' );
			} elseif ( '' !== $parent['parent'] ) {
				$errors[ "tabs.{$index}" ] = __( 'Submenus are one level deep: the parent tab cannot be inside another tab.', 'wc-account-genius' );
			}
		}

		return $errors;
	}

	/**
	 * Validate a normalized tab.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $tab Normalized tab.
	 * @return string Error message, empty when valid.
	 */
	private function validate( array $tab ): string {
		if ( '' === $tab['id'] ) {
			return __( 'Enter an id for the tab.', 'wc-account-genius' );
		}

		if ( '' === $tab['label'] ) {
			return __( 'Enter a label for the tab.', 'wc-account-genius' );
		}

		if ( 'link' === $tab['type'] && '' === $tab['url'] ) {
			return __( 'Enter the link address.', 'wc-account-genius' );
		}

		if ( 'endpoint' === $tab['type'] && '' === $tab['endpoint'] ) {
			return __( 'Choose the endpoint the tab opens.', 'wc-account-genius' );
		}

		if ( 'customer-logout' === $tab['id'] && '' !== $tab['parent'] ) {
			return __( 'The "Log out" tab cannot be inside another tab.', 'wc-account-genius' );
		}

		return '';
	}

	/**
	 * Blocks of a "sections" tab: known types only, text fields stripped, links checked, HTML of text
	 * blocks filtered like content tabs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $sections Raw blocks.
	 * @return array[]
	 */
	public static function sanitize_sections( array $sections ): array {
		$clean = array();
		$text  = fn( $value, $length = 200 ) => mb_substr( sanitize_text_field( (string) $value ), 0, $length );

		foreach ( array_slice( array_values( $sections ), 0, 20 ) as $index => $block ) {
			$block = (array) $block;
			$type  = (string) ( $block['type'] ?? '' );

			$addon = ! isset( self::BLOCKS[ $type ] ) && account_genius() && account_genius()->container()->get( 'ui.section_types' )->has( $type );

			if ( ! isset( self::BLOCKS[ $type ] ) && ! $addon ) {
				continue;
			}

			$item = array(
				'id'    => sanitize_key( (string) ( $block['id'] ?? '' ) ) ?: 'block-' . $index, // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- a fallback id.
				'type'  => $type,
				'title' => $text( $block['title'] ?? '' ),
			);

			if ( $addon ) {
				// A block an add-on offers (Ui\Section_Types): values checked against its fields.
				$item['values'] = account_genius()->container()->get( 'ui.section_types' )->sanitize( $type, $block['values'] ?? array() );
			} elseif ( 'text' === $type ) {
				$item['content'] = self::sanitize_content( (string) ( $block['content'] ?? '' ) );
			} elseif ( 'cta' === $type ) {
				$item['text']  = mb_substr( sanitize_textarea_field( (string) ( $block['text'] ?? '' ) ), 0, 500 );
				$item['label'] = $text( $block['label'] ?? '', 60 );
				$item['url']   = esc_url_raw( (string) ( $block['url'] ?? '' ) );
			} else {
				$item['items'] = array();

				foreach ( array_slice( (array) ( $block['items'] ?? array() ), 0, self::BLOCKS[ $type ] ) as $entry ) {
					$entry = (array) $entry;

					$item['items'][] = match ( $type ) {
						'faq'   => array(
							'question' => $text( $entry['question'] ?? '', 300 ),
							'answer'   => mb_substr( sanitize_textarea_field( (string) ( $entry['answer'] ?? '' ) ), 0, 2000 ),
						),
						'cards' => array(
							'icon'  => Icon_Ref::sanitize( $entry['icon'] ?? array() ),
							'title' => $text( $entry['title'] ?? '' ),
							'text'  => mb_substr( sanitize_textarea_field( (string) ( $entry['text'] ?? '' ) ), 0, 500 ),
							'url'   => esc_url_raw( (string) ( $entry['url'] ?? '' ) ),
						),
						default => array(
							'icon'  => Icon_Ref::sanitize( $entry['icon'] ?? array() ),
							'label' => $text( $entry['label'] ?? '' ),
							'url'   => esc_url_raw( (string) ( $entry['url'] ?? '' ) ),
						),
					};
				}
			}

			$clean[] = $item;
		}

		return $clean;
	}

	/**
	 * Content of content tabs: users without `unfiltered_html` get post-level HTML only. Shortcodes
	 * are kept as text and run when the tab renders.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $content Raw content.
	 * @return string
	 */
	public static function sanitize_content( string $content ): string {
		return current_user_can( 'unfiltered_html' ) ? $content : wp_kses_post( $content );
	}
}
