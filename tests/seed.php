<?php

/**
 * Demo data for trying every page of the customer panel by hand, run through WP-CLI by
 * scripts/seed.mjs (`npm run seed`):
 *
 *   wp eval-file tests/seed.php seed [mode=canvas|classic] [password=<password>]
 *   wp eval-file tests/seed.php clean
 *
 * `seed` creates a customer (login `ag_demo`) with a full history: two dozen orders over the last
 * year in every status (pending, failed, on hold, processing, completed, cancelled, refunded and
 * partly refunded), shipping and tracking numbers, order notes, a coupon, downloadable products,
 * saved cards (one valid, one expiring, one expired), notifications, signed-in devices, a help
 * tab built from sections and, with WooCommerce Subscriptions, subscriptions in every state (active
 * with two items, renewals and a note; in a free trial; on hold; ending; cancelled). It turns the
 * panel features on (notifications, search, devices, privacy requests) and the Subscriptions
 * features the panel shows (early renewal in a dialog, the auto-renew toggle) after backing up
 * those options. Running it again replaces the previous demo data. `clean` removes everything it made
 * and restores the options. Emails are not sent while it runs.
 *
 * @since 3.0.0
 * @package MeuMouse\Account_Genius\Tests
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/user.php';

const ACCOUNT_GENIUS_SEED_LOGIN     = 'ag_demo';
const ACCOUNT_GENIUS_SEED_EMAIL     = 'ag_demo@example.test';
const ACCOUNT_GENIUS_SEED_PREFIX    = 'AG Seed ';
const ACCOUNT_GENIUS_SEED_COUPON    = 'agseed10';
const ACCOUNT_GENIUS_SEED_BACKUP    = 'account_genius_seed_backup';
const ACCOUNT_GENIUS_SEED_DIRECTORY = 'account_genius_seed_download_directory';
const ACCOUNT_GENIUS_SEED_MISSING   = '__account_genius_missing__';
const ACCOUNT_GENIUS_SEED_OPTIONS   = array(
	'account_genius_settings',
	'account_genius_tabs',
	'woocommerce_subscriptions_enable_early_renewal',
	'woocommerce_subscriptions_enable_early_renewal_via_modal',
	'woocommerce_subscriptions_enable_auto_renewal_toggle',
);

/**
 * Print one line of progress.
 *
 * @param string $message Message.
 * @return void
 */
function account_genius_seed_log( string $message ): void {
	echo $message . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
}

/**
 * Remove what a previous run left behind: orders, subscriptions, products, coupon, files, customer.
 *
 * @return void
 */
