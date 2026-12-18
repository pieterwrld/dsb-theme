<?php
/**
 * Collection pages — categories, brands, the collections the owner sets up
 * in DSB Store Manager, the shop page, and the brands overview.
 *
 * The PHP twin of src/lib/collection.ts and of the three page files
 * (src/app/collectie/[slug], src/app/merk/[slug], src/app/merken): what a
 * page is, which products it holds, and what each product can be filtered by,
 * worked out once on the server. assets/js/collection.js then filters, counts
 * and sorts in the browser (CollectionBrowser.tsx), without a request per tick.
 *
 * The rules that matter (see collection.ts):
 *  - A size is only offered when it can be ordered: in stock, or a pre-order
 *    the shop's plugin has allowed. Sold-out sizes never reach a filter or a
 *    card.
 *  - "Direct leverbaar" and "pre-order" are kept apart all the way to the
 *    grid, so a pre-order never passes for stock.
 *  - Departments come from the shop's own gender categories; a product with
 *    none (most clothing, all accessories) counts for both.
 */

defined( 'ABSPATH' ) || exit;

/** Products per "Toon meer" step. */
const DSB_COL_PAGE = 24;

/** Department pages whose WooCommerce names are admin shorthand. */
const DSB_COL_DEPARTMENT_TITLES = array(
	'alle-producten'         => 'Alle producten',
	'men-shoes'              => 'Herenschoenen',
	'women-shoes'            => 'Damesschoenen',
	'men-slippers-sandals'   => 'Herenslippers',
	'women-slippers-sandals' => 'Damesslippers',
	'slippers-sandalen-2'    => 'Slippers & sandalen',
	'accessoires'            => 'Accessoires',
	'nieuw'                  => 'Nieuw binnen',
	'sale'                   => 'Sale',
	'bestsellers'            => 'Bestsellers',
	'trainers'               => 'Trainers',
);

const DSB_COL_PRICE_BUCKETS = array(
	array(
		'value' => 'tot-150',
		'label' => 'Tot € 150',
		'min'   => 0,
		'max'   => 15000,
	),
	array(
		'value' => '150-250',
		'label' => '€ 150 – € 250',
		'min'   => 15000,
		'max'   => 25000,
	),
	array(
		'value' => '250-500',
		'label' => '€ 250 – € 500',
		'min'   => 25000,
		'max'   => 50000,
	),
	array(
		'value' => '500-plus',
		'label' => '€ 500 en meer',
		'min'   => 50000,
		'max'   => null,
	),
);

const DSB_COL_SORTS = array(
	'aanbevolen' => 'Aanbevolen',
	'nieuw'      => 'Nieuwste eerst',
	'prijs-laag' => 'Prijs: laag – hoog',
	'prijs-hoog' => 'Prijs: hoog – laag',
	'korting'    => 'Hoogste korting',
);

/* ------------------------------------------------------------------------
 * Small helpers
 * --------------------------------------------------------------------- */

/** Dutch alphabetical order, as localeCompare( …, "nl" ) has it. */
function dsb_col_compare_nl( string $a, string $b ): int {
	static $collator = null;
	if ( null === $collator ) {
		$collator = class_exists( 'Collator' ) ? new Collator( 'nl_NL' ) : false;
	}
	if ( $collator ) {
		$r = $collator->compare( $a, $b );
		if ( false !== $r ) {
			return (int) $r;
		}
	}
	return strcasecmp( remove_accents( $a ), remove_accents( $b ) ) ?: strcmp( $a, $b );
}

/** "Hermès Bags" → "hermes-bags" (slugify in collection.ts). */
function dsb_col_slugify( string $s ): string {
	if ( class_exists( 'Normalizer' ) ) {
		$n = Normalizer::normalize( $s, Normalizer::FORM_D );
		$s = false !== $n ? (string) preg_replace( '/\p{Mn}+/u', '', $n ) : remove_accents( $s );
	} else {
		$s = remove_accents( $s );
	}
	$s = (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) );
	return trim( $s, '-' );
}

/** parseInt( raw, 10 ), 0 for anything that is not a number. */
function dsb_col_cents( $raw ): int {
	if ( is_int( $raw ) ) {
		return $raw;
	}
	return preg_match( '/^\s*([+-]?\d+)/', (string) $raw, $m ) ? (int) $m[1] : 0;
}

