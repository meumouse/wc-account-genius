<?php

namespace MeuMouse\Account_Genius\Modules\Reviews;

use DateTimeZone;
use MeuMouse\Account_Genius\Customer\Formatter;
use MeuMouse\Account_Genius\Customer\Notifications_Service;
use MeuMouse\Account_Genius\Customer\Order_Statuses;
use MeuMouse\Account_Genius\Settings\Repository;
use WC_DateTime;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product;
use WP_Comment;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Product reviews from the panel: the products the customer bought in orders that reached one of
 * the chosen statuses (completed by default) and hasn't reviewed yet ("To review"), the reviews they
 * wrote ("My reviews") and the review form. Reviews are WooCommerce product reviews (comments of type
 * `review` with the `rating` meta), so moderation, the e-mails to the store, the "verified owner"
 * mark and the product rating work as they do on the product page.
 *
 * When an order reaches one of the statuses the customer gets a notification (right away or after
 * `delay_days`, through Action Scheduler) that links to the reviews tab.
 *
 * @since 3.0.0
 * @version 3.0.0
 * @package MeuMouse\Account_Genius\Modules\Reviews
 * @author MeuMouse.com
 */
class Reviews_Service {

	/**
	 * User meta holding the products the customer chose not to review.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const SKIPPED_META = 'account_genius_reviews_skipped';

	/**
	 * Action Scheduler hook of the delayed request.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public const REMIND_HOOK = 'account_genius_review_request';

	/**
	 * Orders looked at for products to review (newest first).
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const ORDER_LIMIT = 50;

	/**
	 * Products listed to review at most.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const PENDING_LIMIT = 30;

	/**
	 * Reviews of the customer listed at most.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const REVIEWS_LIMIT = 50;

	/**
	 * Longest review text.
	 *
	 * @since 3.0.0
	 * @var int
	 */
	public const MAX_LENGTH = 5000;

	/**
	 * Products to review computed in this request, by user.
	 *
	 * @since 3.0.0
	 * @var array<int, array[]>
	 */
	private array $memo = array();

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param Repository            $settings Settings.
	 * @param Order_Statuses        $statuses Order statuses (dates each status was reached).
	 * @param Notifications_Service $notifications Notifications.
	 */
	public function __construct( private Repository $settings, private Order_Statuses $statuses, private Notifications_Service $notifications ) {}

	/**
	 * Ask for reviews when orders reach the statuses.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 20, 4 );
		add_action( self::REMIND_HOOK, array( $this, 'remind' ) );
	}

	/**
	 * Whether WooCommerce accepts product reviews.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return bool
	 */
	public static function reviews_enabled(): bool {
		return function_exists( 'wc_reviews_enabled' ) && wc_reviews_enabled();
	}

	/**
	 * Statuses that make the products of an order ready to review (without "wc-").
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return string[]
	 */
	public function statuses(): array {
		$statuses = array_values( array_filter( array_map( 'sanitize_key', (array) $this->settings->get( Reviews_Module::ID, 'statuses', array( 'completed' ) ) ) ) );

		return empty( $statuses ) ? array( 'completed' ) : $statuses;
	}

	/**
	 * Rating options of WooCommerce (Products → Enable star rating / Star ratings should be required).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @return array{enabled: bool, required: bool}
	 */
	public function rating(): array {
		$enabled = function_exists( 'wc_review_ratings_enabled' ) && wc_review_ratings_enabled();

		return array(
			'enabled'  => $enabled,
			'required' => $enabled && function_exists( 'wc_review_ratings_required' ) && wc_review_ratings_required(),
		);
	}

	/**
	 * Everything the reviews tab shows.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array{pending: array[], reviews: array[], rating: array{enabled: bool, required: bool}}
	 */
	public function get( int $user_id ): array {
		return array(
			'pending' => $this->pending( $user_id ),
			'reviews' => $this->reviews( $user_id ),
			'rating'  => $this->rating(),
		);
	}

	/**
	 * Number of products waiting for a review (the navigation counter and the dashboard notice).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return int
	 */
	public function count( int $user_id ): int {
		return count( $this->pending( $user_id ) );
	}

