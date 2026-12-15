<?php
/**
 * Uninstall: keeps every setting, review, campaign and log entry unless the
 * owner explicitly opted in under Winkelinstellingen → Gegevens. Product data
 * (prices, stock, pre-order flags on products) is never touched here.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'dsb_sm_delete_on_uninstall', 'no' ) ) {
	return;
}

global $wpdb;

// Settings areas and internal options.
$dsb_options = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'dsb\\_sm\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( (array) $dsb_options as $dsb_option ) {
	delete_option( $dsb_option );
}

// Plugin tables (the log, campaigns and price history). Product meta stays.
foreach ( array( 'dsb_log', 'dsb_campaigns', 'dsb_campaign_items', 'dsb_price_history' ) as $dsb_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$dsb_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