/** Normalised, de-duplicated, in ladder order (uniqueSorted). */
function dsb_col_unique_sorted( array $list ): array {
	$out = array();
	foreach ( $list as $s ) {
		$n = dsb_norm_size( (string) $s );
		if ( '' !== $n && ! in_array( $n, $out, true ) ) {
			$out[] = $n;
		}
	}
	usort( $out, static fn( $a, $b ) => dsb_size_rank( $a ) <=> dsb_size_rank( $b ) );
	return $out;
}

/** Shoe sizes and clothing sizes are offered apart, never in one grid. */
function dsb_col_size_shape( string $size ): ?string {
	if ( preg_match( '/^(ONE ?SIZE|OS|TU)$/', $size ) ) {
		return null;
	}
	if ( preg_match( '#^\d+(\.\d+)?( \d/\d)?$#', $size ) ) {
		return 'shoe';
	}
	if ( preg_match( '/^(XXS|XS|S|M|L|XL|XXL|XXXL|\dXL)$/', $size ) ) {
		return 'clothing';
	}
	return 'other';
}

/* ------------------------------------------------------------------------
 * What the page is
 * --------------------------------------------------------------------- */

/** The nav's own label for a category, else WooCommerce's, cleaned (categoryLabel). */
function dsb_col_category_label( string $slug, array $categories ): string {
	if ( isset( DSB_COL_DEPARTMENT_TITLES[ $slug ] ) ) {
		return DSB_COL_DEPARTMENT_TITLES[ $slug ];
	}
	foreach ( (array) dsb_c( 'navigation.menus', array() ) as $items ) {
		foreach ( (array) $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			foreach ( array_merge( array( $item ), (array) ( $item['children'] ?? array() ) ) as $node ) {
				$link  = (array) ( $node['link'] ?? array() );
				$label = (string) ( $node['label'] ?? '' );
				if ( 'category' === ( $link['type'] ?? '' ) && ( $link['value'] ?? '' ) === $slug && ! preg_match( '/^alle\b/i', $label ) ) {
					return $label;
				}
			}
		}
	}
	foreach ( $categories as $c ) {
		if ( ( $c['slug'] ?? '' ) === $slug ) {
			return dsb_clean_name( (string) ( $c['name'] ?? '' ) );
		}
	}
	return dsb_decode( $slug );
}

/** Every brand term with products, names decoded (fetchBrands). */
function dsb_col_brands(): array {
	$out = array();
	foreach ( dsb_brand_terms() as $b ) {
		if ( ! is_array( $b ) || ! is_string( $b['slug'] ?? null ) || (int) ( $b['count'] ?? 0 ) <= 0 ) {
			continue;
		}
		$out[] = array(
			'slug'  => $b['slug'],
			'name'  => dsb_decode( (string) ( $b['name'] ?? $b['slug'] ) ),
			'count' => (int) $b['count'],
		);
	}
	return $out;
}

/**
 * A collection the owner set up in the plugin wins, then a WooCommerce
 * category (resolveCollection). Null when it is neither.
 */
function dsb_col_resolve_collection( string $slug, array $categories ): ?array {
	foreach ( (array) dsb_c( 'collections', array() ) as $col ) {
		if ( ! is_array( $col ) || ( $col['slug'] ?? '' ) !== $slug || false === ( $col['enabled'] ?? true ) ) {
			continue;
		}
		$cats   = array_values( array_filter( array_map( 'strval', (array) ( $col['categories'] ?? array() ) ), 'strlen' ) );
		$brands = array_values( array_filter( array_map( 'strval', (array) ( $col['brands'] ?? array() ) ), 'strlen' ) );
		if ( $cats || $brands ) {
			$subtitle = trim( (string) ( $col['subtitle'] ?? '' ) );
			return array(
				'kind'       => 'collection',
				'slug'       => $slug,
				'title'      => (string) ( $col['title'] ?? '' ),
				'subtitle'   => '' !== $subtitle ? $subtitle : null,
				'query'      => array(
					'category' => $cats ? implode( ',', $cats ) : null,
					'brand'    => $brands ? implode( ',', $brands ) : null,
				),
				'categories' => $cats,
				'eyebrow'    => 'Collectie',
			);
		}
		break;
	}
	return dsb_col_category_spec( $slug, $categories );
}

