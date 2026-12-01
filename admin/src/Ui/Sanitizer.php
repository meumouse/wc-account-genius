<?php

namespace MeuMouse\Account_Genius\Ui;

use MeuMouse\Account_Genius\Core\Logger;
use MeuMouse\Account_Genius\Icons\Icon_Ref;

defined( 'ABSPATH' ) || exit;

/**
 * Validates node trees against the `Catalog` before they leave the server: unknown components and
 * props are dropped, text stays text (the panel escapes it), URLs are escaped, HTML only survives in
 * the `html` component (through `wp_kses_post()`), requests only reach this site's REST root, and the
 * tree is capped in depth and size. Icons are collected so the payload carries their SVG data
 * (runtime icons are never bundled).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Ui
 * @author MeuMouse.com
 */
class Sanitizer {

	/**
	 * Deepest node level kept (a modal's content counts as one level down).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_DEPTH = 12;

	/**
	 * Most nodes kept in one tree.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_NODES = 500;

	/**
	 * Most entries kept in a list prop (`items`, `numbers`).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_ITEMS = 200;

	/**
	 * Longest text kept, in characters.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_TEXT = 10000;

	/**
	 * HTTP methods of request actions.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	private const METHODS = array( 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' );

	/**
	 * What a request action does after success.
	 *
	 * @since 3.0.0
	 * @var string[]
	 */
	private const THEN = array( 'none', 'reload', 'replace', 'redirect' );

	/**
	 * Nodes kept so far in the current tree.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	private int $count = 0;

	/**
	 * Icon references found in the current tree, keyed by `Icon_Ref::key()`.
	 *
	 * @since 3.0.0
	 * @var array
	 */
	private array $icons = array();

	/**
	 * Create the sanitizer.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Catalog     $catalog Components.
	 * @param Logger|null $logger Logs dropped nodes in debug mode.
	 */
	public function __construct( private Catalog $catalog, private ?Logger $logger = null ) {}

	/**
	 * Validate a list of nodes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $nodes Nodes (`Node` objects or arrays).
	 * @return array{nodes: array[], icons: array[]} Clean nodes and the icon references they use.
	 */
	public function sanitize( array $nodes ): array {
		$this->count = 0;
		$this->icons = array();

		$clean = $this->nodes( $nodes, 1 );

		return array(
			'nodes' => $clean,
			'icons' => array_values( $this->icons ),
		);
	}

	/**
	 * Validate sibling nodes.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $nodes Nodes.
	 * @param int   $depth Level of these nodes.
	 * @return array[]
	 */
	private function nodes( mixed $nodes, int $depth ): array {
		if ( ! is_array( $nodes ) ) {
			return array();
		}

		if ( $depth > self::MAX_DEPTH ) {
			$this->dropped( 'too deep', array( 'depth' => $depth ) );

			return array();
		}

		$clean = array();

		foreach ( $nodes as $node ) {
			$node = $this->node( $node, $depth );

			if ( null !== $node ) {
				$clean[] = $node;
			}
		}

		return $clean;
	}

	/**
	 * Validate one node.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $node Node or array.
	 * @param int   $depth Level.
	 * @return array|null
	 */
	private function node( mixed $node, int $depth ): ?array {
		if ( $node instanceof Node ) {
			$node = $node->to_array();
		}

		if ( ! is_array( $node ) || ! is_string( $node['component'] ?? null ) ) {
			return null;
		}

		$name = $node['component'];
		$spec = $this->catalog->get( $name );

		if ( null === $spec ) {
			$this->dropped( 'unknown component', array( 'component' => $name ) );

			return null;
		}

		if ( $this->count >= self::MAX_NODES ) {
			$this->dropped( 'too many nodes', array( 'component' => $name ) );

			return null;
		}

		++$this->count;

		$given = is_array( $node['props'] ?? null ) ? $node['props'] : array();
		$props = $this->props( array_merge( $this->catalog->defaults_for( $name ), $given ), $spec['props'], $depth );

		if ( null === $props ) {
			$this->dropped( 'missing a required prop', array( 'component' => $name ) );

			return null;
		}

		$clean = array( 'component' => $name );

		if ( array() !== $props ) {
			$clean['props'] = $props;
		}

		if ( $spec['children'] && ! empty( $node['children'] ) ) {
			$children = $this->nodes( $node['children'], $depth + 1 );

			if ( array() !== $children ) {
				$clean['children'] = $children;
			}
		}

		if ( false !== $spec['action'] && isset( $node['action'] ) ) {
			$action = $this->action( $node['action'], true === $spec['action'] ? Action::TYPES : $spec['action'], $depth );

			if ( null !== $action ) {
				$clean['action'] = $action;
			}
		}

		$key = is_scalar( $node['key'] ?? null ) ? preg_replace( '/[^A-Za-z0-9_:.-]/', '', (string) $node['key'] ) : '';

		if ( '' !== $key ) {
			$clean['key'] = $key;
		}

		return $clean;
	}

