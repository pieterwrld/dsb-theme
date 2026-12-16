<?php
/**
 * The homepage (src/app/page.tsx) and the sections it shares with the
 * product page: the product rail with its brand filter (ProductRail,
 * FilteredRail), the customer reviews (PhotoReviews, src/lib/reviews-view.ts)
 * and the FAQ (Faq).
 *
 * This file holds the data and the entry points; the markup lives in
 * parts/home/* and parts/sections/*, one part per React component. The
 * behaviour is in assets/js/sections.js (rail filter, FAQ) and
 * assets/js/home.js (the turntable).
 *
 * Shared entry points — fixed signatures, the product page calls them:
 *   dsb_product_rail( $a ), dsb_photo_reviews( $reviews, $a ),
 *   dsb_home_reviews(), dsb_product_reviews( $product ), dsb_faq( $a ).
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * Homepage data (page.tsx)
 * --------------------------------------------------------------------- */

/** The enabled section ids, in the order the owner set (homepage.sections). */
function dsb_home_section_order(): array {
	$order = array();
	foreach ( (array) dsb_c( 'homepage.sections', array() ) as $s ) {
		if ( is_array( $s ) && ! empty( $s['enabled'] ) && is_string( $s['id'] ?? null ) && '' !== $s['id'] ) {
			$order[] = $s['id'];
		}
	}
	return $order;
}

/**
 * Configured tiles as the grids take them (resolveTiles): enabled, with a
 * working link, the owner's photo or else dsb_link_cover()'s.
 *
 * @return array[] Each: title, href, image (url|null), srcset, position (only for an owner's photo).
 */
function dsb_home_resolve_tiles( $tiles ): array {
	$out = array();
	foreach ( (array) $tiles as $t ) {
		if ( ! is_array( $t ) || empty( $t['enabled'] ) ) {
			continue;
		}
		$href = dsb_link_href( $t['link'] ?? null );
		if ( ! $href ) {
			continue;
		}
		$image = $t['image'] ?? null;
		if ( dsb_has_image( $image ) ) {
			$out[] = array(
				'title'    => (string) ( $t['label'] ?? '' ),
				'href'     => $href,
				'image'    => dsb_asset_url( (string) $image['url'] ),
				'srcset'   => dsb_asset_srcset( (string) ( $image['srcset'] ?? '' ) ),
				'position' => dsb_object_position( $image ),
			);
			continue;
		}
		// The same photo the menu shows for this link: the first product of
		// the page it opens, of that page's main brand.
		list( $im ) = dsb_link_cover( $t['link'] ?? null );
		$out[]      = array(
			'title'    => (string) ( $t['label'] ?? '' ),
			'href'     => $href,
			'image'    => $im ? (string) $im['src'] : null,
			'srcset'   => $im ? (string) $im['srcset'] : '',
			'position' => null,
		);
	}
	return $out;
}

/** A configured call to action as SectionHead takes it, or null. */
function dsb_home_cta( $cta ): ?array {
	$href = dsb_link_href( is_array( $cta ) ? ( $cta['link'] ?? null ) : null );
	return $href ? array(
		'label' => (string) ( $cta['label'] ?? '' ),
		'href'  => $href,
	) : null;
}

/**
 * Everything the homepage needs, fetched once: the same queries as
 * page.tsx, and only for the sections that are on. Every list read goes
 * through dsb_api()'s transient cache.
 */
