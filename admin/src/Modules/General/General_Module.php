<?php

namespace MeuMouse\Account_Genius\Modules\General;

use MeuMouse\Account_Genius\Frontend\Render_Mode;
use MeuMouse\Account_Genius\Modules\Abstract_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Core settings of the customer panel: whether it replaces My Account, how it renders and what
 * happens to the data on uninstall (shown on the Tools screen, not in the settings form).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\General
 * @author MeuMouse.com
 */
class General_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'general';

	/**
	 * Id.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function id(): string {
		return self::ID;
	}

	/**
	 * Label.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function label(): string {
		return __( 'General', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'How the customer panel replaces the My Account page.', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'cog';
	}

	/**
	 * Always on.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Sections.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function sections(): array {
		return array(
			'display'    => array(
				'label'       => __( 'Display', 'wc-account-genius' ),
				'description' => __( 'Where and how the customer panel appears.', 'wc-account-genius' ),
			),
			'navigation' => array(
				'label'       => __( 'Navigation', 'wc-account-genius' ),
				'description' => '',
			),
			'features'   => array(
				'label'       => __( 'Panel features', 'wc-account-genius' ),
				'description' => '',
			),
			'account'    => array(
				'label'       => __( 'Account security and privacy', 'wc-account-genius' ),
				'description' => __( 'What customers can do from their profile.', 'wc-account-genius' ),
			),
		);
	}

	/**
	 * Settings. `delete_data_on_uninstall` belongs to the `tools` section: the Tools screen shows it,
	 * the General settings form leaves it out.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'         => 'enable_panel',
				'type'        => 'toggle',
				'section'     => 'display',
				'label'       => __( 'Replace the My Account page', 'wc-account-genius' ),
				'description' => __( 'Show the Account Genius panel instead of the WooCommerce templates.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'render_mode',
				'type'        => 'select',
				'section'     => 'display',
				'label'       => __( 'Render mode', 'wc-account-genius' ),
				'description' => __( 'Classic keeps your theme header and footer. Canvas shows the panel on its own screen.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => Render_Mode::CLASSIC,
				'options'     => array(
					Render_Mode::CLASSIC => __( 'Classic (inside the theme)', 'wc-account-genius' ),
					Render_Mode::CANVAS  => __( 'Canvas (without theme header and footer)', 'wc-account-genius' ),
				),
				'depends_on'  => array( 'enable_panel' => true ),
			),
			array(
				'key'         => 'full_width',
				'type'        => 'toggle',
				'section'     => 'display',
				'label'       => __( 'Full width', 'wc-account-genius' ),
				'description' => __( 'In Classic mode, let the panel use the full width of the page instead of the theme content column.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => false,
				'depends_on'  => array( 'render_mode' => Render_Mode::CLASSIC ),
			),
			array(
				'key'        => 'show_nav_icons',
				'type'       => 'toggle',
				'section'    => 'navigation',
				'label'      => __( 'Show icons in the navigation', 'wc-account-genius' ),
				'visibility' => 'public',
				'default'    => true,
			),
			array(
				'key'         => 'notifications',
				'type'        => 'toggle',
				'section'     => 'features',
				'label'       => __( 'Notifications', 'wc-account-genius' ),
				'description' => __( 'Tell customers when an order changes status or the store adds a note to it (the bell in the top bar).', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => true,
			),
			array(
				'key'         => 'search',
				'type'        => 'toggle',
				'section'     => 'features',
				'label'       => __( 'Search', 'wc-account-genius' ),
				'description' => __( 'A search box (Ctrl K) that finds pages, orders and downloads.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => true,
			),
			array(
				'key'         => 'show_sessions',
				'type'        => 'toggle',
				'section'     => 'account',
				'label'       => __( 'Show signed-in devices', 'wc-account-genius' ),
				'description' => __( 'Customers see where their account is signed in and can sign out of the other devices.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => true,
			),
			array(
				'key'         => 'privacy_export',
				'type'        => 'toggle',
				'section'     => 'account',
				'label'       => __( 'Let customers request a copy of their data', 'wc-account-genius' ),
				'description' => __( 'Creates an export request in Tools → Export Personal Data after the customer confirms by e-mail.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => true,
			),
			array(
				'key'         => 'privacy_erasure',
				'type'        => 'toggle',
				'section'     => 'account',
				'label'       => __( 'Let customers request the deletion of their data', 'wc-account-genius' ),
				'description' => __( 'Creates an erasure request in Tools → Erase Personal Data. Nothing is deleted until you complete it.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => false,
			),
			array(
				'key'         => 'delete_data_on_uninstall',
				'type'        => 'toggle',
				'section'     => 'tools',
				'label'       => __( 'Delete data on uninstall', 'wc-account-genius' ),
				'description' => __( 'Remove every Account Genius setting, tab and uploaded icon when the plugin is deleted.', 'wc-account-genius' ),
				'default'     => false,
			),
		);
	}
}
