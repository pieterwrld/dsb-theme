<?php
/**
 * ProductRail: a section head over a carousel of product cards. With
 * filter_by_brand, brand chips sit between the two: "Alles" is the rail as
 * printed, a brand chip loads that brand's best sellers from
 * dsb-theme/v1/rail (sections.js; the chips are the control surface, so the
 * change is fast — 180ms — rather than a staged entrance).
 *
 * Called through dsb_product_rail(); $args is already normalised there.
 */

defined( 'ABSPATH' ) || exit;

$dsb_products = $args['products'];
$dsb_cards    = array_map( 'dsb_product_card_html', $dsb_products );
?>
<section class="<?php echo esc_attr( 'off' === $args['tone'] ? 'py-20 md:py-28 bg-[var(--color-bg-off)]' : 'py-20 md:py-28 bg-white' ); ?>">
	<div class="shell">
		<?php
		dsb_section_head(
			array(
				'eyebrow'    => $args['eyebrow'],
				'title_html' => $args['title_html'],
				'intro'      => $args['intro'],
				'link'       => $args['link'],
			)
		);

		if ( $args['filter_by_brand'] ) :
			$dsb_brands = dsb_home_rail_brands( $dsb_products, $args['max_brands'] );
			if ( count( $dsb_brands ) > 1 ) :
				$dsb_chip_on  = 'shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-[11.5px] font-semibold uppercase tracking-[0.12em] transition-colors duration-200 border-[#0a0a0a] bg-[#0a0a0a] text-white';
				$dsb_chip_off = 'shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-[11.5px] font-semibold uppercase tracking-[0.12em] transition-colors duration-200 border-[var(--color-border-custom)] bg-white text-[var(--color-muted)] hover:border-[#0a0a0a]/35 hover:text-[#0a0a0a]';
				?>
				<div class="mt-9 -mx-5 md:mx-0">
					<div role="group" aria-label="Filter op merk" class="scrollbar-hide flex gap-2 overflow-x-auto px-5 md:flex-wrap md:px-0" data-brand-filter>
						<button type="button" aria-pressed="true" class="<?php echo esc_attr( $dsb_chip_on ); ?>" data-brand-chip="">Alles</button>
						<?php foreach ( $dsb_brands as $dsb_b ) : ?>
							<button type="button" aria-pressed="false" class="<?php echo esc_attr( $dsb_chip_off ); ?>" data-brand-chip="<?php echo esc_attr( $dsb_b['slug'] ); ?>"><?php echo esc_html( $dsb_b['name'] ); ?></button>
						<?php endforeach; ?>
						<a href="<?php echo esc_url( dsb_brands_url() ); ?>" class="shrink-0 whitespace-nowrap rounded-full px-4 py-2 text-[11.5px] font-semibold uppercase tracking-[0.12em] text-[#0a0a0a] underline decoration-[#0a0a0a]/25 underline-offset-4 transition-colors hover:decoration-[#0a0a0a]">Alle merken &rarr;</a>
					</div>
				</div>
				<script type="application/json" data-filtered-rail><?php echo wp_json_encode( array( 'brands' => array_map( static fn( $p ) => (string) ( $p['brands'][0]['slug'] ?? '' ), $dsb_products ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
			<?php endif; ?>
			<div class="mt-7 animate-[fadeIn_180ms_ease-out]" data-rail-body>
				<?php dsb_carousel( $dsb_cards ); ?>
			</div>
		<?php else : ?>
			<div class="mt-12">
				<?php dsb_carousel( $dsb_cards ); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