/** A WooCommerce category as a page. */
function dsb_col_category_spec( string $slug, array $categories ): ?array {
	foreach ( $categories as $c ) {
		if ( ( $c['slug'] ?? '' ) === $slug ) {
			return array(
				'kind'       => 'category',
				'slug'       => $slug,
				'title'      => dsb_col_category_label( $slug, $categories ),
				'subtitle'   => null,
				'query'      => array( 'category' => $slug ),
				'categories' => array(),
				'eyebrow'    => 'Collectie',
			);
		}
	}
	return null;
}

/**
 * A brand page, with the other brands as a row of links: the owner's
 * featured brands first, then by size (src/app/merk/[slug]/page.tsx).
 */
function dsb_col_brand_spec( string $slug ): ?array {
	$brands = dsb_col_brands();
	$brand  = null;
	foreach ( $brands as $b ) {
		if ( $b['slug'] === $slug ) {
			$brand = $b;
			break;
		}
	}
	if ( ! $brand ) {
		return null;
	}

	$hidden   = array_flip( array_map( 'strval', (array) dsb_c( 'navigation.brands.hidden', array() ) ) );
	$featured = array_values( array_map( 'strval', (array) dsb_c( 'navigation.brands.featured', array() ) ) );
	$links    = array_values( array_filter( $brands, static fn( $b ) => ! isset( $hidden[ $b['slug'] ] ) || $b['slug'] === $slug ) );
	usort(
		$links,
		static function ( $a, $b ) use ( $featured ) {
			$fa = array_search( $a['slug'], $featured, true );
			$fb = array_search( $b['slug'], $featured, true );
			if ( false !== $fa || false !== $fb ) {
				return ( false === $fa ? 99 : $fa ) - ( false === $fb ? 99 : $fb );
			}
			return $b['count'] - $a['count'];
		}
	);
	$nav = array(
		array(
			'slug'  => '',
			'label' => 'Alle merken',
			'count' => -1,
			'href'  => dsb_brands_url(),
		),
	);
	foreach ( $links as $b ) {
		$nav[] = array(
			'slug'  => $b['slug'],
			'label' => $b['name'],
			'count' => $b['count'],
			'href'  => dsb_brand_url( $b['slug'] ),
		);
	}

	return array(
		'kind'       => 'brand',
		'slug'       => $slug,
		'title'      => $brand['name'],
		'subtitle'   => null,
		'query'      => array( 'brand' => $slug ),
		'categories' => array(),
		'eyebrow'    => 'Merk',
		'brand_nav'  => array(
			'links'  => $nav,
			'active' => $slug,
		),
	);
}

/** The shop page: every product. */
function dsb_col_shop_spec(): array {
	return array(
		'kind'       => 'shop',
		'slug'       => '',
		'title'      => DSB_COL_DEPARTMENT_TITLES['alle-producten'],
		'subtitle'   => null,
		'query'      => array(),
		'categories' => array(),
		'eyebrow'    => 'Collectie',
	);
}

/** The "Categorie" facet: a collection's own parts, else the collections (facetGroups). */
function dsb_col_facet_groups( array $spec, array $categories ): array {
	if ( 'collection' === $spec['kind'] && count( $spec['categories'] ) > 1 ) {
		return array_map(
			static fn( $slug ) => array(
				'key'        => $slug,
				'label'      => dsb_col_category_label( $slug, $categories ),
				'categories' => array( $slug ),
			),
			$spec['categories']
		);
	}
	$out = array();
	foreach ( (array) dsb_c( 'collections', array() ) as $c ) {
		if ( ! is_array( $c ) || false === ( $c['enabled'] ?? true ) ) {
			continue;
		}
		$cats = array_values( array_map( 'strval', (array) ( $c['categories'] ?? array() ) ) );
		if ( ! $cats ) {
			continue;
		}
		$out[] = array(
			'key'        => (string) ( $c['slug'] ?? '' ),
			'label'      => (string) ( $c['title'] ?? '' ),
			'categories' => $cats,
		);
	}
	return $out;
}

/* ------------------------------------------------------------------------
 * What each product can be filtered by
 * --------------------------------------------------------------------- */

/**
 * One product's facts (browseItem). `$index` is the catalogue-wide in-stock
 * size index (null when it could not be read): with the plugin its extension
 * wins, as it also knows pre-orders.
 */
