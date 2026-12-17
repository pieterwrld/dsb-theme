<?php
/**
 * Navigation — the announcement bar, the site header with its mobile drawer,
 * and the footer: the PHP side of src/components/{AnnouncementBar,Header,
 * Footer}.tsx and src/lib/nav-data.ts.
 *
 * dsb_nav_model() is buildNav(): the configured menus resolved into plain data
 * the templates in parts/ print — hrefs from the config helpers, thumbnails
 * borrowed from the catalogue, brands from the brand taxonomy. Resolving it
 * costs a catalogue read per distinct thumbnail, so the whole model is cached
 * in a transient under dsb_cache_version(), which every product, stock, term
 * and settings change bumps.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * The menu model (buildNav)
 * --------------------------------------------------------------------- */

/**
 * The navigation, resolved:
 *   switch   bool    the Heren | Dames switch is shown
 *   default  string  the department shown first
 *   genders  list of ['id', 'label']
 *   menus    gender id => list of ['kind' ('link'|'brands'), 'label', 'href',
 *            'highlight', 'children' => list of ['label', 'href', 'image']]
 *   brands   list of ['name', 'slug', 'href', 'image', 'featured', 'count'],
 *            the featured ones first, in the owner's order.
 */
function dsb_nav_model(): array {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	// The hrefs depend on the configuration, the site URL and the catalogue
	// mode as well as on the catalogue, so all of them are in the key (with
	// the model's own revision, so a theme update never serves an old shape).
	$key = 'dsb_nav_' . dsb_cache_version() . '_' . md5(
		(string) wp_json_encode(
			array(
				3,
				dsb_c( 'navigation', array() ),
				dsb_c( 'collections', array() ),
				home_url( '/' ),
				dsb_is_remote(),
			)
		)
	);
	$hit = get_transient( $key );
	if ( is_array( $hit ) && isset( $hit['menus'], $hit['brands'] ) ) {
		return $memo = $hit;
	}
	$model = dsb_nav_build( $complete );
	// A model built while the catalogue could not be read is kept briefly, so
	// the thumbnails and brands come back as soon as the shop answers again.
	set_transient( $key, $model, $complete ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $memo = $model;
}

/** @param bool|null $complete Set to false when part of the catalogue could not be read. */
function dsb_nav_build( ?bool &$complete = null ): array {
	$complete = true;
	$nav      = (array) dsb_c( 'navigation', array() );

	$genders = array();
	foreach ( (array) ( $nav['genders'] ?? array() ) as $g ) {
		$id = (string) ( $g['id'] ?? '' );
		if ( '' !== $id ) {
			$genders[] = array(
				'id'    => $id,
				'label' => (string) ( $g['label'] ?? $id ),
			);
		}
	}
	$default = (string) ( $nav['default_gender'] ?? '' );
	$ids     = ! empty( $nav['gender_switch'] ) && count( $genders ) > 1 ? array_column( $genders, 'id' ) : array( $default );

	// One catalogue read per distinct target and context, shared by every menu.
	$thumbs = array();
	$thumb  = static function ( $link, ?string $gender = null, array $within = array() ) use ( &$thumbs, &$complete ): ?string {
		$link = is_array( $link ) ? $link : array();
		$k    = (string) wp_json_encode( array( $link['type'] ?? '', $link['value'] ?? '', $gender, $within ) );
		if ( ! array_key_exists( $k, $thumbs ) ) {
			list( $url, $ok ) = dsb_nav_link_thumb( $link, $gender, $within );
			$thumbs[ $k ]     = $url;
			$complete         = $complete && $ok;
		}
		return $thumbs[ $k ];
	};

	// Each department's shoes: its first category (men-shoes, women-shoes).
	$shoes = array();
	foreach ( (array) ( $nav['genders'] ?? array() ) as $g ) {
		$cats = array_values( array_filter( array_map( 'strval', (array) ( $g['categories'] ?? array() ) ), 'strlen' ) );
		if ( '' !== (string) ( $g['id'] ?? '' ) && $cats ) {
			$shoes[ (string) $g['id'] ] = array(
				'shoes' => $cats[0],
				'all'   => $cats,
			);
		}
	}

	/* Brands: every brand term with products, minus the hidden ones. */
	$terms = array();
	foreach ( dsb_brand_terms() as $b ) {
		if ( is_array( $b ) && is_string( $b['slug'] ?? null ) && '' !== $b['slug'] && (int) ( $b['count'] ?? 0 ) > 0 ) {
			$terms[] = $b;
		}
	}
	if ( ! $terms ) {
		$complete = false;
	}
	$hidden   = array_flip( array_map( 'strval', (array) ( $nav['brands']['hidden'] ?? array() ) ) );
	$slugs    = array_map( 'strval', array_column( $terms, 'slug' ) );
	$featured = array_values(
		array_filter(
			array_map( 'strval', (array) ( $nav['brands']['featured'] ?? array() ) ),
			static fn( $s ) => in_array( $s, $slugs, true ) && ! isset( $hidden[ $s ] )
		)
	);
	// The plugin stores {brand, image}; {slug, image} is accepted as well.
	$images = array();
	foreach ( (array) ( $nav['brands']['images'] ?? array() ) as $x ) {
		if ( ! is_array( $x ) ) {
			continue;
		}
		$slug = (string) ( $x['brand'] ?? ( $x['slug'] ?? '' ) );
		if ( '' !== $slug && dsb_has_image( $x['image'] ?? null ) ) {
			$images[ $slug ] = dsb_asset_url( (string) $x['image']['url'] );
		}
	}

	$brands = array();
	foreach ( $terms as $b ) {
		$slug = (string) $b['slug'];
		if ( isset( $hidden[ $slug ] ) ) {
			continue;
		}
		$is_featured = in_array( $slug, $featured, true );
		// A featured brand's tile shows a shoe of the department being
		// browsed: a men's shoe under Heren, a women's shoe under Dames, else
		// any shoe of the brand, else the brand's first product.
		$per = array();
		foreach ( $ids as $gid ) {
			if ( isset( $images[ $slug ] ) ) {
				$per[ $gid ] = $images[ $slug ];
			} elseif ( $is_featured ) {
				$per[ $gid ] = $thumb(
					array(
						'type'  => 'brand',
						'value' => $slug,
					),
					null,
					array(
						array( $shoes[ $gid ]['shoes'] ?? '' ),
						array_column( $shoes, 'shoes' ),
						$shoes[ $gid ]['all'] ?? array(),
					)
				);
			} else {
				$per[ $gid ] = null;
			}
		}
		$brands[] = array(
			'name'     => dsb_decode( (string) ( $b['name'] ?? $slug ) ),
			'slug'     => $slug,
			'href'     => dsb_brand_url( $slug ),
			'featured' => $is_featured,
			'count'    => (int) $b['count'],
			'images'   => $per,
			'image'    => $per[ $default ] ?? ( $per ? reset( $per ) : null ),
		);
	}
	usort(
		$brands,
		static function ( $a, $b ) use ( $featured ) {
			$fa = array_search( $a['slug'], $featured, true );
			$fb = array_search( $b['slug'], $featured, true );
			if ( false !== $fa || false !== $fb ) {
				return ( false === $fa ? 99 : $fa ) <=> ( false === $fb ? 99 : $fb );
			}
			return dsb_nav_compare( $a['name'], $b['name'] );
		}
	);

	/* Menus: per department, its own items followed by the common ones. */
	$menus  = array();
	$common = (array) ( $nav['menus']['common'] ?? array() );
	foreach ( $ids as $id ) {
		$out = array();
		foreach ( array_merge( (array) ( $nav['menus'][ $id ] ?? array() ), $common ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$link = $item['link'] ?? null;
			$href = dsb_link_href( $link, ! empty( $item['gender_filter'] ) ? $id : null );
			if ( ! $href ) {
				continue;
			}
			// Under a category ("Sneakers") a child shows a product of that
			// category too: Chanel under Dames > Sneakers is a women's shoe.
			$parent = is_array( $link ) && 'category' === ( $link['type'] ?? '' ) ? (string) ( $link['value'] ?? '' ) : '';
			$children = array();
			foreach ( (array) ( $item['children'] ?? array() ) as $c ) {
				if ( ! is_array( $c ) ) {
					continue;
				}
				$ch = dsb_link_href( $c['link'] ?? null, ! empty( $c['gender_filter'] ) ? $id : null );
				if ( $ch ) {
					$same = is_array( $c['link'] ?? null ) && 'category' === ( $c['link']['type'] ?? '' ) && $parent === (string) ( $c['link']['value'] ?? '' );
					// An explicit image on the child (the owner's choice) wins over
					// the catalogue thumbnail borrowed from the page behind the link.
					$own_img    = dsb_has_image( $c['image'] ?? null ) ? dsb_asset_url( (string) $c['image']['url'] ) : null;
					$children[] = array(
						'label' => (string) ( $c['label'] ?? '' ),
						'href'  => $ch,
						'image' => $own_img ?? $thumb( $c['link'] ?? null, ! empty( $c['gender_filter'] ) ? $id : null, '' !== $parent && ! $same ? array( array( $parent ) ) : array() ),
					);
				}
			}
			$out[] = array(
				'kind'      => 'brands' === ( is_array( $link ) ? ( $link['type'] ?? '' ) : '' ) ? 'brands' : 'link',
				'label'     => (string) ( $item['label'] ?? '' ),
				'href'      => $href,
				'highlight' => ! empty( $item['highlight'] ),
				'children'  => $children,
			);
		}
		$menus[ $id ] = $out;
	}

	return array(
		'switch'  => count( $ids ) > 1,
		'default' => in_array( $default, $ids, true ) ? $default : (string) $ids[0],
		'genders' => array_values( array_filter( $genders, static fn( $g ) => in_array( $g['id'], $ids, true ) ) ),
		'menus'   => $menus,
		'brands'  => $brands,
	);
}

/**
 * A menu tile's photo for a configured link: the term's own image when it has
 * one, otherwise the photo dsb_link_cover() picks — the first product the
 * page behind the link shows, in the department and category the tile sits
 * in. Thumbnail size: these are small menu tiles.
 *
 * @return array{0: ?string, 1: bool} The URL (or null) and whether the
 *                                    catalogue could be read.
 */
function dsb_nav_link_thumb( array $link, ?string $gender = null, array $within = array() ): array {
	$type  = (string) ( $link['type'] ?? '' );
	$value = (string) ( $link['value'] ?? '' );
	if ( '' === $value ) {
		return array( null, true );
	}
	if ( 'category' === $type ) {
		$own = dsb_nav_term_image( dsb_category_by_slug( $value ) );
		if ( $own ) {
			return array( $own, true );
		}
	} elseif ( 'brand' === $type ) {
		foreach ( dsb_brand_terms() as $t ) {
			if ( ( $t['slug'] ?? '' ) === $value ) {
				$own = dsb_nav_term_image( $t );
				if ( $own ) {
					return array( $own, true );
				}
				break;
			}
		}
	}
	list( $img, $ok ) = dsb_link_cover( $link, $gender, $within );
	return array( $img ? (string) $img['thumb'] : null, $ok );
}

/** A Store API term's own image (thumbnail size), or null. */
function dsb_nav_term_image( $term ): ?string {
	$img = is_array( $term ) ? ( $term['image'] ?? null ) : null;
	if ( ! is_array( $img ) ) {
		return null;
	}
	$url = (string) ( ( $img['thumbnail'] ?? '' ) ?: ( $img['src'] ?? '' ) );
	return '' !== $url ? $url : null;
}

/** Names in Dutch order, accents ignored first (localeCompare(…, "nl")). */
function dsb_nav_compare( string $a, string $b ): int {
	static $collator = null;
	if ( null === $collator ) {
		$collator = class_exists( 'Collator' ) ? new Collator( 'nl_NL' ) : false;
	}
	if ( $collator ) {
		$r = $collator->compare( $a, $b );
		if ( false !== $r ) {
			return $r;
		}
	}
	return strcmp( strtolower( remove_accents( $a ) ), strtolower( remove_accents( $b ) ) ) ?: strcmp( $a, $b );
}

/** Every brand, A–Z (the "Alle merken" lists). */
function dsb_nav_brands_az( array $nav ): array {
	$list = $nav['brands'];
	usort( $list, static fn( $a, $b ) => dsb_nav_compare( $a['name'], $b['name'] ) );
	return $list;
}

/** The owner's featured brands, at most six, in their order. */
function dsb_nav_featured_brands( array $nav ): array {
	return array_slice( array_values( array_filter( $nav['brands'], static fn( $b ) => $b['featured'] ) ), 0, 6 );
}

/**
 * The department the header opens on. A collection URL that carries ?g= wins
 * (a shared link opens the department it was shared from); header.js then
 * applies the visitor's remembered choice.
 */
function dsb_nav_initial_gender( array $nav ): string {
	$g = $nav['switch'] ? dsb_current_gender() : null;
	return $g && isset( $nav['menus'][ $g ] ) ? $g : (string) $nav['default'];
}

/* ------------------------------------------------------------------------
 * Links the chrome needs
 * --------------------------------------------------------------------- */

/**
 * The search icon opens the whole catalogue (/collectie/alle-producten on the
 * storefront): that category where the shop has it, else WooCommerce's shop.
 */
function dsb_nav_search_href(): string {
	$all = array(
		'type'  => 'category',
		'value' => 'alle-producten',
	);
	if ( ! dsb_category_by_slug( 'alle-producten' ) && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
		return (string) get_permalink( wc_get_page_id( 'shop' ) );
	}
	return (string) dsb_link_href( $all );
}

/**
 * GET dsb-theme/v1/search?q=<term>: live product search for the header search
 * overlay (parts/search-overlay.php, assets/js/search.js). Returns the matches
 * as the same cards the collection grid uses, so a result reads exactly like a
 * product anywhere else — sale badge, price (incl. the pre-order fallback) and
 * sold-out state included. Matches are shown whatever their stock, so a model
 * someone searches is never hidden; the card states its own status. Public
 * product data only, cached per catalogue version like every read.
 */
function dsb_nav_search_rest( WP_REST_Request $request ) {
	$q = trim( (string) $request['q'] );
	if ( mb_strlen( $q ) < 2 ) {
		return new WP_REST_Response(
			array(
				'q'     => $q,
				'cards' => array(),
			)
		);
	}
	// No 'orderby': the Store API's enum has no 'relevance', and with a search
	// term it already returns the closest matches first.
	$products = dsb_products(
		array(
			'search'   => $q,
			'per_page' => 12,
		)
	);
	$products = array_values( array_filter( $products, static fn( $p ) => ! empty( $p['images'][0]['src'] ) ) );
	$response = new WP_REST_Response(
		array(
			'q'     => $q,
			'cards' => array_map( 'dsb_product_card_html', $products ),
		)
	);
	$response->header( 'Cache-Control', 'public, max-age=120' );
	return $response;
}
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'dsb-theme/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => 'dsb_nav_search_rest',
				'permission_callback' => '__return_true',
				'args'                => array(
					'q' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}
);

/** WooCommerce's own account page; the configured URL without WooCommerce. */
function dsb_nav_account_href(): string {
	if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'myaccount' ) > 0 ) {
		return (string) get_permalink( wc_get_page_id( 'myaccount' ) );
	}
	return (string) dsb_c( 'pages.account', '' );
}