	/**
	 * Validate props against their specs.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $props Props.
	 * @param array $specs Name => spec.
	 * @param int   $depth Level of the node (for `nodes` props).
	 * @return array|null Clean props, or null when a required one is missing.
	 */
	private function props( array $props, array $specs, int $depth ): ?array {
		$clean = array();

		foreach ( $specs as $name => $spec ) {
			$value = array_key_exists( $name, $props ) ? $this->value( $props[ $name ], (array) $spec, $depth ) : null;

			if ( null === $value || '' === $value || array() === $value ) {
				if ( ! empty( $spec['required'] ) ) {
					return null;
				}

				continue;
			}

			$clean[ $name ] = $value;
		}

		return $clean;
	}

	/**
	 * Validate one value.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Value.
	 * @param array $spec Spec.
	 * @param int   $depth Level of the node.
	 * @return mixed Clean value, or null to drop it.
	 */
	private function value( mixed $value, array $spec, int $depth ): mixed {
		switch ( $spec['type'] ?? 'string' ) {
			case 'string':
			case 'text':
				return is_scalar( $value ) && ! is_bool( $value ) ? $this->text( (string) $value ) : null;

			case 'int':
				return is_numeric( $value ) ? (int) $value : null;

			case 'number':
				return is_numeric( $value ) ? $value + 0 : null;

			case 'bool':
				return is_bool( $value ) ? $value : ( is_scalar( $value ) ? (bool) $value : null );

			case 'scalar':
				if ( is_int( $value ) || is_float( $value ) ) {
					return is_finite( (float) $value ) ? $value : null;
				}

				return is_string( $value ) ? $this->text( $value ) : null;

			case 'enum':
				foreach ( (array) ( $spec['values'] ?? array() ) as $allowed ) {
					if ( is_scalar( $value ) && (string) $allowed === (string) $value ) {
						return $allowed;
					}
				}

				return $spec['default'] ?? null;

			case 'icon':
				return $this->icon( $value );

			case 'url':
				return is_string( $value ) ? $this->url( $value, (array) ( $spec['protocols'] ?? array( 'http', 'https', 'mailto', 'tel' ) ) ) : null;

			case 'html':
				return is_string( $value ) ? wp_kses_post( $value ) : null;

			case 'nodes':
				return $this->nodes( $value instanceof Node ? array( $value ) : $value, $depth + 1 );

			case 'numbers':
				if ( ! is_array( $value ) ) {
					return null;
				}

				return array_values( array_map( fn( $number ) => $number + 0, array_slice( array_filter( $value, 'is_numeric' ), 0, self::MAX_ITEMS ) ) );

			case 'items':
				return $this->items( $value, (array) ( $spec['fields'] ?? array() ), $depth );

			case 'link':
				return $this->link( $value );
		}

		return null;
	}

