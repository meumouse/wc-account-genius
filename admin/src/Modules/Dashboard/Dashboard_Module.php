<?php

namespace MeuMouse\Account_Genius\Modules\Dashboard;

use MeuMouse\Account_Genius\Modules\Abstract_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Content of the customer dashboard: welcome texts, recent orders and shortcuts. Which widgets show,
 * and in what order, is a layout option of the appearance.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Dashboard
 * @author MeuMouse.com
 */
class Dashboard_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'dashboard';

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
		return __( 'Dashboard', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'What customers see when they open their account.', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'grid';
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
	 * Settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'         => 'welcome_title',
				'type'        => 'text',
				'label'       => __( 'Welcome title', 'wc-account-genius' ),
				'description' => __( 'Use {name} for the customer first name. Empty: "Hello, {name}".', 'wc-account-genius' ),
				'visibility'  => 'public',
				'default'     => '',
				'placeholder' => __( 'Hello, {name}', 'wc-account-genius' ),
			),
			array(
				'key'        => 'welcome_text',
				'type'       => 'textarea',
				'label'      => __( 'Welcome message', 'wc-account-genius' ),
				'visibility' => 'public',
				'default'    => '',
			),
			array(
				'key'        => 'recent_orders',
				'type'       => 'number',
				'label'      => __( 'Recent orders shown', 'wc-account-genius' ),
				'visibility' => 'public',
				'default'    => 3,
				'min'        => 1,
				'max'        => 10,
				'integer'    => true,
			),
			array(
				'key'         => 'shortcuts',
				'type'        => 'repeater',
				'label'       => __( 'Shortcuts', 'wc-account-genius' ),
				'description' => __( 'Buttons shown in the shortcuts widget. Empty: the first navigation tabs.', 'wc-account-genius' ),
				'visibility'  => 'public',
				'item_label'  => __( 'Shortcut', 'wc-account-genius' ),
				'max_items'   => 8,
				'fields'      => array(
					array(
						'key'      => 'label',
						'type'     => 'text',
						'label'    => __( 'Label', 'wc-account-genius' ),
						'required' => true,
					),
					array(
						'key'      => 'url',
						'type'     => 'url',
						'label'    => __( 'Link', 'wc-account-genius' ),
						'required' => true,
					),
					array(
						'key'   => 'icon',
						'type'  => 'icon',
						'label' => __( 'Icon', 'wc-account-genius' ),
					),
				),
			),
		);
	}
}