function dsb_col_browse_item( array $p, int $rank, ?array $index, array $groups ): array {
	$slugs = array();
	foreach ( (array) ( $p['categories'] ?? array() ) as $c ) {
		$slugs[] = (string) ( $c['slug'] ?? '' );
	}
	$price    = dsb_col_cents( $p['prices']['price'] ?? '' );
	$regular  = dsb_col_cents( $p['prices']['regular_price'] ?? '' );
	$variable = 'variable' === ( $p['type'] ?? '' ) || count( (array) ( $p['variations'] ?? array() ) ) > 0;

	$in  = array();
	$pre = array();
	$ext = dsb_ext( $p );
	if ( $ext && $ext['variations'] ) {
		$in_raw  = array();
		$pre_raw = array();
		foreach ( $ext['variations'] as $v ) {
			if ( 'in_stock' === $v['status'] ) {
				$in_raw[] = $v['size'];
			} elseif ( 'preorder' === $v['status'] ) {
				$pre_raw[] = $v['size'];
			}
		}
		$in  = dsb_col_unique_sorted( $in_raw );
		$pre = dsb_col_unique_sorted( $pre_raw );
	} elseif ( $variable && null !== $index ) {
		$in = dsb_col_unique_sorted( $index[ (int) ( $p['id'] ?? 0 ) ] ?? array() );
	}

	if ( $in ) {
		$status = 'in_stock';
	} elseif ( $pre ) {
		// Orderable as a pre-order wins over a 0 parent price: an all-sold-out
		// pre-order product aggregates to price 0 but is still buyable.
		$status = 'preorder';
	} elseif ( $price <= 0 ) {
		// No sellable price and nothing orderable: "Uitverkocht" when it can't
		// be bought (a variable product with no live variations), only
		// "unpriced" (price on request) when it genuinely still is purchasable.
		$status = dsb_is_sold_out( $p ) ? 'sold_out' : 'unpriced';
	} elseif ( $variable && ( null !== $index || $ext ) ) {
		$status = 'sold_out';
	} else {
		$status = ! empty( $p['is_in_stock'] ) ? 'in_stock' : 'sold_out';
	}

	$brand   = dsb_brand_label( $p );
	$brand   = '' !== $brand ? $brand : 'Overig';
	$genders = array();
	foreach ( array_keys( dsb_gender_categories() ) as $g ) {
		if ( dsb_product_in_gender( $slugs, (string) $g ) ) {
			$genders[] = (string) $g;
		}
	}
	$in_groups = array();
	foreach ( $groups as $g ) {
		if ( array_intersect( $g['categories'], $slugs ) ) {
			$in_groups[] = $g['key'];
		}
	}

	return array(
		'id'       => (int) ( $p['id'] ?? 0 ),
		'brand'    => $brand,
		'brandKey' => (string) ( $p['brands'][0]['slug'] ?? dsb_col_slugify( $brand ) ),
		'genders'  => $genders,
		'groups'   => $in_groups,
		'inStock'  => $in,
		'preorder' => $pre,
		'status'   => $status,
		'price'    => $price,
		'discount' => ! empty( $p['on_sale'] ) && $regular > $price && $price > 0 ? (int) round( ( $regular - $price ) / $regular * 100 ) : 0,
		'rank'     => $rank,
	);
}

/** Every product's facts plus the page's facets (buildCollection). */
function dsb_col_build( array $products, ?array $index, array $groups ): array {
	$items = array();
	foreach ( array_values( $products ) as $i => $p ) {
		$items[] = dsb_col_browse_item( $p, $i, $index, $groups );
	}
	$used = array();
	foreach ( $items as $it ) {
		foreach ( $it['groups'] as $k ) {
			$used[ $k ] = true;
		}
	}
	$sizes_known = null !== $index;
	if ( ! $sizes_known ) {
		foreach ( $products as $p ) {
			$ext = dsb_ext( $p );
			if ( $ext && $ext['variations'] ) {
				$sizes_known = true;
				break;
			}
		}
	}
	$has_pre = false;
	foreach ( $items as $it ) {
		if ( $it['preorder'] ) {
			$has_pre = true;
			break;
		}
	}
	$genders = array();
	foreach ( (array) dsb_c( 'navigation.genders', array() ) as $g ) {
		$genders[] = array(
			'id'    => (string) ( $g['id'] ?? '' ),
			'label' => (string) ( $g['label'] ?? '' ),
		);
	}
	return array(
		'items'        => $items,
		'groups'       => array_values(
			array_map(
				static fn( $g ) => array(
					'key'   => $g['key'],
					'label' => $g['label'],
				),
				array_filter( $groups, static fn( $g ) => isset( $used[ $g['key'] ] ) )
			)
		),
		'genders'      => $genders,
		'hasPreorders' => $has_pre,
		'sizesKnown'   => $sizes_known,
	);
}