	/**
	 * Validate the items of a list prop; items missing a required field are dropped.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $items Items.
	 * @param array $fields Field specs.
	 * @param int   $depth Level of the node.
	 * @return array[]|null
	 */
	private function items( mixed $items, array $fields, int $depth ): ?array {
		if ( ! is_array( $items ) ) {
			return null;
		}

		$clean = array();

		foreach ( array_slice( array_values( $items ), 0, self::MAX_ITEMS ) as $item ) {
			$item = is_array( $item ) ? $this->props( $item, $fields, $depth ) : null;

			if ( null !== $item ) {
				$clean[] = $item;
			}
		}

		return $clean;
	}

	/**
	 * Validate a link field: a label with a URL or a panel endpoint.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $link Link.
	 * @return array|null
	 */
	private function link( mixed $link ): ?array {
		if ( ! is_array( $link ) ) {
			return null;
		}

		$label = is_scalar( $link['label'] ?? null ) ? $this->text( (string) $link['label'] ) : '';
		$url   = is_string( $link['url'] ?? null ) ? $this->url( $link['url'] ) : '';

		if ( '' !== $url ) {
			return array( 'label' => $label, 'url' => $url, 'new_tab' => ! empty( $link['new_tab'] ) );
		}

		$endpoint = is_string( $link['endpoint'] ?? null ) ? sanitize_key( $link['endpoint'] ) : '';

		if ( '' !== $endpoint ) {
			return array( 'label' => $label, 'endpoint' => $endpoint, 'value' => is_scalar( $link['value'] ?? null ) ? sanitize_text_field( (string) $link['value'] ) : '' );
		}

		return null;
	}

	/**
	 * Validate an action.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed    $action Action or array.
	 * @param string[] $types Types the component supports.
	 * @param int      $depth Level of the node (for modal content).
	 * @return array|null
	 */
	private function action( mixed $action, array $types, int $depth ): ?array {
		if ( $action instanceof Action ) {
			$action = $action->to_array();
		}

		$type = is_array( $action ) ? (string) ( $action['type'] ?? '' ) : '';

		if ( ! in_array( $type, $types, true ) ) {
			$this->dropped( 'unsupported action', array( 'type' => $type ) );

			return null;
		}

		switch ( $type ) {
			case 'link':
				$url = is_string( $action['url'] ?? null ) ? $this->url( $action['url'] ) : '';

				return '' === $url ? null : array( 'type' => 'link', 'url' => $url, 'new_tab' => ! empty( $action['new_tab'] ) );

			case 'navigate':
				$endpoint = is_string( $action['endpoint'] ?? null ) ? sanitize_key( $action['endpoint'] ) : '';

				return '' === $endpoint ? null : array(
					'type'     => 'navigate',
					'endpoint' => $endpoint,
					'value'    => is_scalar( $action['value'] ?? null ) ? sanitize_text_field( (string) $action['value'] ) : '',
				);

			case 'request':
				return $this->request( $action );

			case 'modal':
				$title = is_scalar( $action['title'] ?? null ) ? $this->text( (string) $action['title'] ) : '';
				$nodes = $this->nodes( $action['nodes'] ?? array(), $depth + 1 );

				if ( '' === $title || array() === $nodes ) {
					return null;
				}

				$modal = array( 'type' => 'modal', 'title' => $title, 'nodes' => $nodes );

				if ( is_scalar( $action['description'] ?? null ) && '' !== (string) $action['description'] ) {
					$modal['description'] = $this->text( (string) $action['description'] );
				}

				if ( in_array( $action['size'] ?? '', array( 'sm', 'md', 'lg' ), true ) ) {
					$modal['size'] = $action['size'];
				}

				return $modal;

			case 'copy':
				$value = is_scalar( $action['value'] ?? null ) ? $this->text( (string) $action['value'] ) : '';

				return '' === $value ? null : array(
					'type'    => 'copy',
					'value'   => $value,
					'message' => is_scalar( $action['message'] ?? null ) ? $this->text( (string) $action['message'] ) : '',
				);
		}

		return null;
	}

