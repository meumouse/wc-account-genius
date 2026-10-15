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
				'key'        => 'max_file_size',
				'type'       => 'number',
				'label'      => __( 'Maximum file size (KB)', 'wc-account-genius' ),
				'visibility' => 'public',
				'default'    => 2048,
				'min'        => 100,
				'max'        => 10240,
				'integer'    => true,
			),
		);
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
