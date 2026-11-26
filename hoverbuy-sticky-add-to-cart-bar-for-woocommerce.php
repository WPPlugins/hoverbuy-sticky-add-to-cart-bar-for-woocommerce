<?php
/**
 * Plugin Name: Hoverbuy – Sticky Add to Cart Bar for WooCommerce
 * Plugin URI: https://emtiazzahid.github.io/plugins/hoverbuy-sticky-add-to-cart-bar-for-woocommerce/
 * Description: A sticky add to cart bar with image, price, quantity and button that appears when the real button scrolls away. Variable products work too.
 * Version: 1.0.1
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 9.8
 * WC tested up to: 11.2
 * Author: Emtiaz Zahid
 * Author URI: https://github.com/emtiazzahid
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hoverbuy-sticky-add-to-cart-bar-for-woocommerce
 * Domain Path: /languages
 *
 * @package Hoverbuy
 */

defined( 'ABSPATH' ) || exit;

define( 'HOVERBUY_VERSION', '1.0.1' );
define( 'HOVERBUY_FILE', __FILE__ );
define( 'HOVERBUY_DIR', plugin_dir_path( __FILE__ ) );
define( 'HOVERBUY_URL', plugin_dir_url( __FILE__ ) );
define( 'HOVERBUY_BASENAME', plugin_basename( __FILE__ ) );

require_once HOVERBUY_DIR . 'src/Autoloader.php';
Hoverbuy\Autoloader::register();

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
					if ( ! current_user_can( 'activate_plugins' ) || ! $screen || 'plugins' !== $screen->id ) {
						return; // Only plugin managers, only on the Plugins screen.
					}
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Hoverbuy needs WooCommerce to be installed and active.', 'hoverbuy-sticky-add-to-cart-bar-for-woocommerce' ) . '</p></div>';
				}
			);
			return;
		}
		Hoverbuy\Plugin::instance();
	},
	20
);
