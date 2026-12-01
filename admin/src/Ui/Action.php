<?php

namespace MeuMouse\Account_Genius\Ui;

use JsonSerializable;

defined( 'ABSPATH' ) || exit;

/**
 * What pressing a node does in the customer panel:
 *
 * - `link`: open a URL (a page of the store, an external site), optionally in a new tab;
 * - `navigate`: go to a screen of the panel by its My Account endpoint (`view-order`, 42);
 * - `request`: call a REST route of this site (nonce included), after an optional confirmation, then
 *   reload the node tree, replace it with the nodes the route answers or follow its `redirect`;
 * - `modal`: open a dialog with more nodes (a bottom sheet on phones);
 * - `copy`: copy a value (coupon code, Pix key) and confirm with a toast.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
final class Action implements JsonSerializable {

	/**
	 * Action types.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	public const TYPES = array( 'link', 'navigate', 'request', 'modal', 'copy' );

	/**
	 * Create an action.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $type One of TYPES.
	 * @param array  $args Arguments of the type.
	 */
	private function __construct( private string $type, private array $args ) {}

	/**
	 * Open a URL.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $url URL (http, https, mailto or tel).
	 * @param bool   $new_tab Open in a new tab.
	 * @return self
	 */
	public static function link( string $url, bool $new_tab = false ): self {
		return new self( 'link', array( 'url' => $url, 'new_tab' => $new_tab ) );
	}

	/**
	 * Go to a screen of the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string     $endpoint My Account endpoint key (`orders`, `view-order`, an add-on's).
	 * @param string|int $value Endpoint value (an order id).
	 * @return self
	 */
	public static function navigate( string $endpoint, string|int $value = '' ): self {
		return new self( 'navigate', array( 'endpoint' => $endpoint, 'value' => (string) $value ) );
	}

	/**
	 * Call a REST route of this site.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $method GET, POST, PUT, PATCH or DELETE.
	 * @param string $path Route relative to the REST root (`account-genius/v1/customer/x`,
	 *                     `my-plugin/v1/redeem`); a full URL is accepted only under the REST root.
	 * @param array  $options {
	 *     @type array        $body JSON body.
	 *     @type string|array $confirm Question asked first: a title, or `title`, `message`,
	 *                                 `confirm_label`, `danger`.
	 *     @type string       $then After success: `none` (default), `reload` (the host reloads the
	 *                              nodes), `replace` (the answer is a payload of new nodes) or
	 *                              `redirect` (the answer has a `redirect` URL).
	 *     @type string       $success Toast shown after success (otherwise the answer's `message`).
	 * }
	 * @return self
	 */
	public static function request( string $method, string $path, array $options = array() ): self {
		return new self( 'request', array_merge( $options, array( 'method' => $method, 'path' => $path ) ) );
	}

	/**
	 * Open a dialog.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $title Title.
	 * @param array  $nodes Content.
	 * @param array  $options `description`, `size` (sm, md, lg).
	 * @return self
	 */
	public static function modal( string $title, array $nodes, array $options = array() ): self {
		return new self( 'modal', array_merge( $options, array( 'title' => $title, 'nodes' => $nodes ) ) );
	}

	/**
	 * Copy a value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $value Value.
	 * @param string $message Toast shown after copying (default "Copied").
	 * @return self
	 */
	public static function copy( string $value, string $message = '' ): self {
		return new self( 'copy', array( 'value' => $value, 'message' => $message ) );
	}

	/**
	 * Plain array (not validated).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function to_array(): array {
		return array_merge( array( 'type' => $this->type ), Node::plain( $this->args ) );
	}

	/**
	 * JSON shape.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array
	 */
	public function jsonSerialize(): array {
		return $this->to_array();
	}
}
