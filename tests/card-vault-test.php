<?php

/**
 * Card vault (module card_vault): the merchant's terms, setup and commit, unlock with attempt limits,
 * the vault session that writes need, card validation, password change, reset and the personal
 * data tools. The browser's cryptography is played by random bytes of the right sizes: the server
 * only checks shapes and the verifier.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Modules\Card_Vault\Card_Vault_Module;
use MeuMouse\Account_Genius\Modules\Card_Vault\Config_Writer;
use MeuMouse\Account_Genius\Modules\Card_Vault\Vault_Repository;

defined( 'ABSPATH' ) || exit;

$account_genius_container = account_genius()->container();
$account_genius_settings  = $account_genius_container->get( 'settings' );

account_genius_check_same( true, $account_genius_container->get( 'modules' )->set_enabled( Card_Vault_Module::ID, true ), 'the module turns on' );

$account_genius_container->get( 'modules' )->all()[ Card_Vault_Module::ID ]->boot();

// Rebuild the REST server so the routes of the module (on only now) are registered.
$GLOBALS['wp_rest_server'] = null; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress's REST server, rebuilt on purpose.

$account_genius_vault    = $account_genius_container->get( 'card_vault' );
$account_genius_customer = account_genius_test_user( 'customer' );
$account_genius_other    = account_genius_test_user( 'subscriber' );
$account_genius_b64      = fn( int $length ) => base64_encode( random_bytes( $length ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- test key material.
$account_genius_sealed   = fn( int $length = 80 ) => array( 'iv' => $account_genius_b64( 12 ), 'data' => $account_genius_b64( $length ) );

delete_user_meta( $account_genius_customer, Vault_Repository::META );
delete_user_meta( $account_genius_other, Vault_Repository::META );
account_genius_test_clear_rate_limits();

$account_genius_settings->save( Card_Vault_Module::ID, array( 'acknowledged' => false ) );

account_genius_check( ! $account_genius_vault->is_ready(), 'customers don\'t get the vault before the merchant accepts the terms' );
account_genius_check_same( 503, account_genius_rest( 'POST', '/customer/card-vault/setup', array( 'auth_hash' => $account_genius_b64( 32 ), 'salt' => $account_genius_b64( 16 ), 'iterations' => 600000 ), $account_genius_customer )->get_status(), 'setup is refused while the vault is off' );

$account_genius_settings->save( Card_Vault_Module::ID, array( 'acknowledged' => true, 'max_cards' => 2, 'brands' => array(), 'notify_email' => false ) );

// HTTPS is required outside local environments.
if ( ! is_ssl() && 'local' !== wp_get_environment_type() ) {
	$_SERVER['HTTPS'] = 'on';
}

account_genius_check( $account_genius_vault->is_ready(), 'the vault is ready once the terms are accepted', $account_genius_vault->unavailable_reason() );

// Guests can't reach it.
account_genius_check_same( 401, account_genius_rest( 'GET', '/customer/card-vault' )->get_status(), 'guests are refused' );

$account_genius_state = account_genius_rest( 'GET', '/customer/card-vault', array(), $account_genius_customer )->get_data();

account_genius_check_same( false, $account_genius_state['configured'] ?? null, 'a new customer has no vault' );

// Setup: weak parameters are refused, then the share comes back once.
$account_genius_auth = $account_genius_b64( 32 );
$account_genius_salt = $account_genius_b64( 16 );

account_genius_check_same( 400, account_genius_rest( 'POST', '/customer/card-vault/setup', array( 'auth_hash' => $account_genius_auth, 'salt' => $account_genius_salt, 'iterations' => 1000 ), $account_genius_customer )->get_status(), 'too few PBKDF2 iterations are refused' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/customer/card-vault/setup', array( 'auth_hash' => 'short', 'salt' => $account_genius_salt, 'iterations' => 600000 ), $account_genius_customer )->get_status(), 'a malformed auth hash is refused' );

$account_genius_setup = account_genius_rest( 'POST', '/customer/card-vault/setup', array( 'auth_hash' => $account_genius_auth, 'salt' => $account_genius_salt, 'iterations' => 600000 ), $account_genius_customer );
$account_genius_share = (string) ( $account_genius_setup->get_data()['server_share'] ?? '' );

account_genius_check_same( 200, $account_genius_setup->get_status(), 'setup works', $account_genius_setup->get_data() );
$account_genius_share_raw = (string) base64_decode( $account_genius_share, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- test key material.

account_genius_check_same( 32, strlen( $account_genius_share_raw ), 'the server share has 32 bytes' );

$account_genius_stored = get_user_meta( $account_genius_customer, Vault_Repository::META, true );

account_genius_check( ! str_contains( wp_json_encode( $account_genius_stored ), $account_genius_auth ), 'the auth hash is not stored' );
account_genius_check( ! str_contains( wp_json_encode( $account_genius_stored ), $account_genius_share ), 'the share is stored encrypted' );

account_genius_test_clear_rate_limits();

$account_genius_wrapped = $account_genius_sealed( 48 );

account_genius_check_same( 400, account_genius_rest( 'POST', '/customer/card-vault/setup/commit', array( 'auth_hash' => $account_genius_b64( 32 ), 'wrapped_dek' => $account_genius_wrapped ), $account_genius_customer )->get_status(), 'commit needs the same password' );

$account_genius_commit  = account_genius_rest( 'POST', '/customer/card-vault/setup/commit', array( 'auth_hash' => $account_genius_auth, 'wrapped_dek' => $account_genius_wrapped ), $account_genius_customer )->get_data();
$account_genius_session = (string) ( $account_genius_commit['session']['token'] ?? '' );

account_genius_check_same( true, $account_genius_commit['configured'] ?? null, 'commit confirms the vault' );
account_genius_check( '' !== $account_genius_session, 'commit opens a vault session' );
account_genius_check_same( 409, account_genius_rest( 'POST', '/customer/card-vault/setup', array( 'auth_hash' => $account_genius_auth, 'salt' => $account_genius_salt, 'iterations' => 600000 ), $account_genius_customer )->get_status(), 'a second vault can\'t replace the first' );

account_genius_test_clear_rate_limits();

// Cards: the session is required, the shape is checked, the count is capped.
$account_genius_card = fn( array $over = array() ) => array_merge( array(
	'session'   => $account_genius_session,
	'id'        => wp_generate_uuid4(),
	'sealed'    => $account_genius_sealed(),
	'brand'     => 'visa',
	'last4'     => '4242',
	'exp_month' => 12,
	'exp_year'  => (int) gmdate( 'Y' ) + 2,
	'nickname'  => 'Personal <b>',
), $over );

account_genius_check_same( 401, account_genius_rest( 'POST', '/customer/card-vault/cards', $account_genius_card( array( 'session' => 'x.y.z' ) ), $account_genius_customer )->get_status(), 'writes need a vault session' );
account_genius_check_same( false, $account_genius_container->get( 'card_vault.crypto' )->session_valid( $account_genius_session, $account_genius_other ), 'a session belongs to its customer' );
account_genius_check_same( 400, account_genius_rest( 'POST', '/customer/card-vault/cards', $account_genius_card( array( 'last4' => '42a2' ) ), $account_genius_customer )->get_status(), 'malformed last digits are refused' );
account_genius_check_same( 422, account_genius_rest( 'POST', '/customer/card-vault/cards', $account_genius_card( array( 'exp_month' => 1, 'exp_year' => 2001 ) ), $account_genius_customer )->get_status(), 'expired cards are refused' );

$account_genius_added = account_genius_rest( 'POST', '/customer/card-vault/cards', $account_genius_card(), $account_genius_customer );
$account_genius_cards = $account_genius_added->get_data()['cards'] ?? array();
$account_genius_id    = (string) ( $account_genius_cards[0]['id'] ?? '' );

account_genius_check_same( 200, $account_genius_added->get_status(), 'a card is saved', $account_genius_added->get_data() );
account_genius_check_same( 'Personal', $account_genius_cards[0]['nickname'] ?? null, 'nicknames are sanitized' );
account_genius_check_same( false, $account_genius_cards[0]['expired'] ?? null, 'the card is not expired' );

account_genius_rest( 'POST', '/customer/card-vault/cards', $account_genius_card( array( 'brand' => 'Something' ) ), $account_genius_customer );

account_genius_check_same( 'other', account_genius_rest( 'GET', '/customer/card-vault', array(), $account_genius_customer )->get_data()['cards'][1]['brand'] ?? null, 'unknown brands are stored as other' );
account_genius_check_same( 422, account_genius_rest( 'POST', '/customer/card-vault/cards', $account_genius_card(), $account_genius_customer )->get_status(), 'the card limit is enforced' );

$account_genius_renamed = account_genius_rest( 'PATCH', '/customer/card-vault/cards/' . $account_genius_id, array( 'session' => $account_genius_session, 'nickname' => 'Work' ), $account_genius_customer )->get_data();

account_genius_check_same( 'Work', wp_list_pluck( $account_genius_renamed['cards'] ?? array(), 'nickname', 'id' )[ $account_genius_id ] ?? null, 'a card can be renamed' );

$account_genius_used = account_genius_rest( 'POST', '/customer/card-vault/cards/' . $account_genius_id . '/used', array( 'session' => $account_genius_session ), $account_genius_customer )->get_data();

account_genius_check_same( $account_genius_id, $account_genius_used['cards'][0]['id'] ?? null, 'the card used last comes first' );

account_genius_test_clear_rate_limits();

// Unlock: right password releases the share; wrong ones count and lock.
$account_genius_unlock = account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_auth ), $account_genius_customer )->get_data();

account_genius_check_same( $account_genius_share, $account_genius_unlock['server_share'] ?? null, 'unlock releases the same share' );
account_genius_check_same( $account_genius_wrapped, $account_genius_unlock['wrapped_dek'] ?? null, 'unlock returns the wrapped key' );

for ( $account_genius_i = 1; $account_genius_i <= 4; $account_genius_i++ ) {
	$account_genius_wrong = account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_b64( 32 ) ), $account_genius_customer );
}

account_genius_check_same( 403, $account_genius_wrong->get_status(), 'a wrong password is refused' );
account_genius_check_same( 1, $account_genius_wrong->get_data()['data']['remaining'] ?? null, 'it says how many attempts are left' );

$account_genius_locked = account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_b64( 32 ) ), $account_genius_customer );

account_genius_check_same( 423, $account_genius_locked->get_status(), 'five wrong passwords lock the vault' );
account_genius_check_same( 423, account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_auth ), $account_genius_customer )->get_status(), 'even the right password waits while locked' );

$account_genius_raw                 = get_user_meta( $account_genius_customer, Vault_Repository::META, true );
$account_genius_raw['locked_until'] = 0;
update_user_meta( $account_genius_customer, Vault_Repository::META, $account_genius_raw );

account_genius_check_same( 200, account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_auth ), $account_genius_customer )->get_status(), 'the right password works after the lock' );
account_genius_check_same( 0, (int) ( get_user_meta( $account_genius_customer, Vault_Repository::META, true )['failures'] ?? -1 ), 'a right password clears the failures' );

account_genius_test_clear_rate_limits();

// Password change: same vault key, new verifier.
$account_genius_new_auth = $account_genius_b64( 32 );
$account_genius_changed  = account_genius_rest( 'POST', '/customer/card-vault/password', array(
	'session'       => $account_genius_session,
	'auth_hash'     => $account_genius_auth,
	'new_auth_hash' => $account_genius_new_auth,
	'salt'          => $account_genius_b64( 16 ),
	'iterations'    => 600000,
	'wrapped_dek'   => $account_genius_sealed( 48 ),
), $account_genius_customer );

account_genius_check_same( 200, $account_genius_changed->get_status(), 'the vault password changes', $account_genius_changed->get_data() );
account_genius_check_same( 403, account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_auth ), $account_genius_customer )->get_status(), 'the old password stops working' );
account_genius_check_same( 200, account_genius_rest( 'POST', '/customer/card-vault/unlock', array( 'auth_hash' => $account_genius_new_auth ), $account_genius_customer )->get_status(), 'the new one works' );
account_genius_check_same( 2, count( account_genius_rest( 'GET', '/customer/card-vault', array(), $account_genius_customer )->get_data()['cards'] ?? array() ), 'the cards stay' );

// Personal data: metadata exported, vault erased.
$account_genius_email  = get_userdata( $account_genius_customer )->user_email;
$account_genius_export = $account_genius_vault->export_personal_data( $account_genius_email );

account_genius_check_same( 2, count( $account_genius_export['data'] ), 'the exporter lists the cards' );
account_genius_check( ! str_contains( wp_json_encode( $account_genius_export ), 'sealed' ), 'ciphertexts are not exported' );

account_genius_test_clear_rate_limits();

// Reset: needs the account password (or the e-mailed code).
account_genius_check_same( 403, account_genius_rest( 'DELETE', '/customer/card-vault', array( 'password' => 'wrong' ), $account_genius_customer )->get_status(), 'reset refuses a wrong account password' );
account_genius_check_same( 403, account_genius_rest( 'DELETE', '/customer/card-vault', array( 'code' => '123456' ), $account_genius_customer )->get_status(), 'reset refuses a code that was never sent' );

wp_set_password( 'Vault-test-1!', $account_genius_customer );

$account_genius_reset = account_genius_rest( 'DELETE', '/customer/card-vault', array( 'password' => 'Vault-test-1!' ), $account_genius_customer );

account_genius_check_same( false, $account_genius_reset->get_data()['configured'] ?? null, 'reset deletes the vault', $account_genius_reset->get_data() );
account_genius_check_same( '', get_user_meta( $account_genius_customer, Vault_Repository::META, true ), 'nothing is left in the user meta' );

// Erasure of a vault.
update_user_meta( $account_genius_customer, Vault_Repository::META, $account_genius_raw );

account_genius_check_same( true, $account_genius_vault->erase_personal_data( $account_genius_email )['items_removed'], 'the eraser removes the vault' );

delete_user_meta( $account_genius_customer, Vault_Repository::META );
delete_user_meta( $account_genius_other, Vault_Repository::META );

// The key's move to wp-config.php, on temporary copies only (the site's wp-config.php is never
// touched here: maybe_write() runs from wp-admin).
$account_genius_writer  = $account_genius_container->get( 'card_vault.config' );
$account_genius_key     = $account_genius_container->get( 'card_vault.crypto' )->config_value();
$account_genius_config  = "<?php
define( 'DB_NAME', 'shop' );

/* Add any custom values between this line and the \"stop editing\" line. */