function account_genius_seed_clean(): void {
	$user = get_user_by( 'login', ACCOUNT_GENIUS_SEED_LOGIN );

	if ( $user ) {
		if ( function_exists( 'wcs_get_users_subscriptions' ) ) {
			foreach ( (array) wcs_get_users_subscriptions( $user->ID ) as $subscription ) {
				$subscription->delete( true );
			}
		}

		foreach ( wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => -1 ) ) as $order ) {
			$order->delete( true );
		}

		foreach ( WC_Payment_Tokens::get_customer_tokens( $user->ID ) as $token ) {
			WC_Payment_Tokens::delete( $token->get_id() );
		}

		WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		wp_delete_user( $user->ID );
	}

	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'any' ) ) as $product ) {
		if ( str_starts_with( $product->get_name(), ACCOUNT_GENIUS_SEED_PREFIX ) ) {
			$product->delete( true );
		}
	}

	$coupon_id = wc_get_coupon_id_by_code( ACCOUNT_GENIUS_SEED_COUPON );

	if ( $coupon_id ) {
		wp_delete_post( $coupon_id, true );
	}

	$files = account_genius_seed_files_dir();

	foreach ( (array) glob( $files['path'] . '/*' ) as $file ) {
		wp_delete_file( $file );
	}

	if ( is_dir( $files['path'] ) ) {
		rmdir( $files['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- removing the folder this script made.
	}

	$directory = (int) get_option( ACCOUNT_GENIUS_SEED_DIRECTORY, 0 );

	if ( $directory > 0 ) {
		account_genius_seed_directories()->delete_by_id( $directory );
	}

	delete_option( ACCOUNT_GENIUS_SEED_DIRECTORY );
}

/**
 * Folder of the downloadable files, inside woocommerce_uploads (protected by WooCommerce).
 *
 * @return array{path: string, url: string}
 */
function account_genius_seed_files_dir(): array {
	$uploads = wp_upload_dir( null, false );

	return array(
		'path' => wp_normalize_path( $uploads['basedir'] ) . '/woocommerce_uploads/account-genius-seed',
		'url'  => $uploads['baseurl'] . '/woocommerce_uploads/account-genius-seed',
	);
}

/**
 * Approved download directories of WooCommerce. Products whose files are outside them have their
 * downloads disabled when they are read.
 *
 * @return Automattic\WooCommerce\Internal\ProductDownloads\ApprovedDirectories\Register
 */
function account_genius_seed_directories() {
	return wc_get_container()->get( Automattic\WooCommerce\Internal\ProductDownloads\ApprovedDirectories\Register::class );
}

/**
 * Billing and shipping addresses of the demo customer.
 *
 * @return array{billing: array, shipping: array}
 */
function account_genius_seed_addresses(): array {
	// The Brazilian checkout fields plugin keeps the number in its own field and appends it.
	$brazil = class_exists( 'Extra_Checkout_Fields_For_Brazil' );

	$billing = array(
		'first_name' => 'Ana',
		'last_name'  => 'Demo',
		'company'    => '',
		'address_1'  => $brazil ? 'Rua das Flores' : 'Rua das Flores, 123',
		'address_2'  => 'Apto 42',
		'city'       => 'São Paulo',
		'state'      => 'SP',
		'postcode'   => '01310-100',
		'country'    => 'BR',
		'email'      => ACCOUNT_GENIUS_SEED_EMAIL,
		'phone'      => '+55 11 98765-4321',
	);

	$shipping = array_merge( $billing, array(
		'address_1' => $brazil ? 'Avenida Paulista' : 'Avenida Paulista, 1578',
		'address_2' => 'Sala 9',
		'postcode'  => '01310-200',
		'phone'     => '+55 11 98765-4321',
	) );

	unset( $shipping['email'] );

	return array( 'billing' => $billing, 'shipping' => $shipping );
}

/**
 * Fields of the Brazilian checkout fields plugin (number and neighborhood).
 *
 * @return array<string, string> Meta key => value.
 */
function account_genius_seed_brazil_fields(): array {
	return array(
		'billing_number'        => '123',
		'billing_neighborhood'  => 'Jardins',
		'shipping_number'       => '1578',
		'shipping_neighborhood' => 'Bela Vista',
	);
}

/**
 * Create the demo customer.
 *
 * @param string $password Password.
 * @return int User ID.
 */
function account_genius_seed_customer( string $password ): int {
	$user_id = wp_insert_user( array(
		'user_login'      => ACCOUNT_GENIUS_SEED_LOGIN,
		'user_email'      => ACCOUNT_GENIUS_SEED_EMAIL,
		'user_pass'       => $password,
		'first_name'      => 'Ana',
		'last_name'       => 'Demo',
		'display_name'    => 'Ana Demo',
		'role'            => 'customer',
		'user_registered' => gmdate( 'Y-m-d H:i:s', strtotime( '-2 years' ) ),
	) );

	if ( is_wp_error( $user_id ) ) {
		WP_CLI::error( $user_id->get_error_message() );
	}

	$customer  = new WC_Customer( $user_id );
	$addresses = account_genius_seed_addresses();

	foreach ( array( 'billing', 'shipping' ) as $type ) {
		foreach ( $addresses[ $type ] as $key => $value ) {
			$setter = "set_{$type}_{$key}";

			if ( is_callable( array( $customer, $setter ) ) ) {
				$customer->$setter( $value );
			}
		}
	}

	$customer->save();

	// The account's own phone (profile), apart from the address phones.
	update_user_meta( $user_id, MeuMouse\Account_Genius\Customer\Phone::META, '+5511987654321' );

	if ( class_exists( 'Extra_Checkout_Fields_For_Brazil' ) ) {
		foreach ( account_genius_seed_brazil_fields() as $key => $value ) {
			update_user_meta( $user_id, $key, $value );
		}
	}

	return $user_id;
}

/**
 * Create the products: physical ones (buy again) and downloadable ones (downloads).
 *
 * @return array<string, WC_Product_Simple>
 */
function account_genius_seed_products(): array {
	$files = account_genius_seed_files_dir();

	wp_mkdir_p( $files['path'] );

	/*
	 * Files are referenced by URL: WooCommerce takes "C:/…" paths for relative ones on Windows.
	 * Approve the folder when the store's list doesn't cover it yet (e.g. it holds the http://
	 * address of an https site); `clean` removes that entry again.
	 */
	$directories = account_genius_seed_directories();

	if ( ! $directories->is_valid_path( $files['url'] . '/file.txt' ) ) {
		update_option( ACCOUNT_GENIUS_SEED_DIRECTORY, $directories->add_approved_directory( $files['url'] . '/', true ), false );
	}

	$specs = array(
		'mug'      => array( 'Ceramic Mug', '39.90', '' ),
		'lamp'     => array( 'Desk Lamp', '189.00', '149.00' ),
		'notebook' => array( 'Dotted Notebook', '29.90', '' ),
		'backpack' => array( 'Canvas Backpack', '249.00', '' ),
		'bottle'   => array( 'Steel Water Bottle', '79.90', '' ),
		'headset'  => array( 'Wireless Headset', '459.00', '399.00' ),
		'ebook'    => array( 'Home Office Guide (e-book)', '49.90', '' ),
		'presets'  => array( 'Photo Presets Pack', '89.00', '' ),
	);

	$products = array();

	foreach ( $specs as $key => $spec ) {
		$product = new WC_Product_Simple();
		$product->set_name( ACCOUNT_GENIUS_SEED_PREFIX . $spec[0] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_regular_price( $spec[1] );
		$product->set_sku( 'ag-seed-' . $key );

		if ( '' !== $spec[2] ) {
			$product->set_sale_price( $spec[2] );
		}

		if ( 'ebook' === $key || 'presets' === $key ) {
			$names = 'ebook' === $key ? array( 'home-office-guide.txt', 'home-office-checklist.txt' ) : array( 'photo-presets.txt' );
			$list  = array();

			foreach ( $names as $name ) {
				file_put_contents( $files['path'] . '/' . $name, "Account Genius demo download: {$name}\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- small demo file.

				$download = new WC_Product_Download();
				$download->set_id( wp_generate_uuid4() );
				$download->set_name( ucwords( str_replace( array( '-', '.txt' ), array( ' ', '' ), $name ) ) );
				$download->set_file( $files['url'] . '/' . $name );
				$list[ $download->get_id() ] = $download;
			}

			$product->set_virtual( true );
			$product->set_downloadable( true );
			$product->set_downloads( $list );

			// The presets expire and have a download limit, the e-book doesn't.
			if ( 'presets' === $key ) {
				$product->set_download_limit( 5 );
				$product->set_download_expiry( 30 );
			}
		}

		$product->save();
		$products[ $key ] = $product;
	}

	return $products;
}

/**
 * Create the orders.
 *
 * @param int                $user_id Customer.
 * @param WC_Product_Simple[] $products Products.
 * @return WC_Order[] Orders, newest first.
 */
function account_genius_seed_orders( int $user_id, array $products ): array {
	$coupon = new WC_Coupon();
	$coupon->set_code( ACCOUNT_GENIUS_SEED_COUPON );
	$coupon->set_discount_type( 'percent' );
	$coupon->set_amount( 10 );
	$coupon->save();

	$addresses = account_genius_seed_addresses();

	/*
	 * Status, days ago, items (product => quantity), extras. Four orders fall in the last 30 days
	 * and three in the 30 before (dashboard trends); 24 orders give three pages of 10.
	 */
	$specs = array(
		array( 'pending', 1, array( 'headset' => 1 ), array() ),
		array( 'processing', 3, array( 'backpack' => 1, 'bottle' => 2 ), array( 'note' => 'Your order is being packed.' ) ),
		array( 'on-hold', 8, array( 'notebook' => 3 ), array( 'payment' => 'bacs' ) ),
		array( 'completed', 15, array( 'presets' => 1 ), array() ),
		array( 'failed', 34, array( 'lamp' => 1 ), array() ),
		array( 'completed', 41, array( 'mug' => 2, 'notebook' => 1 ), array( 'tracking' => 'BR123456789BR', 'coupon' => true ) ),
		array( 'completed', 52, array( 'ebook' => 1 ), array() ),
		array( 'refunded', 68, array( 'bottle' => 1 ), array( 'refund' => 'full' ) ),
		array( 'completed', 83, array( 'headset' => 1, 'mug' => 1 ), array( 'tracking' => 'BR987654321BR', 'note' => 'Shipped with Correios.' ) ),
		array( 'cancelled', 97, array( 'backpack' => 1 ), array() ),
		array( 'completed', 112, array( 'lamp' => 1 ), array( 'refund' => 'partial' ) ),
		array( 'completed', 130, array( 'notebook' => 2, 'bottle' => 1 ), array( 'customer_note' => 'Please leave it with the doorman.' ) ),
		array( 'completed', 151, array( 'mug' => 4 ), array( 'coupon' => true ) ),
		array( 'completed', 172, array( 'backpack' => 1 ), array() ),
		array( 'completed', 190, array( 'bottle' => 2 ), array() ),
		array( 'completed', 209, array( 'headset' => 1 ), array() ),
		array( 'completed', 228, array( 'notebook' => 5 ), array() ),
		array( 'cancelled', 240, array( 'lamp' => 2 ), array() ),
		array( 'completed', 255, array( 'mug' => 1, 'bottle' => 1 ), array() ),
		array( 'completed', 271, array( 'lamp' => 1 ), array() ),
		array( 'completed', 290, array( 'backpack' => 1, 'notebook' => 1 ), array() ),
		array( 'completed', 305, array( 'mug' => 2 ), array() ),
		array( 'completed', 322, array( 'bottle' => 3 ), array() ),
		array( 'completed', 340, array( 'headset' => 1 ), array() ),
	);

	$gateways = array(
		'bacs'   => __( 'Direct bank transfer', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own label.
		'cod'    => __( 'Cash on delivery', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own label.
		'cheque' => __( 'Check payments', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own label.
	);

	$orders = array();

	foreach ( $specs as $index => $spec ) {
		list( $status, $days, $items, $extras ) = $spec;

		$time     = time() - $days * DAY_IN_SECONDS - wp_rand( 0, 8 ) * HOUR_IN_SECONDS;
		$order    = wc_create_order( array( 'customer_id' => $user_id ) );
		$physical = false;

		foreach ( $items as $key => $quantity ) {
			$order->add_product( $products[ $key ], $quantity );
			$physical = $physical || ! $products[ $key ]->is_virtual();
		}

		$order->set_address( $addresses['billing'], 'billing' );

		if ( class_exists( 'Extra_Checkout_Fields_For_Brazil' ) ) {
			foreach ( account_genius_seed_brazil_fields() as $key => $value ) {
				if ( $physical || str_starts_with( $key, 'billing_' ) ) {
					$order->update_meta_data( '_' . $key, $value );
				}
			}
		}

		if ( $physical ) {
			$order->set_address( $addresses['shipping'], 'shipping' );

			$shipping = new WC_Order_Item_Shipping();
			$shipping->set_method_title( 0 === $index % 3 ? 'SEDEX' : 'PAC' );
			$shipping->set_method_id( 'flat_rate' );
			$shipping->set_total( 0 === $index % 3 ? '32.50' : '18.90' );
			$order->add_item( $shipping );
		}

		$payment = $extras['payment'] ?? array_keys( $gateways )[ $index % count( $gateways ) ];

		$order->set_payment_method( $payment );
		$order->set_payment_method_title( $gateways[ $payment ] );
		$order->set_customer_note( $extras['customer_note'] ?? '' );
		$order->set_date_created( $time );
		$order->calculate_totals();

		if ( ! empty( $extras['coupon'] ) ) {
			$order->apply_coupon( ACCOUNT_GENIUS_SEED_COUPON );
		}

		$order->save();

		if ( in_array( $status, array( 'processing', 'completed', 'refunded' ), true ) ) {
			$order->set_date_paid( $time + HOUR_IN_SECONDS );
		}

		if ( in_array( $status, array( 'completed', 'refunded' ), true ) ) {
			$order->set_date_completed( $time + 3 * DAY_IN_SECONDS );
		}

		$order->update_status( $status );

		if ( isset( $extras['tracking'] ) ) {
			$order->update_meta_data( '_wc_shipment_tracking_items', array(
				array(
					'tracking_provider'    => 'Correios',
					'tracking_number'      => $extras['tracking'],
					'custom_tracking_link' => 'https://rastreamento.correios.com.br/app/index.php?objeto=' . $extras['tracking'],
					'date_shipped'         => $time + 2 * DAY_IN_SECONDS,
				),
			) );
			$order->save();
		}

		if ( isset( $extras['note'] ) ) {
			$note_id   = $order->add_order_note( $extras['note'], 1 );
			$note_date = gmdate( 'Y-m-d H:i:s', $time + DAY_IN_SECONDS );

			// Dated a day after the order instead of now.
			wp_update_comment( array( 'comment_ID' => $note_id, 'comment_date' => get_date_from_gmt( $note_date ), 'comment_date_gmt' => $note_date ) );
		}

		if ( isset( $extras['refund'] ) ) {
			$amount = 'full' === $extras['refund'] ? (float) $order->get_total() : round( (float) $order->get_total() * 0.3, 2 );

			wc_create_refund( array(
				'order_id'       => $order->get_id(),
				'amount'         => $amount,
				'reason'         => 'full' === $extras['refund'] ? 'Product arrived damaged.' : 'Partial refund: late delivery.',
				'refund_payment' => false,
				'restock_items'  => false,
			) );
		}

		$orders[] = wc_get_order( $order->get_id() );
	}

	return $orders;
}

/**
 * Saved payment methods: a default card, one that expires within 60 days and an expired one
 * (both raise dashboard alerts).
 *
 * @param int $user_id Customer.
 * @return int Number of tokens.
 */
function account_genius_seed_tokens( int $user_id ): int {
	$gateways = array_keys( WC()->payment_gateways()->payment_gateways() );
	$gateway  = $gateways[0] ?? 'stripe';
	$soon     = strtotime( '+1 month' );
	$past     = strtotime( '-2 months' );

	$cards = array(
		array( 'visa', '4242', '12', gmdate( 'Y', strtotime( '+3 years' ) ), true ),
		array( 'mastercard', '5454', gmdate( 'm', $soon ), gmdate( 'Y', $soon ), false ),
		array( 'amex', '0005', gmdate( 'm', $past ), gmdate( 'Y', $past ), false ),
	);

	foreach ( $cards as $card ) {
		$token = new WC_Payment_Token_CC();
		$token->set_token( 'ag_seed_' . wp_generate_password( 16, false ) );
		$token->set_gateway_id( $gateway );
		$token->set_card_type( $card[0] );
		$token->set_last4( $card[1] );
		$token->set_expiry_month( $card[2] );
		$token->set_expiry_year( $card[3] );
		$token->set_user_id( $user_id );
		$token->set_default( $card[4] );
		$token->save();
	}

	return count( $cards );
}

/**
 * Notifications with different tones, ages and read states (replaces those the order status
 * changes added while seeding, which all carry the current time).
 *
 * @param int     $user_id Customer.
 * @param WC_Order[] $orders Orders, newest first.
 * @return int Number of notifications.
 */
function account_genius_seed_notifications( int $user_id, array $orders ): int {
	$url   = fn( WC_Order $order ) => $order->get_view_order_url();
	$items = array(
		array( 'order_status', 'Order #' . $orders[1]->get_order_number() . ' is now processing', 'We received your payment.', $url( $orders[1] ), 'package', 'info', 2 * HOUR_IN_SECONDS, false ),
		array( 'payment', 'Order #' . $orders[0]->get_order_number() . ' is waiting for payment', 'Finish the payment to confirm your order.', $orders[0]->get_checkout_payment_url(), 'credit-card', 'warning', 20 * HOUR_IN_SECONDS, false ),
		array( 'custom', 'Black Friday: 20% off sitewide', 'Use the code BLACK20 until Sunday.', home_url( '/' ), 'gift', 'success', 2 * DAY_IN_SECONDS, false ),
		array( 'order_status', 'Order #' . $orders[3]->get_order_number() . ' is now completed', 'Your downloads are ready.', $url( $orders[3] ), 'check-circle', 'success', 15 * DAY_IN_SECONDS, true ),
		array( 'order_status', 'Order #' . $orders[4]->get_order_number() . ' failed', 'The payment was declined. Try another card.', $url( $orders[4] ), 'x-circle', 'danger', 34 * DAY_IN_SECONDS, true ),
		array( 'custom', 'Your card ending in 5454 expires soon', 'Update it to keep buying in one click.', wc_get_account_endpoint_url( 'payment-methods' ), 'credit-card', 'warning', 40 * DAY_IN_SECONDS, true ),
		array( 'custom', 'Welcome to your account', 'Track orders, downloads and addresses in one place.', '', 'bell', 'neutral', 60 * DAY_IN_SECONDS, true ),
	);

	$notifications = array();

	foreach ( $items as $item ) {
		$notifications[] = array(
			'id'    => strtolower( wp_generate_password( 12, false ) ),
			'type'  => $item[0],
			'title' => $item[1],
			'text'  => $item[2],
			'url'   => $item[3],
			'icon'  => $item[4],
			'tone'  => $item[5],
			'time'  => time() - $item[6],
			'read'  => $item[7],
		);
	}

	update_user_meta( $user_id, MeuMouse\Account_Genius\Customer\Notifications_Service::META_KEY, $notifications );

	return count( $notifications );
}

/**
 * Signed-in devices: sessions with their own browser, address and sign-in time. The session
 * you open in the browser shows up as the current one.
 *
 * @param int $user_id Customer.
 * @return int Number of sessions.
 */
function account_genius_seed_sessions( int $user_id ): int {
	$devices = array(
		array( 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1', '189.45.12.77', 3 * HOUR_IN_SECONDS ),
		array( 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '177.92.3.140', 2 * DAY_IN_SECONDS ),
		array( 'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', '2804:14c:5b81:8a1a::1', 6 * DAY_IN_SECONDS ),
	);

	$manager = WP_Session_Tokens::get_instance( $user_id );

	foreach ( $devices as $device ) {
		$manager->create( time() + 14 * DAY_IN_SECONDS );
	}

	// create() records the CLI request: rewrite each session with its device.
	$sessions = (array) get_user_meta( $user_id, 'session_tokens', true );
	$index    = 0;

	foreach ( $sessions as $verifier => $session ) {
		$device = $devices[ $index++ ] ?? null;

		if ( $device ) {
			$sessions[ $verifier ] = array_merge( (array) $session, array(
				'ua'    => $device[0],
				'ip'    => $device[1],
				'login' => time() - $device[2],
			) );
		}
	}

	update_user_meta( $user_id, 'session_tokens', $sessions );

	return count( $devices );
}

/**
 * Navigation: counters on Orders and Downloads, a "Help" group with a tab built from every
 * section block, and a link to the store.
 *
 * @return void
 */
function account_genius_seed_tabs(): void {
	$repository = account_genius()->container()->get( 'tabs' );
	$tabs       = array();

	foreach ( $repository->all() as $tab ) {
		if ( in_array( $tab['id'], array( 'ag-seed-help-heading', 'ag-seed-help', 'ag-seed-store' ), true ) ) {
			continue;
		}

		if ( 'orders' === $tab['id'] ) {
			$tab['count'] = 'pending_orders';
		} elseif ( 'downloads' === $tab['id'] ) {
			$tab['count'] = 'downloads';
		}

		if ( 'customer-logout' === $tab['id'] ) {
			$tabs[] = array( 'id' => 'ag-seed-help-heading', 'type' => 'heading', 'label' => 'Help' );
			$tabs[] = array(
				'id'       => 'ag-seed-help',
				'type'     => 'sections',
				'label'    => 'Help center',
				'icon'     => array( 'source' => 'boxicons', 'name' => 'help-circle' ),
				'badge'    => 'New',
				'sections' => array(
					array( 'id' => 'intro', 'type' => 'text', 'title' => 'How can we help?', 'content' => '<p>Answers to the most common questions about orders, shipping and returns.</p>' ),
					array(
						'id'    => 'topics',
						'type'  => 'cards',
						'title' => 'Topics',
						'items' => array(
							array( 'icon' => array( 'source' => 'boxicons', 'name' => 'package' ), 'title' => 'Shipping', 'text' => 'Delivery times and tracking.', 'url' => home_url( '/' ) ),
							array( 'icon' => array( 'source' => 'boxicons', 'name' => 'refresh-cw' ), 'title' => 'Returns', 'text' => 'Return a product within 30 days.', 'url' => home_url( '/' ) ),
							array( 'icon' => array( 'source' => 'boxicons', 'name' => 'credit-card' ), 'title' => 'Payments', 'text' => 'Cards, bank transfers and refunds.', 'url' => home_url( '/' ) ),
						),
					),
					array(
						'id'    => 'faq',
						'type'  => 'faq',
						'title' => 'Frequently asked questions',
						'items' => array(
							array( 'question' => 'When will my order ship?', 'answer' => 'Orders paid before 2 pm ship the same business day.' ),
							array( 'question' => 'How do I track my order?', 'answer' => 'Open the order: the tracking number and its link are in the shipping section.' ),
							array( 'question' => 'Can I change the delivery address?', 'answer' => 'Yes, while the order is still processing. Contact us with the order number.' ),
						),
					),
					array(
						'id'    => 'links',
						'type'  => 'links',
						'title' => 'Useful links',
						'items' => array(
							array( 'icon' => array( 'source' => 'boxicons', 'name' => 'file' ), 'label' => 'Terms of service', 'url' => home_url( '/' ) ),
							array( 'icon' => array( 'source' => 'boxicons', 'name' => 'shield' ), 'label' => 'Privacy policy', 'url' => home_url( '/' ) ),
						),
					),
					array( 'id' => 'contact', 'type' => 'cta', 'title' => 'Still need help?', 'text' => 'Our team answers in up to one business day.', 'label' => 'Contact us', 'url' => home_url( '/' ) ),
				),
			);
			$tabs[] = array(
				'id'      => 'ag-seed-store',
				'type'    => 'link',
				'label'   => 'Back to the store',
				'icon'    => array( 'source' => 'boxicons', 'name' => 'store' ),
				'url'     => home_url( '/' ),
				'new_tab' => false,
			);
		}

		$tabs[] = $tab;
	}

	$saved = $repository->save( $tabs );

	if ( is_wp_error( $saved ) ) {
		WP_CLI::warning( 'Tabs not saved: ' . wp_json_encode( $saved->get_error_data() ) );
		return;
	}

	update_option( 'account_genius_flush_rewrites', 1, true );
}

/**
 * Subscriptions (WooCommerce Subscriptions only), newest first in the panel:
 *
 * - active, monthly, two items (so one can be removed), an initial order, two renewals and a note;
 * - active, in a free trial that ends in ten days;
 * - on hold, yearly (the dashboard asks to renew it);
 * - pending cancellation, ending in twenty days;
 * - cancelled (the "Ended" tab, with "Resubscribe").
 *
 * They renew manually: the dev site has no gateway that charges automatically.
 *
 * @param int                $user_id Customer.
 * @param WC_Product_Simple[] $products Products.
 * @return int|null Number of subscriptions, null without the plugin.
 */
function account_genius_seed_subscriptions( int $user_id, array $products ): ?int {
	if ( ! function_exists( 'wcs_create_subscription' ) ) {
		return null;
	}

	update_option( 'woocommerce_subscriptions_enable_early_renewal', 'yes' );
	update_option( 'woocommerce_subscriptions_enable_early_renewal_via_modal', 'yes' );
	update_option( 'woocommerce_subscriptions_enable_auto_renewal_toggle', 'yes' );

	$addresses = account_genius_seed_addresses();
	$days      = fn( int $days ) => gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
	$specs     = array(
		'cancelled'      => array( 'items' => array( 'notebook' ), 'period' => 'year', 'start' => -420, 'dates' => array() ),
		'pending-cancel' => array( 'items' => array( 'mug' ), 'period' => 'month', 'start' => -200, 'dates' => array( 'end' => 20 ) ),
		'on-hold'        => array( 'items' => array( 'lamp' ), 'period' => 'year', 'start' => -300, 'dates' => array( 'next_payment' => 65 ) ),
		'trial'          => array( 'items' => array( 'presets' ), 'period' => 'month', 'start' => -20, 'dates' => array( 'trial_end' => 10, 'next_payment' => 10 ) ),
		'active'         => array( 'items' => array( 'bottle', 'notebook' ), 'period' => 'month', 'start' => -120, 'dates' => array( 'next_payment' => 12 ) ),
	);
	$count     = 0;

	foreach ( $specs as $state => $spec ) {
		$start        = time() + $spec['start'] * DAY_IN_SECONDS;
		$parent       = wc_create_order( array( 'customer_id' => $user_id ) );
		$subscription = wcs_create_subscription( array(
			'customer_id'      => $user_id,
			'status'           => 'pending',
			'billing_period'   => $spec['period'],
			'billing_interval' => 1,
			'start_date'       => gmdate( 'Y-m-d H:i:s', $start ),
			'order_id'         => $parent instanceof WC_Order ? $parent->get_id() : 0,
		) );

		if ( is_wp_error( $subscription ) ) {
			WP_CLI::warning( 'Subscription not created: ' . $subscription->get_error_message() );
			continue;
		}

		foreach ( $spec['items'] as $key ) {
			$subscription->add_product( $products[ $key ], 1 );

			if ( $parent instanceof WC_Order ) {
				$parent->add_product( $products[ $key ], 1 );
			}
		}

		$subscription->set_address( $addresses['billing'], 'billing' );
		$subscription->set_address( $addresses['shipping'], 'shipping' );
		$subscription->set_requires_manual_renewal( true );
		$subscription->calculate_totals();

		if ( $parent instanceof WC_Order ) {
			$parent->set_address( $addresses['billing'], 'billing' );
			$parent->set_address( $addresses['shipping'], 'shipping' );
			$parent->set_date_created( $start );
			$parent->calculate_totals();
			$parent->set_status( 'completed' );
			$parent->save();
		}

		$dates = array();

		foreach ( $spec['dates'] as $type => $offset ) {
			$dates[ $type ] = $days( $offset );
		}

		try {
			account_genius_seed_subscription_state( $subscription, $state, $dates );
		} catch ( Exception $exception ) {
			WP_CLI::warning( sprintf( 'Subscription #%d (%s): %s', $subscription->get_id(), $state, $exception->getMessage() ) );
		}

		++$count;
	}

	return $count;
}

/**
 * Put a seeded subscription in its state, with its dates, renewals and note.
 *
 * @param WC_Subscription $subscription Subscription (pending).
 * @param string          $state active, trial, on-hold, pending-cancel or cancelled.
 * @param array           $dates Dates to set (UTC, MySQL format).
 * @return void
 */
function account_genius_seed_subscription_state( WC_Subscription $subscription, string $state, array $dates ): void {
	$end = $dates['end'] ?? '';

	unset( $dates['end'] );

	if ( $dates ) {
		$subscription->update_dates( $dates );
	}

	$subscription->update_status( 'active' );

	if ( 'on-hold' === $state ) {
		$subscription->update_status( 'on-hold' );
	}

	if ( 'active' === $state ) {
		foreach ( array( -60, -30 ) as $offset ) {
			$renewal = wcs_create_renewal_order( $subscription );

			if ( $renewal instanceof WC_Order ) {
				$renewal->set_date_created( time() + $offset * DAY_IN_SECONDS );
				$renewal->set_status( 'completed' );
				$renewal->save();
			}
		}

		$subscription->add_order_note( 'Your next box ships with a new seasonal blend. Thanks for staying with us!', 1 );
	}

	if ( 'pending-cancel' === $state ) {
		$subscription->update_dates( array( 'next_payment' => $end ) );
		$subscription->update_status( 'pending-cancel' );
	}

	if ( 'cancelled' === $state ) {
		$subscription->update_status( 'cancelled' );
	}
}

/**
 * Turn on the panel features the pages show (and pick the render mode when asked).
 *
 * @param string $mode canvas, classic or empty to keep the current one.
 * @return void
 */
function account_genius_seed_settings( string $mode ): void {
	$settings = (array) get_option( 'account_genius_settings', array() );
	$general  = array(
		'enable_panel'    => true,
		'notifications'   => true,
		'search'          => true,
		'show_sessions'   => true,
		'privacy_export'  => true,
		'privacy_erasure' => true,
	);

	if ( in_array( $mode, array( 'canvas', 'classic' ), true ) ) {
		$general['render_mode'] = $mode;
	}

	$settings['general'] = array_merge( (array) ( $settings['general'] ?? array() ), $general );

	update_option( 'account_genius_settings', $settings );
}

/**
 * Restore the plugin options backed up by the first seed.
 *
 * @return bool Whether a backup existed.
 */
function account_genius_seed_restore(): bool {
	$backup = get_option( ACCOUNT_GENIUS_SEED_BACKUP, false );

	if ( ! is_array( $backup ) ) {
		return false;
	}

	foreach ( $backup as $option => $value ) {
		if ( ACCOUNT_GENIUS_SEED_MISSING === $value ) {
			delete_option( $option );
		} else {
			update_option( $option, $value );
		}
	}

	delete_option( ACCOUNT_GENIUS_SEED_BACKUP );
	update_option( 'account_genius_flush_rewrites', 1, true );

	return true;
}

$account_genius_seed_command = (string) ( $args[0] ?? 'seed' );
$account_genius_seed_args    = array();

foreach ( array_slice( (array) ( $args ?? array() ), 1 ) as $account_genius_seed_arg ) {
	list( $account_genius_seed_key, $account_genius_seed_value ) = array_pad( explode( '=', (string) $account_genius_seed_arg, 2 ), 2, '' );
	$account_genius_seed_args[ $account_genius_seed_key ]       = $account_genius_seed_value;
}

// Nothing leaves the site while seeding: no order or account emails.
add_filter( 'pre_wp_mail', '__return_false' );

if ( 'clean' === $account_genius_seed_command ) {
	account_genius_seed_clean();
	$account_genius_seed_restored = account_genius_seed_restore();

	WP_CLI::success( $account_genius_seed_restored ? 'Demo data removed and plugin options restored.' : 'Demo data removed (no options backup found).' );
	return;
}

if ( 'seed' !== $account_genius_seed_command ) {
	WP_CLI::error( 'Unknown command. Use "seed" or "clean".' );
}

if ( false === get_option( ACCOUNT_GENIUS_SEED_BACKUP, false ) ) {
	$account_genius_seed_backup = array();

	foreach ( ACCOUNT_GENIUS_SEED_OPTIONS as $account_genius_seed_option ) {
		$account_genius_seed_backup[ $account_genius_seed_option ] = get_option( $account_genius_seed_option, ACCOUNT_GENIUS_SEED_MISSING );
	}

	update_option( ACCOUNT_GENIUS_SEED_BACKUP, $account_genius_seed_backup, false );
}

account_genius_seed_clean();
account_genius_seed_settings( (string) ( $account_genius_seed_args['mode'] ?? '' ) );

$account_genius_seed_password = '' !== (string) ( $account_genius_seed_args['password'] ?? '' ) ? (string) $account_genius_seed_args['password'] : wp_generate_password( 16, false );
$account_genius_seed_user_id  = account_genius_seed_customer( $account_genius_seed_password );
$account_genius_seed_products = account_genius_seed_products();
$account_genius_seed_orders   = account_genius_seed_orders( $account_genius_seed_user_id, $account_genius_seed_products );
$account_genius_seed_tokens   = account_genius_seed_tokens( $account_genius_seed_user_id );
$account_genius_seed_notes    = account_genius_seed_notifications( $account_genius_seed_user_id, $account_genius_seed_orders );
$account_genius_seed_sessions = account_genius_seed_sessions( $account_genius_seed_user_id );
$account_genius_seed_subs     = account_genius_seed_subscriptions( $account_genius_seed_user_id, $account_genius_seed_products );

account_genius_seed_tabs();
account_genius()->container()->get( 'customer.dashboard' )->flush( $account_genius_seed_user_id );

$account_genius_seed_account = home_url( '/' . get_page_uri( wc_get_page_id( 'myaccount' ) ) . '/' );

account_genius_seed_log( '' );
account_genius_seed_log( sprintf( 'Customer:        %s (ID %d)', ACCOUNT_GENIUS_SEED_LOGIN, $account_genius_seed_user_id ) );
account_genius_seed_log( sprintf( 'Password:        %s', $account_genius_seed_password ) );
account_genius_seed_log( sprintf( 'My Account:      %s', $account_genius_seed_account ) );
account_genius_seed_log( sprintf( 'Orders:          %d (pending #%s, failed #%s, refunded #%s)', count( $account_genius_seed_orders ), $account_genius_seed_orders[0]->get_order_number(), $account_genius_seed_orders[4]->get_order_number(), $account_genius_seed_orders[7]->get_order_number() ) );
account_genius_seed_log( sprintf( 'Tracking:        order #%s', $account_genius_seed_orders[5]->get_order_number() ) );
account_genius_seed_log( sprintf( 'Downloads:       %d', count( wc_get_customer_available_downloads( $account_genius_seed_user_id ) ) ) );
account_genius_seed_log( sprintf( 'Saved cards:     %d (one expiring, one expired)', $account_genius_seed_tokens ) );
account_genius_seed_log( sprintf( 'Notifications:   %d (3 unread)', $account_genius_seed_notes ) );
account_genius_seed_log( sprintf( 'Other devices:   %d', $account_genius_seed_sessions ) );
account_genius_seed_log( sprintf( 'Subscriptions:   %s', null === $account_genius_seed_subs ? 'skipped (WooCommerce Subscriptions is not active)' : (string) $account_genius_seed_subs ) );
account_genius_seed_log( '' );

WP_CLI::success( 'Demo data ready. Remove it with "npm run seed:clean".' );
