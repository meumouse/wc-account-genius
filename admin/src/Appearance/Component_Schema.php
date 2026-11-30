<?php

namespace MeuMouse\Account_Genius\Appearance;

defined( 'ABSPATH' ) || exit;

/**
 * Component tokens: the per-component properties the visual editor exposes. Each property is a CSS
 * variable `--ag-<component>-<property>` (dots become dashes) that the component reads, defaulting
 * to a global token reference such as `{color.primary}`, so changing a global token restyles every
 * component that did not override it. `targets` lists the `data-ag-component` names the component
 * styles: the editor highlights them and maps a click in the preview back to the component.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Appearance
 * @author MeuMouse.com
 */
class Component_Schema {

	/**
	 * Every component with its properties, keyed by component id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array{id: string, label: string, targets: string[], properties: array<string, array>}>
	 */
	public function components(): array {
		$weights    = array( '400' => '400', '500' => '500', '600' => '600', '700' => '700' );
		$transforms = array(
			'none'       => __( 'None', 'wc-account-genius' ),
			'uppercase'  => __( 'Uppercase', 'wc-account-genius' ),
			'capitalize' => __( 'Capitalize', 'wc-account-genius' ),
		);

		$components = array(
			'button'       => array(
				'label'      => __( 'Buttons', 'wc-account-genius' ),
				'targets'    => array( 'button', 'icon-button' ),
				'properties' => array(
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.control}' ),
					$this->prop( 'font-weight', 'select', __( 'Font weight', 'wc-account-genius' ), '500', $weights ),
					$this->prop( 'text-transform', 'select', __( 'Letter case', 'wc-account-genius' ), 'none', $transforms ),
					$this->prop( 'primary.bg', 'color', __( 'Primary background', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'primary.text', 'color', __( 'Primary text', 'wc-account-genius' ), '{color.primary-contrast}' ),
					$this->prop( 'primary.hover-bg', 'color', __( 'Primary background (hover)', 'wc-account-genius' ), '{color.primary-hover}' ),
					$this->prop( 'secondary.bg', 'color', __( 'Secondary background', 'wc-account-genius' ), '{color.secondary}' ),
					$this->prop( 'secondary.text', 'color', __( 'Secondary text', 'wc-account-genius' ), '{color.secondary-contrast}' ),
					$this->prop( 'secondary.hover-bg', 'color', __( 'Secondary background (hover)', 'wc-account-genius' ), '{color.secondary-hover}' ),
					$this->prop( 'outline.border', 'color', __( 'Outline border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'outline.text', 'color', __( 'Outline text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'outline.hover-border', 'color', __( 'Outline border (hover)', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'ghost.text', 'color', __( 'Ghost text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'ghost.hover-bg', 'color', __( 'Ghost background (hover)', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'danger.bg', 'color', __( 'Danger background', 'wc-account-genius' ), '{color.danger}' ),
					$this->prop( 'danger.text', 'color', __( 'Danger text', 'wc-account-genius' ), '#ffffff' ),
				),
			),
			'input'        => array(
				'label'      => __( 'Form fields', 'wc-account-genius' ),
				'targets'    => array( 'input', 'select', 'textarea', 'password-input' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'text', 'color', __( 'Text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'focus-border', 'color', __( 'Border (focus)', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'placeholder', 'color', __( 'Placeholder', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'label', 'color', __( 'Labels', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.control}' ),
				),
			),
			'card'         => array(
				'label'      => __( 'Cards', 'wc-account-genius' ),
				'targets'    => array( 'card', 'stat-tile', 'order-card', 'address-card', 'payment-method-card' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'title', 'color', __( 'Title', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.card}' ),
					$this->prop( 'shadow', 'shadow', __( 'Shadow', 'wc-account-genius' ), '{shadow.card}' ),
					$this->prop( 'padding', 'length', __( 'Padding', 'wc-account-genius' ), '1.5rem' ),
				),
			),
			'nav'          => array(
				'label'      => __( 'Navigation', 'wc-account-genius' ),
				'targets'    => array( 'nav-menu', 'nav-item', 'nav-group', 'mobile-nav' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'item-text', 'color', __( 'Item text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'item-icon', 'color', __( 'Item icons', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'item-hover-bg', 'color', __( 'Item background (hover)', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'item-hover-text', 'color', __( 'Item text (hover)', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'item-active-bg', 'color', __( 'Active item background', 'wc-account-genius' ), 'color-mix(in srgb, var(--ag-color-primary) 10%, transparent)' ),
					$this->prop( 'item-active-text', 'color', __( 'Active item text', 'wc-account-genius' ), '{color.primary-hover}' ),
					$this->prop( 'item-radius', 'length', __( 'Item corners', 'wc-account-genius' ), '{radius.control}' ),
					$this->prop( 'group-text', 'color', __( 'Group titles', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'group-divider', 'color', __( 'Dividers', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'group-bg', 'color', __( 'Group title background (rows with dividers)', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'count-bg', 'color', __( 'Counter background', 'wc-account-genius' ), 'color-mix(in srgb, var(--ag-color-primary) 10%, transparent)' ),
					$this->prop( 'count-text', 'color', __( 'Counter text', 'wc-account-genius' ), '{color.primary-hover}' ),
					$this->prop( 'badge-bg', 'color', __( 'Label background ("New")', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'badge-text', 'color', __( 'Label text ("New")', 'wc-account-genius' ), '{color.primary-contrast}' ),
				),
			),
			'panel'        => array(
				'label'      => __( 'Classic panel', 'wc-account-genius' ),
				'targets'    => array( 'panel-shell', 'panel-sidebar', 'panel-content', 'panel-band' ),
				'properties' => array(
					$this->prop( 'band', 'color', __( 'Band color', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'content-bg', 'color', __( 'Page card background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'content-padding', 'length', __( 'Page card padding', 'wc-account-genius' ), '2rem' ),
					$this->prop( 'sidebar-width', 'length', __( 'Navigation card width', 'wc-account-genius' ), '19rem' ),
					$this->prop( 'shadow', 'shadow', __( 'Card shadow', 'wc-account-genius' ), '{shadow.card}' ),
					$this->prop( 'sticky-offset', 'length', __( 'Distance from the top while scrolling', 'wc-account-genius' ), '1.5rem' ),
				),
			),
			'sidebar'      => array(
				'label'      => __( 'Sidebar (Canvas dashboard)', 'wc-account-genius' ),
				'targets'    => array( 'sidebar', 'sidebar-card', 'brand' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'width', 'length', __( 'Width', 'wc-account-genius' ), '17.5rem' ),
					$this->prop( 'collapsed-width', 'length', __( 'Width when collapsed', 'wc-account-genius' ), '5rem' ),
					$this->prop( 'card-bg', 'color', __( 'Card background', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'card-title', 'color', __( 'Card title', 'wc-account-genius' ), '{color.text}' ),
				),
			),
			'topbar'       => array(
				'label'      => __( 'Top bar (Canvas dashboard)', 'wc-account-genius' ),
				'targets'    => array( 'topbar', 'user-menu', 'footer' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'text', 'color', __( 'Text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
				),
			),
			'header'       => array(
				'label'      => __( 'Canvas header (simple layout)', 'wc-account-genius' ),
				'targets'    => array( 'header' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'text', 'color', __( 'Text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
				),
			),
			'table'        => array(
				'label'      => __( 'Tables', 'wc-account-genius' ),
				'targets'    => array( 'table' ),
				'properties' => array(
					$this->prop( 'header-bg', 'color', __( 'Header background', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'header-text', 'color', __( 'Header text', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'row-border', 'color', __( 'Row border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'row-hover-bg', 'color', __( 'Row background (hover)', 'wc-account-genius' ), '{color.surface-muted}' ),
				),
			),
			'badge'        => array(
				'label'      => __( 'Badges and order statuses', 'wc-account-genius' ),
				'targets'    => array( 'badge' ),
				'properties' => array(
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.badge}' ),
					$this->prop( 'neutral.bg', 'color', __( 'Neutral background', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'neutral.text', 'color', __( 'Neutral text', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'success.bg', 'color', __( 'Completed background', 'wc-account-genius' ), '#dcfce7' ),
					$this->prop( 'success.text', 'color', __( 'Completed text', 'wc-account-genius' ), '#166534' ),
					$this->prop( 'info.bg', 'color', __( 'Processing background', 'wc-account-genius' ), '#e0f2fe' ),
					$this->prop( 'info.text', 'color', __( 'Processing text', 'wc-account-genius' ), '#075985' ),
					$this->prop( 'warning.bg', 'color', __( 'Pending / on hold background', 'wc-account-genius' ), '#fef3c7' ),
					$this->prop( 'warning.text', 'color', __( 'Pending / on hold text', 'wc-account-genius' ), '#92400e' ),
					$this->prop( 'danger.bg', 'color', __( 'Cancelled / failed background', 'wc-account-genius' ), '#fee2e2' ),
					$this->prop( 'danger.text', 'color', __( 'Cancelled / failed text', 'wc-account-genius' ), '#991b1b' ),
				),
			),
			'notice'       => array(
				'label'      => __( 'Notices', 'wc-account-genius' ),
				'targets'    => array( 'notice' ),
				'properties' => array(
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.control}' ),
					$this->prop( 'success.bg', 'color', __( 'Success background', 'wc-account-genius' ), '{color.success-soft}' ),
					$this->prop( 'success.border', 'color', __( 'Success border', 'wc-account-genius' ), '{color.success}' ),
					$this->prop( 'error.bg', 'color', __( 'Error background', 'wc-account-genius' ), '{color.danger-soft}' ),
					$this->prop( 'error.border', 'color', __( 'Error border', 'wc-account-genius' ), '{color.danger}' ),
					$this->prop( 'info.bg', 'color', __( 'Information background', 'wc-account-genius' ), '{color.info-soft}' ),
					$this->prop( 'info.border', 'color', __( 'Information border', 'wc-account-genius' ), '{color.info}' ),
					$this->prop( 'warning.bg', 'color', __( 'Warning background', 'wc-account-genius' ), '{color.warning-soft}' ),
					$this->prop( 'warning.border', 'color', __( 'Warning border', 'wc-account-genius' ), '{color.warning}' ),
				),
			),
			'toast'        => array(
				'label'      => __( 'Toasts', 'wc-account-genius' ),
				'targets'    => array( 'toast', 'toast-stack' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'text', 'color', __( 'Text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'header-text', 'color', __( 'Colored header text', 'wc-account-genius' ), '#ffffff' ),
					$this->prop( 'warning-header-text', 'color', __( 'Warning header text', 'wc-account-genius' ), '#212529' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.card}' ),
					$this->prop( 'shadow', 'shadow', __( 'Shadow', 'wc-account-genius' ), 'lg' ),
					$this->prop( 'width', 'length', __( 'Width', 'wc-account-genius' ), '22rem' ),
					$this->prop( 'success', 'color', __( 'Success color', 'wc-account-genius' ), '{color.success}' ),
					$this->prop( 'error', 'color', __( 'Error color', 'wc-account-genius' ), '{color.danger}' ),
					$this->prop( 'info', 'color', __( 'Information color', 'wc-account-genius' ), '{color.info}' ),
					$this->prop( 'warning', 'color', __( 'Warning color', 'wc-account-genius' ), '{color.warning}' ),
				),
			),
			'tooltip'      => array(
				'label'      => __( 'Tooltips', 'wc-account-genius' ),
				'targets'    => array( 'tooltip' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.secondary}' ),
					$this->prop( 'text', 'color', __( 'Text', 'wc-account-genius' ), '{color.secondary-contrast}' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '6px' ),
				),
			),
			'rating'       => array(
				'label'      => __( 'Star ratings', 'wc-account-genius' ),
				'targets'    => array( 'rating', 'rating-input' ),
				'properties' => array(
					$this->prop( 'color', 'color', __( 'Filled stars', 'wc-account-genius' ), '{color.warning}' ),
					$this->prop( 'empty', 'color', __( 'Empty stars', 'wc-account-genius' ), '{color.border}' ),
				),
			),
			'avatar'       => array(
				'label'      => __( 'Avatar', 'wc-account-genius' ),
				'targets'    => array( 'avatar', 'user-card' ),
				'properties' => array(
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '9999px' ),
					$this->prop( 'bg', 'color', __( 'Placeholder background', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'text', 'color', __( 'Initials', 'wc-account-genius' ), '{color.muted}' ),
				),
			),
			'modal'        => array(
				'label'      => __( 'Dialogs', 'wc-account-genius' ),
				'targets'    => array( 'modal' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'overlay', 'color', __( 'Overlay', 'wc-account-genius' ), 'rgb(15 23 42 / 0.5)' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.card}' ),
				),
			),
			'credit-card'  => array(
				'label'      => __( 'Credit card (3D)', 'wc-account-genius' ),
				'targets'    => array( 'credit-card' ),
				'properties' => array(
					$this->prop( 'from', 'color', __( 'Gradient start', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'to', 'color', __( 'Gradient end', 'wc-account-genius' ), 'color-mix(in srgb, var(--ag-color-primary) 45%, #0f172a)' ),
					$this->prop( 'text', 'color', __( 'Text', 'wc-account-genius' ), '#ffffff' ),
					$this->prop( 'label', 'color', __( 'Captions', 'wc-account-genius' ), 'rgb(255 255 255 / 0.7)' ),
					$this->prop( 'chip', 'color', __( 'Chip', 'wc-account-genius' ), '#e3bb5f' ),
					$this->prop( 'stripe', 'color', __( 'Magnetic stripe', 'wc-account-genius' ), 'rgb(23 23 23 / 0.9)' ),
					$this->prop( 'panel', 'color', __( 'Signature panel', 'wc-account-genius' ), '#ffffff' ),
					$this->prop( 'panel-text', 'color', __( 'Signature panel text', 'wc-account-genius' ), '#171717' ),
					$this->prop( 'shadow', 'shadow', __( 'Shadow', 'wc-account-genius' ), 'lg' ),
				),
			),
			'dropdown'     => array(
				'label'      => __( 'Menus and popovers', 'wc-account-genius' ),
				'targets'    => array( 'dropdown', 'popover' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.card}' ),
					$this->prop( 'shadow', 'shadow', __( 'Shadow', 'wc-account-genius' ), 'lg' ),
					$this->prop( 'item-text', 'color', __( 'Item text', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'item-hover-bg', 'color', __( 'Item background (hover)', 'wc-account-genius' ), '{color.surface-muted}' ),
				),
			),
			'drawer'       => array(
				'label'      => __( 'Side panels', 'wc-account-genius' ),
				'targets'    => array( 'drawer' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'radius', 'length', __( 'Corners (bottom panels)', 'wc-account-genius' ), '{radius.card}' ),
				),
			),
			'breadcrumb'   => array(
				'label'      => __( 'Breadcrumb', 'wc-account-genius' ),
				'targets'    => array( 'breadcrumb' ),
				'properties' => array(
					$this->prop( 'link', 'color', __( 'Links', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'link-hover', 'color', __( 'Links (hover)', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'current', 'color', __( 'Current page', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'separator', 'color', __( 'Separators', 'wc-account-genius' ), '{color.border}' ),
				),
			),
			'order-row'    => array(
				'label'      => __( 'Order rows', 'wc-account-genius' ),
				'targets'    => array( 'order-row' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'border', 'color', __( 'Border', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'hover-border', 'color', __( 'Border (hover)', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'radius', 'length', __( 'Corners', 'wc-account-genius' ), '{radius.control}' ),
				),
			),
			'tracker'      => array(
				'label'      => __( 'Order progress', 'wc-account-genius' ),
				'targets'    => array( 'order-tracker' ),
				'properties' => array(
					$this->prop( 'done', 'color', __( 'Steps done', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'pending', 'color', __( 'Steps ahead', 'wc-account-genius' ), '{color.border}' ),
				),
			),
			'metric'       => array(
				'label'      => __( 'Metric cards', 'wc-account-genius' ),
				'targets'    => array( 'metric-card' ),
				'properties' => array(
					$this->prop( 'icon-bg', 'color', __( 'Icon background', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'icon-color', 'color', __( 'Icon color', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'icon-radius', 'length', __( 'Icon corners', 'wc-account-genius' ), '0.75rem' ),
					$this->prop( 'hover-border', 'color', __( 'Border (hover, linked cards)', 'wc-account-genius' ), '{color.primary}' ),
				),
			),
			'trend'        => array(
				'label'      => __( 'Trend badges', 'wc-account-genius' ),
				'targets'    => array( 'trend-badge' ),
				'properties' => array(
					$this->prop( 'up-bg', 'color', __( 'Up background', 'wc-account-genius' ), 'rgb(22 163 74 / 0.12)' ),
					$this->prop( 'up-text', 'color', __( 'Up text', 'wc-account-genius' ), '{color.success}' ),
					$this->prop( 'down-bg', 'color', __( 'Down background', 'wc-account-genius' ), 'rgb(220 38 38 / 0.12)' ),
					$this->prop( 'down-text', 'color', __( 'Down text', 'wc-account-genius' ), '{color.danger}' ),
				),
			),
			'chart'        => array(
				'label'      => __( 'Charts', 'wc-account-genius' ),
				'targets'    => array( 'chart', 'sparkline' ),
				'properties' => array(
					$this->prop( '1', 'color', __( 'Color 1', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( '2', 'color', __( 'Color 2', 'wc-account-genius' ), '#12b76a' ),
					$this->prop( '3', 'color', __( 'Color 3', 'wc-account-genius' ), '#f79009' ),
					$this->prop( '4', 'color', __( 'Color 4', 'wc-account-genius' ), '#f04438' ),
					$this->prop( '5', 'color', __( 'Color 5', 'wc-account-genius' ), '#7a5af8' ),
					$this->prop( '6', 'color', __( 'Color 6', 'wc-account-genius' ), '#98a2b3' ),
					$this->prop( 'grid', 'color', __( 'Grid lines', 'wc-account-genius' ), '{color.border}' ),
					$this->prop( 'axis', 'color', __( 'Axis labels', 'wc-account-genius' ), '{color.muted}' ),
					$this->prop( 'tooltip-bg', 'color', __( 'Tooltip background', 'wc-account-genius' ), '#101828' ),
					$this->prop( 'tooltip-text', 'color', __( 'Tooltip text', 'wc-account-genius' ), '#ffffff' ),
				),
			),
			'progress'     => array(
				'label'      => __( 'Progress', 'wc-account-genius' ),
				'targets'    => array( 'progress' ),
				'properties' => array(
					$this->prop( 'track', 'color', __( 'Track', 'wc-account-genius' ), '{color.surface-muted}' ),
				),
			),
			'segmented'    => array(
				'label'      => __( 'Segmented controls', 'wc-account-genius' ),
				'targets'    => array( 'segmented' ),
				'properties' => array(
					$this->prop( 'bg', 'color', __( 'Background', 'wc-account-genius' ), '{color.surface-muted}' ),
					$this->prop( 'active-bg', 'color', __( 'Chosen background', 'wc-account-genius' ), '{color.surface}' ),
					$this->prop( 'active-text', 'color', __( 'Chosen text', 'wc-account-genius' ), '{color.text}' ),
				),
			),
			'auth'         => array(
				'label'      => __( 'Sign-in brand panel', 'wc-account-genius' ),
				'targets'    => array( 'auth-panel' ),
				'properties' => array(
					$this->prop( 'panel-bg', 'color', __( 'Background', 'wc-account-genius' ), 'color-mix(in srgb, var(--ag-color-primary) 24%, #0c111d)' ),
					$this->prop( 'panel-text', 'color', __( 'Text', 'wc-account-genius' ), '#ffffff' ),
				),
			),
			'notification' => array(
				'label'      => __( 'Notifications', 'wc-account-genius' ),
				'targets'    => array( 'notifications' ),
				'properties' => array(
					$this->prop( 'dot', 'color', __( 'Unread dot', 'wc-account-genius' ), '{color.danger}' ),
				),
			),
			'link'         => array(
				'label'      => __( 'Links', 'wc-account-genius' ),
				'targets'    => array( 'link' ),
				'properties' => array(
					$this->prop( 'color', 'color', __( 'Color', 'wc-account-genius' ), '{color.primary}' ),
					$this->prop( 'hover-color', 'color', __( 'Color (hover)', 'wc-account-genius' ), '{color.primary-hover}' ),
				),
			),
			'heading'      => array(
				'label'      => __( 'Headings', 'wc-account-genius' ),
				'targets'    => array( 'page-header' ),
				'properties' => array(
					$this->prop( 'color', 'color', __( 'Color', 'wc-account-genius' ), '{color.text}' ),
					$this->prop( 'weight', 'select', __( 'Weight', 'wc-account-genius' ), '{font.heading-weight}', $weights ),
				),
			),
		);

		/**
		 * Filter the component tokens. Add-ons add the properties of their components.
		 *
		 * @since 3.0.0
		 * @param array $components Components keyed by id, each with label, targets and properties.
		 */
		$components = (array) apply_filters( 'Account_Genius/Appearance/Components', $components );
		$keyed      = array();

		foreach ( $components as $id => $component ) {
			$properties = array();

			foreach ( (array) ( $component['properties'] ?? array() ) as $property ) {
				$property['var']                = '--ag-' . $id . '-' . str_replace( '.', '-', $property['key'] );
				$properties[ $property['key'] ] = $property;
			}

			$keyed[ $id ] = array(
				'id'         => (string) $id,
				'label'      => (string) ( $component['label'] ?? $id ),
				'targets'    => array_values( array_map( 'strval', (array) ( $component['targets'] ?? array( $id ) ) ) ),
				'properties' => $properties,
			);
		}

		return $keyed;
	}

	/**
	 * Property definition.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $key Property key (dots group variants: "primary.bg").
	 * @param string $type Token type.
	 * @param string $label Label.
	 * @param string $fallback Default value or global token reference.
	 * @param array  $options Select options.
	 * @return array
	 */
	private function prop( string $key, string $type, string $label, string $fallback, array $options = array() ): array {
		return array(
			'key'     => $key,
			'type'    => $type,
			'label'   => $label,
			'default' => $fallback,
			'options' => $options,
		);
	}
}
