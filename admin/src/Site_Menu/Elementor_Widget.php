<?php

namespace MeuMouse\Account_Genius\Site_Menu;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor widget of the site account menu: the controls are the shortcode attributes
 * (Account_Menu::defaults()), the output is the same markup. Loaded only from the
 * `elementor/widgets/register` hook, when Elementor's base class exists.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Site_Menu
 * @author MeuMouse.com
 */
class Elementor_Widget extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function get_name() {
		return 'account_genius_menu';
	}

	/**
	 * Widget title.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function get_title() {
		return __( 'Account menu', 'wc-account-genius' );
	}

	/**
	 * Widget icon (Elementor icon font).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-person';
	}

	/**
	 * Panel categories.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'account', 'my account', 'login', 'user', 'customer', 'menu', 'woocommerce' );
	}

	/**
	 * Stylesheets the widget needs (Elementor loads them in the editor preview too).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return account_genius()->container()->get( 'site_menu' )->style_handles();
	}

	/**
	 * Scripts the widget needs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return account_genius()->container()->get( 'site_menu' )->style_handles() ? array( Account_Menu::HANDLE ) : array();
	}

	/**
	 * The markup depends on who is signed in: never cache it.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	protected function register_controls(): void {
		$yes_no = fn( string $label, string $fallback = 'yes' ) => array(
			'label'        => $label,
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => $fallback,
		);

		$this->start_controls_section( 'content', array( 'label' => __( 'Menu', 'wc-account-genius' ) ) );

		$this->add_control( 'items', array(
			'label'       => __( 'Items', 'wc-account-genius' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'options'     => $this->item_options(),
			'default'     => array(),
			'description' => __( 'Empty: the items chosen in Account Genius → Navigation → Account menu.', 'wc-account-genius' ),
			'label_block' => true,
		) );

		$this->add_control( 'icons', $yes_no( __( 'Item icons', 'wc-account-genius' ) ) );
		$this->add_control( 'counts', $yes_no( __( 'Counters (orders, downloads…)', 'wc-account-genius' ) ) );
		$this->add_control( 'header', $yes_no( __( 'Name and e-mail at the top', 'wc-account-genius' ) ) );

		$this->add_control( 'align', array(
			'label'   => __( 'Menu alignment', 'wc-account-genius' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'end',
			'options' => array(
				'end'   => __( 'Right edge of the button', 'wc-account-genius' ),
				'start' => __( 'Left edge of the button', 'wc-account-genius' ),
			),
		) );

		$this->add_control( 'theme', array(
			'label'   => __( 'Menu colors', 'wc-account-genius' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'light',
			'options' => array(
				'light' => __( 'Light', 'wc-account-genius' ),
				'dark'  => __( 'Dark', 'wc-account-genius' ),
				'auto'  => __( 'Follow the device', 'wc-account-genius' ),
			),
		) );

		$this->end_controls_section();

		$this->start_controls_section( 'button', array( 'label' => __( 'Button', 'wc-account-genius' ) ) );

		$this->add_control( 'avatar', $yes_no( __( 'Avatar', 'wc-account-genius' ) ) );

		$this->add_control( 'avatar_size', array(
			'label'     => __( 'Avatar size', 'wc-account-genius' ),
			'type'      => Controls_Manager::NUMBER,
			'min'       => 24,
			'max'       => 96,
			'default'   => 40,
			'condition' => array( 'avatar' => 'yes' ),
		) );

		$this->add_control( 'name', $yes_no( __( 'First name', 'wc-account-genius' ) ) );
		$this->add_control( 'greeting', array_merge( $yes_no( __( '"Hello," above the name', 'wc-account-genius' ) ), array( 'condition' => array( 'name' => 'yes' ) ) ) );

		$this->end_controls_section();

		$this->start_controls_section( 'visitors', array( 'label' => __( 'Visitors', 'wc-account-genius' ) ) );

		$this->add_control( 'guest', array(
			'label'   => __( 'For visitors', 'wc-account-genius' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'menu',
			'options' => array(
				'menu'   => __( 'Menu: sign in and create account', 'wc-account-genius' ),
				'link'   => __( 'Link to the sign-in page', 'wc-account-genius' ),
				'hidden' => __( 'Hidden', 'wc-account-genius' ),
			),
		) );

		$this->add_control( 'preview_guest', array(
			'label'        => __( 'Preview as a visitor', 'wc-account-genius' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
			'description'  => __( 'Editor only: the site shows each person their own state.', 'wc-account-genius' ),
			'condition'    => array( 'guest!' => 'hidden' ),
		) );

		$this->end_controls_section();

		$this->start_controls_section( 'style', array(
			'label' => __( 'Button', 'wc-account-genius' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		// On the widget root: the button inherits its color and font, while the scoped reset (id
		// specificity) would beat a rule on the button itself. The menu keeps its token colors.
		$this->add_control( 'text_color', array(
			'label'     => __( 'Text color', 'wc-account-genius' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .ag-site-menu' => 'color: {{VALUE}};' ),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .ag-site-menu',
		) );

		$this->end_controls_section();
	}

	/**
	 * Render on the site and in the editor preview.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$atts     = array();

		foreach ( array_keys( Account_Menu::defaults() ) as $key ) {
			if ( array_key_exists( $key, $settings ) ) {
				$atts[ $key ] = is_array( $settings[ $key ] ) ? $settings[ $key ] : ( '' === $settings[ $key ] && 'items' !== $key && 'class' !== $key ? 'no' : $settings[ $key ] );
			}
		}

		$editor = class_exists( '\Elementor\Plugin' ) && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() );
		$guest  = $editor && 'yes' === ( $settings['preview_guest'] ?? '' );

		echo account_genius()->container()->get( 'site_menu' )->render( $atts, $guest ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template escapes its output.
	}

	/**
	 * Items the merchant may pick: the navigation tabs (not group titles).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string> Item id => label.
	 */
	private function item_options(): array {
		$options = array();

		foreach ( account_genius()->container()->get( 'tabs' )->all() as $tab ) {
			if ( 'heading' !== ( $tab['type'] ?? '' ) ) {
				$options[ (string) $tab['id'] ] = wp_strip_all_tags( (string) $tab['label'] );
			}
		}

		return $options;
	}
}
