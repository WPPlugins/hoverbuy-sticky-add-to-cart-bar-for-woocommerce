<?php
/**
 * Resolves the bar for the current request and prints it.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Frontend;

use Hoverbuy\Admin\Preview;
use Hoverbuy\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the bar after the product (woocommerce_after_single_product, also fired by the block
 * Single Product template) or, when that hook never fires for the product, in wp_footer.
 */
class Display {

	/**
	 * Conditions.
	 *
	 * @var Conditions
	 */
	private $conditions;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Resolved state for this request: null = not resolved yet, false = no bar.
	 *
	 * @var array<string, mixed>|false|null
	 */
	private $state = null;

	/**
	 * Whether the bar was printed in this request.
	 *
	 * @var bool
	 */
	private $printed = false;

	/**
	 * Constructor.
	 *
	 * @param Conditions $conditions Conditions.
	 * @param Renderer   $renderer   Renderer.
	 */
	public function __construct( Conditions $conditions, Renderer $renderer ) {
		$this->conditions = $conditions;
		$this->renderer   = $renderer;
	}

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'wp', array( $this, 'reset' ) );
		add_action( 'woocommerce_after_single_product', array( $this, 'print_after_product' ), 50 );
		add_action( 'wp_footer', array( $this, 'print_bar' ), 20 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'after_add' ), 20, 4 );
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'buy_now_redirect' ), 20, 2 );
	}

	/**
	 * Forget the resolved state (a new main query ran).
	 */
	public function reset(): void {
		$this->state   = null;
		$this->printed = false;
	}

	/**
	 * The page context, from the `hoverbuy_contexts` map of context => conditional callback.
	 */
	public function context(): string {
		/**
		 * Filters where the bar may appear: context name => callback that returns true on such a page.
		 * The free plugin renders the bar for the queried product, so it ships `product` only.
		 *
		 * @param array<string, callable> $contexts Contexts.
		 */
		$contexts = (array) apply_filters( 'hoverbuy_contexts', array( 'product' => 'is_product' ) );
		foreach ( $contexts as $name => $check ) {
			if ( is_callable( $check ) && call_user_func( $check ) ) {
				return (string) $name;
			}
		}
		return '';
	}

	/**
	 * The bar for this request: product, settings, preview flag and context, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	public function current(): ?array {
		if ( null === $this->state ) {
			$this->state = $this->resolve();
		}
		return $this->state ? $this->state : null;
	}

	/**
	 * Resolve the state once.
	 *
	 * @return array<string, mixed>|false
	 */
	private function resolve() {
		$context = $this->context();
		if ( '' === $context ) {
			return false;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		/**
		 * Filters the settings used for one product's bar (per-product design, scheduling, A/B variants).
		 *
		 * @param array<string, mixed> $settings Settings.
		 * @param \WC_Product          $product  Product.
		 */
		$settings = (array) apply_filters( 'hoverbuy_bar_settings', Settings::get(), $product );
		$preview  = Preview::is_active();
		if ( ! $preview && ! $this->conditions->should_render( $product, $settings, Conditions::current_device() ) ) {
			return false;
		}
		return array(
			'product'  => $product,
			'settings' => $settings,
			'preview'  => $preview,
			'context'  => $context,
		);
	}

	/**
	 * Print right after the product when the hook fires for the queried product itself.
	 */
	public function print_after_product(): void {
		$state = $this->current();
		if ( ! $state || $this->printed ) {
			return;
		}
		global $product;
		if ( ! $product instanceof \WC_Product || $product->get_id() !== $state['product']->get_id() ) {
			return;
		}
		$this->print_bar();
	}

	/**
	 * Print the bar once.
	 */
	public function print_bar(): void {
		$state = $this->current();
		if ( ! $state || $this->printed ) {
			return;
		}
		$this->printed = true;
		echo wp_kses( $this->renderer->render( $state['product'], $state['settings'], $state['preview'] ), Renderer::allowed_html() );
	}

	/**
	 * Fire hoverbuy_after_add when the add-to-cart request came from the bar (it adds a
	 * hoverbuy_source field to the product form for that one submission).
	 *
	 * @param string $cart_item_key Cart item key.
	 * @param int    $product_id    Product id.
	 * @param int    $quantity      Quantity.
	 * @param int    $variation_id  Variation id.
	 */
	public function after_add( $cart_item_key, $product_id, $quantity, $variation_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart request carries no nonce; this only reads the bar's attribution flag.
		$source = isset( $_POST['hoverbuy_source'] ) ? sanitize_key( wp_unslash( $_POST['hoverbuy_source'] ) ) : '';
		if ( '1' !== $source ) {
			return;
		}

		/**
		 * Fires after the bar's button added a product to the cart.
		 *
		 * @param string $cart_item_key Cart item key.
		 * @param int    $product_id    Product id.
		 * @param int    $quantity      Quantity.
		 * @param int    $variation_id  Variation id (0 for none).
		 */
		do_action( 'hoverbuy_after_add', (string) $cart_item_key, (int) $product_id, (int) $quantity, (int) $variation_id );
	}

	/**
	 * Where Buy now sends the shopper: the checkout page, or a same-site URL from hoverbuy_buy_now_url.
	 *
	 * @param int $product_id Product id (0 when unknown).
	 */
	public function buy_now_url( int $product_id ): string {
		$checkout = (string) wc_get_checkout_url();

		/**
		 * Filters where the bar's Buy now button sends the shopper after the product was added, for
		 * example a one-page checkout. Only URLs on this site are used; anything else falls back to
		 * the checkout page.
		 *
		 * @param string $url        Checkout URL.
		 * @param int    $product_id Product id (0 when unknown).
		 */
		$url = apply_filters( 'hoverbuy_buy_now_url', $checkout, $product_id );
		return (string) wp_validate_redirect( is_string( $url ) ? $url : '', $checkout );
	}

	/**
	 * After a successful add that the Buy now button started, go to checkout instead. WooCommerce runs
	 * this filter only once the add was accepted, so a failed add stays on the product page.
	 *
	 * @param string|false $url     Redirect URL WooCommerce would use.
	 * @param mixed        $product Product being added (WooCommerce passes it from 3.0.0, or null).
	 * @return string|false
	 */
	public function buy_now_redirect( $url, $product = null ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce's add-to-cart request carries no nonce; this only picks between two same-site URLs after the add was accepted.
		if ( ! isset( $_REQUEST['hoverbuy_buy_now'] ) ) {
			return $url;
		}
		$settings = Settings::get();
		if ( empty( $settings['buy_now'] ) ) {
			return $url;
		}
		return $this->buy_now_url( $product instanceof \WC_Product ? $product->get_id() : 0 );
	}
}
