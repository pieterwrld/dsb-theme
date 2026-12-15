<?php
/**
 * The product page (src/app/product/[slug]/page.tsx):
 *
 *   buy column (parts/product/buy-box.php) → same brand rail → ink band →
 *   cross-department rail → photo reviews → about strip → FAQ → brand band
 *
 * Args: `id` (single-product.php, the shop itself) or `slug` (the remote
 * route in local development). Either resolves to the variable parent: a slug
 * that names a single variation still shows the whole product.
 *
 * @var array $args
 */

defined( 'ABSPATH' ) || exit;

$args    = isset( $args ) && is_array( $args ) ? $args : array();
$pdp_ref = ! empty( $args['id'] ) ? (int) $args['id'] : (string) ( $args['slug'] ?? '' );
$product = ( 0 !== $pdp_ref && '' !== $pdp_ref ) ? dsb_product( $pdp_ref ) : null;

if ( ! $product || empty( $product['id'] ) ) {
	dsb_not_found();
}

$pdp = dsb_pdp_context( $product );

dsb_set_title( dsb_decode( (string) ( $product['name'] ?? '' ) ) );
dsb_pdp_head_meta( $product );

get_header();

get_template_part( 'parts/product/buy-box', null, $pdp );

$pdp_brand_ref = dsb_brand_ref( $product );

if ( function_exists( 'dsb_product_rail' ) ) {
	dsb_product_rail(
		array(
			'products'   => dsb_pdp_same_brand( $product ),
			'title_html' => 'Meer van <span class="tone-em">' . esc_html( $pdp_brand_ref['name'] ?? $pdp['brand'] ) . '</span>',
			'intro'      => 'Ontdek andere modellen uit dezelfde collectie.',
			'link'       => $pdp_brand_ref ? array(
				'label' => 'Bekijk de collectie',
				'href'  => dsb_brand_url( $pdp_brand_ref['slug'] ),
			) : null,
			'tone'       => 'off',
		)
	);
}

dsb_accent_band();

if ( function_exists( 'dsb_product_rail' ) ) {
	dsb_product_rail(
		array(
			'products'   => dsb_pdp_complementary( $product ),
			'title_html' => 'Maak je look <span class="tone-em">compleet</span>',
			'intro'      => 'Ontdek items die goed passen bij jouw selectie.',
		)
	);
}

if ( function_exists( 'dsb_photo_reviews' ) && function_exists( 'dsb_product_reviews' ) ) {
	dsb_photo_reviews( dsb_product_reviews( $product ) );
}

get_template_part( 'parts/product/about-strip' );

if ( function_exists( 'dsb_faq' ) ) {
	dsb_faq();
}

dsb_brand_strip();

get_footer();
