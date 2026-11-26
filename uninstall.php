<?php
/**
 * Uninstall: removes the settings and the per-product choices unless "Keep these settings" is on.
 * The plugin has no tables, scheduled events or transients.
 *
 * @package Hoverbuy
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$hoverbuy_settings = get_option( 'hoverbuy_settings', array() );
if ( is_array( $hoverbuy_settings ) && ! empty( $hoverbuy_settings['keep_data'] ) ) {
	return;
}

delete_option( 'hoverbuy_settings' );
delete_post_meta_by_key( '_hoverbuy_display' );
