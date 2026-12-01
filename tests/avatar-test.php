<?php

/**
 * Profile pictures (module avatar): uploads are cropped to a 512 px square, converted to AVIF (or
 * WebP) without a size limit, keep only the avatar sizes and replace the uploaded file; images the
 * server can't read or decode safely are refused.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

use MeuMouse\Account_Genius\Modules\Avatar\Avatar_Module;
use MeuMouse\Account_Genius\Modules\Avatar\Avatar_Service;

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
require_once ABSPATH . WPINC . '/class-wp-image-editor-gd.php';

/**
 * GD editor of a server that can't write AVIF.
 *
 * @since 3.0.0
 */
class Account_Genius_Test_Editor_Without_Avif extends WP_Image_Editor_GD {

	/**
	 * Every format GD supports but AVIF.
	 *
	 * @since 3.0.0
	 * @param string $mime_type MIME type.
	 * @return bool
	 */
	public static function supports_mime_type( $mime_type ) {
		return 'image/avif' !== $mime_type && parent::supports_mime_type( $mime_type );
	}
}

$account_genius_container = account_genius()->container();
$account_genius_settings  = $account_genius_container->get( 'settings' );
$account_genius_avatar    = $account_genius_container->get( 'avatar' );
$account_genius_customer  = account_genius_test_user( 'customer' );

/**
 * A temporary image file in the shape of a $_FILES entry.
 *
 * @since 3.0.0
 * @param int    $width Width.
 * @param int    $height Height.
 * @param string $name File name sent.
 * @return array
 */
function account_genius_test_image( int $width, int $height, string $name = 'ag-avatar-test.jpg' ): array {
	$path  = wp_tempnam( $name );
	$image = imagecreatetruecolor( $width, $height );

	imagefilledrectangle( $image, 0, 0, (int) ( $width / 2 ), $height, (int) imagecolorallocate( $image, 200, 40, 40 ) );
	imagejpeg( $image, $path, 95 );
	imagedestroy( $image );

	return array( 'name' => $name, 'type' => 'image/jpeg', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize( $path ) );
}

/**
 * The stored picture of a user: file, MIME type, dimensions and generated sizes.
 *
 * @since 3.0.0
 * @param Avatar_Service $avatar Service.
 * @param int            $user_id User id.
 * @return array
 */
function account_genius_test_picture( Avatar_Service $avatar, int $user_id ): array {
	$id   = $avatar->attachment_id( $user_id );
	$file = (string) get_attached_file( $id );
	$meta = (array) wp_get_attachment_metadata( $id );

	return array(
		'id'     => $id,
		'file'   => $file,
		'mime'   => (string) get_post_mime_type( $id ),
		'width'  => (int) ( $meta['width'] ?? 0 ),
		'height' => (int) ( $meta['height'] ?? 0 ),
		'sizes'  => array_keys( (array) ( $meta['sizes'] ?? array() ) ),
	);
}

if ( ! function_exists( 'imagecreatetruecolor' ) ) {
	account_genius_check( false, 'GD is needed to test profile pictures' );

	return;
}

// Settings: the format replaces the old size limit.
$account_genius_fields = array_column( $account_genius_container->get( 'modules' )->get( Avatar_Module::ID )->settings(), null, 'key' );
account_genius_check( ! isset( $account_genius_fields['max_file_size'] ), 'there is no file size setting' );
account_genius_check_same( 'avif', $account_genius_fields['output_format']['default'] ?? null, 'AVIF is the default format' );
account_genius_check_same( 'avif', $account_genius_settings->get( Avatar_Module::ID, 'output_format' ), 'and the stored one' );

$account_genius_avif = wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) );
account_genius_check_same( $account_genius_avif ? 'image/avif' : 'image/webp', $account_genius_avatar->output_mime(), 'AVIF is written when the server can' );

// A large photo becomes a 512 px square.
$account_genius_uploaded = $account_genius_avatar->upload( $account_genius_customer, account_genius_test_image( 2400, 1600 ), true );
account_genius_check( ! is_wp_error( $account_genius_uploaded ) && ! empty( $account_genius_uploaded['url'] ), 'a large photo is accepted', $account_genius_uploaded );

$account_genius_picture = account_genius_test_picture( $account_genius_avatar, $account_genius_customer );
account_genius_check_same( $account_genius_avatar->output_mime(), $account_genius_picture['mime'], 'it is stored in the output format' );
account_genius_check_same( $account_genius_avif ? 'avif' : 'webp', pathinfo( $account_genius_picture['file'], PATHINFO_EXTENSION ), 'with its extension' );
account_genius_check_same( array( 512, 512 ), array( $account_genius_picture['width'], $account_genius_picture['height'] ), 'cropped to a 512 px square' );
account_genius_check( is_file( $account_genius_picture['file'] ) && filesize( $account_genius_picture['file'] ) < 100 * KB_IN_BYTES, 'in a small file' );

