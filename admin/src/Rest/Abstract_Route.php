<?php

namespace MeuMouse\Account_Genius\Rest;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Rest\Middleware\Capability;
use MeuMouse\Account_Genius\Rest\Middleware\Customer;
use MeuMouse\Account_Genius\Rest\Middleware\Middleware_Interface;
use MeuMouse\Account_Genius\Rest\Middleware\No_Cache;
use MeuMouse\Account_Genius\Rest\Middleware\Nonce;
use MeuMouse\Account_Genius\Rest\Middleware\Rate_Limit;
use Throwable;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Base class of every account-genius/v1 endpoint: one class per method + route.
 *
 * The scope picks the default middleware stack:
 * - admin:    panel routes (manage_account_genius capability + REST nonce);
 * - customer: customer panel routes of the logged-in user (cookie + REST nonce), never cached;
 * - auth:     login, registration and password routes (anyone, rate limited, never cached);
 * - public:   read-only public data.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest
 * @author MeuMouse.com
 */
abstract class Abstract_Route {

	/**
	 * Route path relative to the namespace, with WordPress regex params.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $route = '';

	/**
	 * HTTP method(s).
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $methods = 'GET';

	/**
	 * Scope: admin, customer, auth or public.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	protected string $scope = 'admin';

	/**
	 * Extra middleware class names, run after the scope defaults.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	protected array $middleware = array();

	/**
	 * Built middleware instances.
	 *
	 * @since 3.0.0
	 * @var Middleware_Interface[]|null
	 */
	private ?array $stack = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 */
	public function __construct( protected Container $container ) {}

	/**
	 * Handle the request.
	 *
	 * @since 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return mixed Array, WP_REST_Response or WP_Error.
	 */
	abstract public function handle( WP_REST_Request $request );

	/**
	 * JSON Schema of the request parameters.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function args(): array {
		return array();
	}

	/**
	 * JSON Schema of the response. Customer, auth and public routes document theirs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function schema(): array {
		return array();
	}

	/**
	 * Rate limits applied by the Rate_Limit middleware: list of array( bucket, limit, window seconds ).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return array<int, array{0: string, 1: int, 2: int}>
	 */
	public function rate_limits( WP_REST_Request $request ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- routes override it and read the request.
		return array();
	}

	/**
	 * Route path.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function route(): string {
		return $this->route;
	}

	/**
	 * HTTP methods, e.g. array( 'PUT', 'PATCH' ).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function methods(): array {
		return array_values( array_filter( array_map( fn( $method ) => strtoupper( trim( $method ) ), explode( ',', $this->methods ) ) ) );
	}

	/**
	 * Scope.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	public function scope(): string {
		return $this->scope;
	}

	/**
	 * Register the route.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register(): void {
		$options = array(
			array(
				'methods'             => $this->methods,
				'callback'            => array( $this, 'dispatch' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => $this->args(),
			),
		);

		if ( 'admin' !== $this->scope ) {
			$options['schema'] = array( $this, 'schema' );
		}

		register_rest_route( ACCOUNT_GENIUS_REST_NAMESPACE, $this->route, $options );
	}

	/**
	 * Permission callback: runs the "before" step of every middleware.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function permission( WP_REST_Request $request ): bool|WP_Error {
		foreach ( $this->stack() as $middleware ) {
			$result = $middleware->before( $request );

			if ( true !== $result ) {
				return $result instanceof WP_Error ? $result : false;
			}
		}

		return true;
	}

	/**
	 * Route callback: handles the request and runs the "after" step of every middleware.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function dispatch( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		try {
			$result = $this->handle( $request );
		} catch ( Throwable $e ) {
			$this->container->get( 'logger' )->error( 'REST route failed.', array(
				'route' => $this->route,
				'error' => $e->getMessage(),
				'file'  => $e->getFile() . ':' . $e->getLine(),
			) );

			return new WP_Error( 'account_genius_internal_error', __( 'Something went wrong while handling the request.', 'wc-account-genius' ), array( 'status' => 500 ) );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$response = rest_ensure_response( $result );

		foreach ( $this->stack() as $middleware ) {
			$response = $middleware->after( $request, $response );
		}

		$response->header( 'X-Robots-Tag', 'noindex' );

		return $response;
	}

	/**
	 * Build the middleware stack for this route.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return Middleware_Interface[]
	 */
	private function stack(): array {
		if ( null !== $this->stack ) {
			return $this->stack;
		}

		$defaults = match ( $this->scope ) {
			'customer' => array( Customer::class, Rate_Limit::class ),
			'auth'     => array( Nonce::class, No_Cache::class, Rate_Limit::class ),
			'public'   => array(),
			default    => array( Capability::class ),
		};

		$this->stack = array();

		foreach ( array_merge( $defaults, $this->middleware ) as $class ) {
			$this->stack[] = new $class( $this->container, $this );
		}

		return $this->stack;
	}
}
