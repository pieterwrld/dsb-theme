<?php
/**
 * Volgorde — a manual product order per storefront context.
 *
 * A "context" is a page that lists products: a collection, a brand, or a
 * category that appears in the navigation. The owner pins the products that
 * should lead; everything else keeps its default order (newest first) behind
 * them. New products appear at the back until they are pinned.
 *
 * Stored as ONE option, dsb_sm_ordering: a map of "<kind>:<slug>" => [ids].
 * It is deliberately NOT a settings "area" — the keys are dynamic (one per
 * context), which the type-guarded area-merge in DSB_SM_Settings cannot carry
 * (it keeps only keys present in the defaults). So the map lives in its own
 * option and is added to the storefront payload by hand (DSB_SM_Rest::payload).
 *
 * The storefront reads dsb_c('ordering') and, in views/collection.php, lifts
 * the pinned products to the front of the fetched set before it renders. Both
 * the first paint and the default "Aanbevolen" sort honour it, because order
 * there is driven by the product's position in that array.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Ordering {

	public const OPTION = 'dsb_sm_ordering';
	public const PAGE   = 'dsb-sm-ordering';

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
		add_action( 'admin_post_dsb_sm_order_save', array( self::class, 'handle_save' ) );
		add_action( 'wp_ajax_dsb_sm_order_ajax', array( self::class, 'ajax_save' ) );
	}

	/** How many products one context shows in the editor at once. */
	public const MAX_ITEMS = 300;

	/* ------------------------------------------------------------------ */
	/* Storage                                                              */
	/* ------------------------------------------------------------------ */

	/** The whole map: "<kind>:<slug>" => int[] (unique, > 0). */
	public static function map(): array {
		$raw = get_option( self::OPTION, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $key => $ids ) {
			if ( ! is_string( $key ) || '' === self::clean_key( $key ) || ! is_array( $ids ) ) {
				continue;
			}
			$clean = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
			if ( $clean ) {
				$out[ $key ] = $clean;
			}
		}
		return $out;
	}

	/** The pinned product IDs for one context key, in order. */
	public static function for_context( string $key ): array {
		return self::map()[ $key ] ?? array();
	}

	/** Store the order for one context (empty clears it) and tell the storefront. */
	public static function set( string $key, array $ids ): void {
		$key = self::clean_key( $key );
		if ( '' === $key ) {
			return;
		}
		$map   = self::map();
		$clean = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( $clean ) {
			$map[ $key ] = $clean;
		} else {
			unset( $map[ $key ] );
		}
		update_option( self::OPTION, $map, false );
		update_option( DSB_SM_Settings::PREFIX . 'updated_at', time(), false );
		dsb_sm_storefront_changed( array( 'products' ) );
	}

	/** "<kind>:<slug>" with kind limited and slug term-safe, else ''. */
	public static function clean_key( string $raw ): string {
		if ( preg_match( '/^(collection|brand|category):([a-z0-9][a-z0-9_\-]*)$/', $raw, $m ) ) {
			return $m[1] . ':' . $m[2];
		}
		return '';
	}

	/* ------------------------------------------------------------------ */
	/* Resolving a context to its actual products                           */
	/* ------------------------------------------------------------------ */

	/** A collection's definition from config, by slug. */
	private static function collection_def( string $slug ): array {
		foreach ( (array) DSB_SM_Settings::get( 'collections' ) as $col ) {
			if ( is_array( $col ) && ( $col['slug'] ?? '' ) === $slug ) {
				return $col;
			}
		}
		return array();
	}

	/**
	 * Every product id in a context, newest-first — the storefront's own base
	 * order, before pins are applied. Catalogue-hidden products are left out,
	 * so the editor shows what the shop shows.
	 *
	 * @return int[]
	 */
	private static function query_ids( string $kind, string $slug, int $limit ): array {
		if ( '' === $slug ) {
			return array();
		}
		// Match the storefront: exclude products hidden from the catalogue.
		$tax = array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog' ),
				'operator' => 'NOT IN',
			),
		);

		if ( 'brand' === $kind ) {
			$tax[] = array( 'taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => array( $slug ) );
		} elseif ( 'category' === $kind ) {
			$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( $slug ) );
		} elseif ( 'collection' === $kind ) {
			$col  = self::collection_def( $slug );
			$cats = array_values( array_filter( array_map( 'strval', (array) ( $col['categories'] ?? array() ) ), 'strlen' ) );
			$brs  = array_values( array_filter( array_map( 'strval', (array) ( $col['brands'] ?? array() ) ), 'strlen' ) );
			$any  = array( 'relation' => 'OR' );
			if ( $cats ) {
				$any[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cats );
			}
			if ( $brs ) {
				$any[] = array( 'taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => $brs );
			}
			if ( count( $any ) < 2 ) {
				return array();
			}
			$tax[] = $any;
		} else {
			return array();
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'posts_per_page'         => $limit,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'tax_query'              => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			)
		);
		return array_map( 'intval', $query->posts );
	}

	/**
	 * The products to show in the editor, in the exact order the storefront
	 * renders them: pinned first (saved order, pins that still exist), then the
	 * rest newest-first. Mirrors dsb_col_apply_manual_order() in the theme.
	 *
	 * @return array{ids:int[], capped:bool}
	 */
	public static function context_products( string $key ): array {
		list( $kind, $slug ) = array_pad( explode( ':', $key, 2 ), 2, '' );
		$all = self::query_ids( (string) $kind, (string) $slug, self::MAX_ITEMS + 1 );
		$capped = count( $all ) > self::MAX_ITEMS;
		$all    = array_slice( $all, 0, self::MAX_ITEMS );

		$have  = array_flip( $all );
		$front = array();
		foreach ( self::for_context( $key ) as $pid ) {
			if ( isset( $have[ $pid ] ) && ! in_array( $pid, $front, true ) ) {
				$front[] = $pid;
			}
		}
		$frontHave = array_flip( $front );
		$tail      = array();
		foreach ( $all as $pid ) {
			if ( ! isset( $frontHave[ $pid ] ) ) {
				$tail[] = $pid;
			}
		}
		return array( 'ids' => array_merge( $front, $tail ), 'capped' => $capped );
	}

	/* ------------------------------------------------------------------ */
	/* The contexts the owner can order                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * Grouped, pickable contexts.
	 *
	 * @return array<string, array{label:string, hint:string, items: array<string,string>}>
	 */
	public static function contexts(): array {
		$groups = array();

		$cols = array();
		foreach ( DSB_SM_UI::collection_options() as $slug => $title ) {
			$cols[ 'collection:' . $slug ] = (string) $title;
		}
		if ( $cols ) {
			$groups['collection'] = array(
				'label' => __( 'Collecties', 'dsb-store-manager' ),
				'hint'  => __( 'De collecties uit het navigatiemenu.', 'dsb-store-manager' ),
				'items' => $cols,
			);
		}

		$brands = array();
		$terms  = get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => true,
				'orderby'    => 'name',
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$brands[ 'brand:' . $term->slug ] = html_entity_decode( $term->name ) . ' (' . (int) $term->count . ')';
			}
		}
		if ( $brands ) {
			$groups['brand'] = array(
				'label' => __( 'Merken', 'dsb-store-manager' ),
				'hint'  => __( 'Elke merkpagina.', 'dsb-store-manager' ),
				'items' => $brands,
			);
		}

		$cats = array();
		foreach ( self::nav_category_slugs() as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term instanceof WP_Term ) {
				$cats[ 'category:' . $slug ] = html_entity_decode( $term->name ) . ' (' . (int) $term->count . ')';
			}
		}
		if ( $cats ) {
			$groups['category'] = array(
				'label' => __( 'Categorieën', 'dsb-store-manager' ),
				'hint'  => __( 'De categorieën die in het navigatiemenu staan.', 'dsb-store-manager' ),
				'items' => $cats,
			);
		}

		return $groups;
	}

	/** Category slugs referenced by the navigation (top level and children). */
	private static function nav_category_slugs(): array {
		$nav   = DSB_SM_Settings::get( 'navigation' );
		$menus = is_array( $nav['menus'] ?? null ) ? $nav['menus'] : array();
		$slugs = array();
		$pick  = static function ( $node ) use ( &$slugs ): void {
			$link = is_array( $node['link'] ?? null ) ? $node['link'] : array();
			if ( 'category' === ( $link['type'] ?? '' ) && ! empty( $link['value'] ) ) {
				$slugs[] = sanitize_title( (string) $link['value'] );
			}
		};
		foreach ( $menus as $items ) {
			foreach ( (array) $items as $item ) {
				$pick( $item );
				foreach ( (array) ( $item['children'] ?? array() ) as $child ) {
					$pick( $child );
				}
			}
		}
		return array_values( array_unique( array_filter( $slugs ) ) );
	}

	/** Is this key one we actually offer right now? */
	private static function offered( string $key, array $contexts ): bool {
		foreach ( $contexts as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return true;
			}
		}
		return false;
	}

	/** The owner-facing label of a context key, or the key itself. */
	private static function label_for( string $key, array $contexts ): string {
		foreach ( $contexts as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return $group['items'][ $key ];
			}
		}
		return $key;
	}

	/** The storefront URL for a context, so the owner can preview it. */
	private static function storefront_url( string $key ): string {
		list( $kind, $slug ) = array_pad( explode( ':', $key, 2 ), 2, '' );
		if ( 'collection' === $kind ) {
			return home_url( '/collectie/' . $slug . '/' );
		}
		$taxonomy = 'brand' === $kind ? 'product_brand' : 'product_cat';
		$link     = get_term_link( $slug, $taxonomy );
		if ( ! is_wp_error( $link ) && is_string( $link ) ) {
			return $link;
		}
		return home_url( ( 'brand' === $kind ? '/merk/' : '/product-category/' ) . $slug . '/' );
	}

	/* ------------------------------------------------------------------ */
	/* Rendering                                                            */
	/* ------------------------------------------------------------------ */

	public static function render(): void {
		$contexts = self::contexts();
		$key      = isset( $_GET['context'] ) ? self::clean_key( sanitize_text_field( wp_unslash( $_GET['context'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $key || ! self::offered( $key, $contexts ) ) {
			self::render_picker( $contexts );
			return;
		}
		self::render_editor( $key, $contexts );
	}

	private static function render_picker( array $contexts ): void {
		DSB_SM_Admin::header(
			__( 'Volgorde', 'dsb-store-manager' ),
			__( 'Kies een collectie, merk of categorie en bepaal zelf welke producten vooraan staan. De rest volgt automatisch op nieuwste-eerst.', 'dsb-store-manager' )
		);

		if ( ! $contexts ) {
			DSB_SM_UI::empty_state(
				__( 'Nog niets om te ordenen', 'dsb-store-manager' ),
				__( 'Zodra er collecties, merken of categorieën zijn, kun je hier hun volgorde bepalen.', 'dsb-store-manager' )
			);
			return;
		}

		$map = self::map();
		foreach ( $contexts as $group ) {
			DSB_SM_UI::card_open( $group['label'], $group['hint'] );
			echo '<div class="dsb-order-grid">';
			foreach ( $group['items'] as $key => $label ) {
				$count = isset( $map[ $key ] ) ? count( $map[ $key ] ) : 0;
				$badge = $count > 0
					? DSB_SM_UI::badge(
						/* translators: %d: number of pinned products */
						sprintf( _n( '%d vastgezet', '%d vastgezet', $count, 'dsb-store-manager' ), $count ),
						'accent'
					)
					: '<span class="dsb-order-card__empty">' . esc_html__( 'Standaardvolgorde', 'dsb-store-manager' ) . '</span>';
				printf(
					'<a class="dsb-order-card" href="%1$s"><span class="dsb-order-card__name">%2$s</span>%3$s<span class="dsb-order-card__go" aria-hidden="true">&rarr;</span></a>',
					esc_url( add_query_arg( 'context', $key, DSB_SM_Admin::url( self::PAGE ) ) ),
					esc_html( $label ),
					$badge // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge()/known markup.
				);
			}
			echo '</div>';
			DSB_SM_UI::card_close();
		}
	}

	private static function render_editor( string $key, array $contexts ): void {
		$label   = self::label_for( $key, $contexts );
		$resolved = self::context_products( $key );
		$ids     = $resolved['ids'];
		$total   = count( $ids );

		DSB_SM_Admin::header(
			/* translators: %s: context name */
			sprintf( __( 'Volgorde · %s', 'dsb-store-manager' ), $label ),
			__( 'Sleep de producten in de volgorde die je wilt, of gebruik de pijlen. Bovenaan staat vooraan in de webshop. Klik op "Volgorde opslaan" — de webshop toont het meteen.', 'dsb-store-manager' ),
			array(
				array(
					'label' => __( '← Terug naar overzicht', 'dsb-store-manager' ),
					'url'   => DSB_SM_Admin::url( self::PAGE ),
				),
				array(
					'label'   => __( 'Bekijk in webshop ↗', 'dsb-store-manager' ),
					'url'     => self::storefront_url( $key ),
					'primary' => false,
				),
			)
		);

		if ( ! $total ) {
			DSB_SM_UI::empty_state(
				__( 'Geen producten gevonden', 'dsb-store-manager' ),
				__( 'In deze collectie, dit merk of deze categorie staan nog geen zichtbare producten.', 'dsb-store-manager' )
			);
			return;
		}

		echo '<form class="dsb-form dsb-order-editor" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form data-dsb-order-form data-context="' . esc_attr( $key ) . '">';
		echo '<input type="hidden" name="action" value="dsb_sm_order_save">';
		echo '<input type="hidden" name="context" value="' . esc_attr( $key ) . '">';
		wp_nonce_field( 'dsb_sm_order_save' );

		DSB_SM_UI::card_open(
			__( 'Producten in deze volgorde', 'dsb-store-manager' ),
			__( 'Deze lijst is de volgorde in de webshop. Zoek met het filter, sleep met ⠿ of gebruik ↑ ⤒ ↓. Nieuwe producten verschijnen vanzelf onderaan tot je ze verplaatst.', 'dsb-store-manager' )
		);

		if ( ! empty( $resolved['capped'] ) ) {
			echo '<p class="dsb-order-note">' . esc_html(
				sprintf(
					/* translators: %d: maximum number of products shown */
					__( 'Alleen de eerste %d producten zijn hier te ordenen; de rest volgt automatisch op nieuwste-eerst.', 'dsb-store-manager' ),
					self::MAX_ITEMS
				)
			) . '</p>';
		}

		echo '<div class="dsb-order-toolbar">';
		echo '<input type="search" class="dsb-order-filter" data-dsb-filter placeholder="' . esc_attr__( 'Filter op productnaam…', 'dsb-store-manager' ) . '" aria-label="' . esc_attr__( 'Filter op productnaam', 'dsb-store-manager' ) . '">';
		echo '<span class="dsb-order-count">' . esc_html( sprintf( _n( '%d product', '%d producten', $total, 'dsb-store-manager' ), $total ) ) . '</span>';
		echo '</div>';

		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $ids, false, true ); // fewer queries for a large category
		}

		echo '<div class="dsb-sort dsb-order-list" data-dsb-sort data-dsb-filter-scope><ol class="dsb-sort__list" data-dsb-sort-list>';
		$pos = 0;
		foreach ( $ids as $id ) {
			self::pin_item( (int) $id, ++$pos );
		}
		echo '</ol></div>';
		DSB_SM_UI::card_close();

		echo '<div class="dsb-savebar" data-dsb-savebar><span class="dsb-savebar__state" data-dsb-dirty-label>'
			. esc_html__( 'Alles is opgeslagen', 'dsb-store-manager' ) . '</span>';
		echo '<button type="button" name="reset" value="1" class="dsb-btn dsb-btn--ghost" data-dsb-order-reset data-dsb-confirm="' . esc_attr__( 'Weet je zeker dat je de volgorde wilt wissen? De standaardvolgorde (nieuwste eerst) komt dan terug.', 'dsb-store-manager' ) . '">'
			. esc_html__( 'Standaardvolgorde herstellen', 'dsb-store-manager' ) . '</button>';
		echo '<button type="submit" class="dsb-btn dsb-btn--primary" data-dsb-order-save>' . esc_html__( 'Volgorde opslaan', 'dsb-store-manager' ) . '</button>';
		echo '</div></form>';
	}

	/** One draggable product row. DOM order of the pins[] inputs is the order. */
	private static function pin_item( int $id, int $pos = 0 ): void {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		$name    = $product ? $product->get_name() : sprintf( __( 'Product #%d (niet gevonden)', 'dsb-store-manager' ), $id );
		$thumb   = '';
		if ( $product ) {
			$img   = $product->get_image_id() ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ) : '';
			$thumb = $img ?: ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'thumbnail' ) : '' );
		}
		$price   = $product ? wp_strip_all_tags( $product->get_price_html() ) : '';
		$in_stock = $product ? $product->is_in_stock() : true;

		echo '<li class="dsb-sort__item" data-dsb-sort-item data-dsb-filter-item>';
		echo '<div class="dsb-sort__bar">';
		echo '<span class="dsb-sort__handle" data-dsb-drag draggable="true" title="' . esc_attr__( 'Sleep om te verplaatsen', 'dsb-store-manager' ) . '" aria-hidden="true">⠿</span>';
		echo '<span class="dsb-order-pos" aria-hidden="true">' . (int) $pos . '</span>';
		if ( $thumb ) {
			echo '<img class="dsb-sort__thumb" src="' . esc_url( $thumb ) . '" alt="" loading="lazy">';
		}
		echo '<span class="dsb-sort__title">' . esc_html( $name ) . '</span>';
		if ( '' !== $price ) {
			echo '<span class="dsb-sort__meta">' . esc_html( $price ) . '</span>';
		}
		if ( ! $in_stock ) {
			echo '<span class="dsb-sort__tag">' . esc_html__( 'Uitverkocht', 'dsb-store-manager' ) . '</span>';
		}
		echo '<span class="dsb-sort__tools">';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="top" aria-label="' . esc_attr__( 'Naar boven', 'dsb-store-manager' ) . '" title="' . esc_attr__( 'Zet vooraan', 'dsb-store-manager' ) . '">⤒</button>';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="up" aria-label="' . esc_attr__( 'Omhoog', 'dsb-store-manager' ) . '">↑</button>';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="down" aria-label="' . esc_attr__( 'Omlaag', 'dsb-store-manager' ) . '">↓</button>';
		echo '</span></div>';
		echo '<input type="hidden" name="pins[]" value="' . (int) $id . '">';
		echo '</li>';
	}

	/* ------------------------------------------------------------------ */
	/* Saving                                                               */
	/* ------------------------------------------------------------------ */

	public static function handle_save(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang om dit op te slaan.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_order_save' );

		$contexts = self::contexts();
		$key      = isset( $_POST['context'] ) ? self::clean_key( sanitize_text_field( wp_unslash( $_POST['context'] ) ) ) : '';

		if ( '' === $key || ! self::offered( $key, $contexts ) ) {
			DSB_SM_Admin::notice( __( 'Onbekende context. Er is niets opgeslagen.', 'dsb-store-manager' ), 'error' );
			wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
			exit;
		}

		$back = add_query_arg( 'context', $key, DSB_SM_Admin::url( self::PAGE ) );

		if ( isset( $_POST['reset'] ) ) {
			self::set( $key, array() );
			DSB_SM_Log::add( 'ordering', sprintf( __( 'Volgorde gewist: %s', 'dsb-store-manager' ), self::label_for( $key, $contexts ) ), array( 'context' => $key ) );
			DSB_SM_Admin::notice( __( 'De standaardvolgorde is hersteld.', 'dsb-store-manager' ), 'success' );
			wp_safe_redirect( $back );
			exit;
		}

		$pins  = isset( $_POST['pins'] ) && is_array( $_POST['pins'] ) ? wp_unslash( $_POST['pins'] ) : array();
		$add   = isset( $_POST['add'] ) && is_array( $_POST['add'] ) ? wp_unslash( $_POST['add'] ) : array();
		$final = self::validate_products( array_merge( (array) $pins, (array) $add ) );

		self::set( $key, $final );
		DSB_SM_Log::add(
			'ordering',
			/* translators: 1: context name, 2: number of pinned products */
			sprintf( __( 'Volgorde bijgewerkt: %1$s (%2$d vastgezet)', 'dsb-store-manager' ), self::label_for( $key, $contexts ), count( $final ) ),
			array( 'context' => $key, 'count' => count( $final ) )
		);
		DSB_SM_Admin::notice( __( 'Volgorde opgeslagen. De webshop laat het zien zodra hij is bijgewerkt.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Live save from the editor (fetch, no reload). Shares all validation with
	 * handle_save(); returns JSON the admin.js shows inline.
	 */
	public static function ajax_save(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'Je hebt geen toegang om dit op te slaan.', 'dsb-store-manager' ) ), 403 );
		}
		if ( ! check_ajax_referer( 'wp_rest', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Beveiligingscontrole mislukt. Ververs de pagina en probeer opnieuw.', 'dsb-store-manager' ) ), 400 );
		}

		$contexts = self::contexts();
		$key      = isset( $_POST['context'] ) ? self::clean_key( sanitize_text_field( wp_unslash( $_POST['context'] ) ) ) : '';
		if ( '' === $key || ! self::offered( $key, $contexts ) ) {
			wp_send_json_error( array( 'message' => __( 'Onbekende context.', 'dsb-store-manager' ) ), 400 );
		}

		if ( ! empty( $_POST['reset'] ) ) {
			self::set( $key, array() );
			DSB_SM_Log::add( 'ordering', sprintf( __( 'Volgorde gewist: %s', 'dsb-store-manager' ), self::label_for( $key, $contexts ) ), array( 'context' => $key ) );
			wp_send_json_success( array( 'count' => 0, 'message' => __( 'Standaardvolgorde hersteld. De webshop is bijgewerkt.', 'dsb-store-manager' ) ) );
		}

		$pins  = isset( $_POST['pins'] ) && is_array( $_POST['pins'] ) ? wp_unslash( $_POST['pins'] ) : array();
		$final = self::validate_products( (array) $pins );
		self::set( $key, $final );
		DSB_SM_Log::add(
			'ordering',
			/* translators: 1: context name, 2: number of products */
			sprintf( __( 'Volgorde bijgewerkt: %1$s (%2$d producten)', 'dsb-store-manager' ), self::label_for( $key, $contexts ), count( $final ) ),
			array( 'context' => $key, 'count' => count( $final ) )
		);
		wp_send_json_success(
			array(
				'count'   => count( $final ),
				'message' => __( 'Volgorde opgeslagen. De webshop is bijgewerkt.', 'dsb-store-manager' ),
			)
		);
	}

	/**
	 * Keep only real, published products, de-duplicated, in the given order.
	 * One query for the whole set, so a 300-item save stays cheap.
	 *
	 * @param array $raw Mixed ids from the request.
	 * @return int[]
	 */
	private static function validate_products( array $raw ): array {
		$raw = array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );
		if ( ! $raw ) {
			return array();
		}
		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'post__in'               => $raw,
				'fields'                 => 'ids',
				'posts_per_page'         => count( $raw ),
				'orderby'                => 'post__in',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$valid = array_flip( array_map( 'intval', $query->posts ) );
		$out   = array();
		foreach ( $raw as $id ) {
			if ( isset( $valid[ $id ] ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}
}

DSB_SM_Ordering::init();