function dsb_home_data(): array {
	$home  = (array) dsb_c( 'homepage', array() );
	$order = dsb_home_section_order();
	$on    = array_flip( $order );

	$bestsellers = array();
	if ( isset( $on['bestsellers'] ) || isset( $on['lifestyle'] ) ) {
		$ids = array_values( array_filter( array_map( 'intval', (array) ( $home['bestsellers']['product_ids'] ?? array() ) ) ) );
		if ( $ids ) {
			$bestsellers = dsb_products(
				array(
					'include'  => $ids,
					'per_page' => 24,
				)
			);
		} else {
			$cat         = (string) ( $home['bestsellers']['category'] ?? '' );
			$bestsellers = dsb_products(
				array(
					'category' => '' !== $cat ? $cat : 'bestsellers',
					'per_page' => 24,
				)
			);
		}
	}

	$newest = array();
	if ( isset( $on['new'] ) ) {
		$params = array(
			'orderby'  => 'date',
			'order'    => 'desc',
			'per_page' => 16,
		);
		$cat    = (string) ( $home['new']['category'] ?? '' );
		if ( '' !== $cat ) {
			$params['category'] = $cat;
		}
		$newest = dsb_products( $params );
	}

	$sale = array();
	if ( isset( $on['sale'] ) ) {
		$cat  = (string) ( $home['sale']['category'] ?? '' );
		$sale = dsb_products(
			array(
				'category' => '' !== $cat ? $cat : 'sale',
				'per_page' => 12,
			)
		);
	}

	/* Only products the shop actually marked as bestsellers carry that label. */
	$pool = array_values( array_filter( $bestsellers, static fn( $p ) => ! empty( $p['images'][0]['src'] ) ) );

	return array(
		'home'        => $home,
		'order'       => $order,
		'bestsellers' => $pool,
		'newest'      => $newest,
		'sale'        => $sale,
		'brand_tiles' => isset( $on['brands'] ) ? dsb_home_resolve_tiles( $home['brands']['tiles'] ?? array() ) : array(),
		'cat_tiles'   => isset( $on['categories'] ) ? dsb_home_resolve_tiles( $home['categories']['tiles'] ?? array() ) : array(),
		'reviews'     => isset( $on['reviews'] ) ? dsb_home_reviews() : array(),
	);
}

/** One homepage section by id (the `sections` map of page.tsx). */
function dsb_home_section( string $id, array $data ): void {
	$home = $data['home'];
	switch ( $id ) {
		case 'hero':
			get_template_part( 'parts/home/hero' );
			break;
		case 'bestsellers':
			$b = (array) ( $home['bestsellers'] ?? array() );
			dsb_product_rail(
				array(
					'products'        => $data['bestsellers'],
					'title_html'      => dsb_em_title_html( (string) ( $b['title'] ?? '' ) ),
					'intro'           => (string) ( $b['text'] ?? '' ),
					'link'            => dsb_home_cta( $b['cta'] ?? null ),
					'filter_by_brand' => ! empty( $b['brand_filter'] ),
				)
			);
			break;
		case 'lifestyle':
			get_template_part( 'parts/home/lifestyle', null, array( 'products' => $data['bestsellers'] ) );
			break;
		case 'brands':
			$b = (array) ( $home['brands'] ?? array() );
			get_template_part(
				'parts/home/collection-grid',
				null,
				array(
					'tiles'      => $data['brand_tiles'],
					'title_html' => dsb_em_title_html( (string) ( $b['title'] ?? '' ) ),
					'intro'      => (string) ( $b['text'] ?? '' ),
					'link'       => dsb_home_cta( $b['cta'] ?? null ),
				)
			);
			break;
		case 'new':
			$n = (array) ( $home['new'] ?? array() );
			dsb_product_rail(
				array(
					'products'   => $data['newest'],
					'title_html' => dsb_em_title_html( (string) ( $n['title'] ?? '' ) ),
					'intro'      => (string) ( $n['text'] ?? '' ),
					'link'       => dsb_home_cta( $n['cta'] ?? null ),
					'tone'       => 'off',
				)
			);
			break;
		case 'categories':
			$c = (array) ( $home['categories'] ?? array() );
			get_template_part(
				'parts/home/category-tiles',
				null,
				array(
					'tiles'      => $data['cat_tiles'],
					'title_html' => dsb_em_title_html( (string) ( $c['title'] ?? '' ) ),
					'intro'      => (string) ( $c['text'] ?? '' ),
				)
			);
			break;
		case 'reviews':
			dsb_photo_reviews( $data['reviews'] );
			break;
		case 'sale':
			$s = (array) ( $home['sale'] ?? array() );
			if ( $data['sale'] ) {
				dsb_product_rail(
					array(
						'products'   => $data['sale'],
						'eyebrow'    => 'Sale',
						'title_html' => dsb_em_title_html( (string) ( $s['title'] ?? '' ) ),
						'intro'      => (string) ( $s['text'] ?? '' ),
						'link'       => dsb_home_cta( $s['cta'] ?? null ),
					)
				);
			}
			break;
		case 'faq':
			dsb_faq();
			break;
		case 'final_cta':
			get_template_part( 'parts/home/final-cta' );
			break;
		case 'spotlight':
			get_template_part( 'parts/home/shoe-stage' );
			break;
		case 'comparison':
			get_template_part( 'parts/home/comparison' );
			break;
		case 'steps':
			get_template_part( 'parts/home/steps' );
			break;
	}
}

