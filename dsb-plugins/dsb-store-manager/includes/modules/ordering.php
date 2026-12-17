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
	}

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
		$label = self::label_for( $key, $contexts );
		$pins  = self::for_context( $key );

		DSB_SM_Admin::header(
			/* translators: %s: context name */
			sprintf( __( 'Volgorde · %s', 'dsb-store-manager' ), $label ),
			__( 'Sleep producten in de volgorde die je wilt. Bovenaan staat vooraan in de webshop. Verwijder je alles, dan geldt weer de standaardvolgorde.', 'dsb-store-manager' ),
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

		echo '<form class="dsb-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_order_save">';
		echo '<input type="hidden" name="context" value="' . esc_attr( $key ) . '">';
		wp_nonce_field( 'dsb_sm_order_save' );

		DSB_SM_UI::card_open(
			__( 'Vastgezette producten', 'dsb-store-manager' ),
			__( 'Deze producten staan vooraan, in deze volgorde. Alle andere producten volgen daarna op nieuwste-eerst.', 'dsb-store-manager' )
		);

		if ( $pins ) {
			echo '<div class="dsb-sort dsb-order-pins" data-dsb-sort><ol class="dsb-sort__list" data-dsb-sort-list>';
			foreach ( $pins as $id ) {
				self::pin_item( (int) $id );
			}
			echo '</ol></div>';
		} else {
			echo '<p class="dsb-order-empty">' . esc_html__( 'Nog geen producten vastgezet. Zoek hieronder producten om ze vooraan te zetten.', 'dsb-store-manager' ) . '</p>';
		}
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open(
			__( 'Producten toevoegen', 'dsb-store-manager' ),
			__( 'Zoek op naam en kies één of meer producten. Ze verschijnen onderaan de lijst zodra je opslaat — daarna kun je ze naar boven slepen.', 'dsb-store-manager' )
		);
		dsb_sm_product_search_field( 'add', array(), __( 'Zoek producten om toe te voegen', 'dsb-store-manager' ), true );
		DSB_SM_UI::card_close();

		echo '<div class="dsb-savebar" data-dsb-savebar><span class="dsb-savebar__state" data-dsb-dirty-label>'
			. esc_html__( 'Alles is opgeslagen', 'dsb-store-manager' ) . '</span>';
		echo '<button type="submit" name="reset" value="1" class="dsb-btn dsb-btn--ghost" data-dsb-confirm="' . esc_attr__( 'Weet je zeker dat je de volgorde wilt wissen? De standaardvolgorde komt dan terug.', 'dsb-store-manager' ) . '">'
			. esc_html__( 'Volgorde wissen', 'dsb-store-manager' ) . '</button>';
		echo '<button type="submit" class="dsb-btn dsb-btn--primary">' . esc_html__( 'Volgorde opslaan', 'dsb-store-manager' ) . '</button>';
		echo '</div></form>';
	}

	/** One draggable pinned product. No data-dsb-order input: DOM order is the order. */
	private static function pin_item( int $id ): void {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		$name    = $product ? $product->get_name() : sprintf( __( 'Product #%d (niet gevonden)', 'dsb-store-manager' ), $id );
		$thumb   = '';
		if ( $product ) {
			$img   = $product->get_image_id() ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ) : '';
			$thumb = $img ?: ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'thumbnail' ) : '' );
		}
		$price = $product ? wp_strip_all_tags( $product->get_price_html() ) : '';

		echo '<li class="dsb-sort__item" data-dsb-sort-item>';
		echo '<div class="dsb-sort__bar">';
		echo '<span class="dsb-sort__handle" data-dsb-drag draggable="true" title="' . esc_attr__( 'Sleep om te verplaatsen', 'dsb-store-manager' ) . '" aria-hidden="true">⠿</span>';
		if ( $thumb ) {
			echo '<img class="dsb-sort__thumb" src="' . esc_url( $thumb ) . '" alt="" loading="lazy">';
		}
		echo '<span class="dsb-sort__title">' . esc_html( $name ) . '</span>';
		if ( '' !== $price ) {
			echo '<span class="dsb-sort__meta">' . esc_html( $price ) . '</span>';
		}
		echo '<span class="dsb-sort__tools">';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="up" aria-label="' . esc_attr__( 'Omhoog', 'dsb-store-manager' ) . '">↑</button>';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="down" aria-label="' . esc_attr__( 'Omlaag', 'dsb-store-manager' ) . '">↓</button>';
		echo '<button type="button" class="dsb-icon-btn dsb-icon-btn--danger" data-dsb-remove aria-label="' . esc_attr__( 'Verwijderen', 'dsb-store-manager' ) . '">✕</button>';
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

		$pins = isset( $_POST['pins'] ) && is_array( $_POST['pins'] ) ? array_map( 'absint', wp_unslash( $_POST['pins'] ) ) : array();
		$add  = isset( $_POST['add'] ) && is_array( $_POST['add'] ) ? array_map( 'absint', wp_unslash( $_POST['add'] ) ) : array();

		$final = array();
		foreach ( array_merge( $pins, $add ) as $id ) {
			if ( $id > 0 && ! in_array( $id, $final, true ) && 'product' === get_post_type( $id ) ) {
				$final[] = $id;
			}
		}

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
}

DSB_SM_Ordering::init();
