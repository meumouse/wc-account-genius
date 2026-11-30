<?php

namespace MeuMouse\Account_Genius\Rest\Routes\Customer;

use MeuMouse\Account_Genius\Modules\Card_Vault\Vault_Schema;
use MeuMouse\Account_Genius\Rest\Abstract_Route;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * POST /customer/card-vault/password — change the vault password (the same vault key,
 * wrapped under the new one).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Routes\Customer
 * @author MeuMouse.com
 */
class Card_Vault_Password extends Abstract_Route {

	/**
	 * Route.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '/customer/card-vault/password';

	/**
	 * Methods.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'POST';

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'customer';

	/**
	 * Arguments.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array(
			'session'       => array( 'type' => 'string', 'required' => true, 'maxLength' => 200 ),
			'auth_hash'     => array( 'type' => 'string', 'required' => true, 'maxLength' => 64 ),
			'new_auth_hash' => array( 'type' => 'string', 'required' => true, 'maxLength' => 64 ),
			'salt'          => array( 'type' => 'string', 'required' => true, 'maxLength' => 128 ),
			'iterations'    => array( 'type' => 'integer', 'required' => true ),
			'wrapped_dek'   => array_merge( Vault_Schema::sealed(), array( 'required' => true ) ),
		);
	}

	/**
	 * Rate limits.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- fixed limits.
		return array( array( 'card_vault_password', 5, HOUR_IN_SECONDS ) );
	}

	/**
	 * Response schema.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return Vault_Schema::state( array( 'session' => Vault_Schema::session() ) );
	}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		return $this->container->get( 'card_vault' )->change_password( get_current_user_id(), (string) $request['session'], $request->get_params() );
	}
}