/**
 * Lift the owner's pinned products to the front of a fetched set, in the order
 * they pinned them (DSB Store Manager → Volgorde). Everything else keeps its
 * original, newest-first order behind them. A product that was pinned but is
 * not in this set is skipped — nothing is invented.
 *
 * The context key is "<kind>:<slug>"; it is a no-op for the shop, for an empty
 * slug, or when no order is stored (or the plugin is absent, so dsb_c has no
 * 'ordering' map). Order here becomes each item's `rank`, so both the first
 * paint and the default "Aanbevolen" sort honour it.
 *
 * @param array[] $products Store API products (each with an 'id').
 * @return array[]
 */
function dsb_col_apply_manual_order( array $products, string $kind, string $slug ): array {
	if ( '' === $slug || ! in_array( $kind, array( 'collection', 'brand', 'category' ), true ) ) {
		return $products;
	}
	$map = dsb_c( 'ordering', array() );
	$pin = is_array( $map ) ? ( $map[ $kind . ':' . $slug ] ?? null ) : null;
	if ( ! is_array( $pin ) || ! $pin ) {
		return $products;
	}

	$rank = array();
	foreach ( array_values( $pin ) as $pos => $pid ) {
		$rank[ (int) $pid ] = $pos;
	}

	$front = array();
	$tail  = array();
	foreach ( $products as $product ) {
		$id = (int) ( $product['id'] ?? 0 );
		if ( $id > 0 && isset( $rank[ $id ] ) ) {
			$front[ $rank[ $id ] ] = $product;
		} else {
			$tail[] = $product;
		}
	}
	ksort( $front, SORT_NUMERIC );

	return array_merge( array_values( $front ), $tail );
}

/**
 * The order of the first render ("Aanbevolen", no filter): what cannot be
 * ordered — sold out, or no price — sinks, the rest keeps the shop's order.
 *
 * @return int[] Indexes into $items.
 */
function dsb_col_default_order( array $items ): array {
	$order = array_keys( $items );
	$can   = static fn( $it ) => 'in_stock' === $it['status'] || 'preorder' === $it['status'];
	usort(
		$order,
		static fn( $a, $b ) => ( (int) $can( $items[ $b ] ) - (int) $can( $items[ $a ] ) ) ?: ( $items[ $a ]['rank'] <=> $items[ $b ]['rank'] )
	);
	return $order;
}

/* ------------------------------------------------------------------------
 * The first render — the same markup collection.js renders, with no
 * filter set, so nothing moves when the script takes over.
 * --------------------------------------------------------------------- */

/** A quick-filter pill (chip()). */
function dsb_col_chip_class( bool $on ): string {
	return 'flex h-9 flex-shrink-0 items-center whitespace-nowrap rounded-full border px-3.5 text-[11.5px] font-semibold uppercase tracking-[0.1em] transition-colors duration-150 '
		. ( $on ? 'border-foreground bg-foreground text-background' : 'border-[var(--color-border-custom)] text-muted hover:border-foreground hover:text-foreground' );
}

/** One row of quick filters (QuickRow); $inner is trusted markup. */
function dsb_col_quick_row_html( string $label, string $aria, bool $tight, string $key, string $inner ): string {
	return '<div role="group" aria-label="' . esc_attr( $aria ) . '" class="shell ' . ( $tight ? 'pb-3.5 pt-0.5' : 'py-3.5' ) . '" data-key="' . esc_attr( $key ) . '">'
		. '<div class="relative flex items-center gap-3">'
		. '<span class="eyebrow hidden w-14 flex-shrink-0 text-muted sm:block">' . esc_html( $label ) . '</span>'
		. '<span aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 z-10 w-12 bg-gradient-to-l from-background to-transparent"></span>'
		. '<div class="scrollbar-hide relative -my-1 flex min-w-0 flex-1 items-center gap-2 overflow-x-auto py-1 pr-12">' . $inner . '</div>'
		. '</div></div>';
}

