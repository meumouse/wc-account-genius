<?php

namespace MeuMouse\Account_Genius\Modules\Avatar;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Modules\Abstract_Module;

defined( 'ABSPATH' ) || exit;

/**
 * Profile pictures uploaded by customers, used wherever WordPress shows an avatar.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Avatar
 * @author MeuMouse.com
 */
class Avatar_Module extends Abstract_Module {

	/**
	 * Module id.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ID = 'avatar';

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
		return __( 'Profile picture', 'wc-account-genius' );
	}

	/**
	 * Description.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function description(): string {
		return __( 'Let customers upload their own profile picture.', 'wc-account-genius' );
	}

	/**
	 * Icon.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function icon(): string {
		return 'user-circle';
	}

	/**
	 * On by default, as in version 2.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function default_enabled(): bool {
		return true;
	}

	/**
	 * Settings.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function settings(): array {
		return array(
			array(
				'key'           => 'output_format',
				'type'          => 'select',
				'label'         => __( 'Image format', 'wc-account-genius' ),
				'description'   => $this->format_description(),
				'default'       => 'avif',
				'options'       => array(
					'avif' => __( 'AVIF (smallest files)', 'wc-account-genius' ),
					'webp' => __( 'WebP', 'wc-account-genius' ),
				),
				'option_badges' => array(
					'avif' => __( 'Recommended', 'wc-account-genius' ),
				),
			),
		);
	}

	/**
	 * Description of the format field, with a warning when the server can't write AVIF.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function format_description(): string {
		static $avif = null;

		$avif ??= wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) );
		$text   = __( 'Pictures are reduced to 512 × 512 px and converted to this format, so any file size is accepted.', 'wc-account-genius' );

		return $avif ? $text : $text . ' ' . __( 'This server can\'t create AVIF images, so WebP is used.', 'wc-account-genius' );
	}

	/**
	 * Register the service.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set( 'avatar', fn( Container $c ) => new Avatar_Service( $c->get( 'settings' ) ) );
	}

	/**
	 * Serve the uploaded picture as the user's avatar.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function boot(): void {
		add_filter( 'pre_get_avatar_data', function( $args, $id_or_email ) {
			return account_genius()?->container()->get( 'avatar' )->filter_avatar_data( (array) $args, $id_or_email ) ?? $args;
		}, 10, 2 );
	}
}
