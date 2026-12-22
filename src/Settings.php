<?php
/**
 * Settings schema, defaults and sanitizers.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy;

defined( 'ABSPATH' ) || exit;

/**
 * One option (`hoverbuy_settings`) holds every setting. Each key has a type, and the type decides
 * how the value is sanitized, so sanitizing an already clean array returns it unchanged.
 */
final class Settings {

	const OPTION = 'hoverbuy_settings';

	/**
	 * Body or html classes that the cart drawers we know about add while they are open. Each one was
	 * read from the plugin's own source: the WooCommerce Mini-Cart block's React drawer (`drawer-open`),
	 * Side Cart WooCommerce (XootiX), WPC Fly Cart, FunnelKit Cart and Modern Cart. The Mini-Cart's
	 * Interactivity API drawer (the default from WooCommerce 11) adds no class; bar.js catches it by
	 * its inline scroll lock instead.
	 */
	const DRAWER_CLASSES = array( 'drawer-open', 'xoo-wsc-cart-active', 'woofc-show', 'fkcart-trigger-open', 'moderncart-trigger-open' );

	/**
	 * Settings keys and their types.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function schema(): array {
		return array(
			// Display.
			'enabled'            => array(
				'type'    => 'bool',
				'default' => true,
			),
			'trigger'            => array(
				'type'    => 'enum',
				'choices' => array( 'button', 'offset' ),
				'default' => 'button',
			),
			'offset'             => array(
				'type'    => 'int',
				'min'     => 0,
				'max'     => 20000,
				'default' => 400,
			),
			'hide_on_scroll_up'  => array(
				'type'    => 'bool',
				'default' => false,
			),
			'hide_with_drawers'  => array(
				'type'    => 'bool',
				'default' => true,
			),
			'position'           => array(
				'type'    => 'enum',
				'choices' => array( 'bottom', 'top' ),
				'default' => 'bottom',
			),
			'show_desktop'       => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_tablet'        => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_mobile'        => array(
				'type'    => 'bool',
				'default' => true,
			),
			'compact_mobile'     => array(
				'type'    => 'bool',
				'default' => true,
			),
			// Content.
			'show_image'         => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_title'         => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_price'         => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_rating'        => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_stock'         => array(
				'type'    => 'bool',
				'default' => true,
			),
			'show_quantity'      => array(
				'type'    => 'bool',
				'default' => true,
			),
			// Conditions.
			'include_mode'       => array(
				'type'    => 'enum',
				'choices' => array( 'all', 'selected' ),
				'default' => 'all',
			),
			'include_products'   => array(
				'type'    => 'ids',
				'default' => array(),
			),
			'include_categories' => array(
				'type'    => 'ids',
				'default' => array(),
			),
			'include_tags'       => array(
				'type'    => 'ids',
				'default' => array(),
			),
			'include_types'      => array(
				'type'    => 'types',
				'default' => array(),
			),
			'exclude_products'   => array(
				'type'    => 'ids',
				'default' => array(),
			),
			'exclude_categories' => array(
				'type'    => 'ids',
				'default' => array(),
			),
			'exclude_tags'       => array(
				'type'    => 'ids',
				'default' => array(),
			),
			'exclude_types'      => array(
				'type'    => 'types',
				'default' => array(),
			),
			// Design.
			'theme_button'       => array(
				'type'    => 'bool',
				'default' => true,
			),
			'button_label'       => array(
				'type'    => 'text',
				'default' => '',
			),
			'buy_now'            => array(
				'type'    => 'bool',
				'default' => false,
			),
			'buy_now_label'      => array(
				'type'    => 'text',
				'default' => '',
			),
			'bg_color'           => array(
				'type'    => 'color',
				'default' => '',
			),
			'text_color'         => array(
				'type'    => 'color',
				'default' => '',
			),
			'button_bg'          => array(
				'type'    => 'color',
				'default' => '',
			),
			'button_color'       => array(
				'type'    => 'color',
				'default' => '',
			),
			'border_color'       => array(
				'type'    => 'color',
				'default' => '',
			),
			'shadow'             => array(
				'type'    => 'bool',
				'default' => true,
			),
			'radius'             => array(
				'type'    => 'int_or_empty',
				'min'     => 0,
				'max'     => 60,
				'default' => '',
			),
			// Advanced.
			'z_index'            => array(
				'type'    => 'int',
				'min'     => 1,
				'max'     => 2147483647,
				'default' => 9990,
			),
			'form_selector'      => array(
				'type'    => 'selector',
				'default' => '',
			),
			'button_selector'    => array(
				'type'    => 'selector',
				'default' => '',
			),
			'header_selector'    => array(
				'type'    => 'selector',
				'default' => '',
			),
			'drawer_classes'     => array(
				'type'    => 'classes',
				'default' => self::DRAWER_CLASSES,
			),
			'keep_data'          => array(
				'type'    => 'bool',
				'default' => false,
			),
		);
	}

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array_map(
			static function ( $field ) {
				return $field['default'];
			},
			self::schema()
		);
	}

	/**
	 * Saved settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$saved    = get_option( self::OPTION, array() );
		$defaults = self::defaults();
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return array_merge( $defaults, array_intersect_key( $saved, $defaults ) );
	}

	/**
	 * Capability that manages the settings and opens the preview. The per-product box on the product edit
	 * screen follows `edit_post` for that product instead.
	 */
	public static function capability(): string {
		/**
		 * Filters the capability needed to change the sticky bar settings and open the preview.
		 *
		 * @param string $capability Default `manage_woocommerce`.
		 */
		return (string) apply_filters( 'hoverbuy_capability', 'manage_woocommerce' );
	}

