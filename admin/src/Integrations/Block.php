<?php

namespace MeuMouse\Account_Genius\Integrations;

use MeuMouse\Account_Genius\Frontend\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * "Account Genius" block: places the customer panel (Classic mode) anywhere in a block layout, e.g.
 * a My Account page or template built in the Site Editor of a block theme. On a page that also
 * has the [woocommerce_my_account] shortcode, the shortcode is the panel and the block renders
 * nothing. The editor script has no build step (wp.blocks + wp.element).
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Integrations
 * @author MeuMouse.com
 */
class Block {

	/**
	 * Block name.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const NAME = 'account-genius/panel';

	/**
	 * Editor script handle.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const EDITOR_HANDLE = 'account-genius-block-editor';

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the block and its editor script.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register(): void {
		wp_register_script( self::EDITOR_HANDLE, false, array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor' ), ACCOUNT_GENIUS_VERSION, true );
		wp_add_inline_script( self::EDITOR_HANDLE, $this->editor_script() );
		wp_set_script_translations( self::EDITOR_HANDLE, 'wc-account-genius', ACCOUNT_GENIUS_DIR . 'languages' );

		register_block_type( self::NAME, array(
			'api_version'     => 3,
			'title'           => __( 'Account Genius', 'wc-account-genius' ),
			'description'     => __( 'The customer panel of the My Account page.', 'wc-account-genius' ),
			'category'        => 'woocommerce',
			'icon'            => 'id-alt',
			'keywords'        => array( 'account', 'my account', 'customer' ),
			'supports'        => array(
				'align'    => array( 'wide', 'full' ),
				'html'     => false,
				'multiple' => false,
			),
			'editor_script'   => self::EDITOR_HANDLE,
			'render_callback' => array( $this, 'render' ),
		) );
	}

	/**
	 * Render the block: the mount point on the My Account page, nothing elsewhere.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ): string {
		if ( ! Renderer::is_panel_request() ) {
			return '';
		}

		$post = get_post();

		if ( $post && has_shortcode( (string) $post->post_content, 'woocommerce_my_account' ) ) {
			return '';
		}

		return Renderer::mount_markup( 'full' === ( $attributes['align'] ?? '' ) );
	}

	/**
	 * Editor script: a placeholder, the panel itself renders on the site.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string
	 */
	private function editor_script(): string {
		return <<<'JS'
( function( blocks, element, i18n, blockEditor ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'account-genius/panel', {
		edit: function() {
			return el( 'div', blockEditor.useBlockProps( { style: { padding: '24px', border: '1px dashed #c3c4c7', borderRadius: '8px', textAlign: 'center' } } ),
				el( 'strong', null, __( 'Account Genius', 'wc-account-genius' ) ),
				el( 'p', { style: { margin: '8px 0 0', opacity: 0.7 } }, __( 'The customer panel appears here on the My Account page.', 'wc-account-genius' ) )
			);
		},
		save: function() {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor );
JS;
	}
}