/** The arrow every CTA badge carries (14px, stroke 2.5). */
function dsb_home_arrow_html( int $size = 14 ): string {
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/* ------------------------------------------------------------------------
 * Shared: product rail (ProductRail + FilteredRail)
 * --------------------------------------------------------------------- */

/**
 * SectionHead over a carousel of product cards, optionally with the brand
 * chips of FilteredRail. Prints nothing without products.
 *
 * @param array $a products (Store API arrays), eyebrow, title_html (trusted HTML),
 *                 intro, link (['label','href']), tone ('light'|'off'),
 *                 filter_by_brand (bool), max_brands (int, 18).
 */
function dsb_product_rail( array $a ): void {
	$products = array_values( array_filter( (array) ( $a['products'] ?? array() ), 'is_array' ) );
	if ( ! $products ) {
		return;
	}
	$link = $a['link'] ?? null;
	get_template_part(
		'parts/sections/product-rail',
		null,
		array(
			'products'        => $products,
			'eyebrow'         => (string) ( $a['eyebrow'] ?? '' ),
			'title_html'      => (string) ( $a['title_html'] ?? '' ),
			'intro'           => (string) ( $a['intro'] ?? '' ),
			'link'            => is_array( $link ) && ! empty( $link['href'] ) ? $link : null,
			'tone'            => 'off' === ( $a['tone'] ?? 'light' ) ? 'off' : 'light',
			'filter_by_brand' => ! empty( $a['filter_by_brand'] ),
			'max_brands'      => max( 1, (int) ( $a['max_brands'] ?? 18 ) ),
		)
	);
}

/**
 * The brand chips over the bestsellers: the brands among them first (most
 * bestsellers first), then the owner's featured brands, then every other
 * brand the shop has products of, largest first. Each: slug, name.
 *
 * A chip for a brand with no bestseller is still useful: clicking it loads
 * that brand's best sellers (dsb_home_rail_rest()).
 */
function dsb_home_rail_brands( array $products, int $max ): array {
	$terms = array();
	foreach ( dsb_col_brands() as $b ) {
		$terms[ $b['slug'] ] = $b;
	}
	$hidden = array_flip( array_map( 'strval', (array) dsb_c( 'navigation.brands.hidden', array() ) ) );

	$score = array();
	foreach ( $products as $p ) {
		$slug = (string) ( $p['brands'][0]['slug'] ?? '' );
		if ( '' !== $slug && isset( $terms[ $slug ] ) ) {
			$score[ $slug ] = ( $score[ $slug ] ?? 0 ) + 1000;
		}
	}
	foreach ( array_values( array_map( 'strval', (array) dsb_c( 'navigation.brands.featured', array() ) ) ) as $i => $slug ) {
		if ( isset( $terms[ $slug ] ) ) {
			$score[ $slug ] = ( $score[ $slug ] ?? 0 ) + 500 - $i;
		}
	}
	$list = array();
	foreach ( $terms as $slug => $b ) {
		if ( isset( $hidden[ $slug ] ) ) {
			continue;
		}
		$list[] = array(
			'slug'  => (string) $slug,
			'name'  => (string) $b['name'],
			'score' => ( $score[ $slug ] ?? 0 ) + min( 499, (int) $b['count'] ) / 1000,
		);
	}
	usort( $list, static fn( $x, $y ) => $y['score'] <=> $x['score'] );
	return array_map(
		static fn( $b ) => array(
			'slug' => $b['slug'],
			'name' => $b['name'],
		),
		array_slice( $list, 0, $max )
	);
}

/**
 * GET dsb-theme/v1/rail?brand=<slug>: a brand's best sellers (most sold
 * first, orderable ones only) as the rail's cards, for the brand chips.
 * Public product data only, cached per catalogue version like every read.
 */
function dsb_home_rail_rest( WP_REST_Request $request ) {
	$slug = (string) $request['brand'];
	if ( ! in_array( $slug, array_column( dsb_col_brands(), 'slug' ), true ) ) {
		return new WP_Error( 'dsb_unknown_brand', 'Onbekend merk.', array( 'status' => 404 ) );
	}
	$products = dsb_products(
		array(
			'brand'        => $slug,
			'orderby'      => 'popularity',
			'order'        => 'desc',
			'stock_status' => array( 'instock', 'onbackorder' ),
			'per_page'     => 12,
		)
	);
	$products = array_values( array_filter( $products, static fn( $p ) => ! empty( $p['images'][0]['src'] ) ) );
	$response = new WP_REST_Response(
		array(
			'brand' => $slug,
			'cards' => array_map( 'dsb_product_card_html', $products ),
		)
	);
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'dsb-theme/v1',
			'/rail',
			array(
				'methods'             => 'GET',
				'callback'            => 'dsb_home_rail_rest',
				'permission_callback' => '__return_true',
				'args'                => array(
					'brand' => array(
						'type'     => 'string',
						'required' => true,
						'pattern'  => '^[a-z0-9-]{1,100}$',
					),
				),
			)
		);
	}
);

