<?php
/**
 * Plugin Name: DSB theme preview (administrators only)
 * Description: Shows the dsb-theme to logged-in administrators on the front end while every other visitor keeps the active theme. Writes nothing to the database. Delete this file to end the preview (the server script does it on switch).
 * Version:     1.0.0
 *
 * Must-use plugin: copy to wp-content/mu-plugins/.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'plugins_loaded',
	static function () {
		// wp-admin itself keeps the real active theme, so the Themes screen
		// tells the truth; front end, AJAX and REST get the preview.
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$theme = wp_get_theme( 'dsb-theme' );
		if ( ! $theme->exists() || $theme->errors() ) {
			return;
		}
		$pick = static fn() => 'dsb-theme';
		add_filter( 'template', $pick, 99 );
		add_filter( 'stylesheet', $pick, 99 );
		add_filter( 'pre_option_template', $pick, 99 );
		add_filter( 'pre_option_stylesheet', $pick, 99 );
		// Never let a preview page end up in a shared cache.
		add_action(
			'send_headers',
			static function () {
				nocache_headers();
				header( 'X-LiteSpeed-Cache-Control: no-cache' );
			}
		);
		// A visible marker, so nobody mistakes the preview for the live shop.
		add_action(
			'admin_bar_menu',
			static function ( WP_Admin_Bar $bar ) {
				$bar->add_node(
					array(
						'id'    => 'dsb-preview',
						'title' => 'Voorvertoning: nieuw thema (alleen beheerders)',
					)
				);
			},
			1
		);
	},
	0
);
