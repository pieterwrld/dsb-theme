<?php
/**
 * The catalogue — the PHP twin of src/lib/woocommerce.ts.
 *
 * Every read goes through the WooCommerce Store API, in-process
 * (rest_do_request), so products arrive in exactly the shape the storefront
 * was built on: prices in minor units, images with WordPress's own srcset,
 * brands, and the DSB Store Manager's `extensions.dsb` (pre-orders per size,
 * campaign, reference price). In local development DSB_REMOTE_STORE points the
 * same calls at another shop over HTTPS.
 *
 * Results are cached in transients under a version number that every product,
 * stock or term change bumps, so an edit in wp-admin shows at once.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * Transport and cache
 * --------------------------------------------------------------------- */

function dsb_cache_version(): int {
	return (int) get_option( 'dsb_theme_cache_v', 1 );
}

function dsb_flush_cache(): void {
	update_option( 'dsb_theme_cache_v', dsb_cache_version() + 1, true );
	// Pages that list products carry this LiteSpeed tag (see inc/compat.php).
	do_action( 'litespeed_purge', 'dsb_catalog' );
}

/**
 * A GET on the Store API. Returns ['ok' => bool, 'data' => array,
 * 'total_pages' => int]; never throws, never caches a failure.
 */
function dsb_api( string $route, array $params = array(), int $ttl = 600 ): array {
	ksort( $params );
	$key = 'dsb_api_' . dsb_cache_version() . '_' . md5( $route . '?' . http_build_query( $params ) );

	static $memo = array();
	if ( isset( $memo[ $key ] ) ) {
		return $memo[ $key ];
	}
	$hit = get_transient( $key );
	if ( is_array( $hit ) && isset( $hit['ok'] ) ) {
		return $memo[ $key ] = $hit;
	}

	$code  = 0;
	$body  = null;
	$pages = 1;

	if ( dsb_is_remote() ) {
		$url = rtrim( (string) DSB_REMOTE_STORE, '/' ) . '/wp-json' . $route . ( $params ? '?' . http_build_query( $params ) : '' );
		$res = wp_remote_get( $url, array( 'timeout' => 25 ) );
		if ( ! is_wp_error( $res ) ) {
			$code  = (int) wp_remote_retrieve_response_code( $res );
			$body  = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			$pages = (int) wp_remote_retrieve_header( $res, 'x-wp-totalpages' );
		}
	} else {
		$request = new WP_REST_Request( 'GET', $route );
		foreach ( $params as $k => $v ) {
			$request->set_param( $k, $v );
		}
		$response = rest_do_request( $request );
		$code     = (int) $response->get_status();
		// The same plain arrays a remote JSON response gives: in-process, the
		// Store API hands back objects for some fields (prices, extensions…).
		$body = json_decode( (string) wp_json_encode( rest_get_server()->response_to_data( $response, false ) ), true );
		$headers  = $response->get_headers();
		$pages    = (int) ( $headers['X-WP-TotalPages'] ?? 1 );
	}

	$out = array(
		'ok'          => $code >= 200 && $code < 300 && is_array( $body ),
		'data'        => is_array( $body ) ? $body : array(),
		'total_pages' => max( 1, $pages ),
	);
	if ( $out['ok'] ) {
		set_transient( $key, $out, $ttl );
	}
	return $memo[ $key ] = $out;
}

/* ------------------------------------------------------------------------
 * Products
 * --------------------------------------------------------------------- */

/**
 * One page of products. $params as the Store API takes them: per_page, page,
 * category (slug, comma list), brand, include (array), orderby, order,
 * on_sale (bool).
 */
function dsb_products( array $params = array() ): array {
	if ( isset( $params['include'] ) && is_array( $params['include'] ) ) {
		$params['include'] = implode( ',', array_map( 'intval', $params['include'] ) );
	}
	if ( ! empty( $params['on_sale'] ) ) {
		$params['on_sale'] = 'true';
	} else {
		unset( $params['on_sale'] );
	}
	$res = dsb_api( '/wc/store/v1/products', $params );
	return $res['ok'] ? array_values( array_filter( $res['data'], 'is_array' ) ) : array();
}

/**
 * Every product in a set of categories or a brand, across pages (the Store
 * API caps a page at 100; five pages is the ceiling).
 */
function dsb_all_products( array $params ): array {
	$params = array_filter(
		array(
			'category' => $params['category'] ?? null,
			'brand'    => $params['brand'] ?? null,
			'on_sale'  => ! empty( $params['on_sale'] ) ? 'true' : null,
			'per_page' => 100,
		)
	);
	$first = dsb_api( '/wc/store/v1/products', $params + array( 'page' => 1 ) );
	if ( ! $first['ok'] ) {
		return array();
	}
	$all   = $first['data'];
	$pages = min( 5, $first['total_pages'] );
	for ( $n = 2; $n <= $pages; $n++ ) {
		$res = dsb_api( '/wc/store/v1/products', $params + array( 'page' => $n ) );
		if ( $res['ok'] ) {
			$all = array_merge( $all, $res['data'] );
		}
	}
	$seen = array();
	$out  = array();
	foreach ( $all as $p ) {
		$id = (int) ( $p['id'] ?? 0 );
		if ( $id && ! isset( $seen[ $id ] ) ) {
			$seen[ $id ] = true;
			$out[]       = $p;
		}
	}
	return $out;
}

