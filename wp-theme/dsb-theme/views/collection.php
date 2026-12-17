<?php
/**
 * A collection page: a WooCommerce category, a brand, a collection the owner
 * set up in DSB Store Manager, or the shop (CollectionView.tsx and the pages
 * src/app/collectie/[slug], src/app/merk/[slug]).
 *
 * Masthead, quick filters, the grid with its filter drawer, the brand strip.
 *
 * @var array $args kind ('category'|'brand'|'collection'|'shop'), slug.
 */

defined( 'ABSPATH' ) || exit;

$dsb_kind = (string) ( $args['kind'] ?? '' );
$dsb_slug = (string) ( $args['slug'] ?? '' );

switch ( $dsb_kind ) {
	case 'collection':
		$dsb_spec = '' !== $dsb_slug ? dsb_col_resolve_collection( $dsb_slug, dsb_categories() ) : null;
		if ( ! $dsb_spec && '' !== $dsb_slug ) {
			// Old brand links (/collectie/dior) land on the brand page.
			foreach ( dsb_col_brands() as $dsb_brand ) {
				if ( $dsb_brand['slug'] === $dsb_slug ) {
					wp_safe_redirect( dsb_brand_url( $dsb_slug ), 301 );
					exit;
				}
			}
		}
		break;
	case 'category':
		$dsb_spec = '' !== $dsb_slug ? dsb_col_category_spec( $dsb_slug, dsb_categories() ) : null;
		break;
	case 'brand':
		$dsb_spec = '' !== $dsb_slug ? dsb_col_brand_spec( $dsb_slug ) : null;
		break;
	case 'shop':
		$dsb_spec = dsb_col_shop_spec();
		break;
	default:
		$dsb_spec = null;
}

if ( ! $dsb_spec ) {
	dsb_not_found();
}

dsb_set_title( $dsb_spec['title'] );
dsb_col_set_description( $dsb_spec['subtitle'] ?? sprintf( 'Shop %s bij DripStoreBro. Filter op maat en zie direct wat leverbaar is.', $dsb_spec['title'] ) );

// Ask the API for this set directly: fetching the catalogue and filtering
// here would silently drop everything past the first page.
$dsb_products = dsb_all_products( $dsb_spec['query'] );
// The owner's manual order (DSB Store Manager → Volgorde) leads; the rest
// keeps its newest-first order behind it.
$dsb_products = dsb_col_apply_manual_order( $dsb_products, (string) $dsb_spec['kind'], (string) $dsb_spec['slug'] );
$dsb_data     = dsb_col_build( $dsb_products, dsb_size_index(), dsb_col_facet_groups( $dsb_spec, dsb_categories() ) );

get_header();

get_template_part(
	'parts/collection/masthead',
	null,
	array(
		'spec' => $dsb_spec,
		'data' => $dsb_data,
	)
);

if ( ! $dsb_data['items'] ) {
	?>
	<div class="shell py-24 text-center">
		<p class="text-[15px] font-semibold">Nog niets in deze collectie.</p>
		<p class="mx-auto mt-2 max-w-sm text-[13px] leading-relaxed text-muted">Zoek je iets specifieks? Stuur ons gerust een WhatsApp.</p>
	</div>
	<?php
} else {
	get_template_part(
		'parts/collection/browser',
		null,
		array(
			'spec'     => $dsb_spec,
			'data'     => $dsb_data,
			'products' => array_values( $dsb_products ),
		)
	);
}

dsb_brand_strip();

get_footer();
