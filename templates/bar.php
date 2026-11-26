<?php
/**
 * Sticky add-to-cart bar.
 *
 * Override by copying this file to yourtheme/hoverbuy/bar.php. Keep the #hoverbuy-bar id, the
 * data-hoverbuy-* attributes, the parts and the .hoverbuy-bar__status element: the script looks for
 * them (the button, quantity box, price, stock and image are found inside the parts).
 *
 * Variables:
 * - $product      \WC_Product            The product on the page.
 * - $parts        array<string, string>  Part name => HTML (escaped by the renderer, filtered by hoverbuy_bar_parts).
 * - $classes      string[]               Bar classes.
 * - $state        string                 ready, or choose for a variable product without a variation.
 * - $label        string                 Accessible name of the region.
 * - $allowed_html array                  Tags allowed in parts.
 *
 * @package Hoverbuy
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="hoverbuy-bar" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" role="region" aria-label="<?php echo esc_attr( $label ); ?>" data-hoverbuy-state="<?php echo esc_attr( $state ); ?>" data-hoverbuy-product="<?php echo esc_attr( (string) $product->get_id() ); ?>">
	<div class="hoverbuy-bar__inner">
		<?php foreach ( $parts as $hoverbuy_part ) : ?>
			<?php echo wp_kses( $hoverbuy_part, $allowed_html ); ?>
		<?php endforeach; ?>
		<div class="hoverbuy-bar__status" role="status"></div>
	</div>
</div>
