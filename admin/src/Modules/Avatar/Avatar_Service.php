<?php

namespace MeuMouse\Account_Genius\Modules\Avatar;

use MeuMouse\Account_Genius\Settings\Repository;
use WP_Comment;
use WP_Error;
use WP_Post;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Stores, reads and resolves customer profile pictures. Uploads are shrunk to a 512 px square and
 * saved as AVIF (or WebP), whatever their original size. The attachment id lives in the
 * `profile_pic` user meta, the same key version 2 used, so existing pictures keep working.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Avatar
 * @author MeuMouse.com
 */
class Avatar_Service {

	/**
	 * User meta holding the attachment id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const META_KEY = 'profile_pic';

	/**
	 * Largest side of the stored picture, in pixels (the panel shows it at 192 px at most, so this
	 * covers screens of 2x and more).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const SIZE = 512;

	/**
	 * Largest upload the server decodes, in pixels (about 160 MB of memory once decoded).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_PIXELS = 40000000;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository $settings Settings repository.
	 */
	public function __construct( private Repository $settings ) {}

	/**
	 * Attachment id of a user's picture, 0 when none.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return int
	 */
	public function attachment_id( int $user_id ): int {
		$id = (int) get_user_meta( $user_id, self::META_KEY, true );

		return $id > 0 && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/**
	 * URL of a user's picture at a size, empty when none.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @param int $size Size in pixels.
	 * @return string
	 */
	public function url( int $user_id, int $size = 96 ): string {
		$id = $this->attachment_id( $user_id );

		if ( 0 === $id ) {
			return '';
		}

		$image = wp_get_attachment_image_src( $id, array( $size, $size ) );

		return is_array( $image ) ? (string) $image[0] : '';
	}

	/**
	 * Format the picture is saved in: the `output_format` setting when the server can write it, the
	 * other modern format otherwise, and an empty string (keep the uploaded format) when it can write
	 * neither.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string MIME type, or '' to keep the uploaded one.
	 */
	public function output_mime(): string {
		$order = 'webp' === $this->settings->get( Avatar_Module::ID, 'output_format', 'avif' )
			? array( 'image/webp', 'image/avif' )
			: array( 'image/avif', 'image/webp' );

		foreach ( $order as $mime ) {
			if ( wp_image_editor_supports( array( 'mime_type' => $mime ) ) ) {
				return $mime;
			}
		}

		return '';
	}

	/**
	 * Store an uploaded picture for the user and replace the previous one. Customers have no
	 * `upload_files` capability, so the file goes through wp_handle_upload() with an image-only
	 * MIME list instead of the media REST routes. A file the server downloaded itself (the picture of
	 * a Google account) goes through wp_handle_sideload() with the same checks. The stored file is
	 * then processed (see process()): there is no size limit beyond the server's own upload limit.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int   $user_id User id.
	 * @param array $file Uploaded file ($_FILES entry), or a downloaded one in the same shape.
	 * @param bool  $sideload Whether the file was downloaded by the server rather than uploaded.
	 * @return array|WP_Error `{ url }`, or 422 when the file is refused.
	 */
	public function upload( int $user_id, array $file, bool $sideload = false ): array|WP_Error {
		$mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
		);

		if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return new WP_Error( 'account_genius_invalid_file', __( 'The file could not be uploaded.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		$tmp_name = (string) ( $file['tmp_name'] ?? '' );
		$check    = wp_check_filetype_and_ext( $tmp_name, (string) ( $file['name'] ?? '' ), $mimes );

		if ( empty( $check['type'] ) || ! in_array( $check['type'], $mimes, true ) ) {
			return new WP_Error( 'account_genius_invalid_file', __( 'Upload a JPG, PNG, GIF, WebP or AVIF image.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		// Decoding needs about 4 bytes a pixel: refuse what would exhaust the memory before opening it.
		$dimensions = wp_getimagesize( $tmp_name );

		if ( ! is_array( $dimensions ) || (int) $dimensions[0] * (int) $dimensions[1] > self::MAX_PIXELS ) {
			return new WP_Error( 'account_genius_invalid_file', __( 'The picture is too large to be processed. Use a smaller image.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = $sideload
			? wp_handle_sideload( $file, array( 'test_form' => false, 'mimes' => $mimes ) )
			: wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => $mimes ) );

		if ( isset( $upload['error'] ) ) {
			return new WP_Error( 'account_genius_invalid_file', (string) $upload['error'], array( 'status' => 422 ) );
		}

		$image = $this->process( $user_id, (string) $upload['file'], (string) $upload['type'] );

		if ( is_wp_error( $image ) ) {
			return $image;
		}

		$attachment_id = wp_insert_attachment( array(
			'post_mime_type' => $image['type'],
			'post_title'     => sanitize_file_name( pathinfo( $image['file'], PATHINFO_FILENAME ) ),
			'post_status'    => 'inherit',
			'post_author'    => $user_id,
		), $image['file'], 0, true );

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $image['file'] );

			return new WP_Error( 'account_genius_invalid_file', $attachment_id->get_error_message(), array( 'status' => 422 ) );
		}

		// Only the avatar sizes, not every size the theme and WooCommerce register.
		$sizes = static function() use ( $image ): array {
			$list = array();

			foreach ( $image['sizes'] as $side ) {
				$list[ 'account-genius-avatar-' . $side ] = array( 'width' => $side, 'height' => $side, 'crop' => true );
			}

			return $list;
		};

		add_filter( 'intermediate_image_sizes_advanced', $sizes, PHP_INT_MAX );
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $image['file'] ) );
		remove_filter( 'intermediate_image_sizes_advanced', $sizes, PHP_INT_MAX );

		$this->delete( $user_id );
		update_user_meta( $user_id, self::META_KEY, $attachment_id );

		return array( 'url' => $this->url( $user_id, 192 ) );
	}

	/**
	 * Turn a stored upload into the profile picture file: rotated as the camera recorded it, cropped
	 * to a centered square no larger than `size`, saved in the output format (AVIF by default) at
	 * `quality`, without its metadata (re-encoding drops EXIF, GPS position included). The uploaded
	 * file is removed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id User id.
	 * @param string $path Stored upload.
	 * @param string $mime Its MIME type.
	 * @return array|WP_Error `{ file, type, sizes }`, or 422 when the image can't be read.
	 */
	private function process( int $user_id, string $path, string $mime ): array|WP_Error {
		$output = $this->output_mime();

		/**
		 * Filters how profile pictures are processed.
		 *
		 * @since 3.0.0
		 * @param array $options {
		 *     @type int    $size    Largest side of the stored square, in pixels.
		 *     @type string $mime    Output MIME type (image/avif or image/webp; '' keeps the uploaded format).
		 *     @type int    $quality Compression quality, 1 to 100.
		 *     @type int[]  $sizes   Smaller squares generated next to it, in pixels.
		 * }
		 * @param int   $user_id User id.
		 */
		$options = (array) apply_filters( 'Account_Genius/Avatar/Image_Options', array(
			'size'    => self::SIZE,
			'mime'    => $output,
			'quality' => 'image/webp' === $output ? 80 : 64,
			'sizes'   => array( 96, 192 ),
		), $user_id );

		$size    = max( 32, (int) ( $options['size'] ?? self::SIZE ) );
		$output  = (string) ( $options['mime'] ?? '' );
		$quality = min( 100, max( 1, (int) ( $options['quality'] ?? 64 ) ) );
		$target  = '' !== $output ? $output : $mime;
		$fail    = function() use ( $path ): WP_Error {
			wp_delete_file( $path );

			return new WP_Error( 'account_genius_invalid_file', __( 'The picture could not be processed. Try another image.', 'wc-account-genius' ), array( 'status' => 422 ) );
		};

		$editor = wp_get_image_editor( $path, array( 'mime_type' => $mime, 'output_mime_type' => $target ) );

		if ( is_wp_error( $editor ) ) {
			return $fail();
		}

		$editor->maybe_exif_rotate();

		$current = $editor->get_size();
		$width   = (int) ( $current['width'] ?? 0 );
		$height  = (int) ( $current['height'] ?? 0 );
		$side    = min( $width, $height );

		if ( $side <= 0 ) {
			return $fail();
		}

		// resize() refuses to enlarge, so a small picture is only cropped to a square.
		$result = $side > $size
			? $editor->resize( $size, $size, true )
			: ( $width !== $height ? $editor->crop( (int) floor( ( $width - $side ) / 2 ), (int) floor( ( $height - $side ) / 2 ), $side, $side ) : true );

		if ( is_wp_error( $result ) ) {
			return $fail();
		}

		// Changing the format resets the quality to the default of the new one; the filter wins over it.
		$set_quality = static fn( $value, $type ) => $type === $target ? $quality : $value;

		add_filter( 'wp_editor_set_quality', $set_quality, PHP_INT_MAX, 2 );
		$editor->set_quality( $quality );

		$extension = (string) ( wp_get_default_extension_for_mime_type( $target ) ?: pathinfo( $path, PATHINFO_EXTENSION ) );
		$directory = dirname( $path );
		$saved     = $editor->save( $directory . '/' . wp_unique_filename( $directory, pathinfo( $path, PATHINFO_FILENAME ) . '.' . $extension ), $target );

		remove_filter( 'wp_editor_set_quality', $set_quality, PHP_INT_MAX );

		if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
			return $fail();
		}

		if ( $saved['path'] !== $path ) {
			wp_delete_file( $path );
		}

		return array(
			'file'  => (string) $saved['path'],
			'type'  => (string) ( $saved['mime-type'] ?? $target ),
			'sizes' => array_values( array_filter( array_map( 'intval', (array) ( $options['sizes'] ?? array() ) ), fn( int $value ) => $value > 0 && $value < $size ) ),
		);
	}

	/**
	 * Remove the user's picture (and its file, when the user uploaded it).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id User id.
	 * @return void
	 */
	public function delete( int $user_id ): void {
		$attachment_id = (int) get_user_meta( $user_id, self::META_KEY, true );

		if ( $attachment_id > 0 && (int) get_post_field( 'post_author', $attachment_id ) === $user_id ) {
			wp_delete_attachment( $attachment_id, true );
		}

		delete_user_meta( $user_id, self::META_KEY );
	}

	/**
	 * `pre_get_avatar_data` callback: use the uploaded picture when the user has one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $args Avatar arguments.
	 * @param mixed $id_or_email User id, email, WP_User, WP_Post or WP_Comment.
	 * @return array
	 */
	public function filter_avatar_data( array $args, mixed $id_or_email ): array {
		$user_id = $this->resolve_user_id( $id_or_email );

		if ( $user_id <= 0 ) {
			return $args;
		}

		$url = $this->url( $user_id, (int) ( $args['size'] ?? 96 ) );

		if ( '' !== $url ) {
			$args['url']          = $url;
			$args['found_avatar'] = true;
		}

		return $args;
	}

	/**
	 * User id behind any of the values get_avatar() accepts.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $id_or_email Value passed to get_avatar().
	 * @return int
	 */
	private function resolve_user_id( mixed $id_or_email ): int {
		if ( is_numeric( $id_or_email ) ) {
			return (int) $id_or_email;
		}

		if ( $id_or_email instanceof WP_User ) {
			return (int) $id_or_email->ID;
		}

		if ( $id_or_email instanceof WP_Post ) {
			return (int) $id_or_email->post_author;
		}

		if ( $id_or_email instanceof WP_Comment ) {
			return (int) $id_or_email->user_id;
		}

		if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
			$user = get_user_by( 'email', $id_or_email );

			return $user ? (int) $user->ID : 0;
		}

		return 0;
	}
}