sort( $account_genius_picture['sizes'] );
account_genius_check_same( array( 'account-genius-avatar-192', 'account-genius-avatar-96' ), $account_genius_picture['sizes'], 'only the avatar sizes are generated' );
account_genius_check( array() === glob( dirname( $account_genius_picture['file'] ) . '/ag-avatar-test*.jp*g' ), 'the uploaded file is removed' );
account_genius_check( str_contains( $account_genius_avatar->url( $account_genius_customer, 96 ), '-96x96.' ), 'small avatars use the small copy' );

// A new picture replaces the previous one; WebP when chosen.
$account_genius_previous = $account_genius_picture;
$account_genius_settings->save( Avatar_Module::ID, array( 'output_format' => 'webp' ) );
$account_genius_avatar->upload( $account_genius_customer, account_genius_test_image( 300, 180 ), true );
$account_genius_picture = account_genius_test_picture( $account_genius_avatar, $account_genius_customer );

account_genius_check_same( 'image/webp', $account_genius_picture['mime'], 'WebP when the setting asks for it' );
account_genius_check_same( array( 180, 180 ), array( $account_genius_picture['width'], $account_genius_picture['height'] ), 'a small picture is cropped, never enlarged' );
account_genius_check( null === get_post( $account_genius_previous['id'] ) && ! is_file( $account_genius_previous['file'] ), 'the previous picture is deleted' );
$account_genius_settings->save( Avatar_Module::ID, array( 'output_format' => 'avif' ) );

// WebP on a server that can't write AVIF.
$account_genius_editors = fn() => array( 'Account_Genius_Test_Editor_Without_Avif' );

add_filter( 'wp_image_editors', $account_genius_editors );
account_genius_check_same( 'image/webp', $account_genius_avatar->output_mime(), 'WebP replaces AVIF when the server can\'t write it' );
$account_genius_avatar->upload( $account_genius_customer, account_genius_test_image( 800, 800 ), true );
account_genius_check_same( 'image/webp', account_genius_test_picture( $account_genius_avatar, $account_genius_customer )['mime'], 'and the picture is saved in it' );
remove_filter( 'wp_image_editors', $account_genius_editors );

// Refused files leave the current picture and nothing on disk.
$account_genius_current = $account_genius_avatar->attachment_id( $account_genius_customer );
$account_genius_text    = wp_tempnam( 'ag-avatar-text.jpg' );

file_put_contents( $account_genius_text, 'not an image' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.

$account_genius_refused = $account_genius_avatar->upload( $account_genius_customer, array( 'name' => 'ag-avatar-text.jpg', 'type' => 'image/jpeg', 'tmp_name' => $account_genius_text, 'error' => UPLOAD_ERR_OK, 'size' => 12 ), true );
account_genius_check_same( 'account_genius_invalid_file', is_wp_error( $account_genius_refused ) ? $account_genius_refused->get_error_code() : null, 'a file that is not an image is refused' );

// A PNG header announcing 10,000 × 10,000 pixels: refused before it is decoded.
$account_genius_header = 'IHDR' . pack( 'NN', 10000, 10000 ) . "\x08\x02\x00\x00\x00";
$account_genius_huge   = wp_tempnam( 'ag-avatar-huge.png' );

file_put_contents( $account_genius_huge, "\x89PNG\r\n\x1a\n" . pack( 'N', 13 ) . $account_genius_header . pack( 'N', crc32( $account_genius_header ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.

$account_genius_refused = $account_genius_avatar->upload( $account_genius_customer, array( 'name' => 'ag-avatar-huge.png', 'type' => 'image/png', 'tmp_name' => $account_genius_huge, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize( $account_genius_huge ) ), true );
account_genius_check( is_wp_error( $account_genius_refused ) && 422 === ( $account_genius_refused->get_error_data()['status'] ?? null ), 'an image too large to decode is refused', $account_genius_refused );
account_genius_check_same( $account_genius_current, $account_genius_avatar->attachment_id( $account_genius_customer ), 'the current picture stays' );

wp_delete_file( $account_genius_text );
wp_delete_file( $account_genius_huge );

// Removal.
$account_genius_picture = account_genius_test_picture( $account_genius_avatar, $account_genius_customer );
$account_genius_avatar->delete( $account_genius_customer );
account_genius_check( 0 === $account_genius_avatar->attachment_id( $account_genius_customer ) && ! is_file( $account_genius_picture['file'] ), 'removing deletes the picture' );
