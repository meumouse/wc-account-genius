<?php

namespace MeuMouse\Account_Genius\Ui;

defined( 'ABSPATH' ) || exit;

/**
 * Factory of nodes and actions for add-ons and modules, one method per component of the `Catalog`:
 *
 *     Ui::card( array( 'title' => __( 'Your points', 'my-plugin' ) ), array(
 *         Ui::metric( array( 'label' => __( 'Balance', 'my-plugin' ), 'value' => 1250, 'icon' => 'gift' ) ),
 *         Ui::button( __( 'Redeem', 'my-plugin' ) )->action( Ui::request( 'POST', 'my-plugin/v1/redeem', array(
 *             'confirm' => __( 'Redeem 1,000 points?', 'my-plugin' ),
 *             'then'    => 'reload',
 *         ) ) ),
 *     ) );
 *
 * Props are snake_case. Send nodes to the panel through `Ui::payload()` (a REST answer, the boot
 * payload), which validates them and adds the SVG data of their icons.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
final class Ui {

	/**
	 * Validated nodes plus the data of the icons they use: the shape `AgNodeRenderer` takes as
	 * `payload`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $nodes Nodes (`Node` objects or arrays).
	 * @return array{nodes: array[], icons: array}
	 */
	public static function payload( array $nodes ): array {
		$container = account_genius()->container();
		$clean     = $container->get( 'ui.sanitizer' )->sanitize( $nodes );

		return array(
			'nodes' => $clean['nodes'],
			'icons' => (object) $container->get( 'icons.resolver' )->resolve( $clean['icons'] ),
		);
	}

	/**
	 * Any component of the catalog, add-on ones included (`my-plugin/points`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Component name.
	 * @param array  $props Props.
	 * @param array  $children Child nodes.
	 * @return Node
	 */
	public static function component( string $name, array $props = array(), array $children = array() ): Node {
		return new Node( $name, $props, $children );
	}

	/**
	 * Flex column (or row) of nodes: `gap` (sm, md, lg), `direction`, `align`, `justify`, `wrap`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $children Nodes.
	 * @param array $props Props.
	 * @return Node
	 */
	public static function stack( array $children, array $props = array() ): Node {
		return new Node( 'stack', $props, $children );
	}

	/**
	 * Responsive grid: `columns` (1–4, fewer in narrow panels), `gap`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $children Nodes.
	 * @param array $props Props.
	 * @return Node
	 */
	public static function grid( array $children, array $props = array() ): Node {
		return new Node( 'grid', $props, $children );
	}

	/**
	 * Card (`AgCard`): `title`, `description`, `flush`, `actions` and `footer` (nodes).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @param array $children Content.
	 * @return Node
	 */
	public static function card( array $props = array(), array $children = array() ): Node {
		return new Node( 'card', $props, $children );
	}

	/**
	 * Titled group without a card (`AgSection`): `title`, `description`, `actions` (nodes).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @param array $children Content.
	 * @return Node
	 */
	public static function section( array $props = array(), array $children = array() ): Node {
		return new Node( 'section', $props, $children );
	}

	/**
	 * Heading: `level` 2, 3 (default) or 4.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $text Text.
	 * @param array  $props Props.
	 * @return Node
	 */
	public static function heading( string $text, array $props = array() ): Node {
		return new Node( 'heading', array_merge( $props, array( 'text' => $text ) ) );
	}

	/**
	 * Paragraph (line breaks kept): `muted`, `size` (sm, md).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $text Text.
	 * @param array  $props Props.
	 * @return Node
	 */
	public static function text( string $text, array $props = array() ): Node {
		return new Node( 'text', array_merge( $props, array( 'text' => $text ) ) );
	}

	/**
	 * Notice (`AgNotice`): `tone` (success, error, info, warning), `title`, `text`; children below.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @param array $children Content.
	 * @return Node
	 */
	public static function notice( array $props, array $children = array() ): Node {
		return new Node( 'notice', $props, $children );
	}

	/**
	 * Badge (`AgBadge`): `tone` (neutral, success, info, warning, danger), `icon`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $text Text.
	 * @param array  $props Props.
	 * @return Node
	 */
	public static function badge( string $text, array $props = array() ): Node {
		return new Node( 'badge', array_merge( $props, array( 'text' => $text ) ) );
	}

	/**
	 * Button (`AgButton`): `variant`, `size`, `icon`, `icon_end`, `block`, `disabled`. Give it an
	 * action with `->action()`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $label Label.
	 * @param array  $props Props.
	 * @return Node
	 */
	public static function button( string $label, array $props = array() ): Node {
		return new Node( 'button', array_merge( $props, array( 'label' => $label ) ) );
	}

	/**
	 * Text link (`AgLink`): `muted`. Give it an action with `->action()`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $label Label.
	 * @param array  $props Props.
	 * @return Node
	 */
	public static function link( string $label, array $props = array() ): Node {
		return new Node( 'link', array_merge( $props, array( 'label' => $label ) ) );
	}

	/**
	 * Icon (`AgIcon`): `size` in pixels, `label` (otherwise decorative).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string|array $icon Boxicons name or icon reference.
	 * @param array        $props Props.
	 * @return Node
	 */
	public static function icon( string|array $icon, array $props = array() ): Node {
		return new Node( 'icon', array_merge( $props, array( 'icon' => $icon ) ) );
	}

	/**
	 * Label/value pairs (`AgDescriptionList`): `columns` 1 or 2.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $items Items: `label`, `value`.
	 * @param array $props Props.
	 * @return Node
	 */
	public static function description_list( array $items, array $props = array() ): Node {
		return new Node( 'description_list', array_merge( $props, array( 'items' => $items ) ) );
	}

	/**
	 * Rows (`AgList`): items with `id`, `title`, `description`, `icon`, `tone`, `meta`, `highlight`
	 * and `link` (`label` plus `url` or `endpoint`/`value`); `divided`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $items Items.
	 * @param array $props Props.
	 * @return Node
	 */
	public static function list( array $items, array $props = array() ): Node {
		return new Node( 'list', array_merge( $props, array( 'items' => $items ) ) );
	}

	/**
	 * Metric card (`AgMetricCard`): `label`, `value`, `icon`, `trend` (percent), `trend_label`,
	 * `hint`, `sparkline` (numbers). A `link` or `navigate` action makes the card a link.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @return Node
	 */
	public static function metric( array $props ): Node {
		return new Node( 'metric', $props );
	}

	/**
	 * Small figure with an icon (`AgStatTile`): `label`, `value`, `icon`, `hint`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @return Node
	 */
	public static function stat_tile( array $props ): Node {
		return new Node( 'stat_tile', $props );
	}

	/**
	 * Progress bar or ring (`AgProgress`): `value` (0–100), `label`, `variant`, `tone`, `size`, `display`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @return Node
	 */
	public static function progress( array $props ): Node {
		return new Node( 'progress', $props );
	}

	/**
	 * Timeline (`AgTimeline`): items with `id`, `title`, `date`, `text`, `highlight`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $items Items.
	 * @return Node
	 */
	public static function timeline( array $items ): Node {
		return new Node( 'timeline', array( 'items' => $items ) );
	}

	/**
	 * Value with a copy button (`AgCopyField`): a coupon code, an access key.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Value.
	 * @param string $label Label before the value.
	 * @return Node
	 */
	public static function copy_field( string $value, string $label = '' ): Node {
		return new Node( 'copy_field', array( 'value' => $value, 'label' => $label ) );
	}

	/**
	 * Empty state (`AgEmptyState`): `icon`, `title`, `description`; children (buttons) below.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @param array $children Content.
	 * @return Node
	 */
	public static function empty_state( array $props, array $children = array() ): Node {
		return new Node( 'empty_state', $props, $children );
	}

	/**
	 * Divider (`AgDivider`), with an optional label.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $label Label.
	 * @return Node
	 */
	public static function divider( string $label = '' ): Node {
		return new Node( 'divider', array( 'label' => $label ) );
	}

	/**
	 * Image (http or https): `alt`, `width`, `height`, `rounded`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $src URL.
	 * @param array  $props Props.
	 * @return Node
	 */
	public static function image( string $src, array $props = array() ): Node {
		return new Node( 'image', array_merge( $props, array( 'src' => $src ) ) );
	}

	/**
	 * Markup allowed in posts (`wp_kses_post()`), shown inside `.ag-raw` with the theme's styles.
	 * Prefer components: they follow the appearance settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $html HTML.
	 * @return Node
	 */
	public static function html( string $html ): Node {
		return new Node( 'html', array( 'html' => $html ) );
	}

	/**
	 * Form drawn with the panel's form controls; give it a request action (`->action( Ui::request(
	 * 'POST', 'my-plugin/v1/redeem', array( 'then' => 'reload' ) ) )`): the values go in the body, and
	 * the messages of a 422 answer (`data.fields`) show under their fields.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array  $fields Fields: `key` (required), `type` (text, email, number, tel, url, password,
	 *                       date, textarea, select, checkbox, toggle, hidden), `label`, `hint`,
	 *                       `placeholder`, `required`, `value`, `checked` (checkbox, toggle),
	 *                       `options` (select: `value`, `label`).
	 * @param string $submit_label Label of the submit button.
	 * @param array  $props `submit_icon`, `columns` (1 or 2).
	 * @return Node
	 */
	public static function form( array $fields, string $submit_label, array $props = array() ): Node {
		return new Node( 'form', array_merge( $props, array( 'fields' => $fields, 'submit_label' => $submit_label ) ) );
	}

	/**
	 * Action: open a URL.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $url URL.
	 * @param bool   $new_tab New tab.
	 * @return Action
	 */
	public static function open( string $url, bool $new_tab = false ): Action {
		return Action::link( $url, $new_tab );
	}

	/**
	 * Action: go to a screen of the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string     $endpoint My Account endpoint key.
	 * @param string|int $value Endpoint value.
	 * @return Action
	 */
	public static function navigate( string $endpoint, string|int $value = '' ): Action {
		return Action::navigate( $endpoint, $value );
	}

	/**
	 * Action: call a REST route of this site (see `Action::request()` for the options).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $method HTTP method.
	 * @param string $path Route relative to the REST root.
	 * @param array  $options `body`, `confirm`, `then`, `success`.
	 * @return Action
	 */
	public static function request( string $method, string $path, array $options = array() ): Action {
		return Action::request( $method, $path, $options );
	}

	/**
	 * Action: open a dialog.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $title Title.
	 * @param array  $nodes Content.
	 * @param array  $options `description`, `size`.
	 * @return Action
	 */
	public static function modal( string $title, array $nodes, array $options = array() ): Action {
		return Action::modal( $title, $nodes, $options );
	}

	/**
	 * Action: copy a value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Value.
	 * @param string $message Toast.
	 * @return Action
	 */
	public static function copy( string $value, string $message = '' ): Action {
		return Action::copy( $value, $message );
	}
}
