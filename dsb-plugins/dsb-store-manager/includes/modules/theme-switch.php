<?php
/**
 * Getting the shop ready for the storefront theme (dsb-theme).
 *
 * WooCommerce regenerates every product image when a theme switch changes its
 * image sizes, and resizes on the fly until it has finished, so the first pages
 * after the switch are slow. While another theme is active, this records that
 * theme's sizes once. dsb-theme then reports exactly those sizes
 * (inc/setup.php), so the existing images stay in use. The deploy script
 * records the same option over SSH (wp-theme/deploy/server.sh). Nothing here
 * writes products, prices or images.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function (): void {
		$active = (string) get_option( 'stylesheet' );
		// Only under the theme that is really active: not while another
		// theme is previewed, and not once dsb-theme is active.
		if ( 'dsb-theme' === $active || get_stylesheet() !== $active ) {
			return;
		}
		if ( ! function_exists( 'wc_get_image_size' ) || false !== get_option( 'dsb_wc_image_sizes' ) ) {
			return;
		}
		$sizes = array();
		foreach ( array( 'thumbnail', 'single', 'gallery_thumbnail' ) as $size ) {
			$sizes[ $size ] = wc_get_image_size( $size );
		}
		add_option( 'dsb_wc_image_sizes', $sizes, '', false );
	}
);