/**
 * Items in the visitor's cart, for the header's first paint; cart.js keeps
 * the count current from then on.
 */
function dsb_nav_cart_count(): int {
	if ( function_exists( 'WC' ) && WC() && isset( WC()->cart ) && WC()->cart ) {
		return max( 0, (int) WC()->cart->get_cart_contents_count() );
	}
	return 0;
}

/** "Winkelwagen openen, 2 artikelen". */
function dsb_nav_cart_label( int $count ): string {
	return $count > 0 ? sprintf( 'Winkelwagen openen, %d artikel%s', $count, 1 === $count ? '' : 'en' ) : 'Winkelwagen openen';
}

/** The footer's link columns (Footer.tsx's COLUMNS), every href from the config helpers. */
function dsb_nav_footer_columns(): array {
	$category   = static fn( string $slug ): string => (string) dsb_link_href(
		array(
			'type'  => 'category',
			'value' => $slug,
		)
	);
	$collection = static fn( string $slug ): string => (string) ( dsb_link_href(
		array(
			'type'  => 'collection',
			'value' => $slug,
		)
	) ?? home_url( '/' ) );
	$page       = static fn( string $key ): string => (string) dsb_c( 'pages.' . $key, '' );

	return array(
		array(
			'title' => 'Shop',
			'links' => array(
				array( 'Nieuw binnen', $category( 'nieuw' ) ),
				array( 'Bestsellers', $category( 'bestsellers' ) ),
				array( 'Sneakers heren', $category( 'men-shoes' ) ),
				array( 'Sneakers dames', $category( 'women-shoes' ) ),
				array( 'Kleding', $collection( 'kleding' ) ),
				array( 'Accessoires', $collection( 'accessoires' ) ),
				array( 'Alle merken', dsb_brands_url() ),
				array( 'Sale', $category( 'sale' ) ),
			),
		),
		array(
			'title' => 'Klantenservice',
			'links' => array(
				array( 'Verzending', $page( 'shipping' ) ),
				array( 'Ruilen & retourneren', $page( 'returns' ) ),
				array( 'Bestelling volgen', home_url( '/#faq-volgen' ) ),
				array( 'Veelgestelde vragen', home_url( '/#faq' ) ),
				array( 'Contact', $page( 'contact' ) ),
			),
		),
		array(
			'title' => 'Over ons',
			'links' => array(
				array( 'Ons verhaal', $page( 'about' ) ),
				array( 'Algemene voorwaarden', $page( 'terms' ) ),
				array( 'Privacybeleid', $page( 'privacy' ) ),
			),
		),
	);
}

