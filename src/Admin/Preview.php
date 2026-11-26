<?php
/**
 * Live preview: an admin-only, nonce-protected view of a product page with the bar always shown.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Admin;

use Hoverbuy\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The settings screen frames admin-post.php?action=hoverbuy_preview, which redirects to a product with
 * ?hoverbuy_preview=1&_wpnonce=…; that page renders the bar (conditions skipped) and takes the unsaved
 * settings from the settings screen through postMessage.
 */
class Preview {

	const QUERY = 'hoverbuy_preview';

	const NONCE = 'hoverbuy_preview';

	const REDIRECT_NONCE = 'hoverbuy_preview_redirect';

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'admin_post_hoverbuy_preview', array( $this, 'redirect' ) );
		add_action( 'wp', array( $this, 'prepare' ) );
	}

	/**
	 * Whether this front-end request is a valid preview: the query flag, a valid nonce and a user
	 * with the settings capability.
	 */
	public static function is_active(): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The nonce is verified below.
		$flag  = isset( $_GET[ self::QUERY ] ) ? sanitize_key( wp_unslash( $_GET[ self::QUERY ] ) ) : '';
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '1' !== $flag || '' === $nonce ) {
			return false;
		}
		if ( ! is_user_logged_in() || ! current_user_can( Settings::capability() ) ) {
			return false;
		}
		return false !== wp_verify_nonce( $nonce, self::NONCE );
	}

	/**
	 * On a preview page: no admin bar inside the frame, and no page caching of the response.
	 */
	public function prepare(): void {
		if ( ! self::is_active() ) {
			return;
		}
		add_filter( 'show_admin_bar', '__return_false' );
		if ( ! headers_sent() ) {
			nocache_headers();
		}
	}

	/**
	 * URL the settings screen frames (raw, not HTML-escaped).
	 *
	 * @param int $product_id Product, or 0 for the first in-stock product.
	 */
	public static function frame_url( int $product_id = 0 ): string {
		$args = array( 'action' => 'hoverbuy_preview' );
		if ( $product_id > 0 ) {
			$args['product'] = $product_id;
		}
		$args['_wpnonce'] = wp_create_nonce( self::REDIRECT_NONCE );
		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
	}

	/**
	 * Handler for admin-post.php?action=hoverbuy_preview: check, then redirect to the product's preview URL.
	 */
	public function redirect(): void {
		if ( ! current_user_can( Settings::capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to preview the sticky bar.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::REDIRECT_NONCE );
		$product_id = isset( $_GET['product'] ) ? absint( wp_unslash( $_GET['product'] ) ) : 0;
		$url        = $this->product_url( $product_id );
		if ( '' === $url ) {
			wp_die( esc_html__( 'Publish a product that is in stock to preview the sticky bar.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Preview URL for a published product, falling back to the first in-stock one.
	 *
	 * @param int $product_id Product id or 0.
	 */
	public function product_url( int $product_id ): string {
		$product = $product_id > 0 ? wc_get_product( $product_id ) : null;
		if ( ! $product instanceof \WC_Product || 'publish' !== $product->get_status() || $product->is_type( 'variation' ) ) {
			$product = self::first_in_stock();
		}
		if ( ! $product ) {
			return '';
		}
		return add_query_arg(
			array(
				self::QUERY => 1,
				'_wpnonce'  => wp_create_nonce( self::NONCE ),
			),
			$product->get_permalink()
		);
	}

	/**
	 * The first (lowest id) published, in-stock product.
	 */
	public static function first_in_stock(): ?\WC_Product {
		$ids     = wc_get_products(
			array(
				'status'       => 'publish',
				'stock_status' => 'instock',
				'limit'        => 1,
				'orderby'      => 'ID',
				'order'        => 'ASC',
				'return'       => 'ids',
			)
		);
		$id      = is_array( $ids ) && $ids ? (int) reset( $ids ) : 0;
		$product = $id ? wc_get_product( $id ) : null;
		return $product instanceof \WC_Product ? $product : null;
	}
}