/** The pill's count. */
function dsb_col_chip_count_html( int $count, bool $on ): string {
	return '<span class="num ml-1.5 text-[10px] font-normal tracking-normal ' . ( $on ? 'text-background/55' : 'text-[var(--color-muted-dark)]' ) . '">' . (int) $count . '</span>';
}

/**
 * The quick filters with nothing chosen: merk (or, on a brand page, the
 * other brands as links) and maat.
 */
function dsb_col_quick_html( array $data, ?array $brand_nav ): string {
	$items = $data['items'];
	$h     = '';

	if ( $brand_nav ) {
		if ( count( $brand_nav['links'] ) > 1 ) {
			$inner = '';
			foreach ( $brand_nav['links'] as $b ) {
				$on     = $b['slug'] === $brand_nav['active'];
				$inner .= '<a data-key="' . esc_attr( 'b:' . $b['slug'] ) . '" href="' . esc_url( $b['href'] ) . '"' . ( $on ? ' aria-current="page"' : '' ) . ' class="' . esc_attr( dsb_col_chip_class( $on ) ) . '">'
					. esc_html( $b['label'] ) . ( $b['count'] >= 0 ? dsb_col_chip_count_html( (int) $b['count'], $on ) : '' ) . '</a>';
			}
			$h .= dsb_col_quick_row_html( 'Merken', 'Andere merken', false, 'row-merk', $inner );
		}
	} else {
		// known.brands: first appearance order, the last item's label, a count.
		$brands = array();
		foreach ( $items as $it ) {
			$brands[ $it['brandKey'] ] = array(
				'value' => $it['brandKey'],
				'label' => $it['brand'],
				'count' => ( $brands[ $it['brandKey'] ]['count'] ?? 0 ) + 1,
			);
		}
		$brands = array_values( $brands );
		usort( $brands, static fn( $a, $b ) => dsb_col_compare_nl( $a['label'], $b['label'] ) );
		usort( $brands, static fn( $a, $b ) => $b['count'] - $a['count'] );
		if ( count( $brands ) > 1 ) {
			$inner = '<button type="button" data-key="b:" data-act="merk-all" aria-pressed="true" class="' . esc_attr( dsb_col_chip_class( true ) ) . '">Alle merken</button>';
			foreach ( $brands as $b ) {
				$inner .= '<button type="button" data-key="' . esc_attr( 'b:' . $b['value'] ) . '" data-act="merk" data-v="' . esc_attr( $b['value'] ) . '" aria-pressed="false" class="' . esc_attr( dsb_col_chip_class( false ) ) . '">'
					. esc_html( $b['label'] ) . dsb_col_chip_count_html( $b['count'], false ) . '</button>';
			}
			$h .= dsb_col_quick_row_html( 'Merk', 'Filter op merk', false, 'row-merk', $inner );
		}
	}

	$sizes = $data['sizesKnown'] ? dsb_col_size_groups( $items ) : array();
	$quick = array();
	foreach ( $sizes as $gi => $g ) {
		foreach ( $g['facets'] as $i => $s ) {
			$quick[] = $s + array( 'divider' => $gi > 0 && 0 === $i );
		}
	}
	if ( count( $quick ) > 1 ) {
		$inner = '<button type="button" data-key="s:" data-act="maat-all" aria-pressed="true" class="' . esc_attr( dsb_col_chip_class( true ) ) . '">Alle maten</button>';
		foreach ( $quick as $s ) {
			$empty  = 0 === $s['count'];
			$inner .= '<span data-key="' . esc_attr( 's:' . $s['value'] ) . '" class="flex flex-shrink-0 items-center">'
				. ( $s['divider'] ? '<span aria-hidden="true" class="mx-1.5 h-5 w-px bg-[var(--color-border-custom)]"></span>' : '' )
				. '<button type="button" data-act="maat" data-v="' . esc_attr( $s['value'] ) . '" aria-pressed="false"' . ( $empty ? ' disabled' : '' )
				. ' class="num h-9 min-w-[2.75rem] rounded-full border px-3 text-[12.5px] font-medium transition-colors duration-150 '
				. ( $empty ? 'cursor-not-allowed border-[var(--color-border-custom)] text-[var(--color-muted-dark)] line-through decoration-[var(--color-muted-dark)]/60' : 'border-[var(--color-border-custom)] text-foreground hover:border-foreground' ) . '">'
				. esc_html( $s['value'] ) . '<span class="sr-only">' . esc_html( $empty ? ' — geen modellen' : ' — ' . $s['count'] . ' modellen' ) . '</span></button></span>';
		}
		$h .= dsb_col_quick_row_html( 'Maat', 'Filter op maat', true, 'row-maat', $inner );
	}
	return $h;
}

