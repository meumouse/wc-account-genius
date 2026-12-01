<?php

namespace MeuMouse\Account_Genius\Modules\Google_Login;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Google's OAuth 2.0 / OpenID Connect endpoints: the authorization URL, the code exchange and the
 * claims of the ID token. Nothing else in the plugin talks to Google.
 *
 * The ID token comes straight from Google's token endpoint over TLS, authenticated by the client
 * secret, so its signature doesn't need checking (OpenID Connect Core 1.0, 3.1.3.7); its claims are
 * checked by Google_Login_Service.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Google_Login
 * @author MeuMouse.com
 */
class Google_Client {

	/**
	 * Issuers of Google ID tokens.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const ISSUERS = array( 'https://accounts.google.com', 'accounts.google.com' );

	/**
	 * Endpoints (filterable, so tests can point them elsewhere).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{authorize: string, token: string}
	 */
	public function endpoints(): array {
		$defaults = array(
			'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
			'token'     => 'https://oauth2.googleapis.com/token',
		);

		/**
		 * Filter Google's OAuth endpoints.
		 *
		 * @since 3.0.0
		 * @param array{authorize: string, token: string} $endpoints Endpoints.
		 */
		return array_merge( $defaults, array_intersect_key( (array) apply_filters( 'Account_Genius/Google_Login/Endpoints', $defaults ), $defaults ) );
	}

	/**
	 * URL of Google's consent screen.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $params client_id, redirect_uri, state, nonce, code_challenge, plus optional hints.
	 * @return string
	 */
	public function authorize_url( array $params ): string {
		$query = array_merge( array(
			'response_type'         => 'code',
			'scope'                 => 'openid email profile',
			'code_challenge_method' => 'S256',
			'prompt'                => 'select_account',
		), array_filter( $params, fn( $value ) => '' !== (string) $value ) );

		return $this->endpoints()['authorize'] . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Exchange an authorization code for the ID token's claims.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $params code, client_id, client_secret, redirect_uri, code_verifier.
	 * @return array|WP_Error Claims of the ID token.
	 */
	public function exchange( array $params ): array|WP_Error {
		$response = wp_remote_post( $this->endpoints()['token'], array(
			'timeout' => 15,
			'headers' => array( 'Accept' => 'application/json' ),
			'body'    => array_merge( $params, array( 'grant_type' => 'authorization_code' ) ),
		) );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'account_genius_google_http', $response->get_error_message() );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $status || ! is_array( $body ) || empty( $body['id_token'] ) ) {
			// Google's error code (invalid_grant, invalid_client…) helps the site owner; the description may echo input.
			$error = is_array( $body ) ? sanitize_key( (string) ( $body['error'] ?? '' ) ) : '';

			return new WP_Error( 'account_genius_google_token', sprintf( 'Token endpoint answered %d %s', $status, $error ) );
		}

		return $this->claims( (string) $body['id_token'] );
	}

	/**
	 * Claims (payload) of a JWT.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $jwt Token.
	 * @return array|WP_Error
	 */
	public function claims( string $jwt ): array|WP_Error {
		$parts = explode( '.', $jwt );

		if ( 3 !== count( $parts ) ) {
			return new WP_Error( 'account_genius_google_token', 'Malformed ID token' );
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- JWT payloads are base64url.
		$json   = base64_decode( strtr( $parts[1], '-_', '+/' ) . str_repeat( '=', ( 4 - strlen( $parts[1] ) % 4 ) % 4 ), true );
		$claims = false === $json ? null : json_decode( $json, true );

		return is_array( $claims ) ? $claims : new WP_Error( 'account_genius_google_token', 'Malformed ID token' );
	}

	/**
	 * Random URL-safe string (state, nonce, PKCE verifier).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $bytes Random bytes.
	 * @return string
	 */
	public static function random( int $bytes = 32 ): string {
		return self::base64url( random_bytes( $bytes ) );
	}

	/**
	 * PKCE S256 challenge of a verifier.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $verifier Code verifier.
	 * @return string
	 */
	public static function challenge( string $verifier ): string {
		return self::base64url( hash( 'sha256', $verifier, true ) );
	}

	/**
	 * Base64url without padding.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $data Bytes.
	 * @return string
	 */
	private static function base64url( string $data ): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- base64url for OAuth parameters.
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}
}
