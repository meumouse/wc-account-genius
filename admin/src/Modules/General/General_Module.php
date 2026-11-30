<?php

namespace MeuMouse\Account_Genius\Modules\General;

use MeuMouse\Account_Genius\Auth\Registration_Phone;
use MeuMouse\Account_Genius\Frontend\Render_Mode;
use MeuMouse\Account_Genius\Modules\Abstract_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Core settings of the customer panel: how it renders, what it offers and what happens to the data
 * on uninstall (shown on the Tools screen, not in the settings form). Also edits WooCommerce's own
 * "Accounts & Privacy" settings (`option` fields: the values stay in the WooCommerce options).
 *
 * @since 3.0.0
 * @version 3.0.1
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
			'display'              => array(
				'label'       => __( 'Display', 'wc-account-genius' ),
				'description' => __( 'Where and how the customer panel appears.', 'wc-account-genius' ),
			),
			'features'             => array(
				'label'       => __( 'Panel features', 'wc-account-genius' ),
				'description' => '',
			),
			'account'              => array(
				'label'       => __( 'Account security and privacy', 'wc-account-genius' ),
				'description' => __( 'What customers can do from their profile.', 'wc-account-genius' ),
			),
			'woocommerce_accounts' => array(
				'label'       => __( 'Accounts and checkout', 'wc-account-genius' ),
				'description' => __( 'WooCommerce settings (WooCommerce → Settings → Accounts & Privacy), edited here too.', 'wc-account-genius' ),
			),
			'woocommerce_privacy'  => array(
				'label'       => __( 'Personal data', 'wc-account-genius' ),
				'description' => __( 'WooCommerce settings for erasure requests and privacy policy texts. Data retention stays in WooCommerce → Settings → Accounts & Privacy.', 'wc-account-genius' ),
			),
		);
	}

	/**
	 * Settings. `delete_data_on_uninstall` belongs to the `tools` section: the Tools screen shows it,
	 * the General settings form leaves it out.
	 *
	 * @since 3.0.0
	 * @version 3.0.1
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'           => 'render_mode',
				'type'          => 'select',
				'section'       => 'display',
				'label'         => __( 'Render mode', 'wc-account-genius' ),
				'description'   => __( 'Canvas shows the panel on its own screen. Classic keeps your theme header and footer.', 'wc-account-genius' ),
				'visibility'    => 'public',
				'default'       => Render_Mode::CANVAS,
				'options'       => array(
					Render_Mode::CANVAS  => __( 'Canvas (without theme header and footer)', 'wc-account-genius' ),
					Render_Mode::CLASSIC => __( 'Classic (inside the theme)', 'wc-account-genius' ),
				),
				'option_badges' => array(
					Render_Mode::CANVAS => __( 'Recommended', 'wc-account-genius' ),
				),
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
			...$this->woocommerce_settings(),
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

	/**
	 * WooCommerce's account settings (WooCommerce → Settings → Accounts & Privacy). Each field reads and
	 * writes the WooCommerce option itself, so both screens always agree. Account creation after
	 * checkout needs a block theme (WooCommerce hides it otherwise).
	 *
	 * @since 3.0.0
	 * @version 3.0.1
	 * @return array
	 */
	private function woocommerce_settings(): array {
		$settings = array(
			array(
				'key'         => 'wc_guest_checkout',
				'option'      => 'woocommerce_enable_guest_checkout',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Guest checkout', 'wc-account-genius' ),
				'description' => __( 'Let customers place orders without an account.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'wc_checkout_login',
				'option'      => 'woocommerce_enable_checkout_login_reminder',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Sign in during checkout', 'wc-account-genius' ),
				'description' => __( 'Show a reminder on the checkout so returning customers can sign in.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'wc_delayed_account',
				'option'      => 'woocommerce_enable_delayed_account_creation',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Create an account after checkout', 'wc-account-genius' ),
				'description' => __( 'Offer guests an account on the order confirmation page. Needs guest checkout and the Checkout block.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'wc_checkout_signup',
				'option'      => 'woocommerce_enable_signup_and_login_from_checkout',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Create an account during checkout', 'wc-account-genius' ),
				'description' => __( 'Let customers create an account while they place the order.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'wc_myaccount_registration',
				'option'      => 'woocommerce_enable_myaccount_registration',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Create an account on the My Account page', 'wc-account-genius' ),
				'description' => __( 'Shows the registration form next to the sign-in form of the customer panel.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'register_phone',
				'type'        => 'select',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Phone on registration', 'wc-account-genius' ),
				'description' => __( 'Ask for a phone number when a customer creates an account. Customers choose their country and the number is saved in international format (+5511987654321) as the account phone, which they can edit in their profile. With Sign in with WhatsApp on, this is the WhatsApp number.', 'wc-account-genius' ),
				'default'     => Registration_Phone::HIDDEN,
				'options'     => array(
					Registration_Phone::REQUIRED => __( 'Required', 'wc-account-genius' ),
					Registration_Phone::OPTIONAL => __( 'Optional', 'wc-account-genius' ),
					Registration_Phone::HIDDEN   => __( 'Do not ask', 'wc-account-genius' ),
				),
			),
			array(
				'key'         => 'wc_generate_password',
				'option'      => 'woocommerce_registration_generate_password',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Send a password setup link', 'wc-account-genius' ),
				'description' => __( 'New customers get an e-mail to choose their password instead of typing one on the form.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'wc_generate_username',
				'option'      => 'woocommerce_registration_generate_username',
				'type'        => 'toggle',
				'section'     => 'woocommerce_accounts',
				'label'       => __( 'Generate the username', 'wc-account-genius' ),
				'description' => __( 'Create the username from the e-mail address instead of asking for one.', 'wc-account-genius' ),
				'default'     => true,
			),
			array(
				'key'         => 'wc_erasure_orders',
				'option'      => 'woocommerce_erasure_request_removes_order_data',
				'type'        => 'toggle',
				'section'     => 'woocommerce_privacy',
				'label'       => __( 'Remove personal data from orders on request', 'wc-account-genius' ),
				'description' => __( 'When an erasure request is completed, orders lose the customer\'s personal data.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'wc_erasure_downloads',
				'option'      => 'woocommerce_erasure_request_removes_download_data',
				'type'        => 'toggle',
				'section'     => 'woocommerce_privacy',
				'label'       => __( 'Remove access to downloads on request', 'wc-account-genius' ),
				'description' => __( 'When an erasure request is completed, the customer\'s download permissions and logs are removed.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'wc_bulk_remove_data',
				'option'      => 'woocommerce_allow_bulk_remove_personal_data',
				'type'        => 'toggle',
				'section'     => 'woocommerce_privacy',
				'label'       => __( 'Allow removing personal data from orders in bulk', 'wc-account-genius' ),
				'description' => __( 'Adds a bulk action to the WooCommerce orders list.', 'wc-account-genius' ),
				'default'     => false,
			),
			array(
				'key'         => 'wc_registration_privacy_text',
				'option'      => 'woocommerce_registration_privacy_policy_text',
				'type'        => 'textarea',
				'section'     => 'woocommerce_privacy',
				'label'       => __( 'Registration privacy policy', 'wc-account-genius' ),
				'description' => __( 'Shown on the registration forms. [privacy_policy] becomes a link to the privacy policy page.', 'wc-account-genius' ),
				/* translators: %s: [privacy_policy] placeholder, replaced by a link to the privacy policy page. */
				'default'     => sprintf( __( 'Your personal data will be used to support your experience throughout this website, to manage access to your account, and for other purposes described in our %s.', 'wc-account-genius' ), '[privacy_policy]' ),
			),
			array(
				'key'         => 'wc_checkout_privacy_text',
				'option'      => 'woocommerce_checkout_privacy_policy_text',
				'type'        => 'textarea',
				'section'     => 'woocommerce_privacy',
				'label'       => __( 'Checkout privacy policy', 'wc-account-genius' ),
				'description' => __( 'Shown on the checkout. [privacy_policy] becomes a link to the privacy policy page.', 'wc-account-genius' ),
				/* translators: %s: [privacy_policy] placeholder, replaced by a link to the privacy policy page. */
				'default'     => sprintf( __( 'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our %s.', 'wc-account-genius' ), '[privacy_policy]' ),
			),
		);

		if ( ! wp_is_block_theme() ) {
			$settings = array_values( array_filter( $settings, fn( $field ) => 'wc_delayed_account' !== $field['key'] ) );
		}

		return $settings;
	}
}
