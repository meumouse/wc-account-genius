<?php

namespace MeuMouse\Account_Genius\Ui;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard widgets described in PHP. A registered widget shows up among the widgets the merchant turns
 * on, orders and sizes on the Dashboard screen; its nodes come with GET /customer/dashboard
 * (`widgets.{id}`), built by its callback for the signed-in customer.
 *
 *     add_action( 'Account_Genius/Ui/Widgets', function ( Widgets $widgets ) {
 *         $widgets->register( 'loyalty', array(
 *             'label'  => __( 'Loyalty points', 'my-plugin' ),
 *             'size'   => 'third',
 *             'render' => fn( int $user_id, array $context ) => array( Ui::metric( … ) ),
 *         ) );
 *     } );
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
class Widgets {

	/**
	 * Widths a widget may take on the dashboard grid.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const SIZES = array( 'full', 'two_thirds', 'half', 'third' );

	/**
	 * Registered widgets by id.
	 *
	 * @since 3.0.0
	 * @var array<string, array>|null
	 */
	private ?array $widgets = null;

	/**
	 * Wire the widgets to the layout options.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'Account_Genius/Appearance/Layout', array( $this, 'layout_options' ) );
	}

	/**
	 * Register a widget.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $id Widget id.
	 * @param array  $args {
	 *     @type string   $label  Name on the Dashboard screen (required).
	 *     @type callable $render `fn( int $user_id, array $context ): array` of nodes (required);
	 *                            `$context['preview']` is true in the appearance editor.
	 *     @type string   $size   Default width: full, two_thirds, half or third.
	 * }
	 * @return bool Whether it was registered.
	 */
	public function register( string $id, array $args ): bool {
		$this->all();

		$id = sanitize_key( $id );

		if ( '' === $id || isset( $this->widgets[ $id ] ) || empty( $args['label'] ) || ! is_callable( $args['render'] ?? null ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Widget "%s" needs a unique id, a label and a render callback.', $id ) ), '3.0.0' );

			return false;
		}

		$this->widgets[ $id ] = array(
			'id'     => $id,
			'label'  => (string) $args['label'],
			'size'   => in_array( $args['size'] ?? '', self::SIZES, true ) ? $args['size'] : 'full',
			'render' => $args['render'],
		);

		return true;
	}

	/**
	 * Every widget.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function all(): array {
		if ( null === $this->widgets ) {
			$this->widgets = array();

			/**
			 * Register dashboard widgets described in PHP (`Widgets::register()`).
			 *
			 * @since 3.0.0
			 * @param Widgets $widgets The registry.
			 */
			do_action( 'Account_Genius/Ui/Widgets', $this );
		}

		return $this->widgets;
	}

	/**
	 * The widgets join the options of the Dashboard screen (`dashboard_widgets`).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $options Layout options.
	 * @return array
	 */
	public function layout_options( $options ): array {
		$options = (array) $options;

		if ( isset( $options['dashboard_widgets'] ) ) {
			foreach ( $this->all() as $id => $widget ) {
				$options['dashboard_widgets']['options'][ $id ] = $widget['label'];
			}
		}

		return $options;
	}

	/**
	 * Nodes of the enabled widgets for a customer: widget id => payload.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int      $user_id Customer.
	 * @param string[] $enabled Enabled widget ids (layout `dashboard_widgets`).
	 * @param bool     $preview Appearance editor.
	 * @return array<string, array>
	 */
	public function payloads( int $user_id, array $enabled, bool $preview = false ): array {
		$payloads = array();

		foreach ( array_intersect_key( $this->all(), array_flip( $enabled ) ) as $id => $widget ) {
			$payloads[ $id ] = Ui::payload( (array) call_user_func( $widget['render'], $user_id, array( 'preview' => $preview ) ) );
		}

		return $payloads;
	}

	/**
	 * Default sizes of the widgets: id => size (the Dashboard screen's choice wins).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, string>
	 */
	public function sizes(): array {
		return array_column( $this->all(), 'size', 'id' );
	}
}