/**
 * The Mailchimp for WP form the footer's newsletter strip posts to, or 0 when
 * there is none: then the strip is left out instead of showing a form with no
 * list behind it. The shop's old footer posted to MC4WP as well, so sign-ups
 * keep reaching the same list after the theme switch. By default the oldest
 * published form; the dsb_newsletter_form_id filter picks another.
 */
function dsb_newsletter_form_id(): int {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$id = 0;
	if ( ! function_exists( 'mc4wp_get_form' ) || ! function_exists( 'mc4wp_get_forms' ) ) {
		return $id;
	}
	$wanted = (int) apply_filters( 'dsb_newsletter_form_id', 0 );
	try {
		if ( $wanted <= 0 ) {
			$forms  = mc4wp_get_forms(
				array(
					'posts_per_page' => 1,
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);
			$wanted = $forms ? (int) $forms[0]->ID : 0;
		}
		if ( $wanted > 0 ) {
			$form = mc4wp_get_form( $wanted );
			$id   = 'publish' === $form->status ? (int) $form->ID : 0;
		}
	} catch ( Exception $e ) {
		$id = 0;
	}
	return $id;
}

/**
 * What MC4WP answered to this request's submission of the footer form: null
 * when the form was not submitted, else success or not and the notice HTML
 * (the messages the owner set in MC4WP, which may hold links).
 */
function dsb_newsletter_result( int $form_id ): ?array {
	if ( $form_id <= 0 || ! function_exists( 'mc4wp_get_submitted_form' ) ) {
		return null;
	}
	$form = mc4wp_get_submitted_form();
	if ( ! $form || (int) $form->ID !== $form_id ) {
		return null;
	}
	return array(
		'ok'   => ! $form->has_errors(),
		'html' => (string) $form->get_response_html(),
	);
}

/* ------------------------------------------------------------------------
 * Small pieces of markup
 * --------------------------------------------------------------------- */

/**
 * The header's logo. Over the ink header it is the white script alone; once
 * the header turns white the sticker's black body shows behind it (Logo's
 * onDark / onLight). Both tones share the white script, so header.js only
 * toggles the body path.
 */
function dsb_nav_logo_html( string $class ): string {
	$html = dsb_logo_html( 'onLight', $class );
	$html = (string) preg_replace( '/^<svg /', '<svg data-header-logo ', $html, 1 );
	return (string) preg_replace( '/<path fill="#0a0a0a"/', '<path data-logo-body hidden fill="#0a0a0a"', $html, 1 );
}

/**
 * A menu tile (Tile on the desktop panels, MobileTile in the drawer): a
 * borrowed product photo, or the label's first two letters when there is none.
 */
function dsb_nav_tile_html( string $href, string $label, ?string $image, bool $dark ): string {
	$h = '<a href="' . esc_url( $href ) . '" class="' . ( $dark
		? 'group/t overflow-hidden rounded-[12px] bg-white/[0.05] ring-1 ring-white/10 transition-colors hover:bg-white/10'
		: 'group/t block overflow-hidden rounded-[12px] bg-[var(--color-surface)] ring-1 ring-[var(--color-border-custom)] transition-shadow hover:shadow-[0_10px_30px_-14px_rgba(0,0,0,0.35)]' ) . '">';
	$h .= '<div class="' . ( $dark ? 'relative aspect-[4/3] overflow-hidden bg-white/[0.04]' : 'relative aspect-[4/3] overflow-hidden bg-[var(--color-surface)]' ) . '">';
	if ( $image ) {
		$h .= dsb_photo_html(
			array(
				'src'   => $image,
				'alt'   => '',
				'sizes' => $dark ? '44vw' : '160px',
				'class' => 'object-cover transition-transform duration-500 group-hover/t:scale-105',
			)
		);
	} else {
		$h .= '<span class="' . ( $dark
			? 'absolute inset-0 grid place-items-center font-mono text-[10px] uppercase tracking-[0.18em] text-white/25'
			: 'absolute inset-0 grid place-items-center font-mono text-[10px] uppercase tracking-[0.18em] text-black/25' ) . '">' . esc_html( mb_substr( $label, 0, 2 ) ) . '</span>';
	}
	$h .= '</div>';
	$h .= '<span class="' . ( $dark
		? 'block truncate px-2.5 py-2 text-[12px] font-semibold leading-tight text-white/80'
		: 'block truncate px-2.5 py-2 text-[12px] font-semibold leading-tight text-[#0a0a0a]' ) . '">' . esc_html( $label ) . '</span>';
	return $h . '</a>';
}