/* That's all, stop editing! Happy publishing. */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
";
$account_genius_temp    = trailingslashit( get_temp_dir() ) . 'ag-wp-config-' . wp_generate_password( 6, false ) . '.php';
$account_genius_line    = Config_Writer::line( $account_genius_key );

file_put_contents( $account_genius_temp, $account_genius_config ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary test file.

account_genius_check_same( 44, strlen( $account_genius_key ), 'the key for wp-config.php is the vault key in base64' );
account_genius_check_same( true, $account_genius_writer->write( $account_genius_key, $account_genius_temp ), 'the constant is written', file_get_contents( $account_genius_temp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- temporary test file.

$account_genius_written = (string) file_get_contents( $account_genius_temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- temporary test file.

account_genius_check( strpos( $account_genius_written, $account_genius_line ) < strpos( $account_genius_written, "/* That's all" ), 'it goes above the "stop editing" comment' );
account_genius_check_same( $account_genius_config, str_replace( $account_genius_line . "

", '', $account_genius_written ), 'nothing else in the file changes' );
account_genius_check( false !== @token_get_all( $account_genius_written ), 'the file still parses' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- the result is what matters.
account_genius_check_same( 'account_genius_vault_config_exists', $account_genius_writer->write( $account_genius_key, $account_genius_temp )->get_error_code(), 'a second write is refused' );

file_put_contents( $account_genius_temp, str_replace( "
", "
", "<?php
require_once( ABSPATH . 'wp-settings.php' );
" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary test file.

account_genius_check_same( true, $account_genius_writer->write( $account_genius_key, $account_genius_temp ), 'without the comment, it goes above the wp-settings.php line' );
account_genius_check( str_contains( (string) file_get_contents( $account_genius_temp ), $account_genius_line . "

require_once(" ), 'Windows line endings are kept' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- temporary test file.

file_put_contents( $account_genius_temp, "<?php
// A custom loader.
" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary test file.

account_genius_check_same( 'account_genius_vault_config_anchor', $account_genius_writer->write( $account_genius_key, $account_genius_temp )->get_error_code(), 'a file without a standard place is left alone' );
account_genius_check_same( "<?php
// A custom loader.
", file_get_contents( $account_genius_temp ), 'and unchanged' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- temporary test file.
account_genius_check_same( 'account_genius_vault_config_key', $account_genius_writer->write( "abc'); evil(); //", $account_genius_temp )->get_error_code(), 'only a base64 key is ever written' );
account_genius_check_same( 'account_genius_vault_config_missing', $account_genius_writer->write( $account_genius_key, $account_genius_temp . '.missing' )->get_error_code(), 'a missing file is reported' );
account_genius_check_same( array(), glob( $account_genius_temp . '.account-genius-*' ), 'no temporary file is left behind' );

add_filter( 'Account_Genius/Card_Vault/Write_Config', '__return_false' );
account_genius_check( is_wp_error( $account_genius_writer->can_write() ), 'a filter can turn the writing off' );
remove_filter( 'Account_Genius/Card_Vault/Write_Config', '__return_false' );

wp_delete_file( $account_genius_temp );
