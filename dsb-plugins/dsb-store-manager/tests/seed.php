<?php
/**
 * Seeds a sandbox with a small, realistic catalogue for the commerce tests.
 *
 *   php wp-cli.phar --path=<site> eval-file tests/seed.php
 *
 * Sandbox only: it removes the products it made before (marked _dsb_seed),
 * every order, and empties the plugin's campaign, price-history and log
 * tables, so each run starts from the same state. Never run it on a real shop.
 *
 * The catalogue:
 * - Loro Piana Weekend Walk Sneakers Evo Grey Mesh: the size attribute lists
 *   36–46, but only five sizes exist as variations: 39 (1), 41 (2), 44 (2) in
 *   stock and 40, 42 sold out. 36 and 46 are attribute terms, not sizes.
 * - Nike Air Force 1 '07 White and Nike Dunk Low Panda (campaign tests).
 * - Dior B27 Low Grey: on sale (159,95 instead of 199,95) with 60 days of
 *   price history, so the 30-day reference price is known (179,95).
 * - Loro Piana Cashmere Cap: a simple product that is sold out.
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'seed.php only runs on a local sandbox (WP_ENVIRONMENT_TYPE=local).' );
}

global $wpdb;
wp_set_current_user( 1 );

/* -------------------------------------------------------------------- */
/* Clean slate                                                            */
/* -------------------------------------------------------------------- */

$dsb_old = get_posts(
	array(
		'post_type'   => 'product',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_key'    => '_dsb_seed', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);
foreach ( $dsb_old as $dsb_id ) {
	$dsb_product = wc_get_product( $dsb_id );
	if ( ! $dsb_product ) {
		continue;
	}
	if ( $dsb_product->is_type( 'variable' ) ) {
		foreach ( $dsb_product->get_children() as $dsb_child ) {
			$dsb_variation = wc_get_product( $dsb_child );
			if ( $dsb_variation ) {
				$dsb_variation->delete( true );
			}
		}
	}
	$dsb_product->delete( true );
}
foreach ( wc_get_orders( array( 'limit' => -1, 'return' => 'ids' ) ) as $dsb_order_id ) {
	$dsb_order = wc_get_order( $dsb_order_id );
	if ( $dsb_order ) {
		$dsb_order->delete( true );
	}
}
foreach ( array( 'dsb_campaigns', 'dsb_campaign_items', 'dsb_price_history', 'dsb_log' ) as $dsb_table ) {
	$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}{$dsb_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
}
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%dsb\\_sm\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'dsb_sm_preorder_settings' );
delete_option( 'dsb_sm_sales_settings' );
DSB_SM_Settings::reset( 'commerce' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	foreach ( array( 'dsb_sm_campaign_start', 'dsb_sm_campaign_end', 'dsb_sm_campaign_batch', 'dsb_sm_price_snapshot' ) as $dsb_hook ) {
		as_unschedule_all_actions( $dsb_hook );
	}
}

/* -------------------------------------------------------------------- */
/* Shop basics: free shipping in the Netherlands, bank transfer           */
/* -------------------------------------------------------------------- */

$dsb_zone_found = false;
foreach ( WC_Shipping_Zones::get_zones() as $dsb_zone_data ) {
	if ( 'Nederland' === $dsb_zone_data['zone_name'] ) {
		$dsb_zone_found = true;
	}
}
if ( ! $dsb_zone_found ) {
	$dsb_zone = new WC_Shipping_Zone();
	$dsb_zone->set_zone_name( 'Nederland' );
	$dsb_zone->add_location( 'NL', 'country' );
	$dsb_zone->save();
	$dsb_zone->add_shipping_method( 'free_shipping' );
}
update_option( 'woocommerce_bacs_settings', array( 'enabled' => 'yes', 'title' => 'Bankoverschrijving' ) );

/* -------------------------------------------------------------------- */
/* Terms                                                                  */
/* -------------------------------------------------------------------- */

$dsb_term = static function ( string $taxonomy, string $name, string $slug ): int {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$made = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $made ) ) {
		WP_CLI::error( "Term {$taxonomy}/{$slug}: " . $made->get_error_message() );
	}
	return (int) $made['term_id'];
};

