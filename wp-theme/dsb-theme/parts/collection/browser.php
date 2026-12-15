<?php
/**
 * Quick filters, the sticky toolbar, the grid and the filter drawer
 * (CollectionBrowser.tsx). Printed as siblings in <main>, as the storefront
 * has them, so the toolbar stays pinned down to the brand strip.
 *
 * The server renders the unfiltered page — every card, the first page of
 * them visible — and hands collection.js what each product can be filtered
 * by. The script reads the filters from the URL and takes over.
 *
 * @var array $args spec, data, products.
 */

defined( 'ABSPATH' ) || exit;

$dsb_spec     = $args['spec'];
$dsb_data     = $args['data'];
$dsb_products = $args['products'];
$dsb_items    = $dsb_data['items'];
$dsb_total    = count( $dsb_items );
$dsb_nav      = $dsb_spec['brand_nav'] ?? null;

$dsb_client = array(
	'page'         => DSB_COL_PAGE,
	'title'        => $dsb_spec['title'],
	'saleFilter'   => 'sale' !== $dsb_spec['slug'],
	'brandNav'     => $dsb_nav,
	'groups'       => $dsb_data['groups'],
	'genders'      => $dsb_data['genders'],
	'hasPreorders' => $dsb_data['hasPreorders'],
	'sizesKnown'   => $dsb_data['sizesKnown'],
	'items'        => $dsb_items,
);
?>
<script type="application/json" data-col-data><?php echo wp_json_encode( $dsb_client, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<div class="border-b border-[var(--color-border-custom)]" data-col-quick><?php echo dsb_col_quick_html( $dsb_data, $dsb_nav ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<div class="col-bar sticky top-16 z-40 border-b border-[var(--color-border-custom)] bg-background/92 backdrop-blur-md md:top-20" data-col-bar><?php echo dsb_col_bar_html( $dsb_total ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<div class="shell py-7 md:py-10">
	<div data-col-empty hidden></div>
	<div class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-5 md:gap-y-11 lg:grid-cols-4" data-col-grid><?php
	foreach ( dsb_col_default_order( $dsb_items ) as $dsb_pos => $dsb_i ) {
		echo dsb_col_card_html( $dsb_products[ $dsb_i ], $dsb_items[ $dsb_i ], $dsb_pos ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	?></div>
	<div data-col-more><?php echo dsb_col_more_html( min( DSB_COL_PAGE, $dsb_total ), $dsb_total ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
</div>
<?php
get_template_part( 'parts/collection/drawer', null, array( 'total' => $dsb_total ) );
