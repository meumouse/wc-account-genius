<?php

namespace MeuMouse\Account_Genius\Auth;

use MeuMouse\Account_Genius\Icons\Icon_Ref;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Ways to sign in other than the password: social login plugins and Account Genius's own modules
 * (Google, WhatsApp). Each provider shows a button on the sign-in and registration screens, in the
 * order and position the registry gives, and, when it can be linked to an existing account, a row of
 * the "Connected accounts" card of the account details.
 *
 *     add_action( 'Account_Genius/Auth/Providers', function ( Providers $providers ) {
 *         $providers->register( 'facebook', array(
 *             'label' => __( 'Continue with Facebook', 'my-plugin' ),
 *             'mark'  => array( 'source' => 'boxicons', 'name' => 'facebook', 'pack' => 'brands' ),
 *             'url'   => fn( string $context ) => my_plugin_facebook_url( $context ),
 *             'account' => array(
 *                 'linked' => fn( int $user_id ) => my_plugin_facebook_name( $user_id ), // '' when not linked
 *                 'link'   => fn( int $user_id ) => my_plugin_facebook_url( 'link' ),
 *                 'unlink' => fn( int $user_id ) => my_plugin_facebook_unlink( $user_id ),
 *             ),
 *         ) );
 *     } );
 *
 * Buttons open the provider's URL (`url`, or `start`: a REST route the panel calls with POST and
 * whose answer has the `url`, e.g. to keep the state server-side). Providers drawn by the panel itself
 * (`type` component: WhatsApp's code form) only take part in the order.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Auth
 * @author MeuMouse.com
 */
class Providers {

	/**
	 * Providers by id.
	 *
	 * @since 3.0.0
	 * @var array<string, array>|null
	 */
	private ?array $providers = null;

	/**
	 * Register a provider.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Provider id.
	 * @param array  $args {
	 *     @type string          $label    Button text (required); `labels` per context: login, register.
	 *     @type array           $labels   Button text per context.
	 *     @type array|string    $mark     Icon reference (a brand logo), a Boxicons name, or a mark the
	 *                                     panel bundles (`google`, `whatsapp`).
	 *     @type callable        $url      `fn( string $context ): string` URL the button opens.
	 *     @type string          $start    Or a REST route (relative to the REST root) the panel POSTs
	 *                                     `context` to; its answer has the `url` to open.
	 *     @type string          $type     `redirect` (default) or `component` (drawn by the panel).
	 *     @type string          $position `above` (default) or `below` the form.
	 *     @type string[]        $contexts Screens with the button: login, register (default both).
	 *     @type int             $order    Order among the providers (default 10).
	 *     @type callable        $ready    `fn(): bool`: hide the button while the provider can't work.
	 *     @type array           $account  "Connected accounts" row: `linked` (`fn( int $user_id ):
	 *                                     string`, what is linked, '' when nothing), `link` (`fn( int
	 *                                     $user_id ): string` URL that links one) and `unlink` (`fn( int
	 *                                     $user_id ): true|WP_Error`).
	 * }
	 * @return bool Whether it was registered.
	 */
	public function register( string $id, array $args ): bool {
		$this->all();

		$id = sanitize_key( $id );

		if ( '' === $id || isset( $this->providers[ $id ] ) || empty( $args['label'] ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Sign-in provider "%s" needs a unique id and a label.', $id ) ), '3.0.0' );

			return false;
		}

		$type = 'component' === ( $args['type'] ?? '' ) ? 'component' : 'redirect';

		if ( 'redirect' === $type && ! is_callable( $args['url'] ?? null ) && empty( $args['start'] ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Sign-in provider "%s" needs a url callback or a start route.', $id ) ), '3.0.0' );

			return false;
		}

		$account = (array) ( $args['account'] ?? array() );

		$this->providers[ $id ] = array(
			'id'       => $id,
			'label'    => (string) $args['label'],
			'labels'   => array_map( 'strval', (array) ( $args['labels'] ?? array() ) ),
			'mark'     => $args['mark'] ?? '',
			'url'      => is_callable( $args['url'] ?? null ) ? $args['url'] : null,
			'start'    => (string) ( $args['start'] ?? '' ),
			'type'     => $type,
			'position' => 'below' === ( $args['position'] ?? '' ) ? 'below' : 'above',
			'contexts' => array_values( array_intersect( array( 'login', 'register' ), (array) ( $args['contexts'] ?? array( 'login', 'register' ) ) ) ),
			'order'    => (int) ( $args['order'] ?? 10 ),
			'ready'    => is_callable( $args['ready'] ?? null ) ? $args['ready'] : null,
			'account'  => is_callable( $account['linked'] ?? null ) ? array(
				'linked' => $account['linked'],
				'link'   => is_callable( $account['link'] ?? null ) ? $account['link'] : null,
				'unlink' => is_callable( $account['unlink'] ?? null ) ? $account['unlink'] : null,
			) : null,
		);

		return true;
	}

	/**
	 * Every provider, in order.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function all(): array {
		if ( null === $this->providers ) {
			$this->providers = array();

			/**
			 * Register ways to sign in other than the password (`Providers::register()`).
			 *
			 * @since 3.0.0
			 * @param Providers $providers The registry.
			 */
			do_action( 'Account_Genius/Auth/Providers', $this );
		}

		$providers = $this->providers;

		uasort( $providers, fn( $a, $b ) => $a['order'] <=> $b['order'] );

		return $providers;
	}

	/**
	 * One provider, or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Provider id.
	 * @return array|null
	 */
	public function get( string $id ): ?array {
		return $this->all()[ $id ] ?? null;
	}

	/**
	 * The buttons of the sign-in screens (boot payload `auth_providers`), for the providers that can
	 * work now.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function for_panel(): array {
		$list = array();

		foreach ( $this->all() as $id => $provider ) {
			if ( null !== $provider['ready'] && ! call_user_func( $provider['ready'] ) ) {
				continue;
			}

			$entry = array(
				'id'       => $id,
				'label'    => $provider['label'],
				'labels'   => (object) $provider['labels'],
				'mark'     => $this->mark( $provider['mark'] ),
				'type'     => $provider['type'],
				'position' => $provider['position'],
				'contexts' => $provider['contexts'],
			);

			if ( '' !== $provider['start'] ) {
				$entry['start'] = esc_url_raw( rest_url( ltrim( $provider['start'], '/' ) ) );
			} elseif ( null !== $provider['url'] ) {
				$entry['urls'] = (object) array_filter( array_combine(
					$provider['contexts'],
					array_map( fn( $context ) => esc_url_raw( (string) call_user_func( $provider['url'], $context ) ), $provider['contexts'] )
				) );
			}

			$list[] = $entry;
		}

		return $list;
	}

	/**
	 * Rows of the "Connected accounts" card for a customer: providers that can be linked.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array[]
	 */
	public function for_account( int $user_id ): array {
		$rows = array();

		foreach ( $this->all() as $id => $provider ) {
			if ( null === $provider['account'] || ( null !== $provider['ready'] && ! call_user_func( $provider['ready'] ) ) ) {
				continue;
			}

			$linked = (string) call_user_func( $provider['account']['linked'], $user_id );

			$rows[] = array(
				'id'         => $id,
				'label'      => $this->account_label( $provider ),
				'mark'       => $this->mark( $provider['mark'] ),
				'linked'     => '' !== $linked,
				'detail'     => $linked,
				'link_url'   => '' === $linked && null !== $provider['account']['link'] ? esc_url_raw( (string) call_user_func( $provider['account']['link'], $user_id ) ) : '',
				'can_unlink' => '' !== $linked && null !== $provider['account']['unlink'],
			);
		}

		return $rows;
	}

	/**
	 * Unlink a provider from a customer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Provider id.
	 * @param int    $user_id Customer.
	 * @return true|WP_Error
	 */
	public function unlink( string $id, int $user_id ): bool|WP_Error {
		$provider = $this->get( $id );

		if ( null === $provider || null === ( $provider['account']['unlink'] ?? null ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'Page not found.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		$result = call_user_func( $provider['account']['unlink'], $user_id );

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Icon references of the provider marks, for the boot payload.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array[]
	 */
	public function icon_refs(): array {
		return array_values( array_filter( array_map( fn( $provider ) => is_array( $this->mark( $provider['mark'] ) ) ? $this->mark( $provider['mark'] ) : array(), $this->all() ) ) );
	}

	/**
	 * Refuse a sign-in that still needs a second step (a second factor, an e-mail confirmation): the
	 * `Account_Genius/Auth/Login_Challenge` filter returns a `WP_Error`, whose `challenge` data (nodes)
	 * the sign-in screen shows under the message.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed   $result Null, or an error already.
	 * @param WP_User $user User whose password matched.
	 * @return mixed
	 */
	public function challenge( mixed $result, WP_User $user ): mixed {
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		/**
		 * Ask for a second step before a sign-in through the panel completes (the password already
		 * matched): return a `WP_Error` (status 401 or 403) to refuse it; `challenge` in its data
		 * (nodes, `Ui\Ui`) shows under the message, e.g. how to finish signing in.
		 *
		 * @since 3.0.0
		 * @param WP_Error|null $error Null to let the sign-in go on.
		 * @param WP_User       $user User.
		 */
		$error = apply_filters( 'Account_Genius/Auth/Login_Challenge', null, $user );

		if ( ! is_wp_error( $error ) ) {
			return null;
		}

		$data = (array) $error->get_error_data();

		if ( isset( $data['challenge'] ) && is_array( $data['challenge'] ) ) {
			$data['challenge'] = \MeuMouse\Account_Genius\Ui\Ui::payload( $data['challenge'] );
		}

		return new WP_Error( $error->get_error_code(), $error->get_error_message(), array_merge( array( 'status' => 401 ), $data ) );
	}

	/**
	 * A mark: an icon reference, or the name of a mark the panel bundles.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $mark Mark.
	 * @return array|string
	 */
	private function mark( mixed $mark ): array|string {
		if ( in_array( $mark, array( 'google', 'whatsapp' ), true ) ) {
			return $mark;
		}

		$ref = is_string( $mark ) ? Icon_Ref::boxicons( $mark ) : Icon_Ref::sanitize( $mark );

		return array() === $ref ? '' : $ref;
	}

	/**
	 * Name of a provider in the "Connected accounts" card: the label without the call to action.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $provider Provider.
	 * @return string
	 */
	private function account_label( array $provider ): string {
		return (string) ( $provider['labels']['account'] ?? $provider['label'] );
	}
}
