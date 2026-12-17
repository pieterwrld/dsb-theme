<?php
/**
 * Pre-orders page: every size in the shop in one table, judged by the same
 * rule the checkout uses, with filters and bulk changes.
 *
 * Nothing here can switch on pre-orders for "everything that is sold out": a
 * bulk change touches only the rows someone ticked (one page at a time, at
 * most 200), and more than ten rows go through a confirmation screen that
 * says exactly what will change before anything is written.
 *
 * Listing stays cheap on a full catalogue: the table is built from one query
 * for the products, one for their sizes and one for the few meta keys that
 * matter. WooCommerce objects are loaded only for the 50 rows on screen and
 * for the (small) set of rows a status filter has to check exactly.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Preorder_Admin {

	public const PAGE = 'dsb-sm-preorders';

	private const PER_PAGE     = 50;
	private const MAX_IDS      = 200;
	private const CONFIRM_OVER = 10;
	private const META_KEYS    = array( '_dsb_preorder_enabled', '_stock_status', '_manage_stock', '_stock' );

	public static function init(): void {
		add_action( 'admin_post_dsb_sm_preorder_bulk', array( self::class, 'handle_bulk' ) );
		add_action( 'admin_post_dsb_sm_preorder_bulk_confirm', array( self::class, 'handle_confirm' ) );
		add_action( 'admin_post_dsb_sm_preorder_settings', array( self::class, 'handle_settings' ) );
	}

	public static function render(): void {
		// Read-only view switch.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		self::inline_css();
		if ( 'confirm' === $view ) {
			self::render_confirm();
			return;
		}
		self::render_list();
	}

	/* ------------------------------------------------------------------ */
	/* Filters                                                              */
	/* ------------------------------------------------------------------ */

	/** Whitelists and cleans filter values from GET or from a form's return fields. */
	private static function clean_filters( array $raw ): array {
		$get = static function ( string $key ) use ( $raw ): string {
			return isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $raw[ $key ] ) ) : '';
		};
		$stock = $get( 'stock' );
		$po    = $get( 'po' );
		return array(
			'brand' => sanitize_title( $get( 'brand' ) ),
			'cat'   => sanitize_title( $get( 'cat' ) ),
			's'     => mb_substr( $get( 's' ), 0, 80 ),
			'size'  => mb_substr( $get( 'size' ), 0, 20 ),
			'stock' => in_array( $stock, array( 'in', 'out' ), true ) ? $stock : '',
			'po'    => in_array( $po, array( 'allowed', 'off', 'orderable', 'blocked_sale', 'no_lead' ), true ) ? $po : '',
			'paged' => max( 1, (int) $get( 'paged' ) ),
		);
	}

	private static function filters(): array {
		return self::clean_filters( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filters.
	}

	/** Filter values worth keeping in a URL (no empties, page 1 dropped). */
	private static function url_args( array $f ): array {
		$args = array_filter(
			$f,
			static fn( $v, $k ) => 'paged' === $k ? (int) $v > 1 : '' !== (string) $v,
			ARRAY_FILTER_USE_BOTH
		);
		return $args;
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Every sellable row (a simple product, or a published size of a
	 * variable product) of the published products matching the taxonomy and
	 * search filters, in product-title order and size order within a product.
	 *
	 * @return array{rows: array<int, array>, sizes: array<int, string>}
	 */
	private static function collect( array $f ): array {
		$ids = self::product_ids( $f );
		if ( ! $ids ) {
			return array( 'rows' => array(), 'sizes' => array() );
		}

		$types    = self::types( $ids );
		$variable = array_values( array_filter( $ids, static fn( $id ) => 'variable' === ( $types[ $id ] ?? '' ) ) );
		$children = self::variations_of( $variable );
		$items    = array_merge( $ids, ...array_values( $children ) );
		$meta     = self::meta_for( $items );

		$global = 'yes' === get_option( 'woocommerce_manage_stock', 'yes' );
		$notify = absint( get_option( 'woocommerce_notify_no_stock_amount', 0 ) );

		$rows  = array();
		$sizes = array();
		foreach ( $ids as $pid ) {
			$pm         = $meta[ $pid ] ?? array();
			$product_on = 'yes' === ( $pm['_dsb_preorder_enabled'] ?? '' );
			$type       = $types[ $pid ] ?? '';

			if ( 'variable' === $type ) {
				$group = array();
				foreach ( $children[ $pid ] ?? array() as $vid ) {
					$vm      = $meta[ $vid ] ?? array();
					$size    = self::size_from_meta( $vm );
					$group[] = array(
						'id'         => $vid,
						'parent'     => $pid,
						'size'       => $size,
						'product_on' => $product_on,
						'item_on'    => 'yes' !== ( $vm['_dsb_preorder_excluded'] ?? '' ),
						'sold_out'   => self::raw_sold_out( $vm, $pm, $global, $notify ),
					);
					if ( '' !== $size ) {
						$sizes[ $size ] = true;
					}
				}
				usort(
					$group,
					static fn( $a, $b ) => array( DSB_SM_Preorders::size_rank( $a['size'] ), $a['id'] ) <=> array( DSB_SM_Preorders::size_rank( $b['size'] ), $b['id'] )
				);
				array_push( $rows, ...$group );
			} elseif ( 'simple' === $type ) {
				$rows[] = array(
					'id'         => $pid,
					'parent'     => 0,
					'size'       => '',
					'product_on' => $product_on,
					'item_on'    => $product_on,
					'sold_out'   => self::raw_sold_out( $pm, null, $global, $notify ),
				);
			}
		}

		$sizes = array_keys( $sizes );
		usort( $sizes, static fn( $a, $b ) => DSB_SM_Preorders::size_rank( (string) $a ) <=> DSB_SM_Preorders::size_rank( (string) $b ) );

		return array(
			'rows'  => $rows,
			'sizes' => array_map( 'strval', $sizes ),
		);
	}

	/** Published simple and variable products matching brand, category and search, by title. */
	private static function product_ids( array $f ): array {
		$tax = array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => array( 'simple', 'variable' ),
			),
		);
		if ( '' !== $f['brand'] && taxonomy_exists( 'product_brand' ) ) {
			$tax[] = array(
				'taxonomy' => 'product_brand',
				'field'    => 'slug',
				'terms'    => $f['brand'],
			);
		}
		if ( '' !== $f['cat'] ) {
			$tax[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $f['cat'],
			);
		}
		$base = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);

		if ( '' === $f['s'] ) {
			return array_map( 'intval', get_posts( $base ) );
		}

		global $wpdb;
		$by_title = get_posts( $base + array( 's' => $f['s'] ) );
		// Also match a SKU of the product or of one of its sizes.
		$by_sku = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT DISTINCT IF(p.post_parent > 0, p.post_parent, p.ID) FROM {$wpdb->prefix}wc_product_meta_lookup l INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id WHERE l.sku LIKE %s",
				'%' . $wpdb->esc_like( $f['s'] ) . '%'
			)
		);
		$merged = array_values( array_unique( array_map( 'intval', array_merge( $by_title, (array) $by_sku ) ) ) );
		if ( ! $merged ) {
			return array();
		}
		return array_map( 'intval', get_posts( $base + array( 'post__in' => $merged ) ) );
	}

	/** @return array<int, string> product id → product type slug */
	private static function types( array $ids ): array {
		$map   = array();
		$terms = wp_get_object_terms( $ids, 'product_type', array( 'fields' => 'all_with_object_id' ) );
		if ( is_wp_error( $terms ) ) {
			return $map;
		}
		foreach ( $terms as $term ) {
			$map[ (int) $term->object_id ] = (string) $term->slug;
		}
		return $map;
	}

	/** @return array<int, int[]> parent id → published variation ids */
	private static function variations_of( array $parents ): array {
		global $wpdb;
		$out = array();
		foreach ( array_chunk( array_map( 'intval', $parents ), 500 ) as $chunk ) {
			$in   = implode( ',', $chunk );
			$rows = $wpdb->get_results( "SELECT ID, post_parent FROM {$wpdb->posts} WHERE post_type = 'product_variation' AND post_status = 'publish' AND post_parent IN ({$in}) ORDER BY menu_order ASC, ID ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- integers only.
			foreach ( (array) $rows as $row ) {
				$out[ (int) $row->post_parent ][] = (int) $row->ID;
			}
		}
		return $out;
	}

	/** @return array<int, array<string, string>> post id → the few meta values the table needs */
	private static function meta_for( array $ids ): array {
		global $wpdb;
		$out  = array();
		$keys = "'" . implode( "','", array_map( 'esc_sql', self::META_KEYS ) ) . "'";
		foreach ( array_chunk( array_unique( array_map( 'intval', $ids ) ), 1000 ) as $chunk ) {
			$in   = implode( ',', $chunk );
			$rows = $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ({$in}) AND ( meta_key IN ({$keys}) OR meta_key LIKE 'attribute\\_%' )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- integers and fixed keys only.
			foreach ( (array) $rows as $row ) {
				$out[ (int) $row->post_id ][ (string) $row->meta_key ] = (string) $row->meta_value;
			}
		}
		return $out;
	}

	/** Mirrors DSB_SM_Preorders::is_sold_out() on raw meta, including stock managed by the parent. */
	private static function raw_sold_out( array $meta, ?array $parent_meta, bool $global, int $notify ): bool {
		$status = (string) ( $meta['_stock_status'] ?? '' );
		if ( '' !== $status && 'instock' !== $status ) {
			return true;
		}
		if ( ! $global ) {
			return false;
		}
		if ( 'yes' === ( $meta['_manage_stock'] ?? '' ) ) {
			$qty = $meta['_stock'] ?? '';
		} elseif ( null !== $parent_meta && 'yes' === ( $parent_meta['_manage_stock'] ?? '' ) ) {
			$qty = $parent_meta['_stock'] ?? '';
		} else {
			return false;
		}
		return '' !== (string) $qty && is_numeric( $qty ) && (float) $qty <= $notify;
	}

	/** Same choice of attribute as DSB_SM_Preorders::size_of(), from raw variation meta. */
	private static function size_from_meta( array $meta ): string {
		$attributes = array();
		foreach ( $meta as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'attribute_' ) ) {
				$attributes[ substr( (string) $key, 10 ) ] = (string) $value;
			}
		}
		if ( ! $attributes ) {
			return '';
		}
		$key = '';
		foreach ( array_keys( $attributes ) as $name ) {
			if ( preg_match( '/maat|maten|size|grootte/i', (string) $name ) ) {
				$key = (string) $name;
				break;
			}
		}
		if ( '' === $key ) {
			$key = (string) array_key_first( $attributes );
		}
		$value = $attributes[ $key ];
		if ( '' === $value ) {
			return '';
		}
		if ( taxonomy_exists( $key ) ) {
			$value = self::term_name( $key, $value );
		}
		return DSB_SM_Preorders::normalise_size( $value );
	}

	private static function term_name( string $taxonomy, string $slug ): string {
		static $names = array();
		if ( ! isset( $names[ $taxonomy ] ) ) {
			$names[ $taxonomy ] = array();
			$terms              = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$names[ $taxonomy ][ $term->slug ] = $term->name;
				}
			}
		}
		return $names[ $taxonomy ][ $slug ] ?? $slug;
	}

	/** Size and stock are decided on raw data; the three status filters check the few allowed rows exactly. */
	private static function filter_rows( array $rows, array $f ): array {
		$rows = array_values(
			array_filter(
				$rows,
				static function ( array $r ) use ( $f ): bool {
					if ( '' !== $f['size'] && $r['size'] !== $f['size'] ) {
						return false;
					}
					if ( 'in' === $f['stock'] && $r['sold_out'] ) {
						return false;
					}
					if ( 'out' === $f['stock'] && ! $r['sold_out'] ) {
						return false;
					}
					$allowed = $r['product_on'] && $r['item_on'];
					if ( 'off' === $f['po'] ) {
						return ! $allowed;
					}
					return '' === $f['po'] || $allowed;
				}
			)
		);

		if ( ! in_array( $f['po'], array( 'orderable', 'blocked_sale', 'no_lead' ), true ) ) {
			return $rows;
		}

		self::prime( $rows );
		return array_values(
			array_filter(
				$rows,
				static function ( array $r ) use ( $f ): bool {
					$item = wc_get_product( $r['id'] );
					if ( ! $item ) {
						return false;
					}
					switch ( $f['po'] ) {
						case 'orderable':
							return 'preorder' === DSB_SM_Preorders::evaluate( $item )['status'];
						case 'blocked_sale':
							return DSB_SM_Preorders::sale_blocks( $item );
						default:
							return null === DSB_SM_Preorders::lead_time( $item );
					}
				}
			)
		);
	}

	/** Loads posts, meta and terms of rows (and their products) in a few queries. */
	private static function prime( array $rows ): void {
		$ids     = array_map( static fn( $r ) => (int) $r['id'], $rows );
		$parents = array_values( array_filter( array_map( static fn( $r ) => (int) $r['parent'], $rows ) ) );
		$all     = array_values( array_unique( array_merge( $ids, $parents ) ) );
		if ( $all ) {
			_prime_post_caches( $all, true, true );
		}
	}

	/* ------------------------------------------------------------------ */
	/* List view                                                            */
	/* ------------------------------------------------------------------ */

	private static function render_list(): void {
		$f = self::filters();

		DSB_SM_Admin::header(
			__( 'Pre-orders', 'dsb-store-manager' ),
			__( 'Bepaal per maat of een uitverkochte maat besteld kan worden. Dat kan zodra het product én de maat pre-orders toestaan, de maat echt uitverkocht is en er een levertijd is — ook tijdens een sale, dan tegen de sale-prijs.', 'dsb-store-manager' ),
			array(
				array(
					'label' => __( 'Sale Manager', 'dsb-store-manager' ),
					'url'   => DSB_SM_Admin::url( 'dsb-sm-sales' ),
				),
			)
		);

		self::render_stats();
		self::render_rule_callouts();

		$data  = self::collect( $f );
		$rows  = self::filter_rows( $data['rows'], $f );
		$total = count( $rows );
		$pages = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		if ( $f['paged'] > $pages ) {
			$f['paged'] = $pages;
		}
		$shown = array_slice( $rows, ( $f['paged'] - 1 ) * self::PER_PAGE, self::PER_PAGE );

		self::render_filters( $f, $data['sizes'] );

		$products = count( array_unique( array_map( static fn( $r ) => $r['parent'] ? $r['parent'] : $r['id'], $rows ) ) );
		echo '<p class="dsb-po-count">' . esc_html( self::count_text( $total, $products ) ) . '</p>';

		if ( ! $shown ) {
			$filtered = (bool) array_filter( self::url_args( array_merge( $f, array( 'paged' => 1 ) ) ) );
			DSB_SM_UI::empty_state(
				$filtered ? __( 'Geen maten gevonden', 'dsb-store-manager' ) : __( 'Nog geen producten', 'dsb-store-manager' ),
				$filtered ? __( 'Er is geen maat die bij deze filters past. Pas de filters aan of wis ze.', 'dsb-store-manager' ) : __( 'Zodra er gepubliceerde producten met maten zijn, staan ze hier.', 'dsb-store-manager' ),
				$filtered ? __( 'Filters wissen', 'dsb-store-manager' ) : '',
				$filtered ? DSB_SM_Admin::url( self::PAGE ) : ''
			);
		} else {
			self::render_table( $shown, $f, $total );
		}

		echo '<div style="height:24px"></div>';
		echo '<div class="dsb-grid dsb-grid--2 dsb-po-cards">';
		self::render_settings_card();
		self::render_log_card();
		echo '</div>';
	}

	private static function count_text( int $rows, int $products ): string {
		/* translators: 1: number of sizes, 2: number of products */
		return sprintf( _n( '%1$s maat', '%1$s maten', $rows, 'dsb-store-manager' ), number_format_i18n( $rows ) )
			/* translators: %s: number of products */
			. ' · ' . sprintf( _n( '%s product', '%s producten', $products, 'dsb-store-manager' ), number_format_i18n( $products ) );
	}

	private static function render_stats(): void {
		$s     = DSB_SM_Preorders::stats();
		$cards = array(
			array( __( 'Producten met pre-order', 'dsb-store-manager' ), $s['products'], __( 'Pre-order aan op productniveau', 'dsb-store-manager' ), '', array( 'po' => 'allowed' ) ),
			array( __( 'Maten met pre-order', 'dsb-store-manager' ), $s['variations'], __( 'Maten die pre-orders toestaan', 'dsb-store-manager' ), '', array( 'po' => 'allowed' ) ),
			array( __( 'Zonder levertijd', 'dsb-store-manager' ), $s['missing_lead_time'], __( 'Niet te bestellen tot er een levertijd is', 'dsb-store-manager' ), $s['missing_lead_time'] > 0 ? 'bad' : '', array( 'po' => 'no_lead' ) ),
		);
		// A sale no longer pauses pre-order, so this tile only applies if the
		// policy is ever changed back (then blocked_by_sale starts counting again).
		if ( ! DSB_SM_Preorders::allow_preorder_on_sale() ) {
			$cards[] = array( __( 'Geblokkeerd door sale', 'dsb-store-manager' ), $s['blocked_by_sale'], __( 'Pre-order staat stil zolang de korting loopt', 'dsb-store-manager' ), $s['blocked_by_sale'] > 0 ? 'warn' : '', array( 'po' => 'blocked_sale' ) );
		}
		echo '<div class="dsb-stats dsb-stats--fit">';
		foreach ( $cards as $card ) {
			printf(
				'<a class="dsb-stat%1$s" href="%2$s"><p class="dsb-stat__label">%3$s</p><p class="dsb-stat__value">%4$s</p><p class="dsb-stat__note">%5$s</p></a>',
				$card[3] ? ' dsb-stat--' . esc_attr( $card[3] ) : '',
				esc_url( DSB_SM_Admin::url( self::PAGE, $card[4] ) ),
				esc_html( $card[0] ),
				esc_html( number_format_i18n( (int) $card[1] ) ),
				esc_html( $card[2] )
			);
		}
		echo '</div>';
	}

	private static function render_rule_callouts(): void {
		$default = DSB_SM_Preorders::default_lead();
		echo '<div class="dsb-po-callouts">';
		echo '<div class="dsb-callout' . ( $default ? '' : ' dsb-callout--warn' ) . '"><p>';
		if ( $default ) {
			echo esc_html(
				sprintf(
					/* translators: %s: lead time, e.g. 7–10 werkdagen */
					__( 'Standaard pre-orderlevertijd van de winkel: %s. Een levertijd bij het product of de maat gaat daarvoor.', 'dsb-store-manager' ),
					DSB_SM_Preorders::lead_label( $default )
				)
			);
		} else {
			esc_html_e( 'Er is nog geen standaard pre-orderlevertijd. Een maat is pas als pre-order te bestellen als er een levertijd is bij de maat, het product of in Winkelinstellingen.', 'dsb-store-manager' );
		}
		echo ' <a href="' . esc_url( DSB_SM_Admin::url( 'dsb-sm-settings' ) ) . '">' . esc_html__( 'Winkelinstellingen', 'dsb-store-manager' ) . '</a></p></div>';
		echo '<div class="dsb-callout"><p>' . esc_html__( 'De nabestellingsinstelling van WooCommerce (backorders) telt niet zolang DSB Store Manager actief is: alleen de maten die hier pre-order toestaan, zijn uitverkocht te bestellen. Een pre-order verlaagt de voorraad niet; je herkent hem in de bestelling aan "Pre-order: Ja".', 'dsb-store-manager' ) . '</p></div>';
		echo '</div>';
	}

	private static function render_filters( array $f, array $sizes ): void {
		echo '<form class="dsb-filters dsb-po-filters" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '">';
		DSB_SM_UI::text(
			's',
			$f['s'],
			__( 'Zoek product of SKU', 'dsb-store-manager' ),
			array(
				'type'        => 'search',
				'placeholder' => __( 'Bijv. Loro Piana', 'dsb-store-manager' ),
			)
		);
		if ( taxonomy_exists( 'product_brand' ) ) {
			DSB_SM_UI::select( 'brand', $f['brand'], array( '' => __( 'Alle merken', 'dsb-store-manager' ) ) + DSB_SM_UI::term_options( 'product_brand' ), __( 'Merk', 'dsb-store-manager' ) );
		}
		DSB_SM_UI::select( 'cat', $f['cat'], array( '' => __( 'Alle categorieën', 'dsb-store-manager' ) ) + DSB_SM_UI::term_options( 'product_cat' ), __( 'Categorie', 'dsb-store-manager' ) );
		$size_options = array( '' => __( 'Alle maten', 'dsb-store-manager' ) );
		foreach ( $sizes as $size ) {
			$size_options[ $size ] = $size;
		}
		if ( '' !== $f['size'] && ! isset( $size_options[ $f['size'] ] ) ) {
			$size_options[ $f['size'] ] = $f['size'];
		}
		DSB_SM_UI::select( 'size', $f['size'], $size_options, __( 'Maat', 'dsb-store-manager' ) );
		DSB_SM_UI::select(
			'stock',
			$f['stock'],
			array(
				''    => __( 'Alles', 'dsb-store-manager' ),
				'in'  => __( 'Op voorraad', 'dsb-store-manager' ),
				'out' => __( 'Uitverkocht', 'dsb-store-manager' ),
			),
			__( 'Voorraad', 'dsb-store-manager' )
		);
		$po_options = array(
			''          => __( 'Alles', 'dsb-store-manager' ),
			'allowed'   => __( 'Toegestaan', 'dsb-store-manager' ),
			'orderable' => __( 'Nu te bestellen', 'dsb-store-manager' ),
			'no_lead'   => __( 'Geen levertijd', 'dsb-store-manager' ),
			'off'       => __( 'Uit', 'dsb-store-manager' ),
		);
		if ( ! DSB_SM_Preorders::allow_preorder_on_sale() ) {
			$po_options['blocked_sale'] = __( 'Geblokkeerd (sale)', 'dsb-store-manager' );
		}
		DSB_SM_UI::select( 'po', $f['po'], $po_options, __( 'Pre-order', 'dsb-store-manager' ) );
		echo '<div class="dsb-po-filters__actions"><button type="submit" class="dsb-btn dsb-btn--primary">' . esc_html__( 'Filteren', 'dsb-store-manager' ) . '</button>';
		if ( self::url_args( array_merge( $f, array( 'paged' => 1 ) ) ) ) {
			echo '<a class="dsb-btn dsb-btn--quiet" href="' . esc_url( DSB_SM_Admin::url( self::PAGE ) ) . '">' . esc_html__( 'Wissen', 'dsb-store-manager' ) . '</a>';
		}
		echo '</div></form>';
	}

	private static function render_table( array $shown, array $f, int $total ): void {
		self::prime( $shown );
		$parents = array_values( array_unique( array_map( static fn( $r ) => $r['parent'] ? (int) $r['parent'] : (int) $r['id'], $shown ) ) );
		update_object_term_cache( $parents, 'product' );

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dsb-po-form" data-dsb-select-scope data-dsb-po-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_preorder_bulk">';
		wp_nonce_field( 'dsb_sm_preorder_bulk' );
		foreach ( self::url_args( $f ) as $key => $value ) {
			echo '<input type="hidden" name="ret[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value ) . '">';
		}

		echo '<div class="dsb-table-wrap"><table class="dsb-table dsb-po-table"><thead><tr>';
		echo '<th class="dsb-po-check"><input type="checkbox" data-dsb-select-all aria-label="' . esc_attr__( 'Alle maten op deze pagina selecteren', 'dsb-store-manager' ) . '"></th>';
		echo '<th><span class="screen-reader-text">' . esc_html__( 'Afbeelding', 'dsb-store-manager' ) . '</span></th>';
		echo '<th>' . esc_html__( 'Product', 'dsb-store-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Maat', 'dsb-store-manager' ) . '</th>';
		echo '<th class="num">' . esc_html__( 'Prijs', 'dsb-store-manager' ) . '</th>';
		echo '<th class="num">' . esc_html__( 'Saleprijs', 'dsb-store-manager' ) . '</th>';
		echo '<th class="num">' . esc_html__( 'Voorraad', 'dsb-store-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Pre-order', 'dsb-store-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Levertijd', 'dsb-store-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Toelichting', 'dsb-store-manager' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $shown as $row ) {
			self::render_row( $row );
		}
		echo '</tbody></table></div>';

		DSB_SM_Sales_Admin::pager( $total, $f['paged'], self::url_args( array_merge( $f, array( 'paged' => 0 ) ) ), self::PAGE );

		echo '<div class="dsb-bulkbar dsb-po-bulkbar">';
		echo '<span class="dsb-po-bulkbar__count" data-dsb-po-count aria-live="polite">' . esc_html__( 'Niets geselecteerd', 'dsb-store-manager' ) . '</span>';
		echo '<label class="screen-reader-text" for="dsb-po-op">' . esc_html__( 'Actie', 'dsb-store-manager' ) . '</label>';
		echo '<select class="dsb-input dsb-select" id="dsb-po-op" name="op" data-dsb-po-op>';
		echo '<option value="">' . esc_html__( 'Kies een actie…', 'dsb-store-manager' ) . '</option>';
		echo '<option value="allow">' . esc_html__( 'Pre-order toestaan', 'dsb-store-manager' ) . '</option>';
		echo '<option value="disable">' . esc_html__( 'Pre-order uitzetten', 'dsb-store-manager' ) . '</option>';
		echo '<option value="lead">' . esc_html__( 'Levertijd instellen', 'dsb-store-manager' ) . '</option>';
		echo '</select>';
		echo '<span class="dsb-po-bulkbar__lead" data-dsb-po-lead hidden>';
		echo '<label for="dsb-po-min">' . esc_html__( 'van', 'dsb-store-manager' ) . '</label><input class="dsb-input" type="number" id="dsb-po-min" name="min" min="0" max="' . (int) DSB_SM_Preorders::MAX_LEAD_DAYS . '" step="1" inputmode="numeric">';
		echo '<label for="dsb-po-max">' . esc_html__( 'tot', 'dsb-store-manager' ) . '</label><input class="dsb-input" type="number" id="dsb-po-max" name="max" min="0" max="' . (int) DSB_SM_Preorders::MAX_LEAD_DAYS . '" step="1" inputmode="numeric">';
		echo '<span>' . esc_html__( 'werkdagen', 'dsb-store-manager' ) . '</span></span>';
		echo '<button type="submit" class="dsb-btn dsb-btn--primary" data-dsb-po-apply disabled>' . esc_html__( 'Toepassen', 'dsb-store-manager' ) . '</button>';
		echo '<span class="dsb-po-bulkbar__hint">' . esc_html(
			sprintf(
				/* translators: %d: number of rows */
				__( 'Meer dan %d maten? Je krijgt eerst een overzicht om te bevestigen.', 'dsb-store-manager' ),
				self::CONFIRM_OVER
			)
		) . '</span>';
		echo '</div>';
		echo '</form>';
		self::inline_js();
	}

	private static function render_row( array $r ): void {
		$item = wc_get_product( $r['id'] );
		if ( ! $item ) {
			return;
		}
		$parent_id = $r['parent'] ? (int) $r['parent'] : (int) $r['id'];
		$allowed   = $r['product_on'] && $r['item_on'];
		$sold_out  = DSB_SM_Preorders::is_sold_out( $item );
		$reason    = DSB_SM_Preorders::block_reason( $item );
		$lead      = $allowed ? DSB_SM_Preorders::lead_time( $item ) : null;
		$name      = $r['parent'] ? get_the_title( $parent_id ) : $item->get_name();
		$sku       = $item->get_sku();
		$image     = wp_get_attachment_image_url( (int) $item->get_image_id(), 'thumbnail' );
		$brands    = taxonomy_exists( 'product_brand' ) ? get_the_terms( $parent_id, 'product_brand' ) : false;
		$brand     = $brands && ! is_wp_error( $brands ) ? implode( ', ', wp_list_pluck( $brands, 'name' ) ) : '';
		$edit      = get_edit_post_link( $parent_id, 'raw' );
		$label     = trim( $name . ( '' !== $r['size'] ? ' — ' . sprintf( /* translators: %s: size */ __( 'maat %s', 'dsb-store-manager' ), $r['size'] ) : '' ) );

		echo '<tr>';
		printf(
			'<td class="dsb-po-check"><input type="checkbox" name="ids[]" value="%1$d" data-dsb-select-item aria-label="%2$s"></td>',
			(int) $r['id'],
			esc_attr( sprintf( /* translators: %s: product and size */ __( '%s selecteren', 'dsb-store-manager' ), $label ) )
		);
		echo '<td>' . ( $image ? '<img class="dsb-table__thumb" src="' . esc_url( $image ) . '" alt="" loading="lazy" width="40" height="40">' : '<span class="dsb-table__thumb" aria-hidden="true"></span>' ) . '</td>';

		echo '<td class="dsb-po-product">';
		echo $edit ? '<a class="dsb-po-product__name" href="' . esc_url( $edit ) . '">' . esc_html( $name ) . '</a>' : '<span class="dsb-po-product__name">' . esc_html( $name ) . '</span>';
		$sub = array_filter( array( $brand, $sku ? 'SKU ' . $sku : '' ) );
		if ( $sub ) {
			echo '<span class="dsb-po-sub">' . esc_html( implode( ' · ', $sub ) ) . '</span>';
		}
		if ( ! $r['product_on'] && $r['item_on'] && $r['parent'] ) {
			echo '<span class="dsb-po-sub dsb-po-sub--warn">' . esc_html__( 'Pre-order staat uit op productniveau', 'dsb-store-manager' ) . '</span>';
		}
		echo '</td>';

		echo '<td class="dsb-po-size">' . ( '' !== $r['size'] ? esc_html( $r['size'] ) : '<span class="dsb-po-muted">—</span>' ) . '</td>';

		$regular = (string) $item->get_regular_price( 'edit' );
		echo '<td class="num">' . ( '' !== $regular ? wp_kses_post( wc_price( (float) $regular ) ) : '<span class="dsb-po-muted">—</span>' ) . '</td>';

		echo '<td class="num">';
		if ( $item->is_on_sale( 'edit' ) ) {
			echo '<span class="dsb-po-sale">' . wp_kses_post( wc_price( (float) $item->get_sale_price( 'edit' ) ) ) . '</span>';
			$campaign = class_exists( 'DSB_SM_Sales' ) ? DSB_SM_Sales::active_campaign_for_product( $item ) : null;
			if ( $campaign ) {
				echo '<span class="dsb-po-sub">' . esc_html( $campaign->name ) . '</span>';
			}
		} else {
			echo '<span class="dsb-po-muted">—</span>';
		}
		echo '</td>';

		echo '<td class="num">' . wp_kses_post( self::stock_cell( $item, $sold_out ) ) . '</td>';
		echo '<td>' . wp_kses_post( self::status_badge( $allowed, $reason, $sold_out ) ) . '</td>';

		echo '<td>';
		if ( $lead ) {
			echo '<span class="dsb-po-lead">' . esc_html( DSB_SM_Preorders::lead_label( $lead ) ) . '</span><span class="dsb-po-sub">' . esc_html( self::lead_source( $item ) ) . '</span>';
		} else {
			echo '<span class="dsb-po-muted">—</span>';
		}
		echo '</td>';

		echo '<td class="dsb-po-reason">' . esc_html( self::explain( $allowed, $reason, $sold_out ) ) . '</td>';
		echo '</tr>';
	}

	private static function stock_cell( WC_Product $item, bool $sold_out ): string {
		if ( $item->managing_stock() && null !== $item->get_stock_quantity() ) {
			$qty = (int) $item->get_stock_quantity();
			return '<span class="dsb-po-qty' . ( $sold_out ? ' is-out' : '' ) . '">' . esc_html( number_format_i18n( $qty ) ) . '</span>';
		}
		return $sold_out
			? '<span class="dsb-po-qty is-out">' . esc_html__( 'Uitverkocht', 'dsb-store-manager' ) . '</span>'
			: '<span class="dsb-po-qty">' . esc_html__( 'Op voorraad', 'dsb-store-manager' ) . '</span>';
	}

	private static function status_badge( bool $allowed, ?string $reason, bool $sold_out ): string {
		if ( ! $allowed ) {
			return DSB_SM_UI::badge( __( 'Uit', 'dsb-store-manager' ), 'neutral' );
		}
		switch ( $reason ) {
			case 'sale':
				return DSB_SM_UI::badge( __( 'Geblokkeerd door sale', 'dsb-store-manager' ), 'warn' );
			case 'no_lead_time':
				return DSB_SM_UI::badge( __( 'Geen levertijd', 'dsb-store-manager' ), 'bad' );
			case 'disabled':
				return DSB_SM_UI::badge( __( 'Niet bestelbaar', 'dsb-store-manager' ), 'bad' );
		}
		return $sold_out
			? DSB_SM_UI::badge( __( 'Pre-order actief', 'dsb-store-manager' ), 'ok' )
			: DSB_SM_UI::badge( __( 'Toegestaan', 'dsb-store-manager' ), 'info' );
	}

	private static function explain( bool $allowed, ?string $reason, bool $sold_out ): string {
		if ( ! $allowed ) {
			return $sold_out ? __( 'Uitverkocht en niet te bestellen.', 'dsb-store-manager' ) : '—';
		}
		switch ( $reason ) {
			case 'sale':
				return $sold_out
					? __( 'Uitverkocht. Geen pre-order zolang de sale loopt; daarna gaat hij vanzelf weer aan.', 'dsb-store-manager' )
					: __( 'Sale actief: raakt deze maat op, dan volgt er geen pre-order tot de sale voorbij is.', 'dsb-store-manager' );
			case 'no_lead_time':
				return $sold_out
					? __( 'Uitverkocht. Te bestellen zodra er een levertijd is.', 'dsb-store-manager' )
					: __( 'Op voorraad. Zonder levertijd volgt er geen pre-order.', 'dsb-store-manager' );
			case 'disabled':
				return __( 'Het product of de maat is niet gepubliceerd of heeft geen prijs.', 'dsb-store-manager' );
		}
		return $sold_out
			? __( 'Uitverkocht en nu te bestellen als pre-order.', 'dsb-store-manager' )
			: __( 'Op voorraad. Wordt pre-order zodra deze maat uitverkocht is.', 'dsb-store-manager' );
	}

	/** Where the lead time comes from: the size, the product or the shop default. */
	private static function lead_source( WC_Product $item ): string {
		$own = DSB_SM_Preorders::normalise_lead( $item->get_meta( DSB_SM_Preorders::META_MIN, true, 'edit' ), $item->get_meta( DSB_SM_Preorders::META_MAX, true, 'edit' ) );
		if ( $own ) {
			return $item->is_type( 'variation' ) ? __( 'ingesteld bij de maat', 'dsb-store-manager' ) : __( 'ingesteld bij het product', 'dsb-store-manager' );
		}
		if ( $item->is_type( 'variation' ) ) {
			$parent = $item->get_parent_id();
			if ( DSB_SM_Preorders::normalise_lead( get_post_meta( $parent, DSB_SM_Preorders::META_MIN, true ), get_post_meta( $parent, DSB_SM_Preorders::META_MAX, true ) ) ) {
				return __( 'ingesteld bij het product', 'dsb-store-manager' );
			}
		}
		return __( 'standaard van de winkel', 'dsb-store-manager' );
	}

	private static function render_settings_card(): void {
		$settings = DSB_SM_Preorders::settings();
		DSB_SM_UI::card_open( __( 'Instellingen', 'dsb-store-manager' ), __( 'Geldt voor alle pre-orders.', 'dsb-store-manager' ) );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_preorder_settings">';
		wp_nonce_field( 'dsb_sm_preorder_settings' );
		DSB_SM_UI::number(
			'max_qty',
			$settings['max_qty'],
			__( 'Maximaal aantal per maat per bestelling', 'dsb-store-manager' ),
			array(
				'min'    => 0,
				'max'    => 99,
				'suffix' => __( 'stuks (0 = geen limiet)', 'dsb-store-manager' ),
				'help'   => __( 'Voorkomt dat iemand per ongeluk tien paar van een maat bestelt die je nog moet inkopen.', 'dsb-store-manager' ),
			)
		);
		echo '<p><button type="submit" class="dsb-btn dsb-btn--primary">' . esc_html__( 'Opslaan', 'dsb-store-manager' ) . '</button></p>';
		echo '</form>';
		DSB_SM_UI::card_close();
	}

	private static function render_log_card(): void {
		$log = DSB_SM_Log::recent( 8, 'preorder' );
		DSB_SM_UI::card_open( __( 'Laatste wijzigingen', 'dsb-store-manager' ), __( 'Elke pre-orderwijziging, ook vanaf het productscherm, met wie het deed.', 'dsb-store-manager' ) );
		if ( ! $log ) {
			echo '<p class="dsb-po-muted">' . esc_html__( 'Nog geen wijzigingen.', 'dsb-store-manager' ) . '</p>';
		} else {
			echo '<ul class="dsb-log">';
			foreach ( $log as $row ) {
				echo '<li><span>' . esc_html( $row->message ) . '</span><span class="dsb-log__who">' . esc_html( DSB_SM_Log::describe_actor( $row ) ) . '</span></li>';
			}
			echo '</ul>';
		}
		DSB_SM_UI::card_close();
	}

	/* ------------------------------------------------------------------ */
	/* Bulk changes                                                         */
	/* ------------------------------------------------------------------ */

	public static function handle_bulk(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang tot deze actie.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_preorder_bulk' );

		$ret  = self::clean_filters( isset( $_POST['ret'] ) && is_array( $_POST['ret'] ) ? $_POST['ret'] : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field.
		$back = DSB_SM_Admin::url( self::PAGE, self::url_args( $ret ) );
		$ids  = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'absint', wp_unslash( $_POST['ids'] ) ) : array();
		$ids  = array_values( array_unique( array_filter( $ids ) ) );
		$op   = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$min  = isset( $_POST['min'] ) ? sanitize_text_field( wp_unslash( $_POST['min'] ) ) : '';
		$max  = isset( $_POST['max'] ) ? sanitize_text_field( wp_unslash( $_POST['max'] ) ) : '';

		$error = self::validate( $ids, $op, $min, $max );
		if ( $error ) {
			DSB_SM_Admin::notice( $error, 'error' );
			wp_safe_redirect( $back );
			exit;
		}

		$items = self::load_items( $ids );
		if ( ! $items ) {
			DSB_SM_Admin::notice( __( 'Geen van de gekozen maten kan worden aangepast. Ze zijn verwijderd of niet gepubliceerd.', 'dsb-store-manager' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		$lead = 'lead' === $op ? DSB_SM_Preorders::normalise_lead( $min, $max ) : null;

		if ( count( $items ) > self::CONFIRM_OVER ) {
			$token = wp_generate_password( 24, false );
			set_transient(
				self::pending_key(),
				array(
					'token' => $token,
					'ids'   => array_map( static fn( $i ) => $i->get_id(), $items ),
					'op'    => $op,
					'lead'  => $lead,
					'ret'   => self::url_args( $ret ),
				),
				15 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect(
				DSB_SM_Admin::url(
					self::PAGE,
					array(
						'view'  => 'confirm',
						'token' => $token,
					)
				)
			);
			exit;
		}

		$result = self::apply( $items, $op, $lead );
		DSB_SM_Admin::notice( self::result_text( $result ), 'success' );
		wp_safe_redirect( $back );
		exit;
	}

	public static function handle_confirm(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang tot deze actie.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_preorder_bulk_confirm' );

		$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$pending = get_transient( self::pending_key() );
		if ( ! is_array( $pending ) || '' === $token || ! hash_equals( (string) $pending['token'], $token ) ) {
			DSB_SM_Admin::notice( __( 'Deze bevestiging is verlopen. Er is niets veranderd; selecteer de maten opnieuw.', 'dsb-store-manager' ), 'error' );
			wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
			exit;
		}
		delete_transient( self::pending_key() );

		$back  = DSB_SM_Admin::url( self::PAGE, (array) $pending['ret'] );
		$items = self::load_items( (array) $pending['ids'] );
		if ( ! $items ) {
			DSB_SM_Admin::notice( __( 'Geen van de gekozen maten kan nog worden aangepast.', 'dsb-store-manager' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		$result = self::apply( $items, (string) $pending['op'], is_array( $pending['lead'] ) ? $pending['lead'] : null );
		DSB_SM_Admin::notice( self::result_text( $result ), 'success' );
		wp_safe_redirect( $back );
		exit;
	}

	private static function pending_key(): string {
		return 'dsb_sm_po_bulk_' . get_current_user_id();
	}

	private static function validate( array $ids, string $op, string $min, string $max ): string {
		if ( ! $ids ) {
			return __( 'Selecteer eerst een of meer maten.', 'dsb-store-manager' );
		}
		if ( count( $ids ) > self::MAX_IDS ) {
			/* translators: %d: maximum number of sizes */
			return sprintf( __( 'Pas maximaal %d maten tegelijk aan.', 'dsb-store-manager' ), self::MAX_IDS );
		}
		if ( ! in_array( $op, array( 'allow', 'disable', 'lead' ), true ) ) {
			return __( 'Kies eerst wat je met de geselecteerde maten wilt doen.', 'dsb-store-manager' );
		}
		if ( 'lead' === $op ) {
			foreach ( array( $min, $max ) as $value ) {
				if ( '' !== $value && ( ! ctype_digit( $value ) || (int) $value > DSB_SM_Preorders::MAX_LEAD_DAYS ) ) {
					/* translators: %d: maximum days */
					return sprintf( __( 'Een levertijd is een heel aantal werkdagen tussen 1 en %d.', 'dsb-store-manager' ), DSB_SM_Preorders::MAX_LEAD_DAYS );
				}
			}
			if ( null === DSB_SM_Preorders::normalise_lead( $min, $max ) ) {
				return __( 'Vul een levertijd in, bijvoorbeeld van 7 tot 10 werkdagen.', 'dsb-store-manager' );
			}
		}
		return '';
	}

	/**
	 * The rows that may be changed: published sizes of published variable
	 * products, and published simple products. Everything else is dropped.
	 *
	 * @return WC_Product[]
	 */
	private static function load_items( array $ids ): array {
		$ids = array_slice( array_values( array_unique( array_map( 'absint', $ids ) ) ), 0, self::MAX_IDS );
		if ( ! $ids ) {
			return array();
		}
		_prime_post_caches( $ids, false, true );
		$items = array();
		foreach ( $ids as $id ) {
			$item = wc_get_product( $id );
			if ( ! $item || 'publish' !== $item->get_status( 'edit' ) ) {
				continue;
			}
			if ( $item->is_type( 'variation' ) ) {
				$parent = wc_get_product( $item->get_parent_id() );
				if ( ! $parent || ! $parent->is_type( 'variable' ) || 'publish' !== $parent->get_status( 'edit' ) ) {
					continue;
				}
			} elseif ( ! $item->is_type( 'simple' ) ) {
				continue;
			}
			$items[] = $item;
		}
		return $items;
	}

	/**
	 * What a bulk change will do, without doing it: the confirmation screen
	 * and the result notice use the same numbers.
	 *
	 * @param WC_Product[] $items
	 */
	private static function plan( array $items, string $op, ?array $lead ): array {
		$plan = array(
			'rows'          => count( $items ),
			'products'      => array(),
			'parents_on'    => array(),
			'changes'       => 0,
			'now_orderable' => 0,
			'blocked_sale'  => 0,
			'no_lead'       => 0,
		);
		foreach ( $items as $item ) {
			$parent_id                      = $item->is_type( 'variation' ) ? $item->get_parent_id() : $item->get_id();
			$plan['products'][ $parent_id ] = true;
			$flags                          = self::flags( $item );
			$product_on                     = DSB_SM_Preorders::product_enabled( $item );

			switch ( $op ) {
				case 'allow':
					if ( $item->is_type( 'variation' ) && ! $product_on ) {
						$plan['parents_on'][ $parent_id ] = true;
					}
					if ( 'yes' !== $flags['enabled'] || ( $item->is_type( 'variation' ) && ! $product_on ) ) {
						++$plan['changes'];
					}
					// What the rule will say once the flags are on.
					if ( DSB_SM_Preorders::sale_blocks( $item ) ) {
						++$plan['blocked_sale'];
					} elseif ( null === DSB_SM_Preorders::lead_time( $item ) ) {
						++$plan['no_lead'];
					} elseif ( DSB_SM_Preorders::is_sold_out( $item ) && '' !== (string) $item->get_price( 'edit' ) ) {
						++$plan['now_orderable'];
					}
					break;
				case 'disable':
					if ( 'no' !== $flags['enabled'] ) {
						++$plan['changes'];
					}
					break;
				case 'lead':
					if ( $lead && ( (string) $lead['min'] !== $flags['min'] || (string) $lead['max'] !== $flags['max'] ) ) {
						++$plan['changes'];
					}
					break;
			}
		}
		$plan['products']   = count( $plan['products'] );
		$plan['parents_on'] = array_keys( $plan['parents_on'] );
		return $plan;
	}

	private static function flags( WC_Product $product ): array {
		$enabled = $product->is_type( 'variation' )
			? ( DSB_SM_Preorders::variation_excluded( $product ) ? 'no' : 'yes' )
			: ( 'yes' === $product->get_meta( DSB_SM_Preorders::META_ENABLED, true, 'edit' ) ? 'yes' : 'no' );
		return array(
			'enabled' => $enabled,
			'min'     => (string) $product->get_meta( DSB_SM_Preorders::META_MIN, true, 'edit' ),
			'max'     => (string) $product->get_meta( DSB_SM_Preorders::META_MAX, true, 'edit' ),
		);
	}

	/**
	 * Writes the change, logs every row with before/after (type 'preorder',
	 * via 'bulk') plus one summary (type 'bulk'), and tells the storefront once.
	 *
	 * @param WC_Product[] $items
	 */
	private static function apply( array $items, string $op, ?array $lead ): array {
		$plan    = self::plan( $items, $op, $lead );
		$changed = 0;

		// Allowing a size needs the product-level switch too; turn it on where it is off.
		if ( 'allow' === $op ) {
			foreach ( $plan['parents_on'] as $parent_id ) {
				$parent = wc_get_product( $parent_id );
				if ( ! $parent ) {
					continue;
				}
				$before = self::flags( $parent );
				$parent->update_meta_data( DSB_SM_Preorders::META_ENABLED, 'yes' );
				$parent->save();
				DSB_SM_Preorders::log_change( $parent, $before, self::flags( $parent ), 'bulk', false );
				DSB_SM_Preorders::flush_product( $parent_id );
			}
		}

		foreach ( $items as $item ) {
			$before = self::flags( $item );
			switch ( $op ) {
				case 'allow':
					if ( $item->is_type( 'variation' ) ) {
						$item->delete_meta_data( DSB_SM_Preorders::META_EXCLUDED );
						$item->delete_meta_data( DSB_SM_Preorders::META_ENABLED );
					} else {
						$item->update_meta_data( DSB_SM_Preorders::META_ENABLED, 'yes' );
					}
					break;
				case 'disable':
					if ( $item->is_type( 'variation' ) ) {
						$item->update_meta_data( DSB_SM_Preorders::META_EXCLUDED, 'yes' );
						$item->delete_meta_data( DSB_SM_Preorders::META_ENABLED );
					} else {
						$item->update_meta_data( DSB_SM_Preorders::META_ENABLED, 'no' );
					}
					break;
				case 'lead':
					if ( ! $lead ) {
						continue 2;
					}
					$item->update_meta_data( DSB_SM_Preorders::META_MIN, (string) $lead['min'] );
					$item->update_meta_data( DSB_SM_Preorders::META_MAX, (string) $lead['max'] );
					break;
			}
			$after = self::flags( $item );
			if ( $after === $before ) {
				continue;
			}
			$item->save();
			DSB_SM_Preorders::log_change( $item, $before, $after, 'bulk', false );
			DSB_SM_Preorders::flush_product( $item );
			++$changed;
		}

		$plan['changed'] = $changed;
		DSB_SM_Log::add(
			'bulk',
			self::result_text( $plan ),
			array(
				'op'         => $op,
				'ids'        => array_map( static fn( $i ) => $i->get_id(), $items ),
				'lead'       => $lead,
				'changed'    => $changed,
				'parents_on' => $plan['parents_on'],
			)
		);
		if ( $changed || $plan['parents_on'] ) {
			DSB_SM_Preorders::bump_version();
			dsb_sm_storefront_changed( array( 'products' ) );
		}
		return $plan;
	}

	private static function result_text( array $plan ): string {
		$changed = (int) ( $plan['changed'] ?? $plan['changes'] );
		/* translators: 1: number of sizes changed, 2: number of sizes selected */
		$text = sprintf( __( '%1$d van %2$d maten aangepast.', 'dsb-store-manager' ), $changed, (int) $plan['rows'] );
		if ( ! empty( $plan['parents_on'] ) ) {
			/* translators: %d: number of products */
			$text .= ' ' . sprintf( _n( 'Bij %d product staat pre-order nu ook op productniveau aan.', 'Bij %d producten staat pre-order nu ook op productniveau aan.', count( $plan['parents_on'] ), 'dsb-store-manager' ), count( $plan['parents_on'] ) );
		}
		if ( ! empty( $plan['now_orderable'] ) ) {
			/* translators: %d: number of sizes */
			$text .= ' ' . sprintf( _n( '%d uitverkochte maat is nu te bestellen als pre-order.', '%d uitverkochte maten zijn nu te bestellen als pre-order.', (int) $plan['now_orderable'], 'dsb-store-manager' ), (int) $plan['now_orderable'] );
		}
		if ( ! empty( $plan['no_lead'] ) ) {
			/* translators: %d: number of sizes */
			$text .= ' ' . sprintf( _n( '%d maat heeft nog geen levertijd en is pas daarna te bestellen.', '%d maten hebben nog geen levertijd en zijn pas daarna te bestellen.', (int) $plan['no_lead'], 'dsb-store-manager' ), (int) $plan['no_lead'] );
		}
		if ( ! empty( $plan['blocked_sale'] ) ) {
			/* translators: %d: number of sizes */
			$text .= ' ' . sprintf( _n( '%d maat zit in een sale; pre-order wacht tot de sale voorbij is.', '%d maten zitten in een sale; pre-order wacht tot de sale voorbij is.', (int) $plan['blocked_sale'], 'dsb-store-manager' ), (int) $plan['blocked_sale'] );
		}
		return $text;
	}

	/* ------------------------------------------------------------------ */
	/* Confirmation screen (more than ten rows)                             */
	/* ------------------------------------------------------------------ */

	private static function render_confirm(): void {
		$token   = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- compared with the stored token; changes need the POST nonce.
		$pending = get_transient( self::pending_key() );

		DSB_SM_Admin::header(
			__( 'Bevestig de wijziging', 'dsb-store-manager' ),
			__( 'Er is nog niets veranderd. Controleer wat er gebeurt en bevestig.', 'dsb-store-manager' )
		);

		if ( ! is_array( $pending ) || '' === $token || ! hash_equals( (string) $pending['token'], $token ) ) {
			DSB_SM_UI::empty_state(
				__( 'Deze bevestiging is verlopen', 'dsb-store-manager' ),
				__( 'Er is niets veranderd. Selecteer de maten opnieuw in het overzicht.', 'dsb-store-manager' ),
				__( 'Terug naar pre-orders', 'dsb-store-manager' ),
				DSB_SM_Admin::url( self::PAGE )
			);
			return;
		}

		$items = self::load_items( (array) $pending['ids'] );
		$lead  = is_array( $pending['lead'] ) ? $pending['lead'] : null;
		$plan  = self::plan( $items, (string) $pending['op'], $lead );
		$back  = DSB_SM_Admin::url( self::PAGE, (array) $pending['ret'] );

		$actions = array(
			'allow'   => __( 'Pre-order toestaan', 'dsb-store-manager' ),
			'disable' => __( 'Pre-order uitzetten', 'dsb-store-manager' ),
			/* translators: %s: lead time */
			'lead'    => sprintf( __( 'Levertijd instellen op %s', 'dsb-store-manager' ), DSB_SM_Preorders::lead_label( $lead ) ),
		);

		DSB_SM_UI::card_open(
			(string) ( $actions[ $pending['op'] ] ?? '' ),
			sprintf(
				/* translators: 1: number of sizes, 2: number of products */
				__( '%1$s bij %2$s', 'dsb-store-manager' ),
				sprintf( /* translators: %d: sizes */ _n( '%d maat', '%d maten', $plan['rows'], 'dsb-store-manager' ), $plan['rows'] ),
				sprintf( /* translators: %d: products */ _n( '%d product', '%d producten', $plan['products'], 'dsb-store-manager' ), $plan['products'] )
			)
		);

		echo '<div class="dsb-stats dsb-stats--fit dsb-po-confirm-stats">';
		self::stat( __( 'Maten', 'dsb-store-manager' ), $plan['rows'], __( 'geselecteerd', 'dsb-store-manager' ) );
		self::stat( __( 'Producten', 'dsb-store-manager' ), $plan['products'] );
		self::stat( __( 'Wijzigingen', 'dsb-store-manager' ), $plan['changes'], __( 'de rest staat al zo', 'dsb-store-manager' ) );
		if ( 'allow' === $pending['op'] ) {
			self::stat( __( 'Direct te bestellen', 'dsb-store-manager' ), $plan['now_orderable'], __( 'uitverkocht, met levertijd', 'dsb-store-manager' ), $plan['now_orderable'] ? 'warn' : '' );
		}
		echo '</div>';

		if ( 'allow' === $pending['op'] ) {
			if ( $plan['parents_on'] ) {
				echo '<div class="dsb-callout dsb-callout--warn"><p>' . esc_html(
					sprintf(
						/* translators: %d: number of products */
						_n( 'Bij %d product staat pre-order nog uit op productniveau. Dat zet deze actie ook aan; de andere maten van dat product blijven zoals ze zijn.', 'Bij %d producten staat pre-order nog uit op productniveau. Dat zet deze actie ook aan; de andere maten van die producten blijven zoals ze zijn.', count( $plan['parents_on'] ), 'dsb-store-manager' ),
						count( $plan['parents_on'] )
					)
				) . '</p></div>';
			}
			if ( $plan['no_lead'] ) {
				echo '<div class="dsb-callout dsb-callout--bad"><p>' . esc_html(
					sprintf(
						/* translators: %d: number of sizes */
						_n( '%d maat heeft geen levertijd. Die blijft onbestelbaar tot je een levertijd instelt.', '%d maten hebben geen levertijd. Die blijven onbestelbaar tot je een levertijd instelt.', $plan['no_lead'], 'dsb-store-manager' ),
						$plan['no_lead']
					)
				) . '</p></div>';
			}
			if ( $plan['blocked_sale'] ) {
				echo '<div class="dsb-callout"><p>' . esc_html(
					sprintf(
						/* translators: %d: number of sizes */
						_n( '%d maat zit in een sale. De pre-order gaat pas werken als de sale voorbij is.', '%d maten zitten in een sale. De pre-order gaat pas werken als de sale voorbij is.', $plan['blocked_sale'], 'dsb-store-manager' ),
						$plan['blocked_sale']
					)
				) . '</p></div>';
			}
		}

		echo '<ul class="dsb-po-confirm-list">';
		foreach ( array_slice( $items, 0, 20 ) as $item ) {
			$size = $item->is_type( 'variation' ) ? DSB_SM_Preorders::size_of( $item ) : '';
			$name = $item->is_type( 'variation' ) ? get_the_title( $item->get_parent_id() ) : $item->get_name();
			echo '<li><span>' . esc_html( $name ) . '</span>' . ( '' !== $size ? '<span class="dsb-po-confirm-size">' . esc_html( sprintf( /* translators: %s: size */ __( 'maat %s', 'dsb-store-manager' ), $size ) ) . '</span>' : '' ) . '</li>';
		}
		if ( count( $items ) > 20 ) {
			/* translators: %d: number of more sizes */
			echo '<li class="dsb-po-muted">' . esc_html( sprintf( __( 'en nog %d…', 'dsb-store-manager' ), count( $items ) - 20 ) ) . '</li>';
		}
		echo '</ul>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dsb-po-confirm-actions">';
		echo '<input type="hidden" name="action" value="dsb_sm_preorder_bulk_confirm">';
		echo '<input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
		wp_nonce_field( 'dsb_sm_preorder_bulk_confirm' );
		echo '<button type="submit" class="dsb-btn dsb-btn--primary">' . esc_html(
			sprintf(
				/* translators: %d: number of sizes */
				_n( 'Bevestigen voor %d maat', 'Bevestigen voor %d maten', $plan['rows'], 'dsb-store-manager' ),
				$plan['rows']
			)
		) . '</button>';
		echo '<a class="dsb-btn dsb-btn--ghost" href="' . esc_url( $back ) . '">' . esc_html__( 'Annuleren', 'dsb-store-manager' ) . '</a>';
		echo '</form>';
		DSB_SM_UI::card_close();
	}

	private static function stat( string $label, int $value, string $note = '', string $tone = '' ): void {
		printf(
			'<div class="dsb-stat%1$s"><p class="dsb-stat__label">%2$s</p><p class="dsb-stat__value">%3$s</p>%4$s</div>',
			$tone ? ' dsb-stat--' . esc_attr( $tone ) : '',
			esc_html( $label ),
			esc_html( number_format_i18n( $value ) ),
			'' !== $note ? '<p class="dsb-stat__note">' . esc_html( $note ) . '</p>' : ''
		);
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                             */
	/* ------------------------------------------------------------------ */

	public static function handle_settings(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang tot deze actie.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_preorder_settings' );
		$old = DSB_SM_Preorders::settings();
		$new = array( 'max_qty' => dsb_sm_int( isset( $_POST['max_qty'] ) ? sanitize_text_field( wp_unslash( $_POST['max_qty'] ) ) : $old['max_qty'], 0, 99, $old['max_qty'] ) );
		if ( $new !== $old ) {
			update_option( DSB_SM_Preorders::OPTION, $new, false );
			DSB_SM_Log::add(
				'settings',
				sprintf(
					/* translators: 1: old maximum, 2: new maximum */
					__( 'Maximum pre-orders per maat aangepast: %1$s → %2$s', 'dsb-store-manager' ),
					$old['max_qty'] ? (string) $old['max_qty'] : __( 'geen limiet', 'dsb-store-manager' ),
					$new['max_qty'] ? (string) $new['max_qty'] : __( 'geen limiet', 'dsb-store-manager' )
				),
				array(
					'before' => $old,
					'after'  => $new,
				)
			);
			DSB_SM_Preorders::bump_version();
			dsb_sm_storefront_changed( array( 'products' ) );
		}
		DSB_SM_Admin::notice( __( 'Opgeslagen.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Page CSS and JS                                                      */
	/* ------------------------------------------------------------------ */

	private static function inline_css(): void {
		echo '<style>
.dsb-stats--fit { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
.dsb-po-cards { align-items: start; }
@media (max-width: 960px) { .dsb-po-cards { grid-template-columns: minmax(0, 1fr); } }
.dsb-po-callouts { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 12px; margin-bottom: 20px; }
.dsb-po-callouts .dsb-callout p { margin: 0; }
.dsb-po-filters { background: #fff; border: 1px solid var(--dsb-line); border-radius: 12px; padding: 12px 14px; }
.dsb-po-filters .dsb-field { margin: 0; min-width: 150px; flex: 1 1 150px; }
.dsb-po-filters .dsb-field:first-of-type { flex: 2 1 220px; }
.dsb-po-filters__actions { display: flex; gap: 8px; align-items: center; }
.dsb-po-count { margin: 4px 0 10px; color: var(--dsb-muted); font-size: 13px; }
.dsb-po-table td { vertical-align: middle; }
.dsb-po-check { width: 28px; }
.dsb-po-check input { margin: 0; }
.dsb-po-product { min-width: 220px; }
.dsb-po-product__name { display: block; font-weight: 600; color: var(--dsb-ink); text-decoration: none; }
a.dsb-po-product__name:hover { color: var(--dsb-accent); text-decoration: underline; }
.dsb-po-sub { display: block; color: var(--dsb-muted); font-size: 12px; margin-top: 2px; }
.dsb-po-sub--warn { color: var(--dsb-warn); }
.dsb-po-size { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
.dsb-po-muted { color: var(--dsb-muted); }
.dsb-po-sale { color: var(--dsb-accent); font-weight: 600; }
.dsb-po-qty.is-out { color: var(--dsb-bad); font-weight: 600; }
.dsb-po-lead { white-space: nowrap; font-weight: 600; }
.dsb-po-reason { color: var(--dsb-muted); min-width: 220px; max-width: 320px; line-height: 1.45; }
.dsb-po-bulkbar { bottom: 16px; }
.dsb-po-bulkbar .dsb-select { width: auto; min-width: 200px; }
.dsb-po-bulkbar__count { font-weight: 600; min-width: 120px; }
.dsb-po-bulkbar__lead { display: inline-flex; align-items: center; gap: 6px; }
.dsb-po-bulkbar__lead[hidden] { display: none; }
.dsb-po-bulkbar__lead .dsb-input { width: 72px; }
.dsb-po-bulkbar__hint { color: rgba(255,255,255,.66); font-size: 12px; margin-left: auto; }
.dsb-po-bulkbar .dsb-btn[disabled] { opacity: .5; cursor: not-allowed; }
.dsb-po-confirm-stats { margin-top: 4px; }
.dsb-po-confirm-list { margin: 16px 0; padding: 0; list-style: none; border: 1px solid var(--dsb-line); border-radius: 10px; max-height: 360px; overflow: auto; }
.dsb-po-confirm-list li { display: flex; justify-content: space-between; gap: 12px; padding: 8px 12px; margin: 0; border-bottom: 1px solid var(--dsb-line); }
.dsb-po-confirm-list li:last-child { border-bottom: 0; }
.dsb-po-confirm-size { font-weight: 700; white-space: nowrap; }
.dsb-po-confirm-actions { display: flex; gap: 10px; align-items: center; }
.dsb-po-callouts + .dsb-callout, .dsb-card .dsb-callout { margin: 10px 0 0; }
.dsb-card .dsb-callout p { margin: 0; }
.dsb-pager { display: flex; gap: 8px; align-items: center; justify-content: flex-end; margin-top: 12px; }
.dsb-sale-sub { color: var(--dsb-muted); font-size: 12px; }
</style>';
	}

	private static function inline_js(): void {
		?>
<script>
( function () {
	var form = document.querySelector( '[data-dsb-po-form]' );
	if ( ! form ) { return; }
	var count = form.querySelector( '[data-dsb-po-count]' );
	var op = form.querySelector( '[data-dsb-po-op]' );
	var lead = form.querySelector( '[data-dsb-po-lead]' );
	var apply = form.querySelector( '[data-dsb-po-apply]' );
	function update() {
		var n = form.querySelectorAll( 'input[data-dsb-select-item]:checked' ).length;
		count.textContent = n === 0 ? <?php echo wp_json_encode( __( 'Niets geselecteerd', 'dsb-store-manager' ) ); ?> : ( n === 1 ? <?php echo wp_json_encode( __( '1 maat geselecteerd', 'dsb-store-manager' ) ); ?> : <?php echo wp_json_encode( __( '%d maten geselecteerd', 'dsb-store-manager' ) ); ?>.replace( '%d', n ) );
		lead.hidden = op.value !== 'lead';
		apply.disabled = n === 0 || op.value === '';
	}
	form.addEventListener( 'change', function () { window.setTimeout( update, 0 ); } );
	update();
}() );
</script>
		<?php
	}
}

DSB_SM_Admin::register_page( DSB_SM_Preorder_Admin::PAGE, array( 'DSB_SM_Preorder_Admin', 'render' ) );
add_action( 'dsb_sm_loaded', array( 'DSB_SM_Preorder_Admin', 'init' ) );
