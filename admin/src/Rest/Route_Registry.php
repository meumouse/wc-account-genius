<?php

namespace MeuMouse\Account_Genius\Rest;

use MeuMouse\Account_Genius\Core\Container;
use MeuMouse\Account_Genius\Security\Rate_Limiter;
use Throwable;
use WP_Error;
use WP_HTTP_Response;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the core routes, the routes of active modules and third-party routes.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Rest
 * @author MeuMouse.com
 */
class Route_Registry {

	/**
	 * Seconds a 429 answer asks the client to wait when no rate limit said otherwise.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const DEFAULT_RETRY_AFTER = 60;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Container $container Service container.
	 */
	public function __construct( private Container $container ) {}

	/**
	 * Register the hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_filter( 'rest_pre_serve_request', array( $this, 'serve_empty_body' ), 30, 3 );
		add_filter( 'rest_request_before_callbacks', array( $this, 'start_request' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( $this, 'add_retry_after' ), 100, 3 );
	}

	/**
	 * Core route classes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function core_routes(): array {
		return array(
			Routes\Admin\Bootstrap_Get::class,
			Routes\Admin\Settings_Module_Get::class,
			Routes\Admin\Settings_Module_Update::class,
			Routes\Admin\Modules_List::class,
			Routes\Admin\Modules_Update::class,
			Routes\Admin\Plugins_Install::class,
			Routes\Admin\License_Get::class,
			Routes\Admin\License_Activate::class,
			Routes\Admin\License_Deactivate::class,
			Routes\Admin\License_Check::class,
			Routes\Admin\License_Legacy::class,
			Routes\Admin\License_Versions::class,
			Routes\Admin\License_Rollback::class,
			Routes\Admin\Updates_Check::class,
			Routes\Admin\Icons_List::class,
			Routes\Admin\Icons_Create::class,
			Routes\Admin\Icons_Delete::class,
			Routes\Admin\Tabs_Get::class,
			Routes\Admin\Tabs_Update::class,
			Routes\Admin\Appearance_Get::class,
			Routes\Admin\Appearance_Update::class,
			Routes\Admin\Appearance_Reset::class,
			Routes\Admin\Appearance_History_Get::class,
			Routes\Admin\Appearance_History_Restore::class,
			Routes\Admin\Preview_Data_Get::class,
			Routes\Admin\Tools_Export::class,
			Routes\Admin\Tools_Import::class,
			Routes\Admin\Tools_Reset::class,
			Routes\Admin\Tools_Status::class,
			Routes\Customer\Bootstrap_Get::class,
			Routes\Customer\Dashboard_Get::class,
			Routes\Customer\Navigation_Counts_Get::class,
			Routes\Customer\Orders_List::class,
			Routes\Customer\Order_Statuses_Get::class,
			Routes\Customer\Order_Get::class,
			Routes\Customer\Downloads_List::class,
			Routes\Customer\Addresses_List::class,
			Routes\Customer\Address_Get::class,
			Routes\Customer\Address_Update::class,
			Routes\Customer\Account_Get::class,
			Routes\Customer\Account_Update::class,
			Routes\Customer\Avatar_Upload::class,
			Routes\Customer\Avatar_Delete::class,
			Routes\Customer\Payment_Methods_List::class,
			Routes\Customer\Payment_Method_Delete::class,
			Routes\Customer\Payment_Method_Default::class,
			Routes\Customer\Tab_Content_Get::class,
			Routes\Customer\Screen_Get::class,
			Routes\Customer\Connection_Delete::class,
			Routes\Customer\Sessions_List::class,
			Routes\Customer\Notifications_List::class,
			Routes\Customer\Notifications_Read::class,
			Routes\Customer\Search_Get::class,
			Routes\Customer\Sessions_Delete::class,
			Routes\Customer\Privacy_Request::class,
			Routes\Auth\Login::class,
			Routes\Auth\Register::class,
			Routes\Auth\Lost_Password::class,
			Routes\Auth\Reset_Password::class,
			Routes\Auth\Logout::class,
		);
	}

	/**
	 * Instantiate and register every route class.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_routes(): void {
		$classes = $this->core_routes();

		foreach ( $this->container->get( 'modules' )->active() as $module ) {
			$classes = array_merge( $classes, $module->routes() );
		}

		/**
		 * Filter the route classes registered under account-genius/v1.
		 *
		 * @since 3.0.0
		 * @param string[] $classes Classes extending Rest\Abstract_Route.
		 */
		$classes = (array) apply_filters( 'Account_Genius/Rest/Routes', $classes );

