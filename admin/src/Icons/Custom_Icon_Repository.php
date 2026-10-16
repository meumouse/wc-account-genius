<?php

namespace MeuMouse\Account_Genius\Icons;

use WP_Error;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Icons uploaded by the merchant, stored as the private post type `ag_icon`.
 *
 * SVG icons keep their sanitized inner markup in post_content and the viewBox in `_ag_view_box`;
 * PNG and WebP icons point at a media library attachment in `_ag_attachment_id`.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Icons
 * @author MeuMouse.com
 */
class Custom_Icon_Repository {

	/**
	 * Post type.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const POST_TYPE = 'ag_icon';

	/**
	 * Largest accepted raster icon, in bytes.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_RASTER_BYTES = 1048576;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Svg_Sanitizer $sanitizer SVG sanitizer.
	 */
	public function __construct( private Svg_Sanitizer $sanitizer ) {}

	/**
	 * Register the post type (private, no UI: managed by the admin panel).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function register_post_type(): void {
		register_post_type( self::POST_TYPE, array(
			'label'           => __( 'Account Genius icons', 'wc-account-genius' ),
			'public'          => false,
			'show_ui'         => false,
			'show_in_rest'    => false,
			'rewrite'         => false,
			'query_var'       => false,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
		) );
	}

	/**
	 * The newest 100 icons (the library is meant for a handful of brand icons).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function all(): array {
		$posts = get_posts( array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );

		return array_values( array_filter( array_map( array( $this, 'describe' ), $posts ) ) );
	}

	/**
	 * One icon, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $id Icon id.
	 * @return array|null
	 */
	public function get( int $id ): ?array {
		$post = get_post( $id );

		return $post instanceof WP_Post && self::POST_TYPE === $post->post_type ? $this->describe( $post ) : null;
	}

	/**
	 * Data the panels render: array( viewBox, inner markup ) for SVG, array( 'url' => … ) for images.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $id Icon id.
	 * @return array|null
	 */
	public function data( int $id ): ?array {
		return $this->get( $id )['data'] ?? null;
	}

	/**
	 * Create an icon from SVG markup.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Display name.
	 * @param string $markup Raw SVG.
	 * @param bool   $monochrome Follow the text color.
	 * @return array|WP_Error The icon.
	 */
	public function create_svg( string $name, string $markup, bool $monochrome = true ): array|WP_Error {
		$svg = $this->sanitizer->sanitize( $markup, $monochrome );

		if ( null === $svg ) {
			return new WP_Error( 'account_genius_invalid_icon', __( 'The file is not a usable SVG icon.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		$id = wp_insert_post( array(
			'post_type'    => self::POST_TYPE,
			'post_status'  => 'publish',
			'post_title'   => sanitize_text_field( $name ),
			'post_content' => $svg[1],
			'meta_input'   => array(
				'_ag_view_box'   => $svg[0],
				'_ag_monochrome' => $monochrome ? 1 : 0,
			),
		), true );

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return (array) $this->get( (int) $id );
	}

	/**
	 * Create an icon from a media library image (PNG or WebP).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $name Display name.
	 * @param int    $attachment_id Attachment id.
	 * @return array|WP_Error The icon.
	 */
	public function create_image( string $name, int $attachment_id ): array|WP_Error {
		if ( ! in_array( get_post_mime_type( $attachment_id ), array( 'image/png', 'image/webp' ), true ) ) {
			return new WP_Error( 'account_genius_invalid_icon', __( 'Icons must be SVG, PNG or WebP files.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		$id = wp_insert_post( array(
			'post_type'   => self::POST_TYPE,
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
			'meta_input'  => array( '_ag_attachment_id' => $attachment_id ),
		), true );

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return (array) $this->get( (int) $id );
	}

	/**
	 * Delete an icon (an image icon keeps its media library attachment).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $id Icon id.
	 * @return bool
	 */
	public function delete( int $id ): bool {
		return null !== $this->get( $id ) && false !== wp_delete_post( $id, true );
	}

	/**
	 * Describe an icon post.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Post $post Post.
	 * @return array|null
	 */
	private function describe( WP_Post $post ): ?array {
		$attachment = (int) get_post_meta( $post->ID, '_ag_attachment_id', true );

		if ( $attachment > 0 ) {
			$url  = (string) wp_get_attachment_image_url( $attachment, 'thumbnail' );
			$data = '' === $url ? null : array( 'url' => $url );
		} else {
			$view_box = (string) get_post_meta( $post->ID, '_ag_view_box', true );
			$data     = '' === $view_box || '' === $post->post_content ? null : array( $view_box, $post->post_content );
		}

		if ( null === $data ) {
			return null;
		}

		return array(
			'id'         => $post->ID,
			'name'       => $post->post_title,
			'kind'       => $attachment > 0 ? 'image' : 'svg',
			'monochrome' => $attachment > 0 ? false : (bool) get_post_meta( $post->ID, '_ag_monochrome', true ),
			'ref'        => array( 'source' => 'custom', 'id' => $post->ID ),
			'data'       => $data,
		);
	}
}
