<?php

namespace MeuMouse\Account_Genius\Core;

defined( 'ABSPATH' ) || exit;

/**
 * The capability that gates the Account Genius panel and admin REST routes.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Core
 * @author MeuMouse.com
 */
class Capabilities {

	/**
	 * Capability name.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const MANAGE = 'manage_account_genius';

	/**
	 * Get the capability required to manage Account Genius.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public static function manage(): string {
		/**
		 * Filter the capability required to manage Account Genius.
		 *
		 * @since 3.0.0
		 * @param string $capability Capability name.
		 */
		return (string) apply_filters( 'Account_Genius/Capability', self::MANAGE );
	}

	/**
	 * Check whether the current user can manage Account Genius.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public static function current_user_can_manage(): bool {
		return current_user_can( self::manage() );
	}

	/**
	 * Grant the capability to the default roles.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function grant(): void {
		foreach ( array( 'administrator', 'shop_manager' ) as $role_name ) {
			$role = get_role( $role_name );

			if ( $role && ! $role->has_cap( self::MANAGE ) ) {
				$role->add_cap( self::MANAGE );
			}
		}
	}

	/**
	 * Remove the capability from every role.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public static function revoke(): void {
		foreach ( wp_roles()->role_objects as $role ) {
			$role->remove_cap( self::MANAGE );
		}
	}
}
