<?php
/**
 * Decides whether a product page gets the bar.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * PHP decides whether to render the bar at all; the browser decides when to show it.
 */
class Conditions {

	/**
	 * Per-product override meta key: default, show or hide.
	 */
	const META = '_hoverbuy_display';

	/**
	 * Allowed override values.
	 */
	const OVERRIDES = array( 'default', 'show', 'hide' );

	/**
	 * Whether the bar renders for a product.
	 *
	 * Order: master switch, device, a real add-to-cart form, the per-product override (hide or show
	 * wins over every rule), then the exclude rules and, in "selected products" mode, the include rules.
	 *
	 * @param \WC_Product|null     $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $device   desktop, tablet or mobile.
	 */
	public function should_render( $product, array $settings, string $device ): bool {
		$result = $this->evaluate( $product, $settings, $device );

		/**
		 * Filters whether the sticky bar renders on this product page.
		 *
		 * @param bool                 $result   Decision from the settings.
		 * @param \WC_Product|null     $product  Product.
		 * @param array<string, mixed> $settings Settings for this product.
		 * @param string               $device   desktop, tablet or mobile.
		 */
		return (bool) apply_filters( 'hoverbuy_should_render', $result, $product, $settings, $device );
	}

	/**
	 * The settings-only decision.
	 *
	 * @param \WC_Product|null     $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $device   Device.
	 */
	private function evaluate( $product, array $settings, string $device ): bool {
		if ( ! $product instanceof \WC_Product || empty( $settings['enabled'] ) ) {
			return false;
		}
		if ( ! $this->device_enabled( $settings, $device ) || ! $this->has_add_to_cart_form( $product ) ) {
			return false;
		}
		$override = self::override( $product );
		if ( 'hide' === $override ) {
			return false;
		}
		if ( 'show' === $override ) {
			return true;
		}
		return $this->matches_rules( $product, $settings );
	}

	/**
	 * Include/exclude rules only: exclusions win, and "selected products" mode needs a match.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 */
	public function matches_rules( \WC_Product $product, array $settings ): bool {
		if ( $this->matches( $product, $settings, 'exclude' ) ) {
			return false;
		}
		if ( 'selected' === ( $settings['include_mode'] ?? 'all' ) ) {
			return $this->matches( $product, $settings, 'include' );
		}
		return true;
	}

	/**
	 * Whether the product matches any product, category (or a subcategory of one), tag or type in a rule group.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $group    include or exclude.
	 */
	public function matches( \WC_Product $product, array $settings, string $group ): bool {
		$products = array_map( 'intval', (array) ( $settings[ $group . '_products' ] ?? array() ) );
		if ( in_array( $product->get_id(), $products, true ) ) {
			return true;
		}
		$types = (array) ( $settings[ $group . '_types' ] ?? array() );
		if ( in_array( $product->get_type(), $types, true ) ) {
			return true;
		}
		$categories = $this->with_children( array_map( 'intval', (array) ( $settings[ $group . '_categories' ] ?? array() ) ), 'product_cat' );
		if ( $categories && array_intersect( array_map( 'intval', $product->get_category_ids() ), $categories ) ) {
			return true;
		}
		$tags = array_map( 'intval', (array) ( $settings[ $group . '_tags' ] ?? array() ) );
		return $tags && array_intersect( array_map( 'intval', $product->get_tag_ids() ), $tags );
	}

	/**
	 * Term ids plus every descendant (subcategories at any depth).
	 *
	 * @param int[]  $ids      Term ids.
	 * @param string $taxonomy Taxonomy.
	 * @return int[]
	 */
	private function with_children( array $ids, string $taxonomy ): array {
		$all = $ids;
		foreach ( $ids as $id ) {
			$children = get_term_children( $id, $taxonomy );
			if ( is_array( $children ) ) {
				$all = array_merge( $all, array_map( 'intval', $children ) );
			}
		}
		return array_values( array_unique( $all ) );
	}

	/**
	 * Whether the visitor's device is switched on.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $device   Device.
	 */
	public function device_enabled( array $settings, string $device ): bool {
		if ( ! in_array( $device, array( 'desktop', 'tablet', 'mobile' ), true ) ) {
			$device = 'desktop';
		}
		return ! empty( $settings[ 'show_' . $device ] );
	}

	/**
	 * The visitor's device from WordPress's `wp_is_mobile()` (filterable with `wp_is_mobile`); a mobile
	 * user agent that names a tablet (iPad, Android without "Mobile", Kindle, Silk, PlayBook, "Tablet")
	 * counts as a tablet.
	 */
	public static function current_device(): string {
		if ( ! wp_is_mobile() ) {
			return 'desktop';
		}
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return preg_match( '/iPad|Tablet|PlayBook|Silk|Kindle|Android(?!.*Mobile)/i', $agent ) ? 'tablet' : 'mobile';
	}

	/**
	 * Whether WooCommerce prints an add-to-cart form for the product, so the bar has something to proxy.
	 *
	 * @param \WC_Product $product Product.
	 */
	public function has_add_to_cart_form( \WC_Product $product ): bool {
		if ( $product->is_type( 'external' ) && $product instanceof \WC_Product_External ) {
			return '' !== (string) $product->get_product_url();
		}
		if ( $product->is_type( 'grouped' ) ) {
			return (bool) $product->get_children();
		}
		return $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * The per-product override: default, show or hide.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function override( \WC_Product $product ): string {
		$value = (string) get_post_meta( $product->get_id(), self::META, true );
		return in_array( $value, self::OVERRIDES, true ) ? $value : 'default';
	}
}