/**
 * The size facets with nothing chosen, by shape: shoe sizes, clothing sizes,
 * the rest. Each: value, count (models orderable in that size).
 */
function dsb_col_size_groups( array $items ): array {
	$known = array();
	foreach ( $items as $it ) {
		foreach ( array_merge( $it['inStock'], $it['preorder'] ) as $s ) {
			$known[ $s ] = true;
		}
	}
	$by_shape = array();
	foreach ( array_keys( $known ) as $s ) {
		$s     = (string) $s;
		$shape = dsb_col_size_shape( $s );
		if ( $shape ) {
			$by_shape[ $shape ][] = $s;
		}
	}
	$out = array();
	foreach ( array( 'shoe', 'clothing', 'other' ) as $k ) {
		if ( empty( $by_shape[ $k ] ) ) {
			continue;
		}
		$list = $by_shape[ $k ];
		usort( $list, static fn( $a, $b ) => dsb_size_rank( $a ) <=> dsb_size_rank( $b ) );
		$facets = array();
		foreach ( $list as $s ) {
			$n = 0;
			foreach ( $items as $it ) {
				if ( in_array( $s, $it['inStock'], true ) || in_array( $s, $it['preorder'], true ) ) {
					++$n;
				}
			}
			$facets[] = array(
				'value' => $s,
				'count' => $n,
			);
		}
		$out[] = array(
			'key'    => $k,
			'facets' => $facets,
		);
	}
	return $out;
}