function dsb_product_by_id( int $id ): ?array {
	$res = dsb_api( '/wc/store/v1/products/' . $id );
	return $res['ok'] && ! empty( $res['data']['id'] ) ? $res['data'] : null;
}

/**
 * A product by id or slug, always the variable parent: some slugs in this
 * catalogue resolve to a single variation, which carries no gallery and no
 * size ladder.
 */
function dsb_product( $id_or_slug ): ?array {
	$product = null;
	if ( is_int( $id_or_slug ) || ctype_digit( (string) $id_or_slug ) ) {
		$product = dsb_product_by_id( (int) $id_or_slug );
	} else {
		$list    = dsb_products(
			array(
				'slug'     => (string) $id_or_slug,
				'per_page' => 1,
			)
		);
		$product = $list[0] ?? null;
	}
	if ( $product && 'variation' === ( $product['type'] ?? '' ) && ! empty( $product['parent'] ) ) {
		$parent = dsb_product_by_id( (int) $product['parent'] );
		if ( $parent ) {
			$product = $parent;
		}
	}
	return $product;
}

/** A variable product's variations, each with its own stock. */
function dsb_variations( array $product ): array {
	if ( 'variable' !== ( $product['type'] ?? '' ) || empty( $product['variations'] ) ) {
		return array();
	}
	return dsb_products(
		array(
			'type'     => 'variation',
			'parent'   => (int) $product['id'],
			'per_page' => 100,
		)
	);
}

/** Product categories (id, name, slug, parent, count, image …). */
function dsb_categories(): array {
	$res = dsb_api( '/wc/store/v1/products/categories', array( 'per_page' => 100 ), 1800 );
	return $res['ok'] ? $res['data'] : array();
}

function dsb_category_by_slug( string $slug ): ?array {
	foreach ( dsb_categories() as $c ) {
		if ( ( $c['slug'] ?? '' ) === $slug ) {
			return $c;
		}
	}
	return null;
}

/** product_brand terms (id, name, slug, count, image …). */
function dsb_brand_terms(): array {
	$res = dsb_api( '/wc/store/v1/products/brands', array( 'per_page' => 100 ), 1800 );
	return $res['ok'] ? $res['data'] : array();
}

/**
 * In-stock sizes for the whole catalogue, keyed by parent product id — the
 * fallback when a product carries no DSB extension. Null when it could not be
 * read, so callers drop the size filter rather than offer one built on fiction.
 */
function dsb_size_index(): ?array {
	static $index = false;
	if ( false !== $index ) {
		return $index;
	}
	$key = 'dsb_sizeidx_' . dsb_cache_version();
	$hit = get_transient( $key );
	if ( is_array( $hit ) ) {
		return $index = $hit;
	}

	$all = array();
	if ( dsb_is_remote() ) {
		$params = array(
			'type'     => 'variation',
			'per_page' => 100,
		);
		$first  = dsb_api( '/wc/store/v1/products', $params + array( 'page' => 1 ) );
		if ( ! $first['ok'] ) {
			return $index = null;
		}
		$all   = $first['data'];
		$pages = min( 15, $first['total_pages'] );
		for ( $n = 2; $n <= $pages; $n++ ) {
			$res = dsb_api( '/wc/store/v1/products', $params + array( 'page' => $n ) );
			if ( $res['ok'] ) {
				$all = array_merge( $all, $res['data'] );
			}
		}
		$rows = array();
		foreach ( $all as $v ) {
			$rows[] = array(
				'parent'   => (int) ( $v['parent'] ?? 0 ),
				'in_stock' => ! empty( $v['is_in_stock'] ),
				'size'     => dsb_variation_size( $v ),
			);
		}
	} else {
		$rows = dsb_size_rows_from_db();
		if ( null === $rows ) {
			return $index = null;
		}
	}

	if ( ! $rows ) {
		return $index = null;
	}
	$out = array();
	foreach ( $rows as $r ) {
		if ( ! $r['parent'] ) {
			continue;
		}
		$out[ $r['parent'] ] = $out[ $r['parent'] ] ?? array();
		if ( $r['in_stock'] && '' !== $r['size'] && ! in_array( $r['size'], $out[ $r['parent'] ], true ) ) {
			$out[ $r['parent'] ][] = $r['size'];
		}
	}
	foreach ( $out as $pid => $sizes ) {
		usort( $sizes, static fn( $a, $b ) => dsb_size_rank( $a ) <=> dsb_size_rank( $b ) );
		$out[ $pid ] = $sizes;
	}
	set_transient( $key, $out, 600 );
	return $index = $out;
}

