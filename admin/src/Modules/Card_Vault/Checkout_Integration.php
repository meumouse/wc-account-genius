<?php

namespace MeuMouse\Account_Genius\Modules\Card_Vault;

use MeuMouse\Account_Genius\Core\Vite_Manifest;
use MeuMouse\Account_Genius\Settings\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * "Fill with a saved card" on the checkout: loads the small checkout entry (src/checkout/main.ts)
 * for signed-in customers with saved cards, on the classic checkout (shortcode, order-pay page) or
 * the Checkout block, as the settings allow. The entry finds the card fields of the chosen payment
 * method and fills them in the browser after the vault password; nothing about the cards is
 * printed in the page.
 *
 * Gateways whose fields the generic detection (`autocomplete="cc-*"`, common names) misses describe
 * them on `Account_Genius/Card_Vault/Checkout_Adapters`. Fields inside an iframe (Stripe, Mercado
 * Pago and similar) can't be filled by any script: the button doesn't show for them.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Card_Vault
 * @author MeuMouse.com
 */
class Checkout_Integration {

	/**
	 * Script handle.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const HANDLE = 'account-genius-checkout';

	/**
	 * Vite entry.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const ENTRY = 'src/checkout/main.ts';

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Card_Vault_Service $vault Vault service.
	 * @param Vault_Repository   $vaults Stored vaults.
	 * @param Repository         $settings Settings.
	 * @param Vite_Manifest      $vite Built assets.
	 */
	public function __construct( private Card_Vault_Service $vault, private Vault_Repository $vaults, private Repository $settings, private Vite_Manifest $vite ) {}

	/**
	 * Hooks.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
	}

	/**
	 * Enqueue the checkout entry when the customer has cards to fill in.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function enqueue(): void {
		if ( ! $this->applies() || ! $this->vite->enqueue( self::ENTRY, self::HANDLE, array( 'wp-i18n' ) ) ) {
			return;
		}

		wp_set_script_translations( self::HANDLE, 'wc-account-genius', ACCOUNT_GENIUS_DIR . 'languages' );

		// The panel's tokens for the dialogs (mounted in an #ag-customer root at the end of the page)
		// and for the button placed next to the payment fields (.ag-vault-fill).
		$tokens = (string) account_genius()?->container()->get( 'appearance' )->customer_css();

		wp_register_style( self::HANDLE . '-tokens', false, array(), ACCOUNT_GENIUS_VERSION );
		wp_add_inline_style( self::HANDLE . '-tokens', $tokens . str_replace( '#ag-customer', '.ag-vault-fill', $tokens ) );
		wp_enqueue_style( self::HANDLE . '-tokens' );

		$config = array(
			'restUrl'     => esc_url_raw( rest_url( ACCOUNT_GENIUS_REST_NAMESPACE . '/' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'userId'      => get_current_user_id(),
			'lockMinutes' => $this->vault->lock_minutes(),
			'surface'     => $this->is_block_checkout() ? 'blocks' : 'classic',
			'adapters'    => (object) $this->adapters(),
		);

		wp_add_inline_script( self::HANDLE, 'window.accountGeniusCheckout = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Whether the button belongs on this page: a checkout (or order-pay) page of the enabled kind,
	 * for a customer whose vault has cards.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public function applies(): bool {
		if ( ! is_user_logged_in() || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || ! $this->vault->is_ready() ) {
			return false;
		}

		$key = $this->is_block_checkout() ? 'checkout_blocks' : 'checkout_classic';

		if ( ! (bool) $this->settings->get( Card_Vault_Module::ID, $key, true ) ) {
			return false;
		}

		$vault = $this->vaults->get( get_current_user_id() );

		return null !== $vault && is_array( $vault['wrapped_dek'] ) && ! empty( $vault['cards'] );
	}

	/**
	 * Field selectors by gateway id, for gateways the generic detection misses.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array<string, array>
	 */
	public function adapters(): array {
		/**
		 * Filter how the checkout finds the card fields of a gateway: `gateway_id => array(...)` with
		 * CSS selectors, relative to the gateway's fields box: `number`, `holder`, `expiry` (one field)
		 * or `month` and `year`, `cvv` (focused after filling) and `expiry_format` (`MM/YY`,
		 * `MM / YY`, `MM/YYYY`). A missing key falls back to the generic detection. Gateways that need
		 * code register a filler with `window.accountGeniusCardFillers[gatewayId] = fn` instead.
		 *
		 * @since 3.0.0
		 * @param array<string, array> $adapters Adapters.
		 */
		$adapters = (array) apply_filters( 'Account_Genius/Card_Vault/Checkout_Adapters', array() );
		$keys     = array( 'number', 'holder', 'expiry', 'month', 'year', 'cvv', 'expiry_format' );
		$clean    = array();

		foreach ( $adapters as $gateway => $adapter ) {
			if ( ! is_string( $gateway ) || ! is_array( $adapter ) ) {
				continue;
			}

			$clean[ sanitize_key( $gateway ) ] = array_map( 'strval', array_intersect_key( $adapter, array_flip( $keys ) ) );
		}

		return $clean;
	}

	/**
	 * Whether the page uses the Checkout block (otherwise the classic shortcode form).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	private function is_block_checkout(): bool {
		$page = (int) get_queried_object_id();

		return $page > 0 && has_block( 'woocommerce/checkout', $page );
	}
}
