<?php

namespace MeuMouse\Account_Genius\Modules\Avatar;

use MeuMouse\Account_Genius\Settings\Repository;
use WP_Comment;
use WP_Error;
use WP_Post;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and resolves customer profile pictures. The attachment id lives in the `profile_pic` user
 * meta, the same key version 2 used, so existing pictures keep working.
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
	 * Maximum upload size in bytes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return int
	 */
	public function max_bytes(): int {
		return (int) $this->settings->get( Avatar_Module::ID, 'max_file_size', 2048 ) * 1024;
	}

	/**
	 * Store an uploaded picture for the user and replace the previous one. Customers have no
	 * `upload_files` capability, so the file goes through wp_handle_upload() with an image-only
	 * MIME list and a size limit instead of the media REST routes. A file the server downloaded itself
	 * (the picture of a Google account) goes through wp_handle_sideload() with the same checks.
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
		);

		if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return new WP_Error( 'account_genius_invalid_file', __( 'The file could not be uploaded.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		if ( (int) ( $file['size'] ?? 0 ) > $this->max_bytes() ) {
			/* translators: %d: size limit in KB */
			return new WP_Error( 'account_genius_invalid_file', sprintf( __( 'The picture must be smaller than %d KB.', 'wc-account-genius' ), (int) ( $this->max_bytes() / 1024 ) ), array( 'status' => 422 ) );
		}

		$check = wp_check_filetype_and_ext( (string) ( $file['tmp_name'] ?? '' ), (string) ( $file['name'] ?? '' ), $mimes );

		if ( empty( $check['type'] ) || ! in_array( $check['type'], $mimes, true ) ) {
			return new WP_Error( 'account_genius_invalid_file', __( 'Upload a JPG, PNG, GIF or WebP image.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = $sideload
			? wp_handle_sideload( $file, array( 'test_form' => false, 'mimes' => $mimes ) )
			: wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => $mimes ) );

		if ( isset( $upload['error'] ) ) {
			return new WP_Error( 'account_genius_invalid_file', (string) $upload['error'], array( 'status' => 422 ) );
		}

		$attachment_id = wp_insert_attachment( array(
			'post_mime_type' => (string) $upload['type'],
			'post_title'     => sanitize_file_name( pathinfo( (string) $upload['file'], PATHINFO_FILENAME ) ),
			'post_status'    => 'inherit',
			'post_author'    => $user_id,
		), (string) $upload['file'], 0, true );

		if ( is_wp_error( $attachment_id ) ) {
			return new WP_Error( 'account_genius_invalid_file', $attachment_id->get_error_message(), array( 'status' => 422 ) );
		}

		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, (string) $upload['file'] ) );

		$this->delete( $user_id );
		update_user_meta( $user_id, self::META_KEY, $attachment_id );

		return array( 'url' => $this->url( $user_id, 192 ) );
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