	/**
	 * Products the customer bought and can review, newest order first: one entry per product (the
	 * parent of a variation), without those already reviewed or skipped.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array[]
	 */
	public function pending( int $user_id ): array {
		if ( $user_id <= 0 || ! self::reviews_enabled() ) {
			return array();
		}

		if ( isset( $this->memo[ $user_id ] ) ) {
			return $this->memo[ $user_id ];
		}

		$max_age = (int) $this->settings->get( Reviews_Module::ID, 'max_age_days', 90 );
		$delay   = (int) $this->settings->get( Reviews_Module::ID, 'delay_days', 0 ) * DAY_IN_SECONDS;
		$args    = array(
			'customer_id' => $user_id,
			'status'      => array_map( fn( $status ) => 'wc-' . $status, $this->statuses() ),
			'type'        => 'shop_order',
			'limit'       => self::ORDER_LIMIT,
			'orderby'     => 'date',
			'order'       => 'DESC',
		);

		if ( $max_age > 0 ) {
			$args['date_created'] = '>' . ( time() - $max_age * DAY_IN_SECONDS );
		}

		$excluded = array_fill_keys( array_merge( $this->reviewed_products( $user_id ), $this->skipped( $user_id ) ), true );
		$pending  = array();

		foreach ( (array) wc_get_orders( $args ) as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$reached = $this->reached( $order );

			if ( $reached + $delay > time() ) {
				continue;
			}

			foreach ( $order->get_items() as $item ) {
				$entry = $item instanceof WC_Order_Item_Product ? $this->pending_item( $item, $order, $reached ) : null;

				if ( null === $entry || isset( $excluded[ $entry['product_id'] ] ) ) {
					continue;
				}

				$excluded[ $entry['product_id'] ] = true;
				$pending[]                        = $entry;

				if ( count( $pending ) >= self::PENDING_LIMIT ) {
					break 2;
				}
			}
		}

		/**
		 * Filter the products a customer is asked to review.
		 *
		 * @since 3.0.0
		 * @param array[] $pending Products: product_id, name, image, url, order (id, number), date.
		 * @param int     $user_id Customer.
		 */
		$this->memo[ $user_id ] = array_values( (array) apply_filters( 'Account_Genius/Reviews/Pending', $pending, $user_id ) );

		return $this->memo[ $user_id ];
	}

	/**
	 * Reviews the customer wrote (approved and waiting for approval), newest first, with the store's
	 * reply when there is one.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return array[]
	 */
	public function reviews( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}

		$comments = get_comments( array(
			'user_id'   => $user_id,
			'post_type' => 'product',
			'type'      => 'review',
			'status'    => 'all',
			// Replies the customer wrote to other reviews (store staff replying as the store) are not theirs.
			'parent'    => 0,
			'number'    => self::REVIEWS_LIMIT,
			'orderby'   => 'comment_date_gmt',
			'order'     => 'DESC',
		) );

		$comments = array_values( array_filter( (array) $comments, fn( $comment ) => $comment instanceof WP_Comment ) );
		$replies  = array();

		if ( ! empty( $comments ) ) {
			$children = get_comments( array(
				'parent__in' => array_map( fn( WP_Comment $comment ) => (int) $comment->comment_ID, $comments ),
				'status'     => 'approve',
				'orderby'    => 'comment_date_gmt',
				'order'      => 'ASC',
			) );

			foreach ( (array) $children as $child ) {
				if ( $child instanceof WP_Comment && ! isset( $replies[ (int) $child->comment_parent ] ) && (int) $child->user_id !== $user_id ) {
					$replies[ (int) $child->comment_parent ] = $child;
				}
			}
		}