if ( ! taxonomy_exists( 'product_brand' ) ) {
	WP_CLI::error( 'The product_brand taxonomy is missing (WooCommerce 9.6+ registers it).' );
}
$dsb_brands = array(
	'loro-piana' => $dsb_term( 'product_brand', 'Loro Piana', 'loro-piana' ),
	'nike'       => $dsb_term( 'product_brand', 'Nike', 'nike' ),
	'dior'       => $dsb_term( 'product_brand', 'Dior', 'dior' ),
);
$dsb_cats   = array(
	'men-shoes'   => $dsb_term( 'product_cat', 'Herenschoenen', 'men-shoes' ),
	'women-shoes' => $dsb_term( 'product_cat', 'Damesschoenen', 'women-shoes' ),
	'sale'        => $dsb_term( 'product_cat', 'Sale', 'sale' ),
	'accessoires' => $dsb_term( 'product_cat', 'Accessoires', 'accessoires' ),
);

$dsb_attribute_id = wc_attribute_taxonomy_id_by_name( 'maat' );
if ( ! $dsb_attribute_id ) {
	$dsb_attribute_id = wc_create_attribute(
		array(
			'name'         => 'Maat',
			'slug'         => 'maat',
			'type'         => 'select',
			'order_by'     => 'menu_order',
			'has_archives' => false,
		)
	);
	if ( is_wp_error( $dsb_attribute_id ) ) {
		WP_CLI::error( $dsb_attribute_id->get_error_message() );
	}
}
if ( ! taxonomy_exists( 'pa_maat' ) ) {
	register_taxonomy( 'pa_maat', array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'rewrite' => false ) );
}
$dsb_sizes = array();
foreach ( range( 36, 46 ) as $dsb_size ) {
	$dsb_sizes[ (string) $dsb_size ] = $dsb_term( 'pa_maat', (string) $dsb_size, (string) $dsb_size );
}

/* -------------------------------------------------------------------- */
/* Products                                                               */
/* -------------------------------------------------------------------- */

/**
 * A variable product whose size attribute lists $listed, with a variation
 * (managed stock) only for the sizes in $stock.
 */
$dsb_variable = static function ( string $name, array $o ) use ( $dsb_attribute_id, $dsb_sizes ): WC_Product_Variable {
	$product = new WC_Product_Variable();
	$product->set_name( $name );
	$product->set_status( 'publish' );
	$product->set_sku( $o['sku'] );
	$product->set_category_ids( $o['cats'] );
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( (int) $dsb_attribute_id );
	$attribute->set_name( 'pa_maat' );
	$attribute->set_options( array_map( static fn( $s ) => $dsb_sizes[ (string) $s ], $o['listed'] ) );
	$attribute->set_visible( true );
	$attribute->set_variation( true );
	$product->set_attributes( array( $attribute ) );
	$product->update_meta_data( '_dsb_seed', '1' );
	$product->save();
	wp_set_object_terms( $product->get_id(), array( $o['brand'] ), 'product_brand' );

	foreach ( $o['stock'] as $size => $qty ) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $product->get_id() );
		$variation->set_attributes( array( 'pa_maat' => (string) $size ) );
		$variation->set_regular_price( $o['price'] );
		if ( isset( $o['sale'] ) ) {
			$variation->set_sale_price( $o['sale'] );
		}
		$variation->set_sku( $o['sku'] . '-' . $size );
		$variation->set_manage_stock( true );
		$variation->set_stock_quantity( $qty );
		$variation->set_status( 'publish' );
		$variation->save();
	}
	WC_Product_Variable::sync( $product->get_id() );
	wc_delete_product_transients( $product->get_id() );
	return wc_get_product( $product->get_id() );
};