/* ------------------------------------------------------------------------
 * Shared: reviews (src/lib/reviews-view.ts)
 * --------------------------------------------------------------------- */

/**
 * Full reviews with customer photos, names, stars and text. Every card shows
 * a real photo with a complete review underneath — no photo-only cards.
 * Fallback only, until the plugin publishes its own reviews.
 */
function dsb_home_full_reviews(): array {
	return array(
		array(
			'id'     => 'rev-erhan',
			'name'   => 'Erhan D.',
			'title'  => "Beste Dior B30's",
			'text'   => 'De Dior B30 sneakers zijn absoluut geweldig! Ze zitten comfortabel en de luxe uitstraling trekt overal complimenten. Zeker de prijs waard!',
			'rating' => 5,
			'photo'  => '/media/reviews/look-02.webp',
			'alt'    => 'Dior B30 sneakers in olijf en wit, net uit de doos',
		),
		array(
			'id'     => 'rev-milo',
			'name'   => 'Milo W.',
			'title'  => 'Binnen 1 dag thuis',
			'text'   => 'Perfecte service! Had gisteren de Hermès sneakers besteld en nu al binnen. Hele goede kwaliteit en komt perfect met doos en toebehoren.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-03.webp',
			'alt'    => 'Hermès sneakers in bruin en wit, nog in het folie',
		),
		array(
			'id'     => 'rev-mees',
			'name'   => 'Mees K.',
			'title'  => 'Echte service bestaat nog',
			'text'   => 'Nike Travis Scott besteld en ze zien er in het echt nóg beter uit dan op de foto\'s. Dit is pure service en het geld meer dan waard!',
			'rating' => 5,
			'photo'  => '/media/reviews/look-01.webp',
			'alt'    => 'Nike Travis Scott sneakers aan de voet',
		),
		array(
			'id'     => 'rev-sophie',
			'name'   => 'Sophie V.',
			'title'  => 'Precies zoals verwacht',
			'text'   => 'Loro Piana besteld en ze kwamen in perfecte staat aan. De kwaliteit is top en de levering was supersnel. Aanrader!',
			'rating' => 5,
			'photo'  => '/media/reviews/look-10.webp',
			'alt'    => 'Loro Piana sneakers uitgepakt in de auto',
		),
		array(
			'id'     => 'rev-jayden',
			'name'   => 'Jayden R.',
			'title'  => 'Onwijs tevreden',
			'text'   => 'Prada sneakers besteld, net uitgepakt. Alles klopt: de kwaliteit, de verpakking en de snelle levering. Zeker opnieuw bestellen.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-05.webp',
			'alt'    => 'Prada sneakers uitgepakt, in de hand',
		),
		array(
			'id'     => 'rev-noor',
			'name'   => 'Noor B.',
			'title'  => 'Mooier dan verwacht',
			'text'   => 'Zag deze sneakers op Instagram en direct besteld. Ze zijn nog mooier in het echt. Top service, nette verpakking.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-07.webp',
			'alt'    => 'Lichtblauwe sneakers aan de voet',
		),
		array(
			'id'     => 'rev-thomas',
			'name'   => 'Thomas L.',
			'title'  => 'Derde bestelling al',
			'text'   => 'Dit is al mijn derde paar bij DripStoreBro. Altijd betrouwbaar, altijd snel en altijd goede kwaliteit. Niks op aan te merken.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-09.webp',
			'alt'    => 'Meerdere sneakerbestellingen, uitgepakt',
		),
		array(
			'id'     => 'rev-lieke',
			'name'   => 'Lieke M.',
			'title'  => 'Perfect cadeau',
			'text'   => 'Als cadeau besteld voor mijn vriend en hij was er onwijs blij mee. De doos en de sneakers waren allebei in perfecte staat.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-06.webp',
			'alt'    => 'Sneakerdoos bij aankomst',
		),
		array(
			'id'     => 'rev-bas',
			'name'   => 'Bas de G.',
			'title'  => 'Snelle levering',
			'text'   => 'Besteld en de volgende dag al in huis. Dat is pas service. Sneakers zijn precies zoals op de foto.',
			'rating' => 4,
			'photo'  => '/media/reviews/look-11.webp',
			'alt'    => 'Sneakers in de doos',
		),
		array(
			'id'     => 'rev-youssef',
			'name'   => 'Youssef A.',
			'title'  => 'Geweldige kwaliteit',
			'text'   => 'De kwaliteit is echt premium. Je merkt direct het verschil met andere webshops. Hier koop ik voortaan al mijn sneakers.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-04.webp',
			'alt'    => 'Designer schoenen in de doos',
		),
		array(
			'id'     => 'rev-fleur',
			'name'   => 'Fleur H.',
			'title'  => 'Top webshop',
			'text'   => 'Heel makkelijk besteld, snelle levering en de sneakers zijn prachtig. WhatsApp-service was ook heel behulpzaam.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-08.webp',
			'alt'    => 'Sneakerdoos geopend',
		),
		array(
			'id'     => 'rev-daan',
			'name'   => 'Daan W.',
			'title'  => 'Mooie Loro Piana',
			'text'   => 'Loro Piana loafers besteld. Kwamen netjes verpakt aan en de kwaliteit is zoals je verwacht van dit merk. Heel tevreden.',
			'rating' => 5,
			'photo'  => '/media/reviews/look-12.webp',
			'alt'    => 'Loro Piana loafers in bordeauxrood, in de doos',
		),
	);
}