	/**
	 * Product type keys a condition can name (simple, grouped, external, variable and any type
	 * another plugin registers with WooCommerce).
	 *
	 * @return string[]
	 */
	public static function product_types(): array {
		return array_map( 'strval', array_keys( wc_get_product_types() ) );
	}

	/**
	 * Sanitize a whole settings array. A checkbox that is missing from the input is off; any other
	 * missing key falls back to its default.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = array();
		foreach ( self::schema() as $key => $field ) {
			$out[ $key ] = self::sanitize_field( $field, array_key_exists( $key, $input ) ? $input[ $key ] : null );
		}
		return $out;
	}

	/**
	 * Sanitize one value by its field type.
	 *
	 * @param array<string, mixed> $field Field schema.
	 * @param mixed                $value Raw value (null when missing).
	 * @return mixed
	 */
	public static function sanitize_field( array $field, $value ) {
		$default = $field['default'];
		switch ( $field['type'] ) {
			case 'bool':
				return ! empty( $value ) && 'no' !== $value;
			case 'enum':
				return is_string( $value ) && in_array( $value, $field['choices'], true ) ? $value : $default;
			case 'int':
				if ( ! is_numeric( $value ) ) {
					return $default;
				}
				return max( (int) $field['min'], min( (int) $field['max'], (int) $value ) );
			case 'int_or_empty':
				if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
					return '';
				}
				return max( (int) $field['min'], min( (int) $field['max'], (int) $value ) );
			case 'color':
				return is_string( $value ) ? (string) sanitize_hex_color( trim( $value ) ) : '';
			case 'text':
				return is_scalar( $value ) ? mb_substr( sanitize_text_field( (string) $value ), 0, 100 ) : $default;
			case 'selector':
				return is_string( $value ) ? self::sanitize_selector( $value ) : $default;
			case 'ids':
				return self::sanitize_ids( $value );
			case 'types':
				return self::sanitize_types( $value );
			case 'classes':
				return null === $value ? $default : self::sanitize_classes( $value );
		}
		return $default;
	}

	/**
	 * Positive, unique integer ids from an array or a comma-separated string.
	 *
	 * @param mixed $value Raw value.
	 * @return int[]
	 */
	public static function sanitize_ids( $value ): array {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$ids = array();
		foreach ( $value as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$ids[] = (int) $id;
			}
		}
		return array_slice( array_values( array_unique( $ids ) ), 0, 1000 );
	}

	/**
	 * Product types WooCommerce knows about, in the order given.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function sanitize_types( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$known = self::product_types();
		$types = array();
		foreach ( $value as $type ) {
			$type = is_string( $type ) ? sanitize_key( $type ) : '';
			if ( in_array( $type, $known, true ) && ! in_array( $type, $types, true ) ) {
				$types[] = $type;
			}
		}
		return $types;
	}

	/**
	 * A CSS selector typed into a text field: no markup, braces or semicolons, at most 200 characters.
	 * The browser still checks it; an invalid selector falls back to the default one.
	 *
	 * @param string $value Raw selector.
	 */
	public static function sanitize_selector( string $value ): string {
		$value = sanitize_text_field( $value );
		$value = str_replace( array( '{', '}', ';', '<', '>', '\\' ), '', $value );
		return trim( mb_substr( $value, 0, 200 ) );
	}

	/**
	 * Class names from a list or from text separated by spaces, commas or new lines.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function sanitize_classes( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,]+/', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$classes = array();
		foreach ( $value as $class ) {
			$class = is_string( $class ) ? sanitize_html_class( $class ) : '';
			if ( '' !== $class && ! in_array( $class, $classes, true ) ) {
				$classes[] = $class;
			}
		}
		return array_slice( $classes, 0, 30 );
	}
}
