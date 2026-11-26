<?php
/**
 * Per-product override: Default / Show / Hide.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Admin;

use Hoverbuy\Frontend\Conditions;

defined( 'ABSPATH' ) || exit;

/**
 * Side meta box on the product edit screen, stored as _hoverbuy_display (no row for "default").
 */
class ProductMetaBox {

	const NONCE_FIELD = 'hoverbuy_display_nonce';

	const FIELD = 'hoverbuy_display';

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes_product', array( $this, 'add' ) );
		add_action( 'save_post_product', array( $this, 'save' ) );
	}

	/**
	 * Register the meta key with its sanitizer and edit check.
	 */
	public function register_meta(): void {
		register_post_meta(
			'product',
			Conditions::META,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'auth_callback'     => static function ( $allowed, $meta_key, $object_id ) {
					return current_user_can( 'edit_post', (int) $object_id );
				},
			)
		);
	}

	/**
	 * Only show or hide are stored.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize( $value ): string {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';
		return in_array( $value, array( 'show', 'hide' ), true ) ? $value : 'default';
	}

	/**
	 * Add the box.
	 */
	public function add(): void {
		add_meta_box( 'hoverbuy-display', __( 'Sticky add to cart bar', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ), array( $this, 'render' ), 'product', 'side', 'default' );
	}

	/**
	 * Box markup.
	 *
	 * @param \WP_Post $post Product post.
	 */
	public function render( $post ): void {
		$current = (string) get_post_meta( $post->ID, Conditions::META, true );
		$current = in_array( $current, array( 'show', 'hide' ), true ) ? $current : 'default';
		$choices = array(
			'default' => __( 'Default (follow the Conditions settings)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
			'show'    => __( 'Show the bar on this product', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
			'hide'    => __( 'Hide the bar on this product', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
		);
		wp_nonce_field( 'hoverbuy_display_' . $post->ID, self::NONCE_FIELD );
		echo '<fieldset class="hoverbuy-display-box"><legend class="screen-reader-text">' . esc_html__( 'Sticky add to cart bar', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</legend>';
		foreach ( $choices as $value => $label ) {
			printf(
				'<p><label><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</label></p>',
				esc_attr( self::FIELD ),
				esc_attr( $value ),
				checked( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '<p class="description">' . esc_html__( 'Show and Hide win over the include and exclude rules. The bar never appears when it is switched off in the settings, on a device that is switched off, or when the product has no add-to-cart form (for example when it is out of stock).', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</p></fieldset>';
	}

	/**
	 * Save from the product edit form.
	 *
	 * @param int $post_id Post id.
	 */
	public function save( $post_id ): void {
		$post_id = (int) $post_id;
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), 'hoverbuy_display_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$value = isset( $_POST[ self::FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::FIELD ] ) ) : 'default';
		self::set( $post_id, $value );
	}

	/**
	 * Store an override; default removes the row.
	 *
	 * @param int    $post_id Product id.
	 * @param string $value   default, show or hide.
	 */
	public static function set( int $post_id, string $value ): void {
		$value = self::sanitize( $value );
		if ( 'default' === $value ) {
			delete_post_meta( $post_id, Conditions::META );
			return;
		}
		update_post_meta( $post_id, Conditions::META, $value );
	}
}
