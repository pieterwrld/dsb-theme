<?php
/**
 * Price history: every change of a product's active price is recorded, so the
 * shop can always tell what the lowest price of the last 30 days was before a
 * reduction (the EU price indication rule for struck-through prices).
 *
 * Rows are written when WooCommerce saves a product or variation (manual
 * edits, scheduled sales, campaigns) and once for the whole catalogue after
 * activation, so every product has a baseline.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Price_History {

	public const WINDOW_DAYS = 30;

	/** Why the next recorded change happened (set by the Sale Manager). */
	private static string $source = 'save';

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'dsb_price_history';
	}

	public static function schema( string $prefix, string $charset ): string {
		return "CREATE TABLE {$prefix}dsb_price_history (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  product_id bigint(20) unsigned NOT NULL,
  price decimal(19,4) NOT NULL,
  regular_price decimal(19,4) NULL,
  recorded_at datetime NOT NULL,
  source varchar(20) NOT NULL DEFAULT 'save',
  PRIMARY KEY  (id),
  KEY product_time (product_id,recorded_at)
) {$charset};";
	}

	public static function init(): void {
		foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_new_product_variation', 'woocommerce_update_product_variation' ) as $hook ) {
			add_action( $hook, array( self::class, 'on_product_saved' ), 20, 2 );
		}
		add_action( 'dsb_sm_price_snapshot', array( self::class, 'snapshot_batch' ), 10, 1 );
	}

	/** The Sale Manager tags its own writes so the history says where a price came from. */
	public static function with_source( string $source, callable $fn ) {
		$previous     = self::$source;
		self::$source = substr( sanitize_key( $source ), 0, 20 );
		try {
			return $fn();
		} finally {
			self::$source = $previous;
		}
	}

	/** @param int|WC_Product $product */
	public static function on_product_saved( $product_id, $product = null ): void {
		$product = $product instanceof WC_Product ? $product : wc_get_product( $product_id );
		if ( $product ) {
			self::record( $product, self::$source );
		}
	}

	/**
	 * Records the product's active price when it differs from the last row.
	 * Variable parents are skipped: their variations carry the prices.
	 */
	public static function record( WC_Product $product, string $source = 'save' ): bool {
		if ( $product->is_type( array( 'variable', 'grouped', 'external' ) ) ) {
			return false;
		}
		$price = $product->get_price( 'edit' );
		if ( '' === (string) $price ) {
			return false;
		}
		$price   = (float) wc_format_decimal( $price );
		$regular = '' === (string) $product->get_regular_price( 'edit' ) ? null : (float) wc_format_decimal( $product->get_regular_price( 'edit' ) );

		$last = self::last( $product->get_id() );
		if ( $last && abs( (float) $last->price - $price ) < 0.00001 && ( null === $regular ? null === $last->regular_price : abs( (float) $last->regular_price - $regular ) < 0.00001 ) ) {
			return false;
		}

		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			self::table(),
			array(
				'product_id'    => $product->get_id(),
				'price'         => $price,
				'regular_price' => $regular,
				'recorded_at'   => current_time( 'mysql', true ),
				'source'        => $source,
			),
			array( '%d', '%f', null === $regular ? null : '%f', '%s', '%s' )
		);
		return true;
	}

	public static function last( int $product_id ): ?object {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE product_id = %d ORDER BY recorded_at DESC, id DESC LIMIT 1", $product_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		return $row ? $row : null;
	}

	/**
	 * The moment the product's current price started: the oldest row of the
	 * newest unbroken run of rows at this price. Null without history.
	 */
	public static function current_price_since( int $product_id, float $current ): ?int {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT price, recorded_at FROM {$table} WHERE product_id = %d ORDER BY recorded_at DESC, id DESC LIMIT 200", $product_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		$since = null;
		foreach ( (array) $rows as $row ) {
			if ( abs( (float) $row->price - $current ) >= 0.00001 ) {
				break;
			}
			$since = strtotime( $row->recorded_at . ' UTC' );
		}
		return $since ? (int) $since : null;
	}

	/**
	 * The lowest price that applied at any moment in the window before $until:
	 * the rows inside the window plus the price already in effect at its start.
	 */
	public static function lowest_before( int $product_id, int $until, int $days = self::WINDOW_DAYS ): ?float {
		global $wpdb;
		$table = self::table();
		$from  = gmdate( 'Y-m-d H:i:s', $until - $days * DAY_IN_SECONDS );
		$to    = gmdate( 'Y-m-d H:i:s', $until );

		$in_window = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(price) FROM {$table} WHERE product_id = %d AND recorded_at >= %s AND recorded_at < %s", $product_id, $from, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		$at_start  = $wpdb->get_var( $wpdb->prepare( "SELECT price FROM {$table} WHERE product_id = %d AND recorded_at < %s ORDER BY recorded_at DESC, id DESC LIMIT 1", $product_id, $from ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery

		$candidates = array_filter( array( $in_window, $at_start ), static fn( $v ) => null !== $v );
		return $candidates ? (float) min( array_map( 'floatval', $candidates ) ) : null;
	}

	/**
	 * The price to strike through: the lowest price of the 30 days before the
	 * current reduction started. Null when the product is not reduced, or when
	 * that lowest price is not above today's price (then there is no
	 * reduction to show). Without any history the regular price is used.
	 */
	public static function reference_price( WC_Product $product ): ?float {
		if ( ! $product->is_on_sale( 'edit' ) ) {
			return null;
		}
		$current = (float) wc_format_decimal( $product->get_price( 'edit' ) );
		$since   = self::current_price_since( $product->get_id(), $current );
		$lowest  = self::lowest_before( $product->get_id(), $since ? $since : time() );
		if ( null === $lowest ) {
			$regular = $product->get_regular_price( 'edit' );
			$lowest  = '' === (string) $regular ? null : (float) $regular;
		}
		if ( null === $lowest || $lowest <= $current + 0.00001 ) {
			return null;
		}
		return $lowest;
	}

	/** The lowest price of the last 30 days if a reduction started now (used by the campaign preview). */
	public static function lowest_last_30_days( WC_Product $product ): ?float {
		$lowest = self::lowest_before( $product->get_id(), time() + 1 );
		if ( null === $lowest ) {
			$price = $product->get_price( 'edit' );
			return '' === (string) $price ? null : (float) $price;
		}
		$current = $product->get_price( 'edit' );
		return '' === (string) $current ? $lowest : min( $lowest, (float) $current );
	}

	/** Minor units ("24995") as the Store API uses them. */
	public static function to_minor( float $amount ): int {
		return (int) round( $amount * ( 10 ** wc_get_price_decimals() ) );
	}

	/* ------------------------------------------------------------------ */
	/* Baseline after activation                                            */
	/* ------------------------------------------------------------------ */

	public static function schedule_snapshot(): void {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'dsb_sm_price_snapshot', array( 0 ), 'dsb-store-manager' );
		}
	}

	/** Records every priced product, 200 at a time. */
	public static function snapshot_batch( $offset = 0 ): void {
		$offset = max( 0, (int) $offset );
		$ids    = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'posts_per_page' => 200,
				'offset'         => $offset,
			)
		);
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				self::record( $product, 'install' );
			}
		}
		if ( 200 === count( $ids ) && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'dsb_sm_price_snapshot', array( $offset + 200 ), 'dsb-store-manager' );
		}
	}
}

DSB_SM_Installer::register_schema( 'price_history', '1', array( 'DSB_SM_Price_History', 'schema' ) );
add_action( 'dsb_sm_loaded', array( 'DSB_SM_Price_History', 'init' ) );
// Activation runs after `dsb_sm_loaded` has already fired, so this hook is added at load.
add_action( 'dsb_sm_activated', array( 'DSB_SM_Price_History', 'schedule_snapshot' ) );
