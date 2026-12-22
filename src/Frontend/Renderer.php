<?php
/**
 * Builds the bar markup and its design CSS.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Every part is escaped here; the template passes each part through wp_kses() again on output.
 */
class Renderer {

	/**
	 * Parts a shopper can switch on or off under Content, in display order.
	 */
	const TOGGLED_PARTS = array( 'image', 'title', 'rating', 'stock', 'price', 'quantity' );

	/**
	 * Full bar markup from the template (theme override: yourtheme/hoverbuy/bar.php).
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 * @param bool                 $preview  Preview mode renders switched-off parts as hidden so the preview can toggle them.
	 */
	public function render( \WC_Product $product, array $settings, bool $preview = false ): string {
		$state = $this->initial_state( $product );
		return wc_get_template_html(
			'bar.php',
			array(
				'product'      => $product,
				'parts'        => $this->parts( $product, $settings, $preview ),
				'classes'      => $this->classes( $settings ),
				'state'        => $state,
				'label'        => __( 'Add to cart bar', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'allowed_html' => self::allowed_html(),
			),
			'hoverbuy/',
			HOVERBUY_DIR . 'templates/'
		);
	}

	/**
	 * Ordered part name => HTML.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 * @param bool                 $preview  Preview mode.
	 * @return array<string, string>
	 */
	public function parts( \WC_Product $product, array $settings, bool $preview = false ): array {
		$parts = array();
		foreach ( self::TOGGLED_PARTS as $name ) {
			$on = ! empty( $settings[ 'show_' . $name ] );
			if ( ! $on && ! $preview ) {
				continue;
			}
			$inner = $this->part_inner( $name, $product );
			if ( null === $inner ) {
				continue;
			}
			$parts[ $name ] = $this->wrap( $name, $inner, ! $on );
		}
		$parts['button'] = $this->wrap( 'button', $this->button( $product, $settings ) . $this->buy_now( $product, $settings, $preview ), false );

		/**
		 * Filters the bar's parts. Add, remove or reorder entries; each value is HTML that is passed
		 * through wp_kses() with the bar's allowed tags on output.
		 *
		 * @param array<string, string> $parts    Part name => HTML.
		 * @param \WC_Product           $product  Product.
		 * @param array<string, mixed>  $settings Settings.
		 */
		$parts = apply_filters( 'hoverbuy_bar_parts', $parts, $product, $settings );
		return is_array( $parts ) ? array_map( 'strval', $parts ) : array();
	}

	/**
	 * Inner HTML of a switchable part, or null when the product has nothing to show for it.
	 *
	 * @param string      $name    Part.
	 * @param \WC_Product $product Product.
	 */
	private function part_inner( string $name, \WC_Product $product ): ?string {
		switch ( $name ) {
			case 'image':
				return $product->get_image(
					'woocommerce_gallery_thumbnail',
					array(
						'class'   => 'hoverbuy-bar__img',
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
			case 'title':
				return '<span class="hoverbuy-bar__name">' . esc_html( $product->get_name() ) . '</span>';
			case 'rating':
				if ( ! wc_review_ratings_enabled() || $product->get_rating_count() < 1 ) {
					return null;
				}
				return wc_get_rating_html( (float) $product->get_average_rating(), $product->get_rating_count() );
			case 'stock':
				// Kept even when empty: a variation's availability is written into it in the browser.
				return wc_get_stock_html( $product );
			case 'price':
				return (string) $product->get_price_html();
			case 'quantity':
				return $this->uses_quantity( $product ) ? $this->quantity( $product ) : null;
		}
		return null;
	}

	/**
	 * Wrap a part.
	 *
	 * @param string $name   Part.
	 * @param string $inner  Escaped inner HTML.
	 * @param bool   $hidden Render with the hidden attribute (preview only).
	 */
	private function wrap( string $name, string $inner, bool $hidden ): string {
		return sprintf(
			'<div class="hoverbuy-bar__part hoverbuy-bar__part--%1$s" data-hoverbuy-part="%1$s"%2$s>%3$s</div>',
			esc_attr( $name ),
			$hidden ? ' hidden' : '',
			$inner
		);
	}

	/**
	 * Products whose form has one quantity box the bar can mirror.
	 *
	 * @param \WC_Product $product Product.
	 */
	public function uses_quantity( \WC_Product $product ): bool {
		return ! $product->is_type( array( 'grouped', 'external' ) ) && ! $product->is_sold_individually();
	}

	/**
	 * Quantity input. It has no name, so it is never submitted; the browser copies its value into
	 * the real form's quantity box.
	 *
	 * @param \WC_Product $product Product.
	 */
	private function quantity( \WC_Product $product ): string {
		$min = max( 0, (int) $product->get_min_purchase_quantity() );
		$max = (int) $product->get_max_purchase_quantity();
		return sprintf(
			'<label class="hoverbuy-bar__sr" for="hoverbuy-bar-qty">%1$s</label><input type="number" id="hoverbuy-bar-qty" class="hoverbuy-bar__qty-input input-text" inputmode="numeric" step="1" min="%2$s"%3$s value="%4$s">',
			esc_html__( 'Quantity', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
			esc_attr( (string) $min ),
			$max > 0 ? ' max="' . esc_attr( (string) $max ) . '"' : '',
			esc_attr( (string) max( 1, $min ) )
		);
	}

	/**
	 * The proxy button.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 */
	private function button( \WC_Product $product, array $settings ): string {
		$classes = array( 'hoverbuy-bar__button' );
		if ( ! empty( $settings['theme_button'] ) ) {
			$classes = array_merge( $classes, self::theme_button_classes() );
		}
		$label = 'choose' === $this->initial_state( $product ) ? self::choose_label() : $this->button_label( $product, $settings );
		return sprintf( '<button type="button" class="%1$s">%2$s</button>', esc_attr( implode( ' ', $classes ) ), esc_html( $label ) );
	}

	/**
	 * The Buy now button, after the proxy button in the same part. Hidden while the product waits for a
	 * variation; in the preview it is also rendered (hidden) while the setting is off so the toggle can show it.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 * @param bool                 $preview  Preview mode.
	 */
	private function buy_now( \WC_Product $product, array $settings, bool $preview ): string {
		$on = $this->shows_buy_now( $product, $settings );
		if ( ! $on && ! ( $preview && $this->shows_buy_now( $product, array( 'buy_now' => true ) ) ) ) {
			return '';
		}
		$classes = array( 'hoverbuy-bar__buy-now' );
		if ( ! empty( $settings['theme_button'] ) ) {
			$classes = array_merge( $classes, self::theme_button_classes() );
		}
		$hidden = ! $on || 'choose' === $this->initial_state( $product );
		return sprintf(
			'<button type="button" class="%1$s" data-hoverbuy-buy-now%2$s>%3$s</button>',
			esc_attr( implode( ' ', $classes ) ),
			$hidden ? ' hidden' : '',
			esc_html( $this->buy_now_label( $settings ) )
		);
	}

	/**
	 * Whether the bar has a Buy now button for this product: the setting is on and the product's own
	 * button stays on this site (external products link elsewhere).
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 */
	public function shows_buy_now( \WC_Product $product, array $settings ): bool {
		return ! empty( $settings['buy_now'] ) && ! $product->is_type( 'external' );
	}

	/**
	 * Buy now text: the Design setting, or "Buy now".
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	public function buy_now_label( array $settings ): string {
		$label = isset( $settings['buy_now_label'] ) ? trim( (string) $settings['buy_now_label'] ) : '';
		return '' !== $label ? $label : __( 'Buy now', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' );
	}

	/**
	 * Theme button classes: WooCommerce's `button alt` plus the block-theme element class.
	 *
	 * @return string[]
	 */
	public static function theme_button_classes(): array {
		$classes = array( 'button', 'alt' );
		if ( function_exists( 'wc_wp_theme_get_element_class_name' ) ) {
			$element = (string) wc_wp_theme_get_element_class_name( 'button' );
			if ( '' !== $element ) {
				$classes[] = $element;
			}
		}
		return $classes;
	}

	/**
	 * Button text: the Design setting, or the product's own add-to-cart text.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $settings Settings.
	 */
	public function button_label( \WC_Product $product, array $settings ): string {
		$label = isset( $settings['button_label'] ) ? trim( (string) $settings['button_label'] ) : '';
		return '' !== $label ? $label : (string) $product->single_add_to_cart_text();
	}

	/**
	 * Label while a variable product has no variation chosen.
	 */
	public static function choose_label(): string {
		return __( 'Choose options', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' );
	}

	/**
	 * A variable product starts in "choose" until the form reports a variation.
	 *
	 * @param \WC_Product $product Product.
	 */
	public function initial_state( \WC_Product $product ): string {
		return $product->is_type( 'variable' ) ? 'choose' : 'ready';
	}

	/**
	 * Bar classes from the settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string[]
	 */
	public function classes( array $settings ): array {
		$classes = array( 'hoverbuy-bar', 'hoverbuy-bar--' . ( 'top' === ( $settings['position'] ?? '' ) ? 'top' : 'bottom' ) );
		$flags   = array(
			'hoverbuy-bar--compact'   => ! empty( $settings['compact_mobile'] ),
			'hoverbuy-bar--shadow'    => ! empty( $settings['shadow'] ),
			'hoverbuy-bar--plain'     => empty( $settings['theme_button'] ),
			'hoverbuy-bar--btn-bg'    => ! empty( $settings['button_bg'] ),
			'hoverbuy-bar--btn-color' => ! empty( $settings['button_color'] ),
			'hoverbuy-bar--radius'    => isset( $settings['radius'] ) && '' !== $settings['radius'],
		);
		foreach ( $flags as $class => $on ) {
			if ( $on ) {
				$classes[] = $class;
			}
		}
		return $classes;
	}

	/**
	 * Design CSS: custom properties for the values that are set (empty means the theme decides).
	 * Colours are validated hex values and numbers are integers.
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	public function design_css( array $settings ): string {
		$vars = array();
		$map  = array(
			'bg_color'     => '--hoverbuy-bg',
			'text_color'   => '--hoverbuy-text',
			'button_bg'    => '--hoverbuy-btn-bg',
			'button_color' => '--hoverbuy-btn-color',
			'border_color' => '--hoverbuy-border',
		);
		foreach ( $map as $key => $property ) {
			$color = sanitize_hex_color( (string) ( $settings[ $key ] ?? '' ) );
			if ( $color ) {
				$vars[] = $property . ':' . $color;
			}
		}
		if ( isset( $settings['radius'] ) && is_numeric( $settings['radius'] ) ) {
			$vars[] = '--hoverbuy-radius:' . absint( $settings['radius'] ) . 'px';
		}
		$vars[] = '--hoverbuy-z:' . max( 1, absint( $settings['z_index'] ?? 9990 ) );
		return wp_strip_all_tags( '#hoverbuy-bar{' . implode( ';', $vars ) . '}' );
	}

	/**
	 * Tags and attributes the bar parts may contain.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_html(): array {
		$allowed = wp_kses_allowed_html( 'post' );
		$common  = array(
			'class'       => true,
			'id'          => true,
			'hidden'      => true,
			'role'        => true,
			'aria-label'  => true,
			'aria-hidden' => true,
			'aria-live'   => true,
			'style'       => true,
			'data-*'      => true,
		);

		$allowed['div']    = array_merge( $allowed['div'] ?? array(), $common );
		$allowed['span']   = array_merge( $allowed['span'] ?? array(), $common );
		$allowed['img']    = array_merge(
			$allowed['img'] ?? array(),
			$common,
			array(
				'srcset'        => true,
				'sizes'         => true,
				'decoding'      => true,
				'fetchpriority' => true,
			)
		);
		$allowed['label']  = array_merge( $allowed['label'] ?? array(), $common, array( 'for' => true ) );
		$allowed['input']  = array_merge(
			$common,
			array(
				'type'      => true,
				'min'       => true,
				'max'       => true,
				'step'      => true,
				'value'     => true,
				'inputmode' => true,
				'name'      => true,
				'disabled'  => true,
			)
		);
		$allowed['button'] = array_merge( $allowed['button'] ?? array(), $common, array( 'type' => true ) );
		$allowed['select'] = array_merge( $common, array( 'name' => true ) );
		$allowed['option'] = array(
			'value'    => true,
			'selected' => true,
		);

		/**
		 * Filters the tags and attributes allowed in bar parts.
		 *
		 * @param array<string, array<string, bool>> $allowed Allowed HTML.
		 */
		return (array) apply_filters( 'hoverbuy_bar_allowed_html', $allowed );
	}
}
