<?php

/**
 * Version 2 migration with a fixture of the options version 2.1 stores.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Migration\V2_Migrator;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();

$account_genius_legacy_tabs = array(
	'orders'          => array( 'id' => 'woocommerce_myaccount_orders_endpoint', 'endpoint' => 'orders', 'icon' => 'bx bx-cart', 'label' => 'Meus pedidos', 'native' => 'yes', 'priority' => '2', 'enabled' => 'yes', 'class' => '' ),
	'downloads'       => array( 'id' => 'woocommerce_myaccount_downloads_endpoint', 'endpoint' => 'downloads', 'icon' => 'bx bx-cloud-download', 'label' => 'Downloads', 'native' => 'yes', 'priority' => '1', 'enabled' => 'no', 'class' => '' ),
	'edit-address'    => array( 'endpoint' => 'edit-address', 'icon' => 'bx bx-map', 'label' => 'Meus endereços', 'native' => 'yes', 'priority' => '3', 'enabled' => 'yes' ),
	'edit-account'    => array( 'endpoint' => 'edit-account', 'icon' => 'bx bx-user', 'label' => 'Detalhes da conta', 'native' => 'yes', 'priority' => '4', 'enabled' => 'yes' ),
	'payment-methods' => array( 'endpoint' => 'payment-methods', 'icon' => 'bx bx-credit-card-alt', 'label' => 'Formas de pagamento', 'native' => 'yes', 'priority' => '5', 'enabled' => 'yes' ),
	'customer-logout' => array( 'endpoint' => 'customer-logout', 'icon' => 'bx bx-log-out', 'label' => 'Sair', 'native' => 'yes', 'priority' => '9', 'enabled' => 'yes', 'class' => 'border-bottom-0' ),
	'cursos'          => array( 'id' => 'cursos', 'label' => 'Meus cursos', 'endpoint' => 'cursos', 'icon' => 'bx bxs-graduation', 'native' => 'no', 'priority' => '6', 'enabled' => 'yes', 'redirect' => 'no', 'link' => '', 'content' => '[my_courses]' ),
	'suporte'         => array( 'id' => 'suporte', 'label' => 'Suporte', 'endpoint' => 'suporte', 'icon' => 'bx bx-no-such-icon', 'native' => 'no', 'priority' => '7', 'enabled' => 'yes', 'redirect' => 'yes', 'link' => 'https://example.test/support', 'content' => '' ),
	'subscription'    => array( 'id' => 'woocommerce_myaccount_subscriptions_endpoint', 'endpoint' => 'subscriptions', 'icon' => 'bx bx-basket', 'label' => 'Minhas assinaturas', 'native' => 'no', 'priority' => '8', 'enabled' => 'yes' ),
);

update_option( V2_Migrator::LEGACY_SETTINGS, array(
	'replace_default_template_my_account' => 'yes',
	'replace_default_notices'             => 'no',
	'primary_main_color'                  => '#ff5500',
	'enable_icons'                        => 'yes',
	'display_background_slanted'          => 'no',
	'enable_upload_avatar'                => 'no',
) );
// Version 2 called update_option( …, maybe_serialize( $tabs ) ): the option holds a serialized string.
update_option( V2_Migrator::LEGACY_TABS, maybe_serialize( $account_genius_legacy_tabs ) );
update_option( V2_Migrator::LEGACY_LICENSE_KEY, 'LEGACY-KEY-1234' );
update_option( V2_Migrator::LEGACY_LICENSE_STATUS, 'valid' );
delete_option( V2_Migrator::REPORT_OPTION );
delete_option( 'account_genius_tabs' );
delete_option( 'account_genius_appearance' );

$account_genius_migrator = $account_genius_container->get( 'migration.v2' );

account_genius_check( $account_genius_migrator->has_legacy_data(), 'version 2 data is detected' );
account_genius_check( ! $account_genius_migrator->is_done(), 'the migration has not run yet' );

wp_set_current_user( account_genius_test_user( 'administrator' ) );
$account_genius_report = $account_genius_migrator->maybe_run();
wp_set_current_user( 0 );

account_genius_check( is_array( $account_genius_report ), 'the migration runs once there is version 2 data' );
account_genius_check( $account_genius_migrator->is_done(), 'the migration is marked as done' );
account_genius_check_same( null, $account_genius_migrator->maybe_run(), 'the migration does not run twice' );

// Modules.
account_genius_check_same( false, $account_genius_container->get( 'modules' )->is_enabled( 'avatar' ), 'enable_upload_avatar → avatar module state' );

// Appearance.
$account_genius_appearance = $account_genius_container->get( 'appearance' )->get();
account_genius_check_same( '#ff5500', $account_genius_appearance['tokens']['color.primary'] ?? null, 'primary_main_color → color.primary token' );
account_genius_check_same( 'plain', $account_genius_appearance['layout']['canvas_background'] ?? null, 'display_background_slanted → canvas background' );

// Tabs.
$account_genius_tabs = $account_genius_container->get( 'tabs' )->all();
// Tabs of other modules the site may have on (reviews) are left out.
$account_genius_ids  = array_column( array_filter( $account_genius_tabs, fn( $tab ) => in_array( $tab['module'], array( '', 'subscriptions' ), true ) ), 'id' );

account_genius_check_same(
	array( 'dashboard', 'downloads', 'orders', 'edit-address', 'edit-account', 'payment-methods', 'cursos', 'suporte', 'subscriptions', 'customer-logout' ),
	$account_genius_ids,
	'tabs keep the version 2 priority order, after the dashboard'
);

$account_genius_by_id = array_column( $account_genius_tabs, null, 'id' );

account_genius_check_same( 'Meus pedidos', $account_genius_by_id['orders']['label'] ?? null, 'labels are kept' );
account_genius_check_same( false, $account_genius_by_id['downloads']['enabled'] ?? null, 'disabled native tabs stay disabled' );
account_genius_check_same( 'cart', $account_genius_by_id['orders']['icon']['name'] ?? null, 'icons map to Boxicons 3' );
account_genius_check_same( 'arrow-in-down-square-half', $account_genius_by_id['downloads']['icon']['name'] ?? null, 'renamed icons map through the alias list' );
account_genius_check_same( 'content', $account_genius_by_id['cursos']['type'] ?? null, 'custom tabs with content become content tabs' );
account_genius_check_same( '[my_courses]', $account_genius_by_id['cursos']['content'] ?? null, 'content tab shortcodes are kept' );
account_genius_check_same( 'link', $account_genius_by_id['suporte']['type'] ?? null, 'redirect tabs become link tabs' );
account_genius_check_same( 'https://example.test/support', $account_genius_by_id['suporte']['url'] ?? null, 'link tabs keep their URL' );
account_genius_check_same( 'bx bx-no-such-icon', $account_genius_by_id['suporte']['legacy_icon'] ?? null, 'unmapped icons keep the version 2 class for review' );
account_genius_check_same( 'endpoint', $account_genius_by_id['subscriptions']['type'] ?? null, 'the subscriptions tab becomes an endpoint tab' );
account_genius_check_same( array( 'bx bx-no-such-icon' ), $account_genius_report['unmapped_icons'] ?? null, 'the report lists unmapped icons' );

// The admin notice follows the tabs: once the icon is reviewed (legacy_icon gone), nothing is left to review.
$account_genius_admin_id = account_genius_test_user( 'administrator' );
$account_genius_boot     = account_genius_rest( 'GET', '/admin/bootstrap', array(), $account_genius_admin_id )->get_data();
account_genius_check_same( array( 'bx bx-no-such-icon' ), $account_genius_boot['migration']['unmapped_icons'] ?? null, 'the bootstrap lists the icons still to review' );

$account_genius_reviewed = array_map(
	function ( array $tab ) {
		unset( $tab['legacy_icon'] );

		return $tab;
	},
	$account_genius_tabs
);
$account_genius_container->get( 'tabs' )->save( $account_genius_reviewed );
$account_genius_boot = account_genius_rest( 'GET', '/admin/bootstrap', array(), $account_genius_admin_id )->get_data();
account_genius_check_same( array(), $account_genius_boot['migration']['unmapped_icons'] ?? null, 'reviewed icons leave the bootstrap list' );
account_genius_check_same( array( 'bx bx-no-such-icon' ), get_option( V2_Migrator::REPORT_OPTION )['unmapped_icons'] ?? null, 'the stored report is left as it was' );

// License.
account_genius_check_same( true, $account_genius_report['license'] ?? null, 'a valid version 2 key is queued for MDS activation' );
account_genius_check_same( 'LEGACY-KEY-1234', get_option( 'account_genius_legacy_license_key' ), 'the key waits for the activation event' );
account_genius_check( false !== wp_next_scheduled( V2_Migrator::LICENSE_EVENT ), 'the activation event is scheduled' );

// Version 2 options stay for rollbacks.
account_genius_check( false !== get_option( V2_Migrator::LEGACY_SETTINGS, false ), 'version 2 options are kept' );
