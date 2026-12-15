<?php
/**
 * Plugin Name:       DSB Store Manager
 * Description:       Beheer de DripStoreBro-webshop zelf: homepage, navigatie, collecties, pre-orders, sales, reviews en winkelinstellingen.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            DripStoreBro
 * Text Domain:       dsb-store-manager
 * License:           GPL-2.0-or-later
 *
 * WC requires at least: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'DSB_SM_VERSION', '1.0.0' );
define( 'DSB_SM_FILE', __FILE__ );
define( 'DSB_SM_DIR', plugin_dir_path( __FILE__ ) );
define( 'DSB_SM_URL', plugin_dir_url( __FILE__ ) );

require_once DSB_SM_DIR . 'includes/core/functions.php';
require_once DSB_SM_DIR . 'includes/core/class-settings.php';
require_once DSB_SM_DIR . 'includes/core/class-log.php';
require_once DSB_SM_DIR . 'includes/core/class-installer.php';
require_once DSB_SM_DIR . 'includes/core/class-ui.php';
require_once DSB_SM_DIR . 'includes/core/class-admin.php';

// Every module registers itself when its file is loaded. Order does not matter:
// modules only hook into WordPress here and do their work on `dsb_sm_loaded`.
foreach ( glob( DSB_SM_DIR . 'includes/modules/*.php' ) ?: array() as $dsb_sm_module ) {
	require_once $dsb_sm_module;
}
unset( $dsb_sm_module );

register_activation_hook( __FILE__, array( 'DSB_SM_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'DSB_SM_Installer', 'deactivate' ) );

// HPOS + cart/checkout blocks: this plugin only uses the CRUD API.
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
		DSB_SM_Installer::maybe_upgrade();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'DSB Store Manager heeft WooCommerce nodig. Activeer WooCommerce om de plugin te gebruiken.', 'dsb-store-manager' ) . '</p></div>';
				}
			);
			return;
		}

		DSB_SM_Admin::init();
		do_action( 'dsb_sm_loaded' );
	},
	20
);