/** "november 2026" from "2026-11-03"; null for anything else. */
function dsb_home_month_year( $ymd ): ?string {
	if ( ! is_string( $ymd ) || ! preg_match( '/^(\d{4})-(\d{2})-\d{2}$/', $ymd, $m ) ) {
		return null;
	}
	$months = array( 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );
	$i      = (int) $m[2] - 1;
	return isset( $months[ $i ] ) ? $months[ $i ] . ' ' . (int) $m[1] : null;
}

/** A trimmed, non-empty string, or null. */
function dsb_home_str( $v ): ?string {
	return is_string( $v ) && '' !== trim( $v ) ? trim( $v ) : null;
}

/**
 * One review from the plugin, checked field by field (fromApi). Nothing
 * missing is filled in; a review with neither words nor a photo is dropped.
 *
 * @return array|null id, type, name, title, text, rating, verified, date, photo, product.
 */
function dsb_home_review_from_api( $raw ): ?array {
	if ( ! is_array( $raw ) ) {
		return null;
	}
	$photo   = $raw['photo'] ?? null;
	$product = $raw['product'] ?? null;
	$rating  = is_numeric( $raw['rating'] ?? null ) ? (float) $raw['rating'] : null;
	$review  = array(
		'id'       => 'wp-' . ( is_numeric( $raw['id'] ?? null ) ? (int) $raw['id'] : 0 ),
		'type'     => 'product' === ( $raw['type'] ?? null ) ? 'product' : 'store',
		'name'     => dsb_home_str( $raw['name'] ?? null ),
		'title'    => dsb_home_str( $raw['title'] ?? null ),
		'text'     => dsb_home_str( $raw['text'] ?? null ),
		'rating'   => null !== $rating && $rating >= 1 && $rating <= 5 ? $rating : null,
		'verified' => true === ( $raw['verified'] ?? null ),
		'date'     => dsb_home_month_year( $raw['date'] ?? null ),
		'photo'    => is_array( $photo ) && dsb_home_str( $photo['url'] ?? null ) ? array(
			'src'    => dsb_home_str( $photo['url'] ),
			'srcset' => dsb_home_str( $photo['srcset'] ?? null ),
			'alt'    => dsb_home_str( $photo['alt'] ?? null ) ?? 'Klantfoto',
		) : null,
		'product'  => is_array( $product ) && dsb_home_str( $product['slug'] ?? null ) ? array(
			'id'   => (int) ( $product['id'] ?? 0 ),
			'name' => dsb_home_str( $product['name'] ?? null ) ?? '',
			'slug' => dsb_home_str( $product['slug'] ),
		) : null,
	);
	return $review['text'] || $review['photo'] ? $review : null;
}