/**
 * Every published variation with its parent, stock state and size, in one
 * query. The Store API would serialise ~700 full variations to say the same.
 */
function dsb_size_rows_from_db(): ?array {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		"SELECT p.ID AS id, p.post_parent AS parent, s.meta_value AS stock_status, a.meta_key AS attr, a.meta_value AS val
		 FROM {$wpdb->posts} p
		 LEFT JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_stock_status'
		 LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key LIKE 'attribute\\_%'
		 WHERE p.post_type = 'product_variation' AND p.post_status = 'publish'",
		ARRAY_A
	);
	if ( ! is_array( $rows ) ) {
		return null;
	}
	$out = array();
	foreach ( $rows as $r ) {
		$val = (string) $r['val'];
		$tax = substr( (string) $r['attr'], strlen( 'attribute_' ) );
		if ( str_starts_with( $tax, 'pa_' ) && '' !== $val ) {
			$term = get_term_by( 'slug', $val, $tax );
			$val  = $term ? $term->name : $val;
		}
		$out[ (int) $r['id'] ] = array(
			'parent'   => (int) $r['parent'],
			'in_stock' => 'outofstock' !== $r['stock_status'],
			'size'     => trim( dsb_decode( $val ) ),
		);
	}
	return array_values( $out );
}

/* ------------------------------------------------------------------------
 * Text
 * --------------------------------------------------------------------- */

