<?php

namespace MeuMouse\Account_Genius\Rest\Middleware;

use MeuMouse\Account_Genius\Security\Rate_Limiter;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the rate limits a route declares in `rate_limits()`. Read-only requests are not counted.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest\Middleware
 * @author MeuMouse.com
 */
class Rate_Limit extends Abstract_Middleware {

	/**
	 * Count the hit in every bucket the route declares.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function before( WP_REST_Request $request ): bool|WP_Error {
		if ( in_array( $request->get_method(), array( 'GET', 'HEAD', 'OPTIONS' ), true ) ) {
			return true;
		}

		foreach ( $this->route->rate_limits( $request ) as $limit ) {
			[ $bucket, $hits, $window ] = array_pad( (array) $limit, 3, 0 );

			if ( '' === (string) $bucket || (int) $hits <= 0 || (int) $window <= 0 ) {
				continue;
			}

			if ( ! Rate_Limiter::hit( (string) $bucket, (int) $hits, (int) $window ) ) {
				return new WP_Error( 'account_genius_rate_limited', __( 'Too many attempts. Please wait a moment and try again.', 'wc-account-genius' ), array( 'status' => 429 ) );
			}
		}

		return true;
	}
}