/**
 * Published reviews from DSB Store Manager (GET dsb/v1/reviews). Null when
 * the plugin is not there, so callers can tell "no plugin" from "no reviews".
 *
 * On the shop itself the route is read in-process and the plugin's own cache
 * applies. Against a remote catalogue the answer — the list, or that there is
 * none — is kept for five minutes, so a shop without the plugin does not cost
 * a request on every page.
 */
function dsb_home_fetch_reviews( array $params ): ?array {
	ksort( $params );
	static $memo = array();
	$id = http_build_query( $params );
	if ( array_key_exists( $id, $memo ) ) {
		return $memo[ $id ];
	}

	$list = null;
	if ( dsb_is_remote() ) {
		$key = 'dsb_home_rv_' . dsb_cache_version() . '_' . md5( $id );
		$hit = get_transient( $key );
		if ( is_array( $hit ) && array_key_exists( 'list', $hit ) ) {
			return $memo[ $id ] = $hit['list'];
		}
		$res = wp_remote_get( rtrim( (string) DSB_REMOTE_STORE, '/' ) . '/wp-json/dsb/v1/reviews?' . $id, array( 'timeout' => 4 ) );
		$ok  = false;
		if ( ! is_wp_error( $res ) ) {
			$code = (int) wp_remote_retrieve_response_code( $res );
			$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( $code >= 200 && $code < 300 && is_array( $body ) && array_is_list( $body ) ) {
				$list = $body;
			}
			$ok = $code > 0;
		}
		if ( $ok ) {
			set_transient( $key, array( 'list' => null === $list ? null : dsb_home_reviews_from_list( $list ) ), 300 );
		}
	} else {
		$request = new WP_REST_Request( 'GET', '/dsb/v1/reviews' );
		foreach ( $params as $k => $v ) {
			$request->set_param( $k, $v );
		}
		$response = rest_do_request( $request );
		$code     = (int) $response->get_status();
		// Through JSON, as a remote shop would send it: nested objects become arrays.
		$body = json_decode( (string) wp_json_encode( rest_get_server()->response_to_data( $response, false ) ), true );
		if ( $code >= 200 && $code < 300 && is_array( $body ) && array_is_list( $body ) ) {
			$list = $body;
		}
	}
	return $memo[ $id ] = null === $list ? null : dsb_home_reviews_from_list( $list );
}

function dsb_home_reviews_from_list( array $list ): array {
	$out = array();
	foreach ( $list as $raw ) {
		$r = dsb_home_review_from_api( $raw );
		if ( $r ) {
			$out[] = $r;
		}
	}
	return $out;
}

/**
 * The fallback rail until the plugin publishes reviews (localFallback): every
 * card has a customer photo, a name, bordeaux stars and a real review.
 */
function dsb_home_local_fallback(): array {
	$reviews = dsb_home_full_reviews();
	$out     = array();
	foreach ( $reviews as $r ) {
		$out[] = array(
			'id'       => $r['id'],
			'type'     => 'store',
			'name'     => $r['name'],
			'title'    => $r['title'],
			'text'     => $r['text'],
			'rating'   => $r['rating'],
			'verified' => true,
			'date'     => null,
			'photo'    => array(
				'src'    => dsb_asset_url( $r['photo'] ),
				'srcset' => null,
				'alt'    => $r['alt'],
			),
			'product'  => null,
		);
	}
	return $out;
}

/**
 * The homepage's reviews (getHomeReviews): everything published, product and
 * store reviews alike, each labelled for what it is about. Until the plugin
 * publishes its first review, the shop's own reviews and customer photos.
 */
function dsb_home_reviews(): array {
	$live = dsb_home_fetch_reviews(
		array(
			'type'  => 'all',
			'limit' => '24',
		)
	);
	return $live ? $live : dsb_home_local_fallback();
}

/**
 * A product page's reviews (getProductReviews): reviews of THIS product
 * first, then reviews of the shop. A review of another product is never
 * shown here.
 */
