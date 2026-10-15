<?php

namespace MeuMouse\Account_Genius\Modules\Avatar;

use MeuMouse\Account_Genius\Settings\Repository;
use WP_Comment;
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
