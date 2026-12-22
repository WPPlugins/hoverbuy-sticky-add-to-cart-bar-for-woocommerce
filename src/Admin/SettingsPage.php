<?php
/**
 * WooCommerce → Sticky Add to Cart.
 *
 * @package Hoverbuy
 */

namespace Hoverbuy\Admin;

use Hoverbuy\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * One options form split into Display, Content, Conditions, Design and Advanced sections (shown as
 * tabs when JavaScript runs), plus the live preview.
 */
class SettingsPage {

	const SLUG = 'hoverbuy';

	/**
	 * Themes that ship their own sticky add-to-cart bar (template slug => name).
	 */
	const THEMES_WITH_BAR = array(
		'storefront' => 'Storefront',
		'oceanwp'    => 'OceanWP',
		'flatsome'   => 'Flatsome',
		'woodmart'   => 'Woodmart',
	);

	/**
	 * Admin page hook suffix.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy_content' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'option_page_capability_' . Settings::OPTION, array( Settings::class, 'capability' ) );
		add_filter( 'plugin_action_links_' . HOVERBUY_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Submenu under WooCommerce.
	 */
	public function menu(): void {
		$hook       = add_submenu_page(
			'woocommerce',
			__( 'Sticky Add to Cart', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
			__( 'Sticky Add to Cart', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
			Settings::capability(),
			self::SLUG,
			array( $this, 'render' )
		);
		$this->hook = is_string( $hook ) ? $hook : '';
	}

	/**
	 * Register the option with its sanitizer.
	 */
	public function register_setting(): void {
		register_setting(
			Settings::OPTION,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Suggested text for the site's privacy policy (Settings → Privacy → Policy guide).
	 */
	public function privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = __( 'Hoverbuy (Sticky Add to Cart Bar) does not collect, store or send any personal data about your visitors or customers. It sets no cookies, makes no requests to outside services, and stores only its own settings and the per-product show or hide choice in your database.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' );
		wp_add_privacy_policy_content( 'Hoverbuy', wp_kses_post( wpautop( $text, false ) ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ): array {
		$links = (array) $links;
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Settings screen URL.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Assets for this screen only.
	 *
	 * @param string $hook_suffix Current screen hook.
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook || $hook_suffix !== $this->hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_style( 'hoverbuy-admin', HOVERBUY_URL . 'assets/css/admin.css', array(), HOVERBUY_VERSION );
		wp_enqueue_script( 'hoverbuy-admin', HOVERBUY_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker', 'wc-enhanced-select' ), HOVERBUY_VERSION, true );
		$home = wp_parse_url( home_url() );
		$port = isset( $home['port'] ) ? ':' . $home['port'] : '';
		wp_add_inline_script(
			'hoverbuy-admin',
			'window.hoverbuyAdmin = ' . wp_json_encode(
				array(
					'homeOrigin' => ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . $port,
					'frameUrl'   => Preview::frame_url(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Section and field definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function sections(): array {
		$types = array();
		foreach ( wc_get_product_types() as $type => $label ) {
			$types[ (string) $type ] = (string) $label;
		}
		return array(
			'display'    => array(
				'title'  => __( 'Display', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'fields' => array(
					'enabled'           => array(
						'type'  => 'checkbox',
						'label' => __( 'Sticky bar', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'  => __( 'Show the bar on product pages', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'trigger'           => array(
						'type'    => 'radio',
						'label'   => __( 'Show it', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'options' => array(
							'button' => __( 'When the product’s own Add to cart button scrolls out of view', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'offset' => __( 'After the visitor scrolls down a set distance', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						),
					),
					'offset'            => array(
						'type'        => 'number',
						'label'       => __( 'Scroll distance', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'suffix'      => 'px',
						'min'         => 0,
						'max'         => 20000,
						'description' => __( 'Used by "after a set distance", and in browsers that cannot watch the button.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'hide_on_scroll_up' => array(
						'type'  => 'checkbox',
						'label' => __( 'Scrolling up', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'  => __( 'Hide the bar while the visitor scrolls up', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'hide_with_drawers' => array(
						'type'        => 'checkbox',
						'label'       => __( 'Cart drawers', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'        => __( 'Hide the bar while a cart drawer or side cart is open', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'Recognised by the page classes listed under Advanced.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'position'          => array(
						'type'    => 'radio',
						'label'   => __( 'Position', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'options' => array(
							'bottom' => __( 'Bottom of the screen', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'top'    => __( 'Top of the screen (below the admin bar and a sticky header)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						),
					),
					'devices'           => array(
						'type'        => 'checkboxes',
						'label'       => __( 'Devices', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'keys'        => array(
							'show_desktop' => __( 'Desktop', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_tablet'  => __( 'Tablet', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_mobile'  => __( 'Mobile', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						),
						'description' => __( 'Checked on the server from the browser’s user agent and again in the browser from the screen width (under 768 px is a phone, 768 to 1024 px a tablet).', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'compact_mobile'    => array(
						'type'  => 'checkbox',
						'label' => __( 'Phones', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'  => __( 'Compact layout on screens under 768 px: image, price and button only', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
				),
			),
			'content'    => array(
				'title'  => __( 'Content', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'fields' => array(
					'parts' => array(
						'type'        => 'checkboxes',
						'label'       => __( 'Show in the bar', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'keys'        => array(
							'show_image'    => __( 'Product image', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_title'    => __( 'Product name', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_rating'   => __( 'Star rating (when the product has reviews)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_stock'    => __( 'Stock status', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_price'    => __( 'Price (follows the chosen variation)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'show_quantity' => __( 'Quantity (kept in step with the product form)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						),
						'description' => __( 'The Add to cart button is always shown.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
				),
			),
			'conditions' => array(
				'title'  => __( 'Conditions', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'fields' => array(
					'include_mode'       => array(
						'type'    => 'radio',
						'label'   => __( 'Show on', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'options' => array(
							'all'      => __( 'All products', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
							'selected' => __( 'Only products that match a rule below', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						),
					),
					'include_products'   => array(
						'type'  => 'products',
						'label' => __( 'Include products', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'class' => 'hoverbuy-include',
					),
					'include_categories' => array(
						'type'        => 'terms',
						'taxonomy'    => 'product_cat',
						'label'       => __( 'Include categories', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'Subcategories are included.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'class'       => 'hoverbuy-include',
					),
					'include_tags'       => array(
						'type'     => 'terms',
						'taxonomy' => 'product_tag',
						'label'    => __( 'Include tags', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'class'    => 'hoverbuy-include',
					),
					'include_types'      => array(
						'type'    => 'types',
						'label'   => __( 'Include product types', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'options' => $types,
						'class'   => 'hoverbuy-include',
					),
					'exclude_products'   => array(
						'type'  => 'products',
						'label' => __( 'Exclude products', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'exclude_categories' => array(
						'type'        => 'terms',
						'taxonomy'    => 'product_cat',
						'label'       => __( 'Exclude categories', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'Subcategories are excluded too. Exclusions win over inclusions.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'exclude_tags'       => array(
						'type'     => 'terms',
						'taxonomy' => 'product_tag',
						'label'    => __( 'Exclude tags', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'exclude_types'      => array(
						'type'        => 'types',
						'label'       => __( 'Exclude product types', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'options'     => $types,
						'description' => __( 'A product’s own Sticky add to cart bar box (Show or Hide) wins over every rule here.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
				),
			),
			'design'     => array(
				'title'  => __( 'Design', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'fields' => array(
					'theme_button'  => array(
						'type'  => 'checkbox',
						'label' => __( 'Button style', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'  => __( 'Use theme button styles', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'button_label'  => array(
						'type'        => 'text',
						'label'       => __( 'Button text', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'placeholder' => __( 'The product’s own button text', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'buy_now'       => array(
						'type'        => 'checkbox',
						'label'       => __( 'Buy now', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'        => __( 'Add a Buy now button next to Add to cart', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'Buy now adds the product through its own Add to cart button, then opens the checkout. It is not shown for external products.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'buy_now_label' => array(
						'type'        => 'text',
						'label'       => __( 'Buy now text', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'placeholder' => __( 'Buy now', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'bg_color'      => array(
						'type'  => 'color',
						'label' => __( 'Background', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'text_color'    => array(
						'type'  => 'color',
						'label' => __( 'Text', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'button_bg'     => array(
						'type'  => 'color',
						'label' => __( 'Button background', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'button_color'  => array(
						'type'  => 'color',
						'label' => __( 'Button text colour', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'border_color'  => array(
						'type'        => 'color',
						'label'       => __( 'Border', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'Leave a colour empty to keep the theme’s (or the bar’s light default for background and border).', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'shadow'        => array(
						'type'  => 'checkbox',
						'label' => __( 'Shadow', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'  => __( 'Soft shadow on the edge that faces the page', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'radius'        => array(
						'type'        => 'number',
						'label'       => __( 'Button corner radius', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'suffix'      => 'px',
						'min'         => 0,
						'max'         => 60,
						'description' => __( 'Empty keeps the theme’s.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
				),
			),
			'advanced'   => array(
				'title'  => __( 'Advanced', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				'fields' => array(
					'z_index'         => array(
						'type'  => 'number',
						'label' => __( 'Stacking order (z-index)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'min'   => 1,
						'max'   => 2147483647,
					),
					'form_selector'   => array(
						'type'        => 'text',
						'label'       => __( 'Add-to-cart form selector', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'placeholder' => 'form.cart',
						'description' => __( 'Only for themes or page builders whose product form is not form.cart.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'button_selector' => array(
						'type'        => 'text',
						'label'       => __( 'Add-to-cart button selector', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'placeholder' => '.single_add_to_cart_button',
						'description' => __( 'Looked up inside the form.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'header_selector' => array(
						'type'        => 'text',
						'label'       => __( 'Sticky header selector', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'placeholder' => __( 'Detected automatically', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'With the bar at the top, it sits below this element while the element is fixed or sticky.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'drawer_classes'  => array(
						'type'        => 'classes',
						'label'       => __( 'Cart drawer classes', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'description' => __( 'One per line. While the page’s html or body element has one of these classes, the bar hides. The defaults cover Side Cart WooCommerce (XootiX), WPC Fly Cart, FunnelKit Cart, Modern Cart and the older WooCommerce Mini-Cart drawer. A drawer that adds no class but locks the page’s scrolling, like the Mini-Cart block’s drawer in WooCommerce 11, hides the bar too.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
					'keep_data'       => array(
						'type'  => 'checkbox',
						'label' => __( 'Uninstall', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
						'text'  => __( 'Keep these settings and the per-product choices when the plugin is deleted', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
					),
				),
			),
		);
	}

	/**
	 * The screen.
	 */
	public function render(): void {
		if ( ! current_user_can( Settings::capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) );
		}
		$settings = Settings::get();
		$sections = $this->sections();
		echo '<div class="wrap hoverbuy-settings"><h1>' . esc_html__( 'Sticky Add to Cart', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</h1>';
		settings_errors();
		$this->theme_notice();
		echo '<nav class="nav-tab-wrapper hoverbuy-tabs" aria-label="' . esc_attr__( 'Settings sections', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '">';
		foreach ( $sections as $id => $section ) {
			printf( '<a href="#hoverbuy-tab-%1$s" class="nav-tab" data-hoverbuy-tab="%1$s">%2$s</a>', esc_attr( $id ), esc_html( $section['title'] ) );
		}
		echo '</nav><form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '" id="hoverbuy-settings-form">';
		settings_fields( Settings::OPTION );
		foreach ( $sections as $id => $section ) {
			printf( '<section id="hoverbuy-tab-%1$s" class="hoverbuy-section" data-hoverbuy-section="%1$s"><h2>%2$s</h2><table class="form-table" role="presentation"><tbody>', esc_attr( $id ), esc_html( $section['title'] ) );
			foreach ( $section['fields'] as $key => $field ) {
				$this->field( (string) $key, $field, $settings );
			}
			echo '</tbody></table></section>';
		}
		submit_button();
		echo '</form>';
		$this->preview_panel();
		echo '</div>';
	}

	/**
	 * Reminder when the active theme has its own sticky add-to-cart bar.
	 */
	private function theme_notice(): void {
		$template = get_template();
		if ( ! isset( self::THEMES_WITH_BAR[ $template ] ) ) {
			return;
		}
		if ( 'storefront' === $template ) {
			// Storefront's own bar is a Customizer checkbox that defaults to on; say nothing once it is off.
			if ( true !== get_theme_mod( 'storefront_sticky_add_to_cart', true ) ) {
				return;
			}
			$message = __( 'Storefront shows its own sticky add-to-cart bar. To avoid two bars, switch one off: Storefront’s under Appearance → Customize → WooCommerce → Product Page → Sticky Add-To-Cart, or this one with "Show the bar on product pages" below.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' );
		} elseif ( 'oceanwp' === $template ) {
			// OceanWP's Floating Bar is a Customizer choice ("on" or "off") that defaults to on.
			if ( 'on' !== get_theme_mod( 'ocean_woo_display_floating_bar', 'on' ) ) {
				return;
			}
			$message = __( 'OceanWP shows its own floating add-to-cart bar. To avoid two bars, switch one off: OceanWP’s under Appearance → Customize → WooCommerce → Single Product → Floating Bar, or this one with "Show the bar on product pages" below.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' );
		} else {
			$message = sprintf(
				/* translators: %s: theme name. */
				__( '%s has its own sticky add-to-cart option. If it is switched on in the theme settings, switch one of the two bars off so shoppers do not see both.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
				self::THEMES_WITH_BAR[ $template ]
			);
		}
		echo '<div class="notice notice-info inline"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * One table row.
	 *
	 * @param string               $key      Field key (a settings key, or a group name for checkboxes).
	 * @param array<string, mixed> $field    Field definition.
	 * @param array<string, mixed> $settings Current settings.
	 */
	private function field( string $key, array $field, array $settings ): void {
		$id    = 'hoverbuy-field-' . $key;
		$name  = Settings::OPTION . '[' . $key . ']';
		$value = $settings[ $key ] ?? null;
		$label = (string) $field['label'];
		$group = in_array( $field['type'], array( 'checkbox', 'checkboxes', 'radio', 'types' ), true );

		printf( '<tr class="%s"><th scope="row">', esc_attr( 'hoverbuy-row-' . $key . ( isset( $field['class'] ) ? ' ' . $field['class'] : '' ) ) );
		if ( $group ) {
			echo esc_html( $label );
		} else {
			printf( '<label for="%1$s">%2$s</label>', esc_attr( $id ), esc_html( $label ) );
		}
		echo '</th><td>';
		if ( $group ) {
			echo '<fieldset><legend class="screen-reader-text">' . esc_html( $label ) . '</legend>';
		}

		switch ( $field['type'] ) {
			case 'checkbox':
				printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s> %4$s</label>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $value ), true, false ), esc_html( (string) $field['text'] ) );
				break;
			case 'checkboxes':
				foreach ( (array) $field['keys'] as $sub => $text ) {
					printf( '<label class="hoverbuy-inline"><input type="checkbox" name="%1$s" value="1"%2$s> %3$s</label>', esc_attr( Settings::OPTION . '[' . $sub . ']' ), checked( ! empty( $settings[ $sub ] ), true, false ), esc_html( (string) $text ) );
				}
				break;
			case 'radio':
				foreach ( (array) $field['options'] as $option => $text ) {
					printf( '<label class="hoverbuy-block"><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( (string) $option ), checked( (string) $value, (string) $option, false ), esc_html( (string) $text ) );
				}
				break;
			case 'types':
				foreach ( (array) $field['options'] as $option => $text ) {
					printf( '<label class="hoverbuy-inline"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( (string) $option ), checked( in_array( (string) $option, (array) $value, true ), true, false ), esc_html( (string) $text ) );
				}
				break;
			case 'number':
				printf( '<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="1"> %6$s', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( (string) $field['min'] ), esc_attr( (string) $field['max'] ), esc_html( (string) ( $field['suffix'] ?? '' ) ) );
				break;
			case 'text':
				printf( '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( (string) ( $field['placeholder'] ?? '' ) ) );
				break;
			case 'color':
				printf( '<input type="text" class="hoverbuy-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'classes':
				printf( '<textarea class="regular-text code" rows="6" id="%1$s" name="%2$s" spellcheck="false">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( implode( "\n", (array) $value ) ) );
				break;
			case 'products':
				$this->products_select( $id, $name, (array) $value );
				break;
			case 'terms':
				$this->terms_select( $id, $name, (string) $field['taxonomy'], (array) $value );
				break;
		}

		if ( $group ) {
			echo '</fieldset>';
		}
		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . esc_html( (string) $field['description'] ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * WooCommerce's product search box.
	 *
	 * @param string $id    Id.
	 * @param string $name  Name.
	 * @param int[]  $ids   Selected ids.
	 */
	private function products_select( string $id, string $name, array $ids ): void {
		printf(
			'<select class="wc-product-search hoverbuy-wide" multiple="multiple" id="%1$s" name="%2$s[]" data-placeholder="%3$s" data-action="woocommerce_json_search_products">',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr__( 'Search for a product…', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' )
		);
		foreach ( $ids as $product_id ) {
			$product = wc_get_product( (int) $product_id );
			if ( $product ) {
				printf( '<option value="%1$s" selected="selected">%2$s</option>', esc_attr( (string) $product->get_id() ), esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) );
			}
		}
		echo '</select>';
	}

	/**
	 * Multi-select of every term in a product taxonomy (categories indented by depth).
	 *
	 * @param string $id       Id.
	 * @param string $name     Name.
	 * @param string $taxonomy Taxonomy.
	 * @param int[]  $selected Selected term ids.
	 */
	private function terms_select( string $id, string $name, string $taxonomy, array $selected ): void {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$terms = is_array( $terms ) ? $terms : array();
		printf(
			'<select class="wc-enhanced-select hoverbuy-wide" multiple="multiple" id="%1$s" name="%2$s[]" data-placeholder="%3$s">',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr__( 'Choose…', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' )
		);
		foreach ( $this->ordered_terms( $terms ) as $row ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $row['term']->term_id ),
				selected( in_array( (int) $row['term']->term_id, array_map( 'intval', $selected ), true ), true, false ),
				esc_html( str_repeat( '— ', $row['depth'] ) . $row['term']->name )
			);
		}
		echo '</select>';
	}

	/**
	 * Terms in tree order with their depth.
	 *
	 * @param \WP_Term[] $terms Terms.
	 * @return array<int, array{term: \WP_Term, depth: int}>
	 */
	public function ordered_terms( array $terms ): array {
		$children = array();
		$ids      = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$ids[ $term->term_id ] = true;
			}
		}
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$parent                = isset( $ids[ $term->parent ] ) ? (int) $term->parent : 0;
				$children[ $parent ][] = $term;
			}
		}
		$out  = array();
		$walk = static function ( int $parent_id, int $depth ) use ( &$walk, &$out, $children ) {
			foreach ( $children[ $parent_id ] ?? array() as $term ) {
				$out[] = array(
					'term'  => $term,
					'depth' => $depth,
				);
				$walk( (int) $term->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		return $out;
	}

	/**
	 * Preview panel under the form.
	 */
	private function preview_panel(): void {
		echo '<section class="hoverbuy-preview" aria-labelledby="hoverbuy-preview-title"><h2 id="hoverbuy-preview-title">' . esc_html__( 'Preview', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</h2>';
		if ( ! Preview::first_in_stock() ) {
			echo '<p>' . esc_html__( 'Publish a product that is in stock to preview the bar here.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</p></section>';
			return;
		}
		$url = Preview::frame_url();
		echo '<p class="description">' . esc_html__( 'One of your product pages with the bar always shown. Changes on this screen appear here before you save them; only you can see this preview.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</p>';
		echo '<div class="hoverbuy-preview__toolbar">';
		printf(
			'<label for="hoverbuy-preview-product">%1$s</label> <select class="wc-product-search" id="hoverbuy-preview-product" data-placeholder="%2$s" data-allow_clear="true" data-action="woocommerce_json_search_products"></select>',
			esc_html__( 'Product', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ),
			esc_attr__( 'First product in stock', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' )
		);
		echo ' <span class="hoverbuy-preview__devices" role="group" aria-label="' . esc_attr__( 'Preview width', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '">';
		echo '<button type="button" class="button" data-hoverbuy-width="desktop" aria-pressed="true">' . esc_html__( 'Desktop', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</button> ';
		echo '<button type="button" class="button" data-hoverbuy-width="mobile" aria-pressed="false">' . esc_html__( 'Mobile', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</button></span> ';
		printf( '<a class="hoverbuy-preview__open" href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $url ), esc_html__( 'Open in a new tab (saved settings)', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) );
		echo '</div>';
		printf( '<div class="hoverbuy-preview__frame"><iframe id="hoverbuy-preview-frame" title="%1$s" src="%2$s"></iframe></div>', esc_attr__( 'Sticky bar preview', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ), esc_url( $url ) );
		echo '</section>';
	}
}
