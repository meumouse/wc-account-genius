<?php

/**
 * License: MDS configuration, summary, masking and the REST answers without an integration.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Core\License;

defined( 'ABSPATH' ) || exit;

$account_genius_license = account_genius()->container()->get( 'license' );
$account_genius_summary = $account_genius_license->summary();

account_genius_check_same( 'wc-account-genius', License::PRODUCT_SLUG, 'the MDS product slug is stable' );
account_genius_check_same( $account_genius_license->is_configured(), $account_genius_summary['configured'], 'the summary says whether the product keys are configured' );
account_genius_check_same( '', License::mask( '' ), 'an empty key masks to an empty string' );
account_genius_check_same( '••••••••5678', License::mask( 'ABCD-1234-5678' ), 'keys keep their last four characters' );

if ( ! $account_genius_license->is_available() ) {
	$account_genius_admin = account_genius_test_user( 'administrator' );
	$account_genius_res   = account_genius_rest( 'POST', '/admin/license/activate', array( 'key' => 'TEST-KEY' ), $account_genius_admin );

	account_genius_check_same( 424, $account_genius_res->get_status(), 'activation answers 424 while licensing is unavailable' );
	account_genius_check_same( 'unavailable', $account_genius_summary['notice']['code'] ?? null, 'the notice says licensing is unavailable' );
} else {
	account_genius_check( true, 'licensing is available (activation checked manually against MDS)' );
}

$account_genius_admin = account_genius_test_user( 'administrator' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/license/activate', array(), $account_genius_admin )->get_status(), 'activation requires a key' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/admin/license/rollback', array( 'version' => 'latest' ), $account_genius_admin )->get_status(), 'rollback requires a version number' );

// Version 2 license: the active key in the 2.x options is activated on MDS, once per outcome.
$account_genius_fake = new class( account_genius()->container()->get( 'logger' ) ) extends License {
	public array $sent = array();
	public mixed $answer = array();
	public bool $keyed = false;

	public function is_available(): bool {
		return true;
	}

	public function has_key(): bool {
		return $this->keyed;
	}

	public function activate( string $key ): array|WP_Error {
		$this->sent[] = $key;

		return $this->answer;
	}
};

$account_genius_reset_legacy = static function (): void {
	foreach ( array( 'wc_account_genius_license_key', 'wc_account_genius_license_status', 'account_genius_alternative_license', License::LEGACY_QUEUE_OPTION, License::LEGACY_STATE_OPTION ) as $account_genius_option ) {
		delete_option( $account_genius_option );
	}
};

$account_genius_reset_legacy();
account_genius_check_same( null, $account_genius_fake->activate_legacy_key(), 'nothing is tried without a version 2 key' );

update_option( 'wc_account_genius_license_key', 'V2-KEY-0001' );
update_option( 'wc_account_genius_license_status', 'invalid' );
account_genius_check_same( '', $account_genius_fake->legacy_key(), 'an invalid version 2 license is not carried over' );

update_option( 'wc_account_genius_license_status', 'valid' );
account_genius_check_same( 'V2-KEY-0001', $account_genius_fake->legacy_key(), 'the active version 2 key is read from its option' );

delete_option( 'wc_account_genius_license_status' );
update_option( 'account_genius_alternative_license', 'active' );
account_genius_check_same( 'V2-KEY-0001', $account_genius_fake->legacy_key(), 'a license file activation counts as active' );

$account_genius_fake->answer = new WP_Error( 'account_genius_upstream_error', 'timeout', array( 'status' => 502 ) );
account_genius_check_same( 'failed', $account_genius_fake->activate_legacy_key(), 'an unreachable server is a failure' );
account_genius_check_same( null, $account_genius_fake->activate_legacy_key(), 'a failure waits before the next attempt' );
account_genius_check_same( true, $account_genius_fake->legacy_migration()['retries'] ?? null, 'the screen says the failure is retried' );

$account_genius_fake->answer = array( 'active' => true );
account_genius_check_same( 'activated', $account_genius_fake->activate_legacy_key( true ), '"Try again" activates the key now' );
account_genius_check_same( array( 'V2-KEY-0001', 'V2-KEY-0001' ), $account_genius_fake->sent, 'the version 2 key is what MDS receives' );
account_genius_check_same( 2, get_option( License::LEGACY_STATE_OPTION )['attempts'] ?? null, 'attempts are counted' );
account_genius_check( false === strpos( (string) wp_json_encode( get_option( License::LEGACY_STATE_OPTION ) ), 'V2-KEY' ), 'the outcome keeps a hash, not the key' );
account_genius_check_same( null, $account_genius_fake->activate_legacy_key(), 'an activated key is not sent again, so a later deactivation sticks' );
account_genius_check_same( 'V2-KEY-0001', get_option( 'wc_account_genius_license_key' ), 'the version 2 options are left untouched' );

$account_genius_reset_legacy();
update_option( License::LEGACY_QUEUE_OPTION, 'V2-KEY-0002' );
$account_genius_fake->answer = new WP_Error( 'account_genius_license_invalid', 'Unknown key', array( 'status' => 422 ) );
account_genius_check_same( 'refused', $account_genius_fake->activate_legacy_key(), 'the key the migrator queued is tried and a refusal is final' );
account_genius_check_same( false, get_option( License::LEGACY_QUEUE_OPTION, false ), 'a refused key leaves the queue' );
account_genius_check_same( 'Unknown key', $account_genius_fake->legacy_migration()['message'] ?? null, 'the screen gets the server message' );

$account_genius_reset_legacy();
update_option( 'wc_account_genius_license_key', 'V2-KEY-0003' );
update_option( 'wc_account_genius_license_status', 'valid' );
$account_genius_fake->keyed = true;
$account_genius_fake->sent  = array();
account_genius_check_same( 'skipped', $account_genius_fake->activate_legacy_key(), 'a site with a version 3 key keeps it' );
$account_genius_fake->keyed = false;
account_genius_check_same( null, $account_genius_fake->activate_legacy_key(), 'and the set-aside version 2 key is not tried later' );
account_genius_check_same( array(), $account_genius_fake->sent, 'nothing was sent for it' );
account_genius_check_same( null, $account_genius_fake->legacy_migration(), 'a set-aside key says nothing on the screen' );

$account_genius_reset_legacy();
