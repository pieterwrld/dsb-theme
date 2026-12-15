<?php
/**
 * DripStoreBro theme bootstrap.
 *
 * The theme renders the storefront from two sources only:
 *  - the store configuration (DSB Store Manager, or the bundled defaults when
 *    the plugin is not active), see inc/config.php;
 *  - the WooCommerce Store API, read in-process, see inc/store.php.
 *
 * Area files (inc/area-*.php) hold the helpers of one part of the site
 * (navigation, homepage, collection, product page, cart). They load after the
 * shared core, in name order.
 */

defined( 'ABSPATH' ) || exit;

define( 'DSB_THEME_VERSION', '1.0.0' );
define( 'DSB_THEME_DIR', __DIR__ );

require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/store.php';
require_once __DIR__ . '/inc/components.php';
require_once __DIR__ . '/inc/routes.php';
require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/compat.php';

foreach ( glob( __DIR__ . '/inc/area-*.php' ) ?: array() as $dsb_area_file ) {
	require_once $dsb_area_file;
}
unset( $dsb_area_file );