/** Toolbar and (empty) chip row, as collection.js renders them unfiltered. */
function dsb_col_bar_html( int $total ): string {
	$options = '';
	foreach ( DSB_COL_SORTS as $value => $label ) {
		$options .= '<option value="' . esc_attr( $value ) . '"' . ( 'aanbevolen' === $value ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
	}
	return '<div class="shell flex items-center gap-3 py-3" data-key="bar">'
		. '<p class="flex-shrink-0 whitespace-nowrap text-[12.5px] text-muted" aria-live="polite"><span class="num font-semibold text-foreground">' . (int) $total . '</span> ' . ( 1 === $total ? 'model' : 'modellen' ) . '</p>'
		. '<label class="relative ml-auto min-w-0 max-w-[13rem] flex-1"><span class="sr-only">Sorteren</span>'
		. '<select data-col-sort class="h-10 w-full appearance-none truncate rounded-[3px] border border-[var(--color-border-custom)] bg-background pl-3 pr-8 text-[12px] font-medium transition-colors hover:border-foreground focus-visible:border-foreground">' . $options . '</select>'
		. '<svg aria-hidden="true" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>'
		. '</label>'
		. '<button type="button" data-act="open" aria-expanded="false" aria-controls="dsb-col-filters" class="flex h-10 flex-shrink-0 items-center gap-2 rounded-[3px] border border-foreground bg-foreground px-3.5 text-[12px] font-semibold uppercase tracking-[0.09em] text-background transition-colors duration-150 hover:bg-[#262626]">'
		. '<svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M3 6h18M6 12h12M10 18h4"></path></svg>Filters</button>'
		. '</div>';
}

/** "Je hebt 24 van 172 modellen gezien" and "Toon meer". */
function dsb_col_more_html( int $shown, int $total ): string {
	if ( $total <= $shown ) {
		return '';
	}
	return '<div class="mt-14 flex flex-col items-center gap-4">'
		. '<p class="text-[12.5px] text-muted">Je hebt <span class="num font-semibold text-foreground">' . (int) $shown . '</span> van <span class="num">' . (int) $total . '</span> modellen gezien</p>'
		. '<div aria-hidden="true" class="h-[2px] w-48 overflow-hidden rounded-full bg-[var(--color-border-custom)]"><div class="h-full bg-foreground transition-[width] duration-500" style="width:' . esc_attr( (string) wp_json_encode( $shown / $total * 100 ) ) . '%"></div></div>'
		. '<button type="button" data-act="more" class="btn btn--md btn-outline-dark mt-1">Toon meer</button>'
		. '</div>';
}

/**
 * A card for the grid: the shared product card, tagged with its product id
 * so the script can order and show it. Cards past the first page start
 * hidden; their images are lazy, so they cost nothing until shown.
 */
function dsb_col_card_html( array $product, array $item, int $position ): string {
	$html = dsb_product_card_html(
		$product,
		array(
			'priority'   => $position < 4,
			'sold_out'   => 'sold_out' === $item['status'],
			'sizes_left' => count( $item['inStock'] ),
		)
	);
	$attrs = ' data-pid="' . (int) $item['id'] . '"' . ( $position >= DSB_COL_PAGE ? ' hidden' : '' );
	return (string) preg_replace( '/^<article\b/', '<article' . $attrs, $html, 1 );
}

/* ------------------------------------------------------------------------
 * Brands overview
 * --------------------------------------------------------------------- */

/**
 * The brands for /merken/ (buildNav's brands): hidden ones dropped, the
 * owner's featured ones first in their own order, then A–Z. Each: name, slug,
 * href, image (configured, else a featured brand's first product photo),
 * featured, count.
 */
function dsb_col_brand_models(): array {
	$terms    = dsb_col_brands();
	$hidden   = array_flip( array_map( 'strval', (array) dsb_c( 'navigation.brands.hidden', array() ) ) );
	$slugs    = array_column( $terms, 'slug' );
	$featured = array_values(
		array_filter(
			array_map( 'strval', (array) dsb_c( 'navigation.brands.featured', array() ) ),
			static fn( $s ) => in_array( $s, $slugs, true ) && ! isset( $hidden[ $s ] )
		)
	);
	// The plugin stores {brand, image}; accept {slug, image} as well.
	$images = array();
	foreach ( (array) dsb_c( 'navigation.brands.images', array() ) as $x ) {
		if ( ! is_array( $x ) ) {
			continue;
		}
		$key = (string) ( $x['brand'] ?? ( $x['slug'] ?? '' ) );
		if ( '' !== $key && dsb_has_image( $x['image'] ?? null ) ) {
			$images[ $key ] = dsb_asset_url( (string) $x['image']['url'] );
		}
	}

	$out = array();
	foreach ( $terms as $b ) {
		if ( isset( $hidden[ $b['slug'] ] ) ) {
			continue;
		}
		$is_featured = in_array( $b['slug'], $featured, true );
		$image       = $images[ $b['slug'] ] ?? null;
		if ( null === $image && $is_featured ) {
			$image = dsb_col_brand_thumb( $b['slug'] );
		}
		$out[] = array(
			'name'     => $b['name'],
			'slug'     => $b['slug'],
			'href'     => dsb_brand_url( $b['slug'] ),
			'image'    => $image,
			'featured' => $is_featured,
			'count'    => $b['count'],
		);
	}
	usort(
		$out,
		static function ( $a, $b ) use ( $featured ) {
			$fa = array_search( $a['slug'], $featured, true );
			$fb = array_search( $b['slug'], $featured, true );
			if ( false !== $fa || false !== $fb ) {
				return ( false === $fa ? 99 : $fa ) - ( false === $fb ? 99 : $fb );
			}
			return dsb_col_compare_nl( $a['name'], $b['name'] );
		}
	);
	return $out;
}

/** A brand's first product photo, thumbnail size (linkThumb). */
function dsb_col_brand_thumb( string $slug ): ?string {
	$list = dsb_products(
		array(
			'per_page' => 1,
			'brand'    => $slug,
		)
	);
	$im   = $list[0]['images'][0] ?? null;
	$url  = is_array( $im ) ? (string) ( $im['thumbnail'] ?? ( $im['src'] ?? '' ) ) : '';
	return '' !== $url ? $url : null;
}

/* ------------------------------------------------------------------------
 * Head
 * --------------------------------------------------------------------- */

/**
 * The page description the storefront sets (generateMetadata). Routed views
 * have no WordPress object an SEO plugin could describe, so the view hands
 * its own over; with an SEO plugin active, that plugin speaks.
 */
function dsb_col_set_description( string $text ): void {
	$GLOBALS['dsb_col_description'] = $text;
}

add_action(
	'wp_head',
	static function () {
		if ( empty( $GLOBALS['dsb_col_description'] ) || defined( 'AIOSEO_VERSION' ) || defined( 'WPSEO_VERSION' ) ) {
			return;
		}
		echo '<meta name="description" content="' . esc_attr( (string) $GLOBALS['dsb_col_description'] ) . '">' . "\n";
	},
	2
);
