<?php
/**
 * Front-end assets and the script configuration.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues bar.css and bar.js only on product pages where the bar renders.
 */
class Assets {

	/**
	 * Display.
	 *
	 * @var Display
	 */
	private $display;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Constructor.
	 *
	 * @param Display  $display  Display.
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Display $display, Renderer $renderer ) {
		$this->display  = $display;
		$this->renderer = $renderer;
	}

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue on qualifying product pages only.
	 */
	public function enqueue(): void {
		$state = $this->display->current();
		if ( ! $state ) {
			return;
		}
		wp_enqueue_style( 'hoverbuy-bar', HOVERBUY_URL . 'assets/css/bar.css', array(), HOVERBUY_VERSION );
		wp_add_inline_style( 'hoverbuy-bar', $this->renderer->design_css( $state['settings'] ) );

		wp_enqueue_script(
			'hoverbuy-bar',
			HOVERBUY_URL . 'assets/js/bar.js',
			array(),
			HOVERBUY_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( 'hoverbuy-bar', 'window.hoverbuyBar = ' . wp_json_encode( $this->config( $state ) ) . ';', 'before' );

		if ( $state['preview'] ) {
			wp_enqueue_script(
				'hoverbuy-preview',
				HOVERBUY_URL . 'assets/js/preview.js',
				array( 'hoverbuy-bar' ),
				HOVERBUY_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			$admin = wp_parse_url( admin_url() );
			$port  = isset( $admin['port'] ) ? ':' . $admin['port'] : '';
			wp_add_inline_script(
				'hoverbuy-preview',
				'window.hoverbuyPreview = ' . wp_json_encode(
					array(
						'origin'       => ( $admin['scheme'] ?? 'https' ) . '://' . ( $admin['host'] ?? '' ) . $port,
						'productLabel' => (string) $state['product']->single_add_to_cart_text(),
						'buyNowLabel'  => $this->renderer->buy_now_label( array() ),
						'themeClasses' => Renderer::theme_button_classes(),
					)
				) . ';',
				'before'
			);
		}
	}

	/**
	 * Configuration for bar.js.
	 *
	 * @param array<string, mixed> $state Display state.
	 * @return array<string, mixed>
	 */
	public function config( array $state ): array {
		/**
		 * Product.
		 *
		 * @var \WC_Product $product
		 */
		$product  = $state['product'];
		$settings = $state['settings'];
		return array(
			'productId'       => $product->get_id(),
			'type'            => $product->get_type(),
			'formSelector'    => '' !== (string) $settings['form_selector'] ? (string) $settings['form_selector'] : 'form.cart',
			'buttonSelector'  => '' !== (string) $settings['button_selector'] ? (string) $settings['button_selector'] : '.single_add_to_cart_button',
			'headerSelector'  => (string) $settings['header_selector'],
			'trigger'         => (string) $settings['trigger'],
			'offset'          => (int) $settings['offset'],
			'hideOnScrollUp'  => ! empty( $settings['hide_on_scroll_up'] ),
			'hideWithDrawers' => ! empty( $settings['hide_with_drawers'] ),
			'drawerClasses'   => ! empty( $settings['hide_with_drawers'] ) ? array_values( (array) $settings['drawer_classes'] ) : array(),
			'position'        => 'top' === $settings['position'] ? 'top' : 'bottom',
			'devices'         => array(
				'desktop' => ! empty( $settings['show_desktop'] ),
				'tablet'  => ! empty( $settings['show_tablet'] ),
				'mobile'  => ! empty( $settings['show_mobile'] ),
			),
			'preview'         => (bool) $state['preview'],
			'cartUrl'         => wc_get_cart_url(),
			'buyNow'          => $this->renderer->shows_buy_now( $product, $settings ),
			'checkoutUrl'     => $this->display->buy_now_url( $product->get_id() ),
			'i18n'            => array(
				'add'      => $this->renderer->button_label( $product, $settings ),
				'choose'   => Renderer::choose_label(),
				'added'    => __( 'Added to cart.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'viewCart' => __( 'View cart', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'buyNow'   => $this->renderer->buy_now_label( $settings ),
			),
		);
	}
}