function dsb_product_reviews( array $product ): array {
	$own   = dsb_home_fetch_reviews(
		array(
			'type'    => 'product',
			'product' => (string) (int) ( $product['id'] ?? 0 ),
			'limit'   => '12',
		)
	);
	$store = dsb_home_fetch_reviews(
		array(
			'type'  => 'store',
			'limit' => '12',
		)
	);
	if ( null === $own && null === $store ) {
		return dsb_home_local_fallback();
	}
	$slug = (string) ( $product['slug'] ?? '' );
	$list = array();
	foreach ( (array) $own as $r ) {
		if ( ( $r['product']['slug'] ?? null ) === $slug || 'product' === $r['type'] ) {
			$list[] = $r;
		}
	}
	$list = array_merge( $list, (array) $store );
	return $list ? $list : dsb_home_local_fallback();
}

/**
 * "Gedragen door onze klanten." over a rail of review tiles (PhotoReviews).
 * Prints nothing without reviews.
 *
 * @param array $reviews From dsb_home_reviews() or dsb_product_reviews().
 * @param array $a       title, text: default to the homepage's reviews block.
 */
function dsb_photo_reviews( array $reviews, array $a = array() ): void {
	$reviews = array_values( array_filter( $reviews, 'is_array' ) );
	if ( ! $reviews ) {
		return;
	}
	get_template_part(
		'parts/sections/photo-reviews',
		null,
		array(
			'reviews' => $reviews,
			'title'   => (string) ( $a['title'] ?? dsb_c( 'homepage.reviews.title', '' ) ),
			'text'    => (string) ( $a['text'] ?? dsb_c( 'homepage.reviews.text', '' ) ),
		)
	);
}

/** Where a review's product lives on this site. */
function dsb_home_review_product_url( array $product ): string {
	$id = (int) ( $product['id'] ?? 0 );
	return dsb_product_url(
		array(
			'slug'      => (string) ( $product['slug'] ?? '' ),
			'permalink' => ! dsb_is_remote() && $id ? (string) get_permalink( $id ) : '',
		)
	);
}

/** Name, date and "Geverifieerde aankoop" under a review (Byline). */
function dsb_home_review_byline_html( array $r, bool $light ): string {
	if ( ! $r['name'] && ! $r['date'] && ! $r['verified'] ) {
		return '';
	}
	$h = '<div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11.5px]">';
	if ( $r['name'] ) {
		$h .= '<span class="' . ( $light ? 'font-semibold text-white' : 'font-semibold text-[#0a0a0a]' ) . '">' . esc_html( $r['name'] ) . '</span>';
	}
	if ( $r['date'] ) {
		$h .= '<span class="' . ( $light ? 'text-white/70' : 'text-[var(--color-muted)]' ) . '">' . esc_html( $r['date'] ) . '</span>';
	}
	if ( $r['verified'] ) {
		$h .= '<span class="' . ( $light ? 'flex items-center gap-1 font-medium text-white' : 'flex items-center gap-1 font-medium text-[var(--color-success)]' ) . '">'
			. '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M20 6L9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. 'Geverifieerde aankoop</span>';
	}
	return $h . '</div>';
}

/** What a review is about: its product, the shop, or a customer photo (Subject). */
function dsb_home_review_subject_html( array $r, bool $light ): string {
	$base = $light
		? 'inline-flex max-w-full items-center truncate rounded-full px-2.5 py-1 text-[10.5px] font-semibold bg-black/45 text-white backdrop-blur-sm'
		: 'inline-flex max-w-full items-center truncate rounded-full px-2.5 py-1 text-[10.5px] font-semibold bg-white text-[#0a0a0a] ring-1 ring-[var(--color-border-custom)]';
	if ( $r['product'] ) {
		return '<a href="' . esc_url( dsb_home_review_product_url( $r['product'] ) ) . '" class="' . esc_attr( $base . ' hover:underline' ) . '">' . esc_html( $r['product']['name'] ) . '</a>';
	}
	return $r['text'] ? '<span class="' . esc_attr( $base ) . '">Over de winkel</span>' : '';
}

/**
 * One card of the review rail: every card is built the same way, a picture
 * on top and the words underneath, so the rail reads as one row of reviews.
 *
 *  - a review with its own photo: the photo, then stars, headline, the
 *    customer's words and their name;
 *  - a customer photo without words: the photo, then what it shows — never a
 *    quote, a name or stars nobody gave;
 *  - words without a photo: a quiet quote panel in the photo's place, then
 *    the words. A review never borrows another customer's photo.
 */
