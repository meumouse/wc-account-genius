<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Admin;

use MeuMouse\Account_Genius\Icons\Custom_Icon_Repository;
use MeuMouse\Account_Genius\Icons\Svg_Sanitizer;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * POST /admin/icons — add an icon from an uploaded file (multipart `file`: SVG, PNG or WebP) or from
 * pasted SVG code (`markup`). SVG is sanitized on the server before it is stored.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Admin
 * @author MeuMouse.com
 */
class Icons_Create extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/admin/icons';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'name'       => array( 'type' => 'string', 'maxLength' => 100, 'default' => '' ),
			'markup'     => array( 'type' => 'string', 'maxLength' => Svg_Sanitizer::MAX_BYTES ),
			'monochrome' => array( 'type' => 'boolean', 'default' => true ),
		);
	}

	/**
	 * Create the icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$repository = $this->container->get( 'icons.custom' );
		$file       = $request->get_file_params()['file'] ?? null;
		$name       = (string) $request['name'];

		if ( is_string( $request['markup'] ) && '' !== $request['markup'] ) {
			$icon = $repository->create_svg( '' !== $name ? $name : __( 'Custom icon', 'wc-account-genius' ), (string) $request['markup'], (bool) $request['monochrome'] );
		} elseif ( is_array( $file ) && UPLOAD_ERR_OK === (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			$icon = $this->from_upload( $repository, $file, $name, (bool) $request['monochrome'] );
		} else {
			return new WP_Error( 'account_genius_invalid_param', __( 'Upload an icon file or paste SVG code.', 'wc-account-genius' ), array( 'status' => 400 ) );
		}

		return is_wp_error( $icon ) ? $icon : new WP_REST_Response( $icon, 201 );
	}

	/**
	 * Create an icon from an uploaded file.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Custom_Icon_Repository $repository Icons.
	 * @param array                  $file Uploaded file ($_FILES entry).
	 * @param string                 $name Display name.
	 * @param bool                   $monochrome Follow the text color (SVG only).
	 * @return array|WP_Error
	 */
	private function from_upload( Custom_Icon_Repository $repository, array $file, string $name, bool $monochrome ): array|WP_Error {
		$filename  = sanitize_file_name( (string) ( $file['name'] ?? 'icon' ) );
		$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		$name      = '' !== $name ? $name : pathinfo( $filename, PATHINFO_FILENAME );
		$tmp       = (string) ( $file['tmp_name'] ?? '' );

		if ( 'svg' === $extension ) {
			if ( (int) ( $file['size'] ?? 0 ) > Svg_Sanitizer::MAX_BYTES || ! is_readable( $tmp ) ) {
				return new WP_Error( 'account_genius_invalid_icon', __( 'SVG icons must be smaller than 200 KB.', 'wc-account-genius' ), array( 'status' => 422 ) );
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload temp file.
			return $repository->create_svg( $name, (string) file_get_contents( $tmp ), $monochrome );
		}

		if ( ! in_array( $extension, array( 'png', 'webp' ), true ) ) {
			return new WP_Error( 'account_genius_invalid_icon', __( 'Icons must be SVG, PNG or WebP files.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		if ( (int) ( $file['size'] ?? 0 ) > Custom_Icon_Repository::MAX_RASTER_BYTES ) {
			return new WP_Error( 'account_genius_invalid_icon', __( 'Image icons must be smaller than 1 MB.', 'wc-account-genius' ), array( 'status' => 422 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment = media_handle_sideload( array( 'name' => $filename, 'tmp_name' => $tmp ), 0 );

		if ( is_wp_error( $attachment ) ) {
			return new WP_Error( 'account_genius_invalid_icon', $attachment->get_error_message(), array( 'status' => 422 ) );
		}

		return $repository->create_image( $name, (int) $attachment );
	}
}