	/**
	 * Validate a request action. The path becomes a full URL under this site's REST root; full URLs
	 * elsewhere, protocol-relative paths and `..` segments are refused.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $action Action.
	 * @return array|null
	 */
	private function request( array $action ): ?array {
		$method = strtoupper( (string) ( $action['method'] ?? 'POST' ) );
		$path   = is_string( $action['path'] ?? null ) ? trim( $action['path'] ) : '';

		if ( ! in_array( $method, self::METHODS, true ) || '' === $path || str_starts_with( $path, '//' ) || preg_match( '#(^|/)\.\.?(/|$|\?)#', $path ) ) {
			$this->dropped( 'refused request', array( 'path' => $path ) );

			return null;
		}

		$root = rest_url();

		if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $path ) ) {
			$url = str_starts_with( $path, $root ) ? $path : '';
		} else {
			$url = rest_url( ltrim( $path, '/' ) );
		}

		$url = '' === $url ? '' : esc_url_raw( $url, array( 'http', 'https' ) );

		if ( '' === $url ) {
			$this->dropped( 'refused request', array( 'path' => $path ) );

			return null;
		}

		$then    = (string) ( $action['then'] ?? 'none' );
		$request = array(
			'type'   => 'request',
			'method' => $method,
			'url'    => $url,
			'then'   => in_array( $then, self::THEN, true ) ? $then : 'none',
		);

		if ( isset( $action['body'] ) && is_array( $action['body'] ) ) {
			$request['body'] = $this->json( $action['body'], 0 );
		}

		$confirm = $action['confirm'] ?? null;

		if ( is_scalar( $confirm ) && '' !== (string) $confirm ) {
			$confirm = array( 'title' => (string) $confirm );
		}

		if ( is_array( $confirm ) && is_scalar( $confirm['title'] ?? null ) && '' !== (string) $confirm['title'] ) {
			$request['confirm'] = array(
				'title'         => $this->text( (string) $confirm['title'] ),
				'message'       => is_scalar( $confirm['message'] ?? null ) ? $this->text( (string) $confirm['message'] ) : '',
				'confirm_label' => is_scalar( $confirm['confirm_label'] ?? null ) ? $this->text( (string) $confirm['confirm_label'] ) : '',
				'danger'        => ! empty( $confirm['danger'] ),
			);
		}

		if ( is_scalar( $action['success'] ?? null ) && '' !== (string) $action['success'] ) {
			$request['success'] = $this->text( (string) $action['success'] );
		}

		return $request;
	}

	/**
	 * Keep only JSON values (scalars, null and arrays, five levels deep) in a request body.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $data Body.
	 * @param int   $level Current level.
	 * @return array
	 */
	private function json( array $data, int $level ): array {
		$clean = array();

		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				if ( $level < 5 ) {
					$clean[ $key ] = $this->json( $value, $level + 1 );
				}
			} elseif ( null === $value || is_scalar( $value ) ) {
				$clean[ $key ] = $value;
			}
		}

		return $clean;
	}

	/**
	 * Normalize an icon (a Boxicons name or a reference) and remember it for the payload.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param mixed $value Icon.
	 * @return array|null
	 */
	private function icon( mixed $value ): ?array {
		$ref = is_string( $value ) ? Icon_Ref::boxicons( $value ) : Icon_Ref::sanitize( $value );

		if ( array() === $ref ) {
			return null;
		}

		$this->icons[ Icon_Ref::key( $ref ) ] = $ref;

		return $ref;
	}

	/**
	 * Escape a URL; empty when its protocol isn't allowed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string   $url URL.
	 * @param string[] $protocols Allowed protocols.
	 * @return string
	 */
	private function url( string $url, array $protocols = array( 'http', 'https', 'mailto', 'tel' ) ): string {
		return esc_url_raw( trim( $url ), $protocols );
	}

	/**
	 * Cap a text.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $text Text.
	 * @return string
	 */
	private function text( string $text ): string {
		return mb_substr( $text, 0, self::MAX_TEXT );
	}

	/**
	 * Log a dropped node or value in debug mode, so add-on authors see why it is missing.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param string $reason Reason.
	 * @param array  $context Context.
	 * @return void
	 */
	private function dropped( string $reason, array $context ): void {
		if ( $this->logger && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$this->logger->warning( 'UI node dropped: ' . $reason, $context );
		}
	}
}