		foreach ( array_unique( $classes ) as $class ) {
			if ( ! is_string( $class ) || ! class_exists( $class ) || ! is_subclass_of( $class, Abstract_Route::class ) ) {
				$this->container->get( 'logger' )->error( 'Skipped an invalid REST route class.', array( 'class' => is_string( $class ) ? $class : gettype( $class ) ) );
				continue;
			}

			try {
				( new $class( $this->container ) )->register();
			} catch ( Throwable $e ) {
				$this->container->get( 'logger' )->error( 'REST route failed to register.', array( 'class' => $class, 'error' => $e->getMessage() ) );
			}
		}
	}

	/**
	 * Forget the rate-limit wait of a previous request before a route of the namespace runs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed           $response Response so far (passed through).
	 * @param array           $handler Route handler.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function start_request( $response, $handler, $request ) {
		if ( $request instanceof WP_REST_Request && self::is_own_route( $request ) ) {
			Rate_Limiter::reset_retry_after();
		}

		return $response;
	}

	/**
	 * Give every 429 answer a `Retry-After` header (integer seconds) and `data.retry_after`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed           $response Route result: WP_Error, WP_REST_Response or data.
	 * @param array           $handler Route handler.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function add_retry_after( $response, $handler, $request ) {
		if ( ! $request instanceof WP_REST_Request || ! self::is_own_route( $request ) ) {
			return $response;
		}

		if ( $response instanceof WP_Error ) {
			$data = $response->get_error_data();

			if ( ! is_array( $data ) || 429 !== (int) ( $data['status'] ?? 0 ) ) {
				return $response;
			}

			$data['retry_after'] = self::retry_after_seconds( $data['retry_after'] ?? null );
			$response->add_data( $data );

			$response = rest_convert_error_to_response( $response );
			$response->header( 'Retry-After', (string) $data['retry_after'] );

			return $response;
		}

		if ( $response instanceof WP_HTTP_Response && 429 === $response->get_status() ) {
			$data = $response->get_data();

			$response->header( 'Retry-After', (string) self::retry_after_seconds( is_array( $data ) ? ( $data['data']['retry_after'] ?? null ) : null ) );
		}

		return $response;
	}

	/**
	 * Seconds of a `Retry-After`: a positive value given by the route, else the rate-limit wait,
	 * else the default.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $given Value the route set, if any.
	 * @return int
	 */
	private static function retry_after_seconds( mixed $given ): int {
		if ( is_numeric( $given ) && (int) ceil( (float) $given ) > 0 ) {
			return (int) ceil( (float) $given );
		}

		return Rate_Limiter::retry_after() > 0 ? Rate_Limiter::retry_after() : self::DEFAULT_RETRY_AFTER;
	}

	/**
	 * Whether a request targets the account-genius/v1 namespace.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	private static function is_own_route( WP_REST_Request $request ): bool {
		$route = $request->get_route();

		return '/' . ACCOUNT_GENIUS_REST_NAMESPACE === $route || str_starts_with( $route, '/' . ACCOUNT_GENIUS_REST_NAMESPACE . '/' );
	}

	/**
	 * Send no body for 204 and 304 responses of the namespace, as HTTP requires.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param bool             $served Whether the request was already served.
	 * @param WP_HTTP_Response $result Response.
	 * @param WP_REST_Request  $request Request.
	 * @return bool
	 */
	public function serve_empty_body( $served, $result, $request ) {
		if ( $served || ! $result instanceof WP_HTTP_Response || ! $request instanceof WP_REST_Request || ! self::is_own_route( $request ) ) {
			return $served;
		}

		return in_array( $result->get_status(), array( 204, 304 ), true ) ? true : $served;
	}
}