$dsb_lp = $dsb_variable(
	'Loro Piana Weekend Walk Sneakers Evo Grey Mesh',
	array(
		'sku'    => 'LP-WW-GREY',
		'cats'   => array( $dsb_cats['men-shoes'] ),
		'brand'  => $dsb_brands['loro-piana'],
		'listed' => range( 36, 46 ),
		'stock'  => array(
			39 => 1,
			41 => 2,
			44 => 2,
			40 => 0,
			42 => 0,
		),
		'price'  => '189.95',
	)
);
$dsb_af1 = $dsb_variable(
	"Nike Air Force 1 '07 White",
	array(
		'sku'    => 'NK-AF1-WHITE',
		'cats'   => array( $dsb_cats['men-shoes'] ),
		'brand'  => $dsb_brands['nike'],
		'listed' => range( 40, 45 ),
		'stock'  => array(
			40 => 5,
			41 => 0,
			42 => 3,
			43 => 8,
		),
		'price'  => '119.95',
	)
);
$dsb_dunk = $dsb_variable(
	'Nike Dunk Low Panda',
	array(
		'sku'    => 'NK-DUNK-PANDA',
		'cats'   => array( $dsb_cats['women-shoes'] ),
		'brand'  => $dsb_brands['nike'],
		'listed' => range( 36, 41 ),
		'stock'  => array(
			37 => 2,
			38 => 0,
			39 => 4,
		),
		'price'  => '109.95',
	)
);
$dsb_dior = $dsb_variable(
	'Dior B27 Low Grey',
	array(
		'sku'    => 'DR-B27-GREY',
		'cats'   => array( $dsb_cats['men-shoes'], $dsb_cats['sale'] ),
		'brand'  => $dsb_brands['dior'],
		'listed' => range( 40, 45 ),
		'stock'  => array(
			41 => 0,
			42 => 3,
		),
		'price'  => '199.95',
		'sale'   => '159.95',
	)
);

$dsb_cap = new WC_Product_Simple();
$dsb_cap->set_name( 'Loro Piana Cashmere Cap' );
$dsb_cap->set_status( 'publish' );
$dsb_cap->set_sku( 'LP-CAP' );
$dsb_cap->set_regular_price( '149.95' );
$dsb_cap->set_category_ids( array( $dsb_cats['accessoires'] ) );
$dsb_cap->set_manage_stock( true );
$dsb_cap->set_stock_quantity( 0 );
$dsb_cap->update_meta_data( '_dsb_seed', '1' );
$dsb_cap->save();
wp_set_object_terms( $dsb_cap->get_id(), array( $dsb_brands['loro-piana'] ), 'product_brand' );

/* -------------------------------------------------------------------- */
/* Price history: 60 days for the Dior sale, written as it happened       */
/* -------------------------------------------------------------------- */

$dsb_history = $wpdb->prefix . 'dsb_price_history';
$dsb_now     = time();
foreach ( $dsb_dior->get_children() as $dsb_vid ) {
	$wpdb->delete( $dsb_history, array( 'product_id' => $dsb_vid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( array(
		array( 60, '199.95' ), // regular price
		array( 25, '179.95' ), // a short earlier reduction
		array( 15, '199.95' ), // back to regular
		array( 2, '159.95' ),  // today's sale started two days ago
	) as $dsb_row ) {
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$dsb_history,
			array(
				'product_id'    => $dsb_vid,
				'price'         => $dsb_row[1],
				'regular_price' => '199.95',
				'recorded_at'   => gmdate( 'Y-m-d H:i:s', $dsb_now - $dsb_row[0] * DAY_IN_SECONDS ),
				'source'        => 'seed',
			)
		);
	}
}

DSB_SM_Preorders::bump_version();
wc_delete_product_transients();

$dsb_out = array(
	'lp'     => $dsb_lp->get_id(),
	'lp_var' => array(),
	'af1'    => $dsb_af1->get_id(),
	'dunk'   => $dsb_dunk->get_id(),
	'dior'   => $dsb_dior->get_id(),
	'cap'    => $dsb_cap->get_id(),
);
foreach ( $dsb_lp->get_children() as $dsb_vid ) {
	$dsb_out['lp_var'][ wc_get_product( $dsb_vid )->get_attribute( 'pa_maat' ) ] = $dsb_vid;
}
ksort( $dsb_out['lp_var'] );
update_option( 'dsb_seed_ids', $dsb_out, false );
WP_CLI::success( 'Seeded: ' . wp_json_encode( $dsb_out ) );
