<?php
/**
 * ProductRail: a section head over a carousel of product cards. With
 * filter_by_brand, FilteredRail's brand chips sit between the two and
 * sections.js filters the rail (the chips are the control surface, so the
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
						<button type="button" aria-pressed="true" class="<?php echo esc_attr( $dsb_chip_on ); ?>" data-brand-chip="">Alles<span class="ml-2 font-mono text-[10px] text-white/45"><?php echo (int) count( $dsb_products ); ?></span></button>
						<?php foreach ( $dsb_brands as $dsb_b ) : ?>
							<button type="button" aria-pressed="false" class="<?php echo esc_attr( $dsb_chip_off ); ?>" data-brand-chip="<?php echo esc_attr( $dsb_b['name'] ); ?>"><?php echo esc_html( $dsb_b['name'] ); ?><span class="ml-2 font-mono text-[10px] text-[var(--color-muted)]/60"><?php echo (int) $dsb_b['count']; ?></span></button>
						<?php endforeach; ?>
					</div>
				</div>
				<script type="application/json" data-filtered-rail><?php echo wp_json_encode( array( 'brands' => array_map( 'dsb_brand_label', $dsb_products ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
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