function dsb_home_review_tile_html( array $r ): string {
	$h = '<figure class="group flex h-full flex-col overflow-hidden rounded-[16px] border border-[var(--color-border-custom)] bg-white">';

	/* The picture. */
	$h .= '<div class="relative aspect-[4/3] overflow-hidden ' . ( $r['photo'] ? 'bg-[var(--color-surface)]' : 'bg-[#0a0a0a]' ) . '">';
	if ( $r['photo'] ) {
		$h .= dsb_photo_html(
			array(
				'src'    => $r['photo']['src'],
				'srcset' => (string) ( $r['photo']['srcset'] ?? '' ),
				'alt'    => $r['photo']['alt'],
				'sizes'  => '(max-width: 640px) 64vw, (max-width: 1024px) 38vw, 24vw',
				'class'  => 'object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]',
			)
		);
	} else {
		$h .= '<div class="absolute inset-0 flex flex-col justify-between p-4 sm:p-5">';
		$h .= '<span aria-hidden="true" class="text-[56px] font-semibold leading-[0.8] tracking-[-0.04em] text-white/85">&ldquo;</span>';
		if ( $r['title'] ) {
			$h .= '<p class="clamp-3 text-[16px] font-semibold leading-snug tracking-[-0.01em] text-white sm:text-[17px]">' . esc_html( $r['title'] ) . '</p>';
		}
		$h .= '</div>';
	}
	$h .= '<div class="absolute left-3 top-3 right-3 flex justify-end">' . dsb_home_review_subject_html( $r, true ) . '</div>';
	$h .= '</div>';

	/* The words. */
	$h .= '<figcaption class="flex flex-1 flex-col p-4 sm:p-5">';
	if ( $r['text'] || $r['rating'] ) {
		if ( $r['rating'] ) {
			$h .= dsb_stars_html(
				array(
					'rating'     => $r['rating'],
					'size'       => 13,
					'show_count' => false,
				)
			);
		}
		if ( $r['photo'] && $r['title'] ) {
			$h .= '<p class="mt-2.5 text-[14px] font-semibold leading-snug tracking-[-0.01em] text-[#0a0a0a]">' . esc_html( $r['title'] ) . '</p>';
		}
		if ( $r['text'] ) {
			$h .= '<blockquote class="mt-2 text-[13px] leading-[1.55] text-[#3a3733]"><p class="clamp-4">' . esc_html( (string) $r['text'] ) . '</p></blockquote>';
		}
		$h .= '<div class="mt-auto pt-3">' . dsb_home_review_byline_html( $r, false ) . '</div>';
	} else {
		$h .= '<p class="eyebrow text-[var(--color-muted)]">Klantfoto</p>';
		$h .= '<p class="mt-1.5 text-[13px] leading-snug text-[#3a3733]">' . esc_html( (string) preg_replace( '/^Klantfoto:\s*/u', '', (string) $r['photo']['alt'] ) ) . '</p>';
		$h .= dsb_home_review_byline_html( $r, false );
	}
	$h .= '</figcaption>';
	return $h . '</figure>';
}

/* ------------------------------------------------------------------------
 * Shared: FAQ
 * --------------------------------------------------------------------- */

/**
 * The one FAQ of the whole site (Faq): the questions from the store settings,
 * the first open. Each item carries a stable id, so /#faq-<id> opens it on
 * arrival (sections.js).
 *
 * @param array $a title, text, items: default to the configured FAQ.
 */
function dsb_faq( array $a = array() ): void {
	$items = array();
	foreach ( (array) ( $a['items'] ?? dsb_c( 'faq.items', array() ) ) as $item ) {
		if ( is_array( $item ) && '' !== (string) ( $item['q'] ?? '' ) ) {
			$items[] = array(
				'id' => (string) ( $item['id'] ?? '' ),
				'q'  => (string) $item['q'],
				'a'  => (string) ( $item['a'] ?? '' ),
			);
		}
	}
	if ( ! $items ) {
		return;
	}
	get_template_part(
		'parts/sections/faq',
		null,
		array(
			'items'   => $items,
			'title'   => (string) ( $a['title'] ?? dsb_c( 'faq.title', '' ) ),
			'text'    => (string) ( $a['text'] ?? dsb_c( 'faq.text', '' ) ),
			'contact' => (bool) ( $a['contact'] ?? true ),
		)
	);
}