		return array_map( fn( WP_Comment $comment ) => $this->review( $comment, $replies[ (int) $comment->comment_ID ] ?? null ), $comments );
	}

	/**
	 * Post a review of a product the customer bought.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int    $user_id Customer.
	 * @param int    $product_id Product (a variation counts as its parent).
	 * @param int    $rating Stars, 1 to 5 (0 for none, when ratings aren't required).
	 * @param string $content Review text.
	 * @return array|WP_Error The reviews tab data, with `created` (the new review).
	 */
	public function create( int $user_id, int $product_id, int $rating, string $content ): array|WP_Error {
		$user    = get_userdata( $user_id );
		$product = $this->review_product( $product_id );

		if ( ! self::reviews_enabled() || ! $user || ! $product || ! comments_open( $product->get_id() ) ) {
			return new WP_Error( 'account_genius_not_found', __( 'This product cannot be reviewed.', 'wc-account-genius' ), array( 'status' => 404 ) );
		}

		if ( ! wc_customer_bought_product( '', $user_id, $product->get_id() ) ) {
			return new WP_Error( 'account_genius_forbidden', __( 'Only products you bought can be reviewed here.', 'wc-account-genius' ), array( 'status' => 403 ) );
		}

		if ( in_array( $product->get_id(), $this->reviewed_products( $user_id ), true ) ) {
			return new WP_Error( 'account_genius_conflict', __( 'You already reviewed this product.', 'wc-account-genius' ), array( 'status' => 409 ) );
		}

		$errors  = array();
		$options = $this->rating();
		$content = trim( $content );

		if ( $options['enabled'] && ( $rating < 0 || $rating > 5 || ( $options['required'] && 0 === $rating ) ) ) {
			$errors['rating'] = __( 'Choose a rating from 1 to 5 stars.', 'wc-account-genius' );
		}

		if ( '' === $content ) {
			$errors['content'] = __( 'Write a few words about the product.', 'wc-account-genius' );
		} elseif ( mb_strlen( $content ) > self::MAX_LENGTH ) {
			/* translators: %d: maximum number of characters */
			$errors['content'] = sprintf( __( 'Use at most %d characters.', 'wc-account-genius' ), self::MAX_LENGTH );
		}

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'account_genius_validation_failed', __( 'Check the review and try again.', 'wc-account-genius' ), array( 'status' => 422, 'fields' => $errors ) );
		}

		$data = array(
			'comment_post_ID'      => $product->get_id(),
			'comment_author'       => $user->display_name,
			'comment_author_email' => $user->user_email,
			'comment_author_url'   => '',
			'comment_author_IP'    => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			'comment_content'      => $content,
			'comment_type'         => 'review',
			'comment_parent'       => 0,
			'user_id'              => $user_id,
			'comment_meta'         => $options['enabled'] && $rating > 0 ? array( 'rating' => $rating ) : array(),
		);

		// Moderation, flood and duplicate checks, the store's e-mails and the "verified owner" mark run
		// as for the review form of the product page.
		$comment_id = wp_new_comment( wp_slash( $data ), true );

		if ( is_wp_error( $comment_id ) ) {
			$status = 'comment_flood' === $comment_id->get_error_code() ? 429 : ( 'comment_duplicate' === $comment_id->get_error_code() ? 409 : 400 );

			return new WP_Error( 'account_genius_review_failed', $comment_id->get_error_message(), array( 'status' => $status ) );
		}

		// The rating meta is saved after WordPress counted the comment: count the product rating again.
		if ( class_exists( 'WC_Comments' ) ) {
			\WC_Comments::clear_transients( $product->get_id() );
		}

		unset( $this->memo[ $user_id ] );

		$comment = get_comment( (int) $comment_id );

		/**
		 * Fires after a customer reviewed a product from the panel.
		 *
		 * @since 3.0.0
		 * @param int        $comment_id Review (comment) ID.
		 * @param int        $user_id Customer.
		 * @param WC_Product $product Product.
		 */
		do_action( 'Account_Genius/Reviews/Created', (int) $comment_id, $user_id, $product );

		return array_merge( $this->get( $user_id ), array(
			'created' => $comment instanceof WP_Comment ? $this->review( $comment ) : null,
		) );
	}

	/**
	 * Stop asking a customer to review a product ("Not now").
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @param int $product_id Product.
	 * @return array The reviews tab data.
	 */
	public function skip( int $user_id, int $product_id ): array {
		$product = $this->review_product( $product_id );

		if ( $product ) {
			$skipped = array_values( array_unique( array_merge( array( $product->get_id() ), $this->skipped( $user_id ) ) ) );

			update_user_meta( $user_id, self::SKIPPED_META, array_slice( $skipped, 0, 200 ) );
		}

		unset( $this->memo[ $user_id ] );

		return $this->get( $user_id );
	}

	/**
	 * An order reached a status: ask its customer for reviews now or after the delay.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int|mixed $order_id Order ID.
	 * @param string    $from Previous status.
	 * @param string    $to New status.
	 * @param mixed     $order Order.
	 * @return void
	 */
	public function on_status_changed( $order_id, $from, $to, $order = null ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- WooCommerce hook signature.
		if ( ! in_array( (string) $to, $this->statuses(), true ) || ! $this->settings->get( Reviews_Module::ID, 'notify', true ) ) {
			return;
		}

		$order = $order instanceof WC_Order ? $order : wc_get_order( (int) $order_id );

		if ( ! $order instanceof WC_Order || $order->get_customer_id() <= 0 ) {
			return;
		}

		$delay = (int) $this->settings->get( Reviews_Module::ID, 'delay_days', 0 );

		if ( $delay > 0 && function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + $delay * DAY_IN_SECONDS, self::REMIND_HOOK, array( 'order_id' => $order->get_id() ), 'account-genius' );

			return;
		}

		$this->remind( $order->get_id() );
	}

	/**
	 * Tell the customer of an order that its products are waiting for a review (when the order still
	 * has a status that asks for it and something of it is left to review).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int|mixed $order_id Order ID.
	 * @return void
	 */
	public function remind( $order_id ): void {
		$order = wc_get_order( (int) $order_id );

		if ( ! $order instanceof WC_Order || ! $order->has_status( $this->statuses() ) ) {
			return;
		}

		$user_id = (int) $order->get_customer_id();

		unset( $this->memo[ $user_id ] );

		$items = array_filter( $this->pending( $user_id ), fn( $item ) => (int) $item['order']['id'] === $order->get_id() );

		if ( empty( $items ) ) {
			return;
		}

		$this->notifications->push( $user_id, array(
			'type'  => 'review_request',
			/* translators: %s: order number */
			'title' => sprintf( __( 'How was your order #%s?', 'wc-account-genius' ), $order->get_order_number() ),
			'text'  => _n( 'Review the product you bought and help other customers choose.', 'Review the products you bought and help other customers choose.', count( $items ), 'wc-account-genius' ),
			'url'   => wc_get_account_endpoint_url( Reviews_Module::ENDPOINT ),
			'icon'  => 'star',
			'tone'  => 'info',
		) );
	}

	/**
	 * Products the customer has reviewed (any status but spam and trash).
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return int[]
	 */
	public function reviewed_products( int $user_id ): array {
		$comments = get_comments( array(
			'user_id'   => $user_id,
			'post_type' => 'product',
			'type'      => 'review',
			'status'    => 'all',
			'parent'    => 0,
		) );

		return array_values( array_unique( array_map( fn( $comment ) => (int) $comment->comment_post_ID, array_filter( (array) $comments, fn( $comment ) => $comment instanceof WP_Comment ) ) ) );
	}

	/**
	 * Products the customer chose not to review.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $user_id Customer.
	 * @return int[]
	 */
	public function skipped( int $user_id ): array {
		return array_values( array_filter( array_map( 'intval', (array) get_user_meta( $user_id, self::SKIPPED_META, true ) ) ) );
	}

	/**
	 * Sample data for the appearance preview.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param array $data Preview data.
	 * @return array
	 */
	public static function preview_data( $data ): array {
		$data = (array) $data;
		$date = function( int $days ) {
			$date = new WC_DateTime( 'now', new DateTimeZone( 'UTC' ) );

			$date->modify( sprintf( '-%d days', $days ) );
			$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

			return Formatter::date( $date );
		};
		$image = function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'thumbnail' ) : '';

		$data['routes']['customer/reviews'] = array(
			'pending' => array(
				array( 'product_id' => 901, 'name' => __( 'Ceramic mug', 'wc-account-genius' ), 'image' => $image, 'url' => '#', 'order' => array( 'id' => 1043, 'number' => '1043' ), 'date' => $date( 3 ) ),
				array( 'product_id' => 902, 'name' => __( 'Linen tote bag', 'wc-account-genius' ), 'image' => $image, 'url' => '#', 'order' => array( 'id' => 1043, 'number' => '1043' ), 'date' => $date( 3 ) ),
			),
			'reviews' => array(
				array(
					'id'       => 7001,
					'product'  => array( 'id' => 903, 'name' => __( 'Cotton t-shirt', 'wc-account-genius' ), 'image' => $image, 'url' => '#' ),
					'rating'   => 5,
					'content'  => __( 'Soft fabric and the size is right. I will buy another color.', 'wc-account-genius' ),
					'date'     => $date( 40 ),
					'status'   => 'approved',
					'verified' => true,
					'reply'    => array(
						'author'  => get_bloginfo( 'name' ),
						'content' => __( 'Thank you for the review!', 'wc-account-genius' ),
						'date'    => $date( 38 ),
					),
				),
			),
			'rating'  => array( 'enabled' => true, 'required' => true ),
		);

		return $data;
	}

	/**
	 * Entry of a product to review, or null when it can't be reviewed.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order_Item_Product $item Order item.
	 * @param WC_Order              $order Order.
	 * @param int                   $reached When the order reached its status.
	 * @return array|null
	 */
	private function pending_item( WC_Order_Item_Product $item, WC_Order $order, int $reached ): ?array {
		$product = $this->review_product( (int) $item->get_product_id() );

		if ( ! $product || 'publish' !== $product->get_status() || ! comments_open( $product->get_id() ) ) {
			return null;
		}

		// The variation bought shows its own picture; the review belongs to the parent product.
		$bought = $item->get_product();
		$image  = $bought instanceof WC_Product && $bought->get_image_id() ? $bought->get_image_id() : $product->get_image_id();
		$url    = wp_get_attachment_image_url( (int) $image, 'thumbnail' );
		$date   = new WC_DateTime( '@' . $reached );

		$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

		return array(
			'product_id' => $product->get_id(),
			'name'       => $product->get_name(),
			'image'      => $url ? (string) $url : '',
			'url'        => $product->is_visible() ? (string) $product->get_permalink() : '',
			'order'      => array(
				'id'     => $order->get_id(),
				'number' => (string) $order->get_order_number(),
			),
			'date'       => Formatter::date( $date ),
		);
	}

	/**
	 * When the order reached its current status: the date Account Genius recorded, the completion
	 * date, or the last change.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WC_Order $order Order.
	 * @return int Timestamp.
	 */
	private function reached( WC_Order $order ): int {
		$recorded = $this->statuses->date( $order, $order->get_status() );

		if ( null !== $recorded ) {
			return $recorded;
		}

		$date = 'completed' === $order->get_status() && $order->get_date_completed() ? $order->get_date_completed() : ( $order->get_date_modified() ?? $order->get_date_created() );

		return $date ? $date->getTimestamp() : time();
	}

	/**
	 * Product a review belongs to (the parent of a variation), or null.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param int $product_id Product or variation.
	 * @return WC_Product|null
	 */
	private function review_product( int $product_id ): ?WC_Product {
		$product = $product_id > 0 ? wc_get_product( $product_id ) : null;

		if ( $product instanceof WC_Product && $product->get_parent_id() > 0 ) {
			$product = wc_get_product( $product->get_parent_id() );
		}

		return $product instanceof WC_Product ? $product : null;
	}

	/**
	 * Shape of a review for the panel.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Comment      $comment Review.
	 * @param WP_Comment|null $reply First reply of the store.
	 * @return array
	 */
	private function review( WP_Comment $comment, ?WP_Comment $reply = null ): array {
		$product = wc_get_product( (int) $comment->comment_post_ID );
		$image   = $product ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ) : false;

		return array(
			'id'       => (int) $comment->comment_ID,
			'product'  => array(
				'id'    => (int) $comment->comment_post_ID,
				'name'  => $product ? $product->get_name() : get_the_title( (int) $comment->comment_post_ID ),
				'image' => $image ? (string) $image : '',
				'url'   => $product && $product->is_visible() ? (string) get_comment_link( $comment ) : '',
			),
			'rating'   => (int) get_comment_meta( (int) $comment->comment_ID, 'rating', true ),
			'content'  => wp_strip_all_tags( (string) $comment->comment_content ),
			'date'     => $this->comment_date( $comment ),
			'status'   => '1' === (string) $comment->comment_approved ? 'approved' : 'pending',
			'verified' => (bool) get_comment_meta( (int) $comment->comment_ID, 'verified', true ),
			'reply'    => $reply ? array(
				'author'  => (string) $reply->comment_author,
				'content' => wp_strip_all_tags( (string) $reply->comment_content ),
				'date'    => $this->comment_date( $reply ),
			) : null,
		);
	}

	/**
	 * Date of a comment, like `Formatter::date()`.
	 *
	 * @since 3.0.0
	 * @version 3.0.0
	 * @param WP_Comment $comment Comment.
	 * @return array{iso: string, formatted: string}|null
	 */
	private function comment_date( WP_Comment $comment ): ?array {
		$date = new WC_DateTime( (string) $comment->comment_date_gmt, new DateTimeZone( 'UTC' ) );

		$date->setTimezone( new DateTimeZone( wc_timezone_string() ) );

		return Formatter::date( $date );
	}
}