/** WooCommerce returns names HTML-encoded; render them as real characters. */
function dsb_decode( string $input ): string {
	return html_entity_decode( $input, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** Strips the admin sort prefix ("13. Hermès Bag") from a product name. */
function dsb_clean_name( string $raw ): string {
	return trim( (string) preg_replace( '/^\d+\.\s*/', '', dsb_decode( $raw ) ) );
}

/* ------------------------------------------------------------------------
 * Brands
 * --------------------------------------------------------------------- */

const DSB_NON_BRAND = array( 'alle-producten', 'uncategorized', 'men-shoes', 'women-shoes', 'men-slippers-sandals', 'women-slippers-sandals', 'slippers-sandalen-2', 'accessoires', 'nieuw', 'sale', 'bestsellers', 'kids', 'tassen', 'dames-tassen', 'jassen', 'mutsen', 'cap', 'trainers', 'loafers', 'boots' );

const DSB_PRIMARY_BRAND_SLUGS = array( 'dior', 'louis-vuitton', 'hermes', 'prada', 'nike-travis-scott', 'loro-piana', 'chanel', 'asics', 'brunello-cucinelli', 'rick-owens', 'maison-margiela', 'salomon' );

/** No entry may prefix another. */
const DSB_KNOWN_BRANDS = array( 'Brunello Cucinelli', 'Maison Margiela', 'Louis Vuitton', 'Travis Scott', 'Loro Piana', 'Rick Owens', 'On Running', 'On x Loewe', 'Salomon', 'Hermès', 'Chanel', 'Prada', 'Asics', 'Sacai', 'Dior', 'Nike' );

const DSB_BRAND_DISPLAY_NAMES = array(
	'dior'                  => 'Dior',
	'louis-vuitton'         => 'Louis Vuitton',
	'hermes'                => 'Hermès',
	'prada'                 => 'Prada',
	'nike-travis-scott'     => 'Travis Scott',
	'loro-piana'            => 'Loro Piana',
	'chanel'                => 'Chanel',
	'asics'                 => 'Asics',
	'brunello-cucinelli'    => 'Brunello Cucinelli',
	'rick-owens'            => 'Rick Owens',
	'travis-scott'          => 'Travis Scott',
	'travis-scott-kids'     => 'Travis Scott',
	'jordan-1'              => 'Nike',
	'dior-b30'              => 'Dior',
	'dior-b27'              => 'Dior',
	'dior-b25'              => 'Dior',
	'b27'                   => 'Dior',
	'hermes-bouncing'       => 'Hermès',
	'salomon'               => 'Salomon',
	'maison-margiela'       => 'Maison Margiela',
	'on-x-loewe'            => 'On x Loewe',
	'on-cloud'              => 'On Running',
	'sacai-vaporwaffle'     => 'Sacai',
	'open-walk'             => 'Loro Piana',
	'summer-walk'           => 'Loro Piana',
	'weekend-walk'          => 'Loro Piana',
	'weekend-walk-evo'      => 'Loro Piana',
	'modular-walk'          => 'Loro Piana',
	'charms-walk'           => 'Loro Piana',
	'lift-slip-on-sneakers' => 'Dior',
	'layer-sneakers'        => 'Dior',
	'tactic'                => 'Louis Vuitton',
	'chrono'                => 'Dior',
);

/** Best-effort brand label: the brand taxonomy, then categories, then the name. */
function dsb_brand_label( array $product ): string {
	if ( ! empty( $product['brands'][0]['name'] ) ) {
		return dsb_decode( (string) $product['brands'][0]['name'] );
	}
	$cats = (array) ( $product['categories'] ?? array() );

	foreach ( $cats as $c ) {
		if ( in_array( $c['slug'] ?? '', DSB_PRIMARY_BRAND_SLUGS, true ) ) {
			return DSB_BRAND_DISPLAY_NAMES[ $c['slug'] ] ?? dsb_decode( (string) $c['name'] );
		}
	}
	foreach ( $cats as $c ) {
		$slug = (string) ( $c['slug'] ?? '' );
		if ( ! in_array( $slug, DSB_NON_BRAND, true ) && isset( DSB_BRAND_DISPLAY_NAMES[ $slug ] ) ) {
			return DSB_BRAND_DISPLAY_NAMES[ $slug ];
		}
	}
	$other = null;
	foreach ( $cats as $c ) {
		if ( ! in_array( $c['slug'] ?? '', DSB_NON_BRAND, true ) ) {
			$other = $c;
			break;
		}
	}
	$label = trim( (string) preg_replace( '/^\d+\.\s*/', '', dsb_decode( (string) ( $other['name'] ?? ( $product['name'] ?? '' ) ) ) ) );
	foreach ( DSB_KNOWN_BRANDS as $b ) {
		if ( str_starts_with( mb_strtolower( $label ), mb_strtolower( $b ) ) ) {
			return $b;
		}
	}
	if ( $other ) {
		return $label;
	}
	return implode( ' ', array_slice( explode( ' ', $label ), 0, 2 ) );
}

/** The brand term itself, for links to its page. */
function dsb_brand_ref( array $product ): ?array {
	$b = $product['brands'][0] ?? null;
	return $b ? array(
		'name' => dsb_decode( (string) $b['name'] ),
		'slug' => (string) $b['slug'],
	) : null;
}

/** Product name with a leading brand label removed, so cards don't repeat it. */
function dsb_short_name( array $product, string $brand ): string {
	$n = dsb_clean_name( (string) ( $product['name'] ?? '' ) );
	$b = trim( $brand );
	if ( '' !== $b && str_starts_with( mb_strtolower( $n ), mb_strtolower( $b ) ) ) {
		$rest = (string) preg_replace( '/^[\s\-–—]+/u', '', mb_substr( $n, mb_strlen( $b ) ) );
		if ( mb_strlen( $rest ) > 2 ) {
			return $rest;
		}
	}
	return $n;
}

/* ------------------------------------------------------------------------
 * Prices and ratings
 * --------------------------------------------------------------------- */

/** "1.299,95" from minor units. */
function dsb_format_minor( $minor, int $unit = 2 ): string {
	$num = (int) $minor / ( 10 ** $unit );
	return number_format( $num, 2, ',', '.' );
}

/**
 * True when WooCommerce reports no sellable price — a variable product with
 * no published variations reports "0", and € 0,00 reads as a giveaway.
 */
function dsb_is_priceless( array $product ): bool {
	if ( (int) ( $product['prices']['price'] ?? 0 ) > 0 ) {
		return false;
	}
	// A pre-order product whose every size is sold out aggregates to a parent
	// price of 0 in WooCommerce, yet it is still orderable at its variations'
	// real price. The DSB extension carries that "vanaf" price, so the product
	// is not priceless.
	return (int) ( $product['extensions']['dsb']['price'] ?? 0 ) <= 0;
}

/**
 * True when a product cannot be bought and should read "Uitverkocht": out of
 * stock, or a variable product with no sellable variations. WooCommerce reports
 * the latter as is_in_stock:true but is_purchasable:false with price "0", so a
 * stock-only check misses it and it falls through to "Prijs op aanvraag".
 */
function dsb_is_sold_out( array $product ): bool {
	return false === ( $product['is_in_stock'] ?? true )
		|| false === ( $product['is_purchasable'] ?? true );
}

/** ['current' => '119,95', 'original' => '239,95'|null, 'discount' => 50|null]. */
function dsb_price( array $product ): array {
	$p    = (array) ( $product['prices'] ?? array() );
	$unit = (int) ( $p['currency_minor_unit'] ?? 2 );

	// All-sold-out pre-order products report a parent price of 0; fall back to
	// the DSB extension's lowest orderable ("vanaf") price so they still show
	// a price rather than collapsing to "Prijs op aanvraag".
	if ( (int) ( $p['price'] ?? 0 ) <= 0 ) {
		$ext_price = (int) ( $product['extensions']['dsb']['price'] ?? 0 );
		if ( $ext_price > 0 ) {
			return array(
				'current'  => dsb_format_minor( $ext_price, $unit ),
				'original' => null,
				'discount' => null,
			);
		}
	}

	$current = dsb_format_minor( $p['price'] ?? 0, $unit );
	$regular = (int) ( $p['regular_price'] ?? 0 );
	$sale    = (int) ( $p['sale_price'] ?? 0 );
	if ( ! empty( $product['on_sale'] ) && $regular > $sale ) {
		return array(
			'current'  => $current,
			'original' => dsb_format_minor( $regular, $unit ),
			'discount' => (int) round( ( $regular - $sale ) / $regular * 100 ),
		);
	}
	return array(
		'current'  => $current,
		'original' => null,
		'discount' => null,
	);
}

/** ['rating' => float, 'count' => int] from real reviews only, else null. */
function dsb_rating( array $product ): ?array {
	$count = (int) ( $product['review_count'] ?? 0 );
	if ( $count <= 0 ) {
		return null;
	}
	$rating = min( 5.0, max( 0.0, (float) ( $product['average_rating'] ?? 0 ) ) );
	return $rating > 0 ? array(
		'rating' => $rating,
		'count'  => $count,
	) : null;
}

/* ------------------------------------------------------------------------
 * Sizes and the DSB extension
 * --------------------------------------------------------------------- */

const DSB_LETTER_ORDER = array( 'XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '3XL', '4XL' );

function dsb_size_rank( string $name ): float {
	$name = trim( $name );
	if ( preg_match( '/^-?\d+([.,]\d+)?/', $name ) ) {
		return (float) str_replace( ',', '.', $name );
	}
	$i = array_search( mb_strtoupper( $name ), DSB_LETTER_ORDER, true );
	return false === $i ? 1000 : 500 + $i;
}

/** "37,5" and "37.5" are the same size. */
function dsb_norm_size( string $name ): string {
	return mb_strtoupper( (string) preg_replace( '/\s+/', ' ', str_replace( ',', '.', trim( dsb_decode( $name ) ) ) ) );
}

/** "Maat: 42" -> "42". */
function dsb_variation_size( array $variation ): string {
	$raw   = (string) ( $variation['variation'] ?? '' );
	$parts = explode( ':', $raw );
	array_shift( $parts );
	$after = trim( implode( ':', $parts ) );
	return dsb_decode( '' !== $after ? $after : trim( $raw ) );
}

/** The size attribute, whatever it is called on this product. */
function dsb_size_attribute( array $product ): ?array {
	foreach ( (array) ( $product['attributes'] ?? array() ) as $a ) {
		if ( in_array( mb_strtolower( (string) ( $a['name'] ?? '' ) ), array( 'maat', 'size', 'pa_maat', 'maten' ), true ) ) {
			return $a;
		}
	}
	foreach ( (array) ( $product['attributes'] ?? array() ) as $a ) {
		if ( ! empty( $a['has_variations'] ) ) {
			return $a;
		}
	}
	return null;
}

function dsb_valid_lead( $raw ): ?array {
	if ( ! is_array( $raw ) ) {
		return null;
	}
	$a = $raw['min'] ?? null;
	$b = $raw['max'] ?? null;
	if ( ! is_numeric( $a ) || ! is_numeric( $b ) || $a < 1 || $b < $a || $b > 365 ) {
		return null;
	}
	return array(
		'min' => (int) round( $a ),
		'max' => (int) round( $b ),
	);
}

/**
 * The plugin's extension, checked field by field. Anything malformed reads as
 * "no plugin": no pre-orders, sold-out sizes closed.
 */
function dsb_ext( array $product ): ?array {
	$raw = $product['extensions']['dsb'] ?? null;
	if ( ! is_array( $raw ) || ! isset( $raw['variations'] ) || ! is_array( $raw['variations'] ) ) {
		return null;
	}
	$variations = array();
	foreach ( $raw['variations'] as $x ) {
		if ( ! is_array( $x ) ) {
			continue;
		}
		$status = in_array( $x['status'] ?? '', array( 'in_stock', 'preorder', 'sold_out' ), true ) ? $x['status'] : 'sold_out';
		$lead   = dsb_valid_lead( $x['lead_time'] ?? null );
		$size   = is_string( $x['size'] ?? null ) ? trim( dsb_decode( $x['size'] ) ) : '';
		if ( '' === $size ) {
			continue;
		}
		$variations[] = array(
			'id'        => (int) ( $x['id'] ?? 0 ),
			'size'      => $size,
			'status'    => 'preorder' === $status && ! $lead ? 'sold_out' : $status,
			'stock'     => is_int( $x['stock'] ?? null ) && $x['stock'] >= 0 ? (int) $x['stock'] : null,
			'lead_time' => 'preorder' === $status ? $lead : null,
			'blocked'   => in_array( $x['blocked'] ?? null, array( 'sale', 'no_lead_time', 'disabled' ), true ) ? $x['blocked'] : null,
		);
	}
	$c = $raw['campaign'] ?? null;
	return array(
		'preorders'       => true === ( $raw['preorders'] ?? null ),
		'lead_time'       => dsb_valid_lead( $raw['lead_time'] ?? null ),
		'variations'      => $variations,
		'reference_price' => is_numeric( $raw['reference_price'] ?? null ) && $raw['reference_price'] > 0 ? (int) $raw['reference_price'] : null,
		'campaign'        => is_array( $c ) && is_string( $c['name'] ?? null ) ? array(
			'id'      => (int) ( $c['id'] ?? 0 ),
			'name'    => $c['name'],
			'ends_at' => is_string( $c['ends_at'] ?? null ) ? $c['ends_at'] : null,
		) : null,
	);
}

/**
 * The size grid, each size with a status the cart will agree with — see
 * buildSizeOptions() in src/lib/woocommerce.ts for the rules.
 *
 * Returns a list of ['name', 'status', 'available', 'stock', 'variation_id',
 * 'lead_time'].
 */
function dsb_size_options( array $product, array $variations, ?array $ladder = null ): array {
	/* A simple product is sold as one item: there is no variation to carry a
	   size into the cart, whatever attribute terms it lists. The demo built a
	   ladder from such terms and showed an in-stock hat as sold out in every
	   size; the shop says it is in stock, so it is sold as one item. */
	if ( 'simple' === ( $product['type'] ?? '' ) ) {
		return array();
	}
	$ext = dsb_ext( $product );
	$out = array();
	if ( $ext && $ext['variations'] ) {
		$seen = array();
		foreach ( $ext['variations'] as $v ) {
			$k = dsb_norm_size( $v['size'] );
			if ( isset( $seen[ $k ] ) ) {
				continue;
			}
			$seen[ $k ] = true;
			$out[]      = array(
				'name'         => $v['size'],
				'status'       => $v['status'],
				'available'    => 'in_stock' === $v['status'],
				'stock'        => 'in_stock' === $v['status'] ? $v['stock'] : null,
				'variation_id' => $v['id'] ?: null,
				'lead_time'    => 'preorder' === $v['status'] ? $v['lead_time'] : null,
			);
		}
	} else {
		$attr = dsb_size_attribute( $product );
		$live = array();
		foreach ( $variations as $v ) {
			$value = dsb_variation_size( $v );
			if ( '' !== $value && ! empty( $v['is_in_stock'] ) ) {
				$live[ dsb_norm_size( $value ) ] = $v;
			}
		}
		$allowed = null;
		if ( $ladder ) {
			$allowed = array_flip( array_map( 'dsb_norm_size', $ladder ) );
		}
		$names = array();
		foreach ( (array) ( $attr['terms'] ?? array() ) as $t ) {
			$name = trim( dsb_decode( (string) ( $t['name'] ?? '' ) ) );
			$key  = dsb_norm_size( $name );
			if ( null === $allowed || isset( $allowed[ $key ] ) ) {
				$names[ $key ] = $name;
			}
		}
		foreach ( $live as $key => $v ) {
			$names[ $key ] = dsb_variation_size( $v );
		}
		foreach ( $names as $key => $name ) {
			$v     = $live[ $key ] ?? null;
			$out[] = array(
				'name'         => $name,
				'status'       => $v ? 'in_stock' : 'sold_out',
				'available'    => (bool) $v,
				'stock'        => $v && isset( $v['low_stock_remaining'] ) && null !== $v['low_stock_remaining'] ? (int) $v['low_stock_remaining'] : null,
				'variation_id' => $v ? (int) $v['id'] : null,
				'lead_time'    => null,
			);
		}
	}
	usort( $out, static fn( $a, $b ) => dsb_size_rank( $a['name'] ) <=> dsb_size_rank( $b['name'] ) );
	return $out;
}

/**
 * Orderable sizes for a card or a filter: the extension when present, else
 * the catalogue-wide index (no pre-orders then).
 */
function dsb_orderable_sizes( array $product, ?array $index ): array {
	$ext = dsb_ext( $product );
	if ( $ext && $ext['variations'] ) {
		$in  = array();
		$pre = array();
		foreach ( $ext['variations'] as $v ) {
			if ( 'in_stock' === $v['status'] ) {
				$in[] = $v['size'];
			} elseif ( 'preorder' === $v['status'] ) {
				$pre[] = $v['size'];
			}
		}
		return array(
			'in_stock' => $in,
			'preorder' => $pre,
		);
	}
	return array(
		'in_stock' => $index[ (int) ( $product['id'] ?? 0 ) ] ?? array(),
		'preorder' => array(),
	);
}

/* ------------------------------------------------------------------------
 * Cache invalidation
 * --------------------------------------------------------------------- */

foreach ( array(
	'woocommerce_update_product',
	'woocommerce_new_product',
	'woocommerce_delete_product',
	'woocommerce_trash_product',
	'woocommerce_update_product_variation',
	'woocommerce_product_set_stock',
	'woocommerce_variation_set_stock',
	'woocommerce_product_set_stock_status',
	'woocommerce_variation_set_stock_status',
	'edited_product_cat',
	'created_product_cat',
	'delete_product_cat',
	'edited_product_brand',
	'created_product_brand',
	'delete_product_brand',
	'dsb_sm_settings_saved',
	'dsb_sm_storefront_changed',
	'comment_post',
) as $dsb_hook ) {
	add_action( $dsb_hook, 'dsb_flush_cache_once' );
}
unset( $dsb_hook );

/** One bump per request, however many hooks fire during a save. */
function dsb_flush_cache_once(): void {
	static $done = false;
	if ( ! $done ) {
		$done = true;
		dsb_flush_cache();
	}
}

/* ------------------------------------------------------------------------
 * Covers — the photo that stands for a link
 * --------------------------------------------------------------------- */

/**
 * The product set a configured link opens, as the Store API takes it: a
 * category, a brand, or a collection the owner set up (its categories, else
 * its brands). Null for links that do not open a set of products.
 */
function dsb_link_query( $link ): ?array {
	if ( ! is_array( $link ) ) {
		return null;
	}
	$type  = (string) ( $link['type'] ?? '' );
	$value = (string) ( $link['value'] ?? '' );
	if ( '' === $value ) {
		return null;
	}
	if ( 'category' === $type ) {
		return array( 'category' => $value );
	}
	if ( 'brand' === $type ) {
		return array( 'brand' => $value );
	}
	if ( 'collection' === $type ) {
		foreach ( (array) dsb_c( 'collections', array() ) as $col ) {
			if ( ! is_array( $col ) || ( $col['slug'] ?? '' ) !== $value ) {
				continue;
			}
			$cats   = array_values( array_filter( array_map( 'strval', (array) ( $col['categories'] ?? array() ) ), 'strlen' ) );
			$brands = array_values( array_filter( array_map( 'strval', (array) ( $col['brands'] ?? array() ) ), 'strlen' ) );
			if ( $cats || $brands ) {
				return array_filter(
					array(
						'category' => $cats ? implode( ',', $cats ) : null,
						'brand'    => $brands ? implode( ',', $brands ) : null,
					)
				);
			}
			return null;
		}
		// No such collection: /collectie/<slug> falls back to the category.
		return array( 'category' => $value );
	}
	return null;
}

/**
 * The newest products of a set, in the order its page lists them before any
 * filter (date, newest first): each id, category and brand slugs, whether it
 * can be ordered, and — over the Store API — its photo. Null when the shop
 * could not be read.
 *
 * In the shop itself this is three small queries (ids, then meta and terms
 * for those ids in one go each), not a Store API page: the menu asks it for
 * some twenty sets every time the catalogue changes.
 */
function dsb_cover_candidates( array $query, int $limit = 60 ): ?array {
	$query = array_filter( $query, static fn( $v ) => is_string( $v ) && '' !== $v );
	if ( ! $query ) {
		return array();
	}
	$memo_key = md5( (string) wp_json_encode( array( $query, $limit ) ) );
	static $memo = array();
	if ( array_key_exists( $memo_key, $memo ) ) {
		return $memo[ $memo_key ];
	}

	if ( dsb_is_remote() || ! function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$res = dsb_api( '/wc/store/v1/products', $query + array( 'per_page' => min( 100, $limit ) ) );
		if ( ! $res['ok'] ) {
			return $memo[ $memo_key ] = null;
		}
		$out = array();
		foreach ( $res['data'] as $p ) {
			if ( ! is_array( $p ) ) {
				continue;
			}
			$im    = $p['images'][0] ?? null;
			$out[] = array(
				'id'        => (int) ( $p['id'] ?? 0 ),
				'cats'      => array_map( 'strval', array_column( (array) ( $p['categories'] ?? array() ), 'slug' ) ),
				'brands'    => array_map( 'strval', array_column( (array) ( $p['brands'] ?? array() ), 'slug' ) ),
				'orderable' => ! empty( $p['is_in_stock'] ),
				'image'     => is_array( $im ) && ! empty( $im['src'] ) ? array(
					'src'    => (string) $im['src'],
					'thumb'  => (string) ( ( $im['thumbnail'] ?? '' ) ?: $im['src'] ),
					'srcset' => (string) ( $im['srcset'] ?? '' ),
				) : null,
			);
		}
		return $memo[ $memo_key ] = $out;
	}

	// The Store API's own query: published, not hidden from the catalogue,
	// the terms with their children, newest first.
	$tax = array( 'relation' => 'AND' );
	foreach ( array(
		'category' => 'product_cat',
		'brand'    => 'product_brand',
	) as $k => $taxonomy ) {
		if ( isset( $query[ $k ] ) ) {
			$tax[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => array_values( array_filter( array_map( 'trim', explode( ',', $query[ $k ] ) ), 'strlen' ) ),
			);
		}
	}
	$vis  = wc_get_product_visibility_term_ids();
	$hide = array_values(
		array_filter(
			array(
				(int) ( $vis['exclude-from-catalog'] ?? 0 ),
				'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? (int) ( $vis['outofstock'] ?? 0 ) : 0,
			)
		)
	);
	if ( $hide ) {
		$tax[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => $hide,
			'operator' => 'NOT IN',
		);
	}
	$ids = get_posts(
		array(
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'fields'           => 'ids',
			'posts_per_page'   => $limit,
			'orderby'          => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'tax_query'        => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	$ids = array_map( 'intval', (array) $ids );
	if ( ! $ids ) {
		return $memo[ $memo_key ] = array();
	}
	update_postmeta_cache( $ids );
	update_object_term_cache( $ids, 'product' );
	$pre = class_exists( 'DSB_SM_Preorders' ) && method_exists( 'DSB_SM_Preorders', 'product_enabled' );

	$out = array();
	foreach ( $ids as $id ) {
		$cats   = get_the_terms( $id, 'product_cat' );
		$brands = taxonomy_exists( 'product_brand' ) ? get_the_terms( $id, 'product_brand' ) : array();
		$stock  = (string) get_post_meta( $id, '_stock_status', true );
		$open   = 'outofstock' !== $stock;
		if ( ! $open && $pre ) {
			// Sold out, but the owner takes pre-orders for it: the page lists it with the orderable ones.
			$product = wc_get_product( $id );
			$open    = $product instanceof WC_Product && DSB_SM_Preorders::product_enabled( $product );
		}
		$out[]  = array(
			'id'        => $id,
			'cats'      => is_array( $cats ) ? array_map( 'strval', wp_list_pluck( $cats, 'slug' ) ) : array(),
			'brands'    => is_array( $brands ) ? array_map( 'strval', wp_list_pluck( $brands, 'slug' ) ) : array(),
			'orderable' => $open,
			'image'     => null,
		);
	}
	return $memo[ $memo_key ] = $out;
}

/** A candidate's photo: src (full), thumb (the shop's thumbnail size), srcset. */
function dsb_cover_image( array $c ): ?array {
	if ( is_array( $c['image'] ?? null ) ) {
		return $c['image'];
	}
	$att = (int) get_post_thumbnail_id( (int) ( $c['id'] ?? 0 ) );
	if ( $att <= 0 ) {
		return null;
	}
	$src = (string) wp_get_attachment_image_url( $att, 'full' );
	if ( '' === $src ) {
		return null;
	}
	return array(
		'src'    => $src,
		'thumb'  => (string) ( wp_get_attachment_image_url( $att, 'woocommerce_thumbnail' ) ?: $src ),
		'srcset' => (string) wp_get_attachment_image_srcset( $att, 'full' ),
	);
}

/**
 * The photo that stands for a link: the first product a visitor sees on the
 * page it opens, taking the same order as that page (what can be ordered
 * first, newest first) and, for a department link, the same department.
 *
 * Two refinements keep a stray product off the tile:
 *  - $within: a menu item under "Sneakers" shows a sneaker, so the product
 *    must also carry one of these categories when the set has such products;
 *  - a set that is mostly one brand (Hermès Bouncing: 26 of 27 Hermès) shows
 *    that brand, so a product filed in the wrong category never fronts it.
 *
 * @param string|null $gender A department id: only its products count.
 * @param string[][]  $within Category lists tried in turn; the first one the
 *                            set has products in narrows the choice.
 * @return array{0: ?array, 1: bool} The photo (src, thumb, srcset) or null,
 *                                   and whether the shop could be read.
 */
function dsb_link_cover( $link, ?string $gender = null, array $within = array() ): array {
	$query = dsb_link_query( $link );
	if ( ! $query ) {
		return array( null, true );
	}
	$cands = dsb_cover_candidates( $query );
	if ( null === $cands ) {
		return array( null, false );
	}
	if ( ! $cands ) {
		return array( null, true );
	}

	// The page's own order before any filter: orderable first, then newest.
	$list = array_merge(
		array_values( array_filter( $cands, static fn( $c ) => $c['orderable'] ) ),
		array_values( array_filter( $cands, static fn( $c ) => ! $c['orderable'] ) )
	);
	if ( $gender ) {
		$in   = array_values( array_filter( $list, static fn( $c ) => dsb_product_in_gender( $c['cats'], $gender ) ) );
		$list = $in ? $in : $list;
	}
	foreach ( $within as $cats ) {
		$cats = array_values( array_filter( array_map( 'strval', (array) $cats ), 'strlen' ) );
		if ( ! $cats ) {
			continue;
		}
		$in = array_values( array_filter( $list, static fn( $c ) => (bool) array_intersect( $cats, $c['cats'] ) ) );
		if ( $in ) {
			$list = $in;
			break;
		}
	}
	if ( ! isset( $query['brand'] ) ) {
		$count = array();
		foreach ( $cands as $c ) {
			foreach ( array_unique( $c['brands'] ) as $b ) {
				$count[ $b ] = ( $count[ $b ] ?? 0 ) + 1;
			}
		}
		arsort( $count );
		$main = (string) key( $count );
		if ( '' !== $main && $count[ $main ] * 2 > count( $cands ) ) {
			$in   = array_values( array_filter( $list, static fn( $c ) => in_array( $main, $c['brands'], true ) ) );
			$list = $in ? $in : $list;
		}
	}
	foreach ( $list as $c ) {
		$img = dsb_cover_image( $c );
		if ( $img ) {
			return array( $img, true );
		}
	}
	return array( null, true );
}
