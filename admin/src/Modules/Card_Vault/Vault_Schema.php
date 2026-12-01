<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

use MeuMouse\Account_Genius\Customer\Schemas;

defined( 'ABSPATH' ) || exit;

/**
 * Response and request schemas of the card vault routes.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Vault_Schema {

	/**
	 * An AES-GCM output.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function sealed(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'iv'   => array( 'type' => 'string', 'maxLength' => 64 ),
				'data' => array( 'type' => 'string', 'maxLength' => 8192 ),
			),
		);
	}

	/**
	 * The vault as the panel gets it (GET /customer/card-vault and every write).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $extra More properties (unlock: share, wrapped key and session).
	 * @return array
	 */
	public static function state( array $extra = array() ): array {
		return Schemas::object( 'customer-card-vault', array_merge( array(
			'ready'        => array( 'type' => 'boolean' ),
			'configured'   => array( 'type' => 'boolean' ),
			'kdf'          => array(
				'type'       => array( 'object', 'null' ),
				'properties' => array(
					'salt'       => array( 'type' => 'string' ),
					'iterations' => array( 'type' => 'integer' ),
				),
			),
			'cards'        => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'id'        => array( 'type' => 'string' ),
						'brand'     => array( 'type' => 'string' ),
						'last4'     => array( 'type' => 'string' ),
						'exp_month' => array( 'type' => 'integer' ),
						'exp_year'  => array( 'type' => 'integer' ),
						'expires'   => array( 'type' => 'string' ),
						'expired'   => array( 'type' => 'boolean' ),
						'nickname'  => array( 'type' => 'string' ),
						'created'   => array( 'type' => 'integer' ),
						'last_used' => array( 'type' => array( 'integer', 'null' ) ),
						'sealed'    => self::sealed(),
					),
				),
			),
			'locked_until' => array( 'type' => array( 'integer', 'null' ) ),
			'max_cards'    => array( 'type' => 'integer' ),
		), $extra ) );
	}

	/**
	 * The vault session some responses carry.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public static function session(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'token'   => array( 'type' => 'string' ),
				'expires' => array( 'type' => 'integer' ),
			),
		);
	}

	/**
	 * Request fields of a card ciphertext and its metadata.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param bool $required Whether the ciphertext is required.
	 * @return array
	 */
	public static function card_args( bool $required ): array {
		return array(
			'sealed'    => array_merge( self::sealed(), array( 'required' => $required ) ),
			'brand'     => array( 'type' => 'string', 'maxLength' => 20, 'required' => $required ),
			'last4'     => array( 'type' => 'string', 'maxLength' => 4, 'required' => $required ),
			'exp_month' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 12, 'required' => $required ),
			'exp_year'  => array( 'type' => 'integer', 'minimum' => 2000, 'maximum' => 2100, 'required' => $required ),
			'nickname'  => array( 'type' => 'string', 'maxLength' => 80 ),
		);
	}
}
