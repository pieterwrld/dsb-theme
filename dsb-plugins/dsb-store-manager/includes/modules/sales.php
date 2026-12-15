<?php
/**
 * Sale Manager engine: campaigns that write real WooCommerce sale prices, so
 * the storefront, the cart, the checkout and the order all use one price.
 *
 * - A campaign discounts from the REGULAR price (percentage or fixed amount).
 *   Discounts never stack: an item is held by at most one campaign. Higher
 *   priority wins; equal priority → the campaign that started first.
 * - Before writing, the item's own sale price and schedule are backed up. When
 *   the campaign pauses, stops or ends, the backup is restored — unless someone
 *   changed the sale price during the campaign: then it is left alone and the
 *   conflict is logged.
 * - An item that already has a lower sale price of its own is skipped.
 * - Floors: a minimum price per item/product and a minimum margin over the
 *   cost price. A campaign that would go below a floor cannot start without an
 *   explicit confirmation by an administrator (manage_options).
 * - Scheduling runs on Action Scheduler (group `dsb-store-manager`) with a
 *   recurring reconcile as a safety net.
 * - Times are stored in UTC and entered/shown in Europe/Amsterdam.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Sales {

	public const GROUP        = 'dsb-store-manager';
	public const OPTION       = 'dsb_sm_sales_settings';
	public const BATCH        = 100;
	public const STATUSES     = array( 'draft', 'scheduled', 'active', 'paused', 'ended' );
	public const SCOPE_TYPES  = array( 'all', 'products', 'brands', 'categories', 'variations' );
	public const LIVE_ITEMS   = array( 'pending', 'applied' );

	/** @var array<int, true>|null item IDs held by an active campaign (per request) */
	private static ?array $active_items = null;

	/** @var array<int, object>|null product/item ID → active campaign (per request) */
	private static ?array $active_map = null;

	/* ------------------------------------------------------------------ */
	/* Tables                                                               */
	/* ------------------------------------------------------------------ */

	public static function campaigns_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'dsb_campaigns';
	}

	public static function items_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'dsb_campaign_items';
	}

	public static function schema( string $prefix, string $charset ): string {
		return "CREATE TABLE {$prefix}dsb_campaigns (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(190) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  discount_type varchar(10) NOT NULL DEFAULT 'percent',
  discount_value decimal(19,4) NOT NULL DEFAULT 0,
  starts_at datetime NULL,
  ends_at datetime NULL,
  scope longtext NULL,
  exclusions longtext NULL,
  gender varchar(20) NOT NULL DEFAULT '',
  in_stock_only tinyint(1) NOT NULL DEFAULT 0,
  priority int(11) NOT NULL DEFAULT 10,
  allow_below_floor tinyint(1) NOT NULL DEFAULT 0,
  floor_confirmed_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  applied_at datetime NULL,
  ended_at datetime NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) {$charset};
CREATE TABLE {$prefix}dsb_campaign_items (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  campaign_id bigint(20) unsigned NOT NULL,
  product_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  regular_price decimal(19,4) NULL,
  prev_sale_price varchar(32) NOT NULL DEFAULT '',
  prev_sale_from bigint(20) NULL,
  prev_sale_to bigint(20) NULL,
  applied_price decimal(19,4) NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  note varchar(190) NOT NULL DEFAULT '',
  applied_at datetime NULL,
  restored_at datetime NULL,
  PRIMARY KEY  (id),
  KEY campaign_status (campaign_id,status),
  KEY item_id (item_id)
) {$charset};";
	}

	public static function init(): void {
		add_action( 'dsb_sm_campaign_start', array( self::class, 'scheduled_start' ), 10, 1 );
		add_action( 'dsb_sm_campaign_end', array( self::class, 'scheduled_end' ), 10, 1 );
		add_action( 'dsb_sm_campaign_batch', array( self::class, 'run_batch' ), 10, 1 );
		add_action( 'dsb_sm_sales_reconcile', array( self::class, 'reconcile' ) );
		add_action( 'admin_init', array( self::class, 'ensure_reconcile' ) );
	}

	/** The recurring safety net: start/end what is overdue, finish batches, hand over waiting items. */
	public static function ensure_reconcile(): void {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( 'dsb_sm_sales_reconcile', array(), self::GROUP ) ) {
			as_schedule_recurring_action( time() + MINUTE_IN_SECONDS, 10 * MINUTE_IN_SECONDS, 'dsb_sm_sales_reconcile', array(), self::GROUP );
		}
	}

	public static function settings(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'min_margin' => isset( $stored['min_margin'] ) ? max( 0, min( 500, (float) $stored['min_margin'] ) ) : 0.0,
		);
	}

	public static function update_settings( array $settings ): void {
		update_option( self::OPTION, array( 'min_margin' => max( 0, min( 500, (float) ( $settings['min_margin'] ?? 0 ) ) ) ), false );
	}

	/* ------------------------------------------------------------------ */
	/* Time                                                                 */
	/* ------------------------------------------------------------------ */

	public static function timezone(): DateTimeZone {
		$tz = (string) ( DSB_SM_Settings::get( 'commerce' )['timezone'] ?? 'Europe/Amsterdam' );
		try {
			return new DateTimeZone( $tz );
		} catch ( Exception $e ) {
			return new DateTimeZone( 'Europe/Amsterdam' );
		}
	}

	/** "2026-12-20T09:00" (Amsterdam) → "2026-12-20 08:00:00" (UTC); null for empty or invalid. */
	public static function local_to_utc( string $local ): ?string {
		$local = trim( $local );
		if ( '' === $local ) {
			return null;
		}
		$date = DateTime::createFromFormat( 'Y-m-d\TH:i', $local, self::timezone() );
		if ( ! $date ) {
			$date = DateTime::createFromFormat( 'Y-m-d H:i', $local, self::timezone() );
		}
		if ( ! $date ) {
			return null;
		}
		$date->setTimezone( new DateTimeZone( 'UTC' ) );
		return $date->format( 'Y-m-d H:i:s' );
	}

	public static function utc_to_local( ?string $utc, string $format = 'Y-m-d\TH:i' ): string {
		if ( ! $utc ) {
			return '';
		}
		$date = new DateTime( $utc, new DateTimeZone( 'UTC' ) );
		$date->setTimezone( self::timezone() );
		return $date->format( $format );
	}

	/** ISO 8601 in shop time, e.g. "2026-12-31T23:59:00+01:00". */
	public static function to_local_iso( string $utc ): string {
		return self::utc_to_local( $utc, 'c' );
	}

	/** "20 dec 2026, 09:00" for admin screens. */
	public static function human( ?string $utc ): string {
		if ( ! $utc ) {
			return '—';
		}
		$months = array( '', 'jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec' );
		$date   = new DateTime( $utc, new DateTimeZone( 'UTC' ) );
		$date->setTimezone( self::timezone() );
		return $date->format( 'j' ) . ' ' . $months[ (int) $date->format( 'n' ) ] . ' ' . $date->format( 'Y, H:i' );
	}

	private static function ts( ?string $utc ): ?int {
		return $utc ? (int) strtotime( $utc . ' UTC' ) : null;
	}

	private static function now(): string {
		return current_time( 'mysql', true );
	}

	/* ------------------------------------------------------------------ */
	/* Campaign records                                                     */
	/* ------------------------------------------------------------------ */

	public static function get( int $id ): ?object {
		global $wpdb;
		$table = self::campaigns_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		return $row ? self::hydrate( $row ) : null;
	}

	private static function hydrate( object $row ): object {
		$row->id                = (int) $row->id;
		$row->discount_value    = (float) $row->discount_value;
		$row->in_stock_only     = (int) $row->in_stock_only;
		$row->priority          = (int) $row->priority;
		$row->allow_below_floor = (int) $row->allow_below_floor;
		$row->scope_data        = self::decode_scope( (string) $row->scope );
		$row->exclusion_data    = self::decode_exclusions( (string) $row->exclusions );
		return $row;
	}

	/** @return object[] */
	public static function all( string $status = '' ): array {
		global $wpdb;
		$table = self::campaigns_table();
		if ( '' !== $status ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY id DESC", $status ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		} else {
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		}
		return array_map( array( self::class, 'hydrate' ), (array) $rows );
	}

	public static function counts(): array {
		global $wpdb;
		$table  = self::campaigns_table();
		$counts = array_fill_keys( self::STATUSES, 0 );
		foreach ( (array) $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status" ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			$counts[ $row->status ] = (int) $row->n;
		}
		return $counts;
	}

	/** @return array{active:int, scheduled:int, draft:int, paused:int} */
	public static function stats(): array {
		$c = self::counts();
		return array(
			'active'    => (int) $c['active'],
			'scheduled' => (int) $c['scheduled'],
			'draft'     => (int) $c['draft'],
			'paused'    => (int) $c['paused'],
		);
	}

	public static function decode_scope( string $json ): array {
		$data = json_decode( $json, true );
		$data = is_array( $data ) ? $data : array();
		$type = in_array( $data['type'] ?? '', self::SCOPE_TYPES, true ) ? $data['type'] : 'products';
		return array(
			'type'       => $type,
			'products'   => array_values( array_filter( array_map( 'absint', (array) ( $data['products'] ?? array() ) ) ) ),
			'variations' => array_values( array_filter( array_map( 'absint', (array) ( $data['variations'] ?? array() ) ) ) ),
			'brands'     => array_values( array_filter( array_map( 'sanitize_title', (array) ( $data['brands'] ?? array() ) ) ) ),
			'categories' => array_values( array_filter( array_map( 'sanitize_title', (array) ( $data['categories'] ?? array() ) ) ) ),
		);
	}

	public static function decode_exclusions( string $json ): array {
		$data = json_decode( $json, true );
		$data = is_array( $data ) ? $data : array();
		return array(
			'products'   => array_values( array_filter( array_map( 'absint', (array) ( $data['products'] ?? array() ) ) ) ),
			'brands'     => array_values( array_filter( array_map( 'sanitize_title', (array) ( $data['brands'] ?? array() ) ) ) ),
			'categories' => array_values( array_filter( array_map( 'sanitize_title', (array) ( $data['categories'] ?? array() ) ) ) ),
		);
	}

	/**
	 * Validates and stores a campaign. Only drafts, scheduled and paused
	 * campaigns can be edited; an edited campaign goes back to draft, so it is
	 * previewed and confirmed again before any price changes.
	 *
	 * @return int|WP_Error Campaign ID.
	 */
	public static function save( array $input, int $id = 0 ) {
		global $wpdb;
		$existing = $id ? self::get( $id ) : null;
		if ( $id && ! $existing ) {
			return new WP_Error( 'dsb_campaign_missing', __( 'Deze campagne bestaat niet meer.', 'dsb-store-manager' ) );
		}
		if ( $existing && ! in_array( $existing->status, array( 'draft', 'scheduled', 'paused' ), true ) ) {
			return new WP_Error( 'dsb_campaign_locked', __( 'Een actieve of afgelopen campagne kun je niet bewerken. Pauzeer hem eerst, of dupliceer hem.', 'dsb-store-manager' ) );
		}

		$errors = array();
		$name   = dsb_sm_text( $input['name'] ?? '', 190 );
		if ( '' === $name ) {
			$errors[] = __( 'Geef de campagne een naam.', 'dsb-store-manager' );
		}
		$type  = 'fixed' === ( $input['discount_type'] ?? '' ) ? 'fixed' : 'percent';
		$value = (float) wc_format_decimal( (string) ( $input['discount_value'] ?? '' ) );
		if ( $value <= 0 ) {
			$errors[] = __( 'Vul een korting in die groter is dan 0.', 'dsb-store-manager' );
		} elseif ( 'percent' === $type && $value >= 100 ) {
			$errors[] = __( 'Een kortingspercentage moet onder de 100% blijven.', 'dsb-store-manager' );
		}

		$starts = self::local_to_utc( (string) ( $input['starts_at'] ?? '' ) );
		$ends   = self::local_to_utc( (string) ( $input['ends_at'] ?? '' ) );
		if ( '' !== trim( (string) ( $input['starts_at'] ?? '' ) ) && null === $starts ) {
			$errors[] = __( 'De startdatum is ongeldig.', 'dsb-store-manager' );
		}
		if ( '' !== trim( (string) ( $input['ends_at'] ?? '' ) ) && null === $ends ) {
			$errors[] = __( 'De einddatum is ongeldig.', 'dsb-store-manager' );
		}
		if ( $starts && $ends && self::ts( $ends ) <= self::ts( $starts ) ) {
			$errors[] = __( 'De einddatum moet na de startdatum liggen.', 'dsb-store-manager' );
		}
		if ( $ends && self::ts( $ends ) <= time() ) {
			$errors[] = __( 'De einddatum ligt in het verleden.', 'dsb-store-manager' );
		}

		$scope = self::decode_scope(
			(string) wp_json_encode(
				array(
					'type'       => $input['scope_type'] ?? 'products',
					'products'   => $input['products'] ?? array(),
					'variations' => $input['variations'] ?? array(),
					'brands'     => $input['brands'] ?? array(),
					'categories' => $input['categories'] ?? array(),
				)
			)
		);
		$needs = array(
			'products'   => __( 'Kies minstens één product.', 'dsb-store-manager' ),
			'variations' => __( 'Kies minstens één maat.', 'dsb-store-manager' ),
			'brands'     => __( 'Kies minstens één merk.', 'dsb-store-manager' ),
			'categories' => __( 'Kies minstens één categorie.', 'dsb-store-manager' ),
		);
		if ( isset( $needs[ $scope['type'] ] ) && empty( $scope[ $scope['type'] ] ) ) {
			$errors[] = $needs[ $scope['type'] ];
		}
		// Keep only the list that belongs to the chosen scope.
		foreach ( array( 'products', 'variations', 'brands', 'categories' ) as $list ) {
			if ( $list !== $scope['type'] ) {
				$scope[ $list ] = array();
			}
		}
		$exclusions = self::decode_exclusions(
			(string) wp_json_encode(
				array(
					'products'   => $input['exclude_products'] ?? array(),
					'brands'     => $input['exclude_brands'] ?? array(),
					'categories' => $input['exclude_categories'] ?? array(),
				)
			)
		);

		$genders = wp_list_pluck( (array) ( DSB_SM_Settings::get( 'navigation' )['genders'] ?? array() ), 'id' );
		$gender  = sanitize_key( (string) ( $input['gender'] ?? '' ) );
		$gender  = in_array( $gender, $genders, true ) ? $gender : '';

		if ( $errors ) {
			return new WP_Error( 'dsb_campaign_invalid', implode( ' ', $errors ) );
		}

		$data = array(
			'name'               => $name,
			'status'             => 'draft',
			'discount_type'      => $type,
			'discount_value'     => $value,
			'starts_at'          => $starts,
			'ends_at'            => $ends,
			'scope'              => wp_json_encode( $scope ),
			'exclusions'         => wp_json_encode( $exclusions ),
			'gender'             => $gender,
			'in_stock_only'      => dsb_sm_bool( $input['in_stock_only'] ?? false ) ? 1 : 0,
			'priority'           => dsb_sm_int( $input['priority'] ?? 10, 0, 100, 10 ),
			'allow_below_floor'  => 0,
			'floor_confirmed_by' => 0,
			'updated_at'         => self::now(),
		);

		if ( $existing ) {
			self::unschedule( $existing->id );
			$wpdb->update( self::campaigns_table(), $data, array( 'id' => $existing->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			/* translators: %s: campaign name */
			DSB_SM_Log::add( 'campaign', sprintf( __( 'Campagne "%s" bewerkt (weer in concept)', 'dsb-store-manager' ), $name ), array( 'previous_status' => $existing->status ), $existing->id );
			return $existing->id;
		}

		$data['created_by'] = get_current_user_id();
		$data['created_at'] = self::now();
		$wpdb->insert( self::campaigns_table(), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$new_id = (int) $wpdb->insert_id;
		/* translators: %s: campaign name */
		DSB_SM_Log::add( 'campaign', sprintf( __( 'Campagne "%s" aangemaakt', 'dsb-store-manager' ), $name ), array(), $new_id );
		return $new_id;
	}

	public static function duplicate( int $id ) {
		global $wpdb;
		$c = self::get( $id );
		if ( ! $c ) {
			return new WP_Error( 'dsb_campaign_missing', __( 'Deze campagne bestaat niet meer.', 'dsb-store-manager' ) );
		}
		$now = self::now();
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::campaigns_table(),
			array(
				/* translators: %s: campaign name */
				'name'           => mb_substr( sprintf( __( 'Kopie van %s', 'dsb-store-manager' ), $c->name ), 0, 190 ),
				'status'         => 'draft',
				'discount_type'  => $c->discount_type,
				'discount_value' => $c->discount_value,
				'starts_at'      => ( $c->starts_at && self::ts( $c->starts_at ) > time() ) ? $c->starts_at : null,
				'ends_at'        => ( $c->ends_at && self::ts( $c->ends_at ) > time() ) ? $c->ends_at : null,
				'scope'          => $c->scope,
				'exclusions'     => $c->exclusions,
				'gender'         => $c->gender,
				'in_stock_only'  => $c->in_stock_only,
				'priority'       => $c->priority,
				'created_by'     => get_current_user_id(),
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);
		$new_id = (int) $wpdb->insert_id;
		/* translators: 1: campaign name */
		DSB_SM_Log::add( 'campaign', sprintf( __( 'Campagne "%s" gedupliceerd', 'dsb-store-manager' ), $c->name ), array( 'copy' => $new_id ), $id );
		return $new_id;
	}

	public static function delete( int $id ) {
		global $wpdb;
		$c = self::get( $id );
		if ( ! $c ) {
			return new WP_Error( 'dsb_campaign_missing', __( 'Deze campagne bestaat niet meer.', 'dsb-store-manager' ) );
		}
		if ( 'draft' !== $c->status ) {
			return new WP_Error( 'dsb_campaign_locked', __( 'Alleen een concept kun je verwijderen. Stop de campagne eerst; afgelopen campagnes blijven bewaard voor het overzicht.', 'dsb-store-manager' ) );
		}
		self::unschedule( $id );
		$wpdb->delete( self::items_table(), array( 'campaign_id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( self::campaigns_table(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		/* translators: %s: campaign name */
		DSB_SM_Log::add( 'campaign', sprintf( __( 'Concept "%s" verwijderd', 'dsb-store-manager' ), $c->name ), array(), $id );
		return true;
	}

	private static function set_status( int $id, string $status, array $extra = array() ): void {
		global $wpdb;
		$wpdb->update( self::campaigns_table(), array_merge( array( 'status' => $status, 'updated_at' => self::now() ), $extra ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::reset_memo();
	}

	/* ------------------------------------------------------------------ */
	/* Scope                                                                */
	/* ------------------------------------------------------------------ */

	/** Category slugs per gender, from the navigation settings. */
	private static function gender_categories(): array {
		$out = array();
		foreach ( (array) ( DSB_SM_Settings::get( 'navigation' )['genders'] ?? array() ) as $gender ) {
			if ( ! empty( $gender['id'] ) ) {
				$out[ (string) $gender['id'] ] = array_values( array_map( 'strval', (array) ( $gender['categories'] ?? array() ) ) );
			}
		}
		return $out;
	}

	/** A product belongs to a gender when it has one of its categories, or none of any gender (unisex). */
	private static function matches_gender( int $product_id, string $gender ): bool {
		if ( '' === $gender ) {
			return true;
		}
		$map  = self::gender_categories();
		$mine = $map[ $gender ] ?? array();
		$all  = $mine;
		foreach ( $map as $cats ) {
			$all = array_merge( $all, $cats );
		}
		$slugs = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'slugs' ) );
		$slugs = is_wp_error( $slugs ) ? array() : $slugs;
		if ( array_intersect( $slugs, $mine ) ) {
			return true;
		}
		return ! array_intersect( $slugs, array_unique( $all ) );
	}

	/** @return int[] published product IDs (simple and variable) for a scope. */
	private static function scope_products( array $scope ): array {
		$args = array(
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'fields'           => 'ids',
			'posts_per_page'   => -1,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'suppress_filters' => true,
			'no_found_rows'    => true,
		);
		switch ( $scope['type'] ) {
			case 'all':
				break;
			case 'products':
				$args['post__in'] = $scope['products'] ? $scope['products'] : array( 0 );
				break;
			case 'brands':
				$args['tax_query'] = array( array( 'taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => $scope['brands'] ? $scope['brands'] : array( '__none__' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				break;
			case 'categories':
				$args['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $scope['categories'] ? $scope['categories'] : array( '__none__' ), 'include_children' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				break;
			case 'variations':
				$parents          = array_unique( array_filter( array_map( 'wp_get_post_parent_id', $scope['variations'] ) ) );
				$args['post__in'] = $parents ? array_values( $parents ) : array( 0 );
				break;
		}
		return array_map( 'intval', get_posts( $args ) );
	}

	/**
	 * Every priced item a campaign covers: simple products and published
	 * variations, after exclusions, gender and the in-stock filter.
	 *
	 * @return array<int, array{product_id:int, item_id:int}>
	 */
	public static function resolve_items( object $c ): array {
		$scope = $c->scope_data;
		$excl  = $c->exclusion_data;
		$items = array();

		$excluded_products = array();
		$excluded_items    = array();
		foreach ( $excl['products'] as $id ) {
			'product_variation' === get_post_type( $id ) ? $excluded_items[] = $id : $excluded_products[] = $id;
		}

		foreach ( self::scope_products( $scope ) as $product_id ) {
			if ( in_array( $product_id, $excluded_products, true ) ) {
				continue;
			}
			if ( $excl['brands'] && has_term( $excl['brands'], 'product_brand', $product_id ) ) {
				continue;
			}
			if ( $excl['categories'] && has_term( $excl['categories'], 'product_cat', $product_id ) ) {
				continue;
			}
			if ( ! self::matches_gender( $product_id, (string) $c->gender ) ) {
				continue;
			}
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $child_id ) {
					$child_id = (int) $child_id;
					if ( 'variations' === $scope['type'] && ! in_array( $child_id, $scope['variations'], true ) ) {
						continue;
					}
					if ( in_array( $child_id, $excluded_items, true ) || 'publish' !== get_post_status( $child_id ) ) {
						continue;
					}
					$items[] = array( 'product_id' => $product_id, 'item_id' => $child_id );
				}
			} elseif ( $product->is_type( 'simple' ) && 'variations' !== $scope['type'] ) {
				$items[] = array( 'product_id' => $product_id, 'item_id' => $product_id );
			}
		}

		if ( $c->in_stock_only ) {
			$items = array_values(
				array_filter(
					$items,
					static function ( $row ) {
						$item = wc_get_product( $row['item_id'] );
						return $item && ! DSB_SM_Preorders::is_sold_out( $item );
					}
				)
			);
		}
		return $items;
	}

	/* ------------------------------------------------------------------ */
	/* Prices and floors                                                    */
	/* ------------------------------------------------------------------ */

	public static function new_price( float $regular, string $type, float $value ): ?float {
		$price = 'percent' === $type ? $regular * ( 1 - $value / 100 ) : $regular - $value;
		$price = round( $price, wc_get_price_decimals() );
		return $price > 0 ? $price : null;
	}

	private static function meta_number( WC_Product $product, string $key ): ?float {
		$value = $product->get_meta( $key, true, 'edit' );
		return ( '' !== (string) $value && is_numeric( $value ) && (float) $value > 0 ) ? (float) $value : null;
	}

	/**
	 * The protection for one item: minimum price (item, then product) and
	 * minimum margin over the cost price (item cost, then product cost).
	 *
	 * @return array{min_price:?float, cost:?float, margin_floor:?float, floor:?float}
	 */
	public static function floor_for( WC_Product $item ): array {
		$parent = $item->is_type( 'variation' ) ? wc_get_product( $item->get_parent_id() ) : null;

		$min = self::meta_number( $item, DSB_SM_Preorders::META_FLOOR );
		if ( null === $min && $parent ) {
			$min = self::meta_number( $parent, DSB_SM_Preorders::META_FLOOR );
		}
		$cost = DSB_SM_Preorders::cost_price( $item )['value'];
		if ( null === $cost && $parent ) {
			$cost = DSB_SM_Preorders::cost_price( $parent )['value'];
		}
		$margin_floor = null === $cost ? null : round( $cost * ( 1 + self::settings()['min_margin'] / 100 ), wc_get_price_decimals() );
		$floors       = array_filter( array( $min, $margin_floor ), static fn( $v ) => null !== $v );

		return array(
			'min_price'    => $min,
			'cost'         => $cost,
			'margin_floor' => $margin_floor,
			'floor'        => $floors ? max( $floors ) : null,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Priority                                                             */
	/* ------------------------------------------------------------------ */

	/** True when campaign $a takes precedence over $b. */
	public static function outranks( object $a, object $b ): bool {
		if ( $a->priority !== $b->priority ) {
			return $a->priority > $b->priority;
		}
		$sa = self::ts( $a->starts_at ?: $a->applied_at ) ?? PHP_INT_MAX;
		$sb = self::ts( $b->starts_at ?: $b->applied_at ) ?? PHP_INT_MAX;
		if ( $sa !== $sb ) {
			return $sa < $sb;
		}
		return $a->id < $b->id;
	}

	/** The row of another active campaign that currently holds an item. */
	private static function holder_of( int $item_id, int $except_campaign ): ?object {
		global $wpdb;
		$items = self::items_table();
		$camps = self::campaigns_table();
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT i.* FROM {$items} i INNER JOIN {$camps} c ON c.id = i.campaign_id WHERE i.item_id = %d AND i.status = 'applied' AND c.status = 'active' AND c.id <> %d ORDER BY i.id DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$item_id,
				$except_campaign
			)
		);
		return $row ? $row : null;
	}

	/* ------------------------------------------------------------------ */
	/* Preview (writes nothing)                                             */
	/* ------------------------------------------------------------------ */

	/** Item IDs per other campaign that is active, scheduled or paused. @return array<int, array{campaign:object, items:array<int,true>}> */
	private static function other_campaign_items( int $except ): array {
		global $wpdb;
		$out = array();
		foreach ( array( 'active', 'scheduled', 'paused' ) as $status ) {
			foreach ( self::all( $status ) as $other ) {
				if ( $other->id === $except ) {
					continue;
				}
				if ( 'active' === $other->status ) {
					$table = self::items_table();
					$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT item_id FROM {$table} WHERE campaign_id = %d AND status IN ('pending','applied','waiting')", $other->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
				} else {
					$ids = wp_list_pluck( self::resolve_items( $other ), 'item_id' );
				}
				$out[ $other->id ] = array(
					'campaign' => $other,
					'items'    => array_fill_keys( array_map( 'intval', $ids ), true ),
				);
			}
		}
		return $out;
	}

	/**
	 * What starting this campaign would do, per item, without writing.
	 *
	 * @return array{summary:array, rows:array<int, array>}
	 */
	public static function preview( object $c ): array {
		$others  = self::other_campaign_items( $c->id );
		$rows    = array();
		$summary = array(
			'products'          => 0,
			'variations'        => 0,
			'items'             => 0,
			'change'            => 0,
			'skipped'           => 0,
			'below_floor'       => 0,
			'no_cost'           => 0,
			'conflicts'         => 0,
			'loses'             => 0,
			'preorder'          => 0,
			'reference_warning' => 0,
		);
		$products = array();

		foreach ( self::resolve_items( $c ) as $ref ) {
			$item = wc_get_product( $ref['item_id'] );
			if ( ! $item ) {
				continue;
			}
			$products[ $ref['product_id'] ] = true;
			++$summary['items'];
			if ( $item->is_type( 'variation' ) ) {
				++$summary['variations'];
			}

			$regular_raw = $item->get_regular_price( 'edit' );
			$regular     = '' === (string) $regular_raw ? null : (float) $regular_raw;
			$current     = '' === (string) $item->get_price( 'edit' ) ? null : (float) $item->get_price( 'edit' );
			$new         = null === $regular ? null : self::new_price( $regular, $c->discount_type, $c->discount_value );
			$floor       = self::floor_for( $item );

			$row = array(
				'item_id'      => $item->get_id(),
				'product_id'   => $ref['product_id'],
				'name'         => $item->is_type( 'variation' ) ? get_the_title( $ref['product_id'] ) : $item->get_name(),
				'size'         => $item->is_type( 'variation' ) ? DSB_SM_Preorders::size_of( $item ) : '',
				'regular'      => $regular,
				'current'      => $current,
				'new'          => $new,
				'discount'     => ( $regular && $new ) ? (int) round( ( 1 - $new / $regular ) * 100 ) : null,
				'reference'    => null,
				'action'       => 'change',
				'notes'        => array(),
				'below_floor'  => false,
				'no_cost'      => null === $floor['cost'],
				'conflicts'    => array(),
				'preorder'     => false,
			);

			if ( null === $regular || null === $new ) {
				$row['action']  = 'skip';
				$row['notes'][] = null === $regular ? __( 'Geen normale prijs', 'dsb-store-manager' ) : __( 'Korting is hoger dan de prijs', 'dsb-store-manager' );
			}

			// Another campaign on the same item.
			foreach ( $others as $other ) {
				if ( isset( $other['items'][ $item->get_id() ] ) ) {
					$row['conflicts'][] = $other['campaign']->name;
					if ( 'change' === $row['action'] && ! self::outranks( $c, $other['campaign'] ) ) {
						$row['action'] = 'wait';
						/* translators: %s: campaign name */
						$row['notes'][] = sprintf( __( 'Campagne "%s" heeft voorrang', 'dsb-store-manager' ), $other['campaign']->name );
					}
				}
			}

			// A lower sale price of its own wins.
			if ( 'change' === $row['action'] && $item->is_on_sale( 'edit' ) && null !== $current && $current <= $new && ! self::holder_of( $item->get_id(), $c->id ) ) {
				$row['action'] = 'skip';
				/* translators: %s: price */
				$row['notes'][] = sprintf( __( 'Heeft al een lagere actieprijs (%s)', 'dsb-store-manager' ), wp_strip_all_tags( wc_price( $current ) ) );
			}

			// Floors.
			if ( null !== $new && null !== $floor['floor'] && $new < $floor['floor'] - 0.00001 ) {
				$row['below_floor'] = true;
				if ( null !== $floor['min_price'] && $new < $floor['min_price'] - 0.00001 ) {
					/* translators: %s: price */
					$row['notes'][] = sprintf( __( 'Onder de minimumprijs van %s', 'dsb-store-manager' ), wp_strip_all_tags( wc_price( $floor['min_price'] ) ) );
				}
				if ( null !== $floor['margin_floor'] && $new < $floor['margin_floor'] - 0.00001 ) {
					/* translators: %s: price */
					$row['notes'][] = sprintf( __( 'Onder de minimale marge (minimaal %s)', 'dsb-store-manager' ), wp_strip_all_tags( wc_price( $floor['margin_floor'] ) ) );
				}
			}

			// Pre-orders on this size are blocked while the sale runs.
			$pre_on = DSB_SM_Preorders::product_enabled( $item ) && ( ! $item->is_type( 'variation' ) || 'yes' === $item->get_meta( DSB_SM_Preorders::META_ENABLED, true, 'edit' ) );
			if ( $pre_on && 'change' === $row['action'] ) {
				$row['preorder'] = true;
				$row['notes'][]  = __( 'Pre-order gepauzeerd', 'dsb-store-manager' );
			}

			// The struck-through price is the lowest price of the last 30 days.
			if ( 'change' === $row['action'] && null !== $new ) {
				$lowest           = DSB_SM_Price_History::lowest_last_30_days( $item );
				$row['reference'] = $lowest;
				if ( null !== $lowest && $lowest <= $new + 0.00001 ) {
					$row['notes'][] = __( 'Geen zichtbare korting: de prijs was de afgelopen 30 dagen al zo laag of lager', 'dsb-store-manager' );
					++$summary['reference_warning'];
				} elseif ( null !== $lowest && null !== $regular && $lowest < $regular - 0.00001 ) {
					/* translators: %s: price */
					$row['notes'][] = sprintf( __( 'Doorgestreepte prijs wordt %s (laagste prijs van de afgelopen 30 dagen)', 'dsb-store-manager' ), wp_strip_all_tags( wc_price( $lowest ) ) );
					++$summary['reference_warning'];
				}
			}

			if ( 'change' === $row['action'] ) {
				++$summary['change'];
			} elseif ( 'skip' === $row['action'] ) {
				++$summary['skipped'];
			} else {
				++$summary['loses'];
			}
			if ( $row['below_floor'] ) {
				++$summary['below_floor'];
			}
			if ( $row['no_cost'] ) {
				++$summary['no_cost'];
			}
			if ( $row['conflicts'] ) {
				++$summary['conflicts'];
			}
			if ( $row['preorder'] ) {
				++$summary['preorder'];
			}
			$rows[] = $row;
		}
		$summary['products'] = count( $products );

		return array(
			'summary' => $summary,
			'rows'    => $rows,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Lifecycle                                                            */
	/* ------------------------------------------------------------------ */

	private static function unschedule( int $id, bool $keep_end = false ): void {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		as_unschedule_all_actions( 'dsb_sm_campaign_start', array( $id ), self::GROUP );
		as_unschedule_all_actions( 'dsb_sm_campaign_batch', array( $id ), self::GROUP );
		if ( ! $keep_end ) {
			as_unschedule_all_actions( 'dsb_sm_campaign_end', array( $id ), self::GROUP );
		}
	}

	private static function schedule_end( object $c ): void {
		if ( $c->ends_at && function_exists( 'as_schedule_single_action' ) ) {
			as_unschedule_all_actions( 'dsb_sm_campaign_end', array( $c->id ), self::GROUP );
			as_schedule_single_action( max( time() + 1, (int) self::ts( $c->ends_at ) ), 'dsb_sm_campaign_end', array( $c->id ), self::GROUP );
		}
	}

	/** Records an administrator's confirmation that below-floor prices are intended. */
	private static function confirm_floor( object $c, bool $confirmed ) {
		$preview = self::preview( $c );
		if ( $preview['summary']['below_floor'] > 0 ) {
			if ( ! $confirmed || ! current_user_can( 'manage_options' ) ) {
				return new WP_Error(
					'dsb_campaign_floor',
					sprintf(
						/* translators: %d: number of prices */
						_n( '%d prijs komt onder de minimumprijs of marge. Alleen een beheerder kan dat bewust bevestigen.', '%d prijzen komen onder de minimumprijs of marge. Alleen een beheerder kan dat bewust bevestigen.', $preview['summary']['below_floor'], 'dsb-store-manager' ),
						$preview['summary']['below_floor']
					)
				);
			}
			global $wpdb;
			$wpdb->update( self::campaigns_table(), array( 'allow_below_floor' => 1, 'floor_confirmed_by' => get_current_user_id() ), array( 'id' => $c->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			DSB_SM_Log::add(
				'campaign',
				sprintf(
					/* translators: 1: campaign, 2: count */
					__( 'Campagne "%1$s": %2$d prijzen onder de minimumprijs bewust bevestigd', 'dsb-store-manager' ),
					$c->name,
					$preview['summary']['below_floor']
				),
				array( 'below_floor' => $preview['summary']['below_floor'] ),
				$c->id
			);
		}
		return true;
	}

	/** Plans a draft or paused campaign for its start time. */
	public static function schedule( int $id, bool $floor_confirmed = false ) {
		$c = self::get( $id );
		if ( ! $c || ! in_array( $c->status, array( 'draft', 'paused' ), true ) ) {
			return new WP_Error( 'dsb_campaign_state', __( 'Alleen een concept of een gepauzeerde campagne kun je inplannen.', 'dsb-store-manager' ) );
		}
		if ( ! $c->starts_at || self::ts( $c->starts_at ) <= time() ) {
			return new WP_Error( 'dsb_campaign_start', __( 'Kies een starttijd in de toekomst, of start de campagne nu.', 'dsb-store-manager' ) );
		}
		$ok = self::confirm_floor( $c, $floor_confirmed );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		self::unschedule( $id );
		self::set_status( $id, 'scheduled' );
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( (int) self::ts( $c->starts_at ), 'dsb_sm_campaign_start', array( $id ), self::GROUP );
		}
		self::schedule_end( $c );
		self::ensure_reconcile();
		DSB_SM_Log::add(
			'campaign',
			/* translators: 1: campaign, 2: start time */
			sprintf( __( 'Campagne "%1$s" ingepland voor %2$s', 'dsb-store-manager' ), $c->name, self::human( $c->starts_at ) ),
			array( 'starts_at' => $c->starts_at, 'ends_at' => $c->ends_at ),
			$id
		);
		return true;
	}

	/**
	 * Starts a campaign now: materialises its items and writes the prices
	 * (the first batch inline, the rest through Action Scheduler).
	 */
	public static function start( int $id, bool $floor_confirmed = false, string $trigger = 'manual' ) {
		global $wpdb;
		$c = self::get( $id );
		if ( ! $c || ! in_array( $c->status, array( 'draft', 'scheduled', 'paused' ), true ) ) {
			return new WP_Error( 'dsb_campaign_state', __( 'Deze campagne kan niet gestart worden.', 'dsb-store-manager' ) );
		}
		if ( $c->ends_at && self::ts( $c->ends_at ) <= time() ) {
			self::set_status( $id, 'ended', array( 'ended_at' => self::now() ) );
			return new WP_Error( 'dsb_campaign_over', __( 'De einddatum van deze campagne is al voorbij.', 'dsb-store-manager' ) );
		}
		if ( 'manual' === $trigger && 'draft' === $c->status ) {
			$ok = self::confirm_floor( $c, $floor_confirmed );
			if ( is_wp_error( $ok ) ) {
				return $ok;
			}
			$c = self::get( $id );
		}

		self::unschedule( $id, true );
		$extra = array( 'applied_at' => self::now() );
		if ( ! $c->starts_at || self::ts( $c->starts_at ) > time() ) {
			$extra['starts_at'] = self::now();
		}
		self::set_status( $id, 'active', $extra );
		$c = self::get( $id );

		// Materialise: one row per priced item, all pending.
		$table = self::items_table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'cancelled' WHERE campaign_id = %d AND status IN ('pending','waiting','superseded')", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		$refs = self::resolve_items( $c );
		foreach ( array_chunk( $refs, 200 ) as $chunk ) {
			$values = array();
			foreach ( $chunk as $ref ) {
				$values[] = $wpdb->prepare( '(%d, %d, %d, %s)', $id, $ref['product_id'], $ref['item_id'], 'pending' );
			}
			$wpdb->query( "INSERT INTO {$table} (campaign_id, product_id, item_id, status) VALUES " . implode( ',', $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery
		}

		$label = array(
			'manual'   => __( 'gestart', 'dsb-store-manager' ),
			'schedule' => __( 'automatisch gestart', 'dsb-store-manager' ),
			'resume'   => __( 'hervat', 'dsb-store-manager' ),
		);
		DSB_SM_Log::add(
			'campaign',
			/* translators: 1: campaign, 2: started/resumed, 3: count */
			sprintf( __( 'Campagne "%1$s" %2$s voor %3$d artikelen', 'dsb-store-manager' ), $c->name, $label[ $trigger ] ?? $label['manual'], count( $refs ) ),
			array( 'trigger' => $trigger, 'items' => count( $refs ) ),
			$id
		);

		self::schedule_end( $c );
		self::ensure_reconcile();
		self::run_batch( $id );
		return true;
	}

	/** Processes up to BATCH pending items and queues the next batch when more remain. */
	public static function run_batch( $id ): void {
		global $wpdb;
		$id = (int) $id;
		$c  = self::get( $id );
		if ( ! $c || 'active' !== $c->status ) {
			return;
		}
		$table = self::items_table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE campaign_id = %d AND status = 'pending' ORDER BY id ASC LIMIT %d", $id, self::BATCH ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery

		$changes = array();
		$parents = array();
		foreach ( (array) $rows as $row ) {
			$result = self::apply_item( $c, $row );
			if ( $result ) {
				$changes[]                       = $result;
				$parents[ (int) $row->product_id ] = true;
			}
		}
		self::after_price_writes( array_keys( $parents ) );

		if ( $changes ) {
			DSB_SM_Log::add(
				'price',
				/* translators: 1: campaign, 2: count */
				sprintf( __( 'Campagne "%1$s": %2$d prijzen verlaagd', 'dsb-store-manager' ), $c->name, count( $changes ) ),
				array( 'items' => $changes ),
				$id
			);
		}

		$left = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE campaign_id = %d AND status = 'pending'", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		if ( $left > 0 && function_exists( 'as_enqueue_async_action' ) && ! as_has_scheduled_action( 'dsb_sm_campaign_batch', array( $id ), self::GROUP ) ) {
			as_enqueue_async_action( 'dsb_sm_campaign_batch', array( $id ), self::GROUP );
		}
	}

	private static function update_item( int $row_id, array $data ): void {
		global $wpdb;
		$wpdb->update( self::items_table(), $data, array( 'id' => $row_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Applies one pending row. Returns [ id, from, to ] when a price was written.
	 */
	private static function apply_item( object $c, object $row ): ?array {
		$item = wc_get_product( (int) $row->item_id );
		if ( ! $item || 'publish' !== $item->get_status( 'edit' ) ) {
			self::update_item( (int) $row->id, array( 'status' => 'skipped', 'note' => __( 'Product bestaat niet meer of is niet gepubliceerd', 'dsb-store-manager' ) ) );
			return null;
		}
		$regular_raw = $item->get_regular_price( 'edit' );
		if ( '' === (string) $regular_raw ) {
			self::update_item( (int) $row->id, array( 'status' => 'skipped', 'note' => __( 'Geen normale prijs', 'dsb-store-manager' ) ) );
			return null;
		}
		$regular = (float) $regular_raw;
		$new     = self::new_price( $regular, $c->discount_type, $c->discount_value );
		if ( null === $new ) {
			self::update_item( (int) $row->id, array( 'status' => 'skipped', 'note' => __( 'Korting is hoger dan de prijs', 'dsb-store-manager' ) ) );
			return null;
		}

		// Another campaign holds this item: take over or wait.
		$holder        = self::holder_of( $item->get_id(), $c->id );
		$holder_backup = null;
		if ( $holder ) {
			$holder_campaign = self::get( (int) $holder->campaign_id );
			if ( $holder_campaign && ! self::outranks( $c, $holder_campaign ) ) {
				/* translators: %s: campaign name */
				self::update_item( (int) $row->id, array( 'status' => 'waiting', 'note' => mb_substr( sprintf( __( 'Wacht: campagne "%s" heeft voorrang', 'dsb-store-manager' ), $holder_campaign->name ), 0, 190 ) ) );
				return null;
			}
			$holder_backup = $holder;
		}

		// Floors.
		$floor = self::floor_for( $item );
		if ( null !== $floor['floor'] && $new < $floor['floor'] - 0.00001 && ! $c->allow_below_floor ) {
			self::update_item( (int) $row->id, array( 'status' => 'skipped', 'note' => __( 'Onder de minimumprijs of marge (niet bevestigd)', 'dsb-store-manager' ) ) );
			return null;
		}

		// A lower sale price of its own stays.
		if ( ! $holder && $item->is_on_sale( 'edit' ) && (float) $item->get_sale_price( 'edit' ) <= $new + 0.00001 ) {
			self::update_item( (int) $row->id, array( 'status' => 'skipped', 'note' => __( 'Heeft al een lagere actieprijs', 'dsb-store-manager' ) ) );
			return null;
		}

		// Back up the pre-campaign state (a taken-over item keeps the original backup).
		if ( $holder_backup ) {
			$backup = array(
				'prev_sale_price' => (string) $holder_backup->prev_sale_price,
				'prev_sale_from'  => null === $holder_backup->prev_sale_from ? null : (int) $holder_backup->prev_sale_from,
				'prev_sale_to'    => null === $holder_backup->prev_sale_to ? null : (int) $holder_backup->prev_sale_to,
			);
			/* translators: %s: campaign name */
			self::update_item( (int) $holder_backup->id, array( 'status' => 'superseded', 'note' => mb_substr( sprintf( __( 'Overgenomen door campagne "%s"', 'dsb-store-manager' ), $c->name ), 0, 190 ) ) );
		} else {
			$from   = $item->get_date_on_sale_from( 'edit' );
			$to     = $item->get_date_on_sale_to( 'edit' );
			$backup = array(
				'prev_sale_price' => (string) $item->get_sale_price( 'edit' ),
				'prev_sale_from'  => $from ? $from->getTimestamp() : null,
				'prev_sale_to'    => $to ? $to->getTimestamp() : null,
			);
		}
		$before = (string) $item->get_price( 'edit' );

		DSB_SM_Price_History::with_source(
			'campaign',
			static function () use ( $item, $new ) {
				$item->set_date_on_sale_from( null );
				$item->set_date_on_sale_to( null );
				$item->set_sale_price( wc_format_decimal( $new ) );
				$item->save();
			}
		);

		self::update_item(
			(int) $row->id,
			array_merge(
				$backup,
				array(
					'regular_price' => $regular,
					'applied_price' => $new,
					'status'        => 'applied',
					'note'          => '',
					'applied_at'    => self::now(),
				)
			)
		);
		self::reset_memo();

		return array(
			'id'   => $item->get_id(),
			'from' => $before,
			'to'   => (string) wc_format_decimal( $new ),
		);
	}

	/**
	 * Puts one applied row back. Returns [ id, from, to ] when a price was
	 * restored, null when the item was left alone (conflict or gone).
	 */
	private static function restore_item( object $c, object $row, string $note ): ?array {
		$item = wc_get_product( (int) $row->item_id );
		if ( ! $item ) {
			self::update_item( (int) $row->id, array( 'status' => 'restored', 'note' => __( 'Product bestaat niet meer', 'dsb-store-manager' ), 'restored_at' => self::now() ) );
			return null;
		}

		$current = (string) $item->get_sale_price( 'edit' );
		if ( '' === $current || abs( (float) $current - (float) $row->applied_price ) > 0.004 ) {
			self::update_item( (int) $row->id, array( 'status' => 'conflict', 'note' => __( 'Prijs is tijdens de campagne aangepast; niet teruggezet', 'dsb-store-manager' ), 'restored_at' => self::now() ) );
			DSB_SM_Log::add(
				'price',
				sprintf(
					/* translators: 1: product, 2: campaign, 3: campaign price, 4: current price */
					__( 'Prijs van %1$s is tijdens campagne "%2$s" handmatig aangepast (%3$s → %4$s) en is niet teruggezet', 'dsb-store-manager' ),
					$item->get_name(),
					$c->name,
					wc_format_decimal( (float) $row->applied_price ),
					'' === $current ? __( 'geen actieprijs', 'dsb-store-manager' ) : $current
				),
				array(
					'item'     => $item->get_id(),
					'campaign' => $c->id,
					'applied'  => (string) $row->applied_price,
					'current'  => $current,
				),
				$item->get_id()
			);
			return null;
		}

		$before = (string) $item->get_price( 'edit' );
		DSB_SM_Price_History::with_source(
			'campaign_end',
			static function () use ( $item, $row ) {
				$item->set_sale_price( (string) $row->prev_sale_price );
				$item->set_date_on_sale_from( null === $row->prev_sale_from ? null : (int) $row->prev_sale_from );
				$item->set_date_on_sale_to( null === $row->prev_sale_to ? null : (int) $row->prev_sale_to );
				$item->save();
			}
		);
		self::update_item( (int) $row->id, array( 'status' => 'restored', 'note' => mb_substr( $note, 0, 190 ), 'restored_at' => self::now() ) );
		self::reset_memo();

		return array(
			'id'   => $item->get_id(),
			'from' => $before,
			'to'   => (string) $item->get_price( 'edit' ),
		);
	}

	/** After a holder lets go of an item, the best-ranked waiting or superseded campaign takes it. */
	private static function hand_over( int $item_id ): void {
		global $wpdb;
		$items = self::items_table();
		$camps = self::campaigns_table();
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT i.* FROM {$items} i INNER JOIN {$camps} c ON c.id = i.campaign_id WHERE i.item_id = %d AND i.status IN ('waiting','superseded') AND c.status = 'active'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$item_id
			)
		);
		if ( ! $rows || self::holder_of( $item_id, 0 ) ) {
			return;
		}
		$best          = null;
		$best_campaign = null;
		foreach ( $rows as $row ) {
			$camp = self::get( (int) $row->campaign_id );
			if ( $camp && ( ! $best_campaign || self::outranks( $camp, $best_campaign ) ) ) {
				$best          = $row;
				$best_campaign = $camp;
			}
		}
		if ( $best && $best_campaign ) {
			self::update_item( (int) $best->id, array( 'status' => 'pending', 'note' => '' ) );
			$best->status = 'pending';
			$result       = self::apply_item( $best_campaign, $best );
			if ( $result ) {
				DSB_SM_Log::add(
					'price',
					/* translators: 1: campaign */
					sprintf( __( 'Campagne "%1$s" heeft een artikel overgenomen', 'dsb-store-manager' ), $best_campaign->name ),
					array( 'items' => array( $result ) ),
					$best_campaign->id
				);
			}
		}
	}

	/** Restores every applied row of a campaign and closes the rest. */
	private static function release( object $c, string $note, string $close_status ): array {
		global $wpdb;
		$table    = self::items_table();
		$restored = array();
		$parents  = array();
		$released = array();
		while ( true ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE campaign_id = %d AND status = 'applied' ORDER BY id ASC LIMIT 200", $c->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			if ( ! $rows ) {
				break;
			}
			foreach ( $rows as $row ) {
				$result = self::restore_item( $c, $row, $note );
				if ( $result ) {
					$restored[] = $result;
				}
				$parents[ (int) $row->product_id ] = true;
				$released[]                        = (int) $row->item_id;
			}
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = %s, note = %s WHERE campaign_id = %d AND status IN ('pending','waiting','superseded')", $close_status, mb_substr( $note, 0, 190 ), $c->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		self::reset_memo();
		foreach ( array_unique( $released ) as $item_id ) {
			self::hand_over( $item_id );
		}
		self::after_price_writes( array_keys( $parents ) );
		return $restored;
	}

	public static function pause( int $id ) {
		$c = self::get( $id );
		if ( ! $c || 'active' !== $c->status ) {
			return new WP_Error( 'dsb_campaign_state', __( 'Alleen een actieve campagne kun je pauzeren.', 'dsb-store-manager' ) );
		}
		self::unschedule( $id, true );
		self::set_status( $id, 'paused' );
		$restored = self::release( $c, __( 'Gepauzeerd', 'dsb-store-manager' ), 'cancelled' );
		DSB_SM_Log::add(
			'campaign',
			/* translators: 1: campaign, 2: count */
			sprintf( __( 'Campagne "%1$s" gepauzeerd, %2$d prijzen teruggezet', 'dsb-store-manager' ), $c->name, count( $restored ) ),
			array( 'items' => $restored ),
			$id
		);
		return true;
	}

	public static function resume( int $id ) {
		$c = self::get( $id );
		if ( ! $c || 'paused' !== $c->status ) {
			return new WP_Error( 'dsb_campaign_state', __( 'Alleen een gepauzeerde campagne kun je hervatten.', 'dsb-store-manager' ) );
		}
		return self::start( $id, false, 'resume' );
	}

	/** Stops a campaign for good (manual stop, or its end time). */
	public static function stop( int $id, string $trigger = 'manual' ) {
		$c = self::get( $id );
		if ( ! $c || ! in_array( $c->status, array( 'active', 'scheduled', 'paused' ), true ) ) {
			return new WP_Error( 'dsb_campaign_state', __( 'Deze campagne loopt niet.', 'dsb-store-manager' ) );
		}
		self::unschedule( $id );
		self::set_status( $id, 'ended', array( 'ended_at' => self::now() ) );
		$restored = 'active' === $c->status ? self::release( $c, 'manual' === $trigger ? __( 'Gestopt', 'dsb-store-manager' ) : __( 'Afgelopen', 'dsb-store-manager' ), 'cancelled' ) : array();
		DSB_SM_Log::add(
			'campaign',
			sprintf(
				/* translators: 1: campaign, 2: stopped/ended, 3: count */
				__( 'Campagne "%1$s" %2$s, %3$d prijzen teruggezet', 'dsb-store-manager' ),
				$c->name,
				'manual' === $trigger ? __( 'gestopt', 'dsb-store-manager' ) : __( 'afgelopen', 'dsb-store-manager' ),
				count( $restored )
			),
			array( 'trigger' => $trigger, 'items' => $restored ),
			$id
		);
		return true;
	}

	public static function scheduled_start( $id ): void {
		$c = self::get( (int) $id );
		if ( $c && 'scheduled' === $c->status ) {
			self::start( $c->id, false, 'schedule' );
		}
	}

	public static function scheduled_end( $id ): void {
		$c = self::get( (int) $id );
		if ( $c && in_array( $c->status, array( 'active', 'paused', 'scheduled' ), true ) && $c->ends_at && self::ts( $c->ends_at ) <= time() + 5 ) {
			self::stop( $c->id, 'schedule' );
		}
	}

	/** Every ten minutes: start and end what is overdue, finish batches, hand over free items. */
	public static function reconcile(): void {
		global $wpdb;
		$now = time();
		foreach ( self::all( 'scheduled' ) as $c ) {
			if ( $c->ends_at && self::ts( $c->ends_at ) <= $now ) {
				self::stop( $c->id, 'schedule' );
			} elseif ( $c->starts_at && self::ts( $c->starts_at ) <= $now ) {
				self::start( $c->id, false, 'schedule' );
			}
		}
		foreach ( self::all( 'active' ) as $c ) {
			if ( $c->ends_at && self::ts( $c->ends_at ) <= $now ) {
				self::stop( $c->id, 'schedule' );
				continue;
			}
			$table   = self::items_table();
			$pending = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE campaign_id = %d AND status = 'pending'", $c->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			if ( $pending ) {
				self::run_batch( $c->id );
			}
			$waiting = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT item_id FROM {$table} WHERE campaign_id = %d AND status IN ('waiting','superseded')", $c->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			foreach ( array_map( 'intval', $waiting ) as $item_id ) {
				self::hand_over( $item_id );
			}
		}
	}

	/** Parents of changed variations re-sync their price range now, and every cache forgets the old prices. */
	private static function after_price_writes( array $product_ids ): void {
		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( (int) $product_id );
			if ( $product && $product->is_type( 'variable' ) ) {
				WC_Product_Variable::sync( $product );
			}
			wc_delete_product_transients( (int) $product_id );
		}
		DSB_SM_Preorders::bump_version();
		if ( $product_ids ) {
			dsb_sm_storefront_changed( array( 'products' ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Lookups for the storefront and the pre-order rule                    */
	/* ------------------------------------------------------------------ */

	public static function reset_memo(): void {
		self::$active_items = null;
		self::$active_map   = null;
	}

	private static function load_active(): void {
		if ( null !== self::$active_items ) {
			return;
		}
		global $wpdb;
		self::$active_items = array();
		self::$active_map   = array();
		$items              = self::items_table();
		$camps              = self::campaigns_table();
		$rows               = $wpdb->get_results( "SELECT i.item_id, i.product_id, i.status AS item_status, c.id, c.name, c.ends_at, c.priority, c.starts_at, c.applied_at FROM {$items} i INNER JOIN {$camps} c ON c.id = i.campaign_id WHERE c.status = 'active' AND i.status IN ('pending','applied')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		foreach ( (array) $rows as $row ) {
			self::$active_items[ (int) $row->item_id ] = true;
			if ( 'applied' !== $row->item_status ) {
				continue;
			}
			$campaign = (object) array(
				'id'         => (int) $row->id,
				'name'       => (string) $row->name,
				'ends_at'    => $row->ends_at,
				'priority'   => (int) $row->priority,
				'starts_at'  => $row->starts_at,
				'applied_at' => $row->applied_at,
			);
			foreach ( array( (int) $row->item_id, (int) $row->product_id ) as $key ) {
				if ( ! isset( self::$active_map[ $key ] ) || self::outranks( $campaign, self::$active_map[ $key ] ) ) {
					self::$active_map[ $key ] = $campaign;
				}
			}
		}
	}

	/** Rule 4 of the pre-order rule: is this item part of a running campaign? */
	public static function item_in_active_campaign( int $item_id ): bool {
		self::load_active();
		return isset( self::$active_items[ $item_id ] );
	}

	/** The running campaign that discounts a product (or one of its sizes). */
	public static function active_campaign_for_product( WC_Product $product ): ?object {
		self::load_active();
		return self::$active_map[ $product->get_id() ] ?? null;
	}

	/** First campaign with one of $statuses that covers a product (used for warnings on the product screen). */
	public static function campaign_for_product( int $product_id, array $statuses ): ?object {
		global $wpdb;
		foreach ( $statuses as $status ) {
			foreach ( self::all( $status ) as $c ) {
				if ( 'active' === $c->status ) {
					$table = self::items_table();
					$hit   = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE campaign_id = %d AND product_id = %d AND status IN ('pending','applied','waiting') LIMIT 1", $c->id, $product_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
					if ( $hit ) {
						return $c;
					}
				} elseif ( in_array( $product_id, wp_list_pluck( self::resolve_items( $c ), 'product_id' ), true ) ) {
					return $c;
				}
			}
		}
		return null;
	}

	/** @return array<string, int> item status → count */
	public static function item_counts( int $id ): array {
		global $wpdb;
		$table = self::items_table();
		$out   = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n FROM {$table} WHERE campaign_id = %d GROUP BY status", $id ) ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
			$out[ $row->status ] = (int) $row->n;
		}
		return $out;
	}

	/** @return object[] */
	public static function items( int $id, int $limit = 50, int $offset = 0, string $status = '' ): array {
		global $wpdb;
		$table = self::items_table();
		if ( '' !== $status ) {
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE campaign_id = %d AND status = %s ORDER BY id DESC LIMIT %d OFFSET %d", $id, $status, $limit, $offset ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		}
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE campaign_id = %d ORDER BY id DESC LIMIT %d OFFSET %d", $id, $limit, $offset ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
	}
}

DSB_SM_Installer::register_schema( 'sales', '1', array( 'DSB_SM_Sales', 'schema' ) );
add_action( 'dsb_sm_loaded', array( 'DSB_SM_Sales', 'init' ) );
add_action( 'dsb_sm_activated', array( 'DSB_SM_Sales', 'ensure_reconcile' ) );
