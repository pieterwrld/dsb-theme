<?php
/**
 * FinalCta — the closing call to action. The glow is bordeaux, so the only
 * warm light on the page comes from the one colour the brand owns.
 */

defined( 'ABSPATH' ) || exit;

$dsb_f         = (array) dsb_c( 'homepage.final_cta', array() );
$dsb_primary   = dsb_link_href( $dsb_f['cta_primary']['link'] ?? null );
$dsb_secondary = dsb_link_href( $dsb_f['cta_secondary']['link'] ?? null );
?>
<section class="bg-white pb-20 md:pb-28">
	<div class="shell">
		<div class="noise reveal-quiet @container relative overflow-hidden rounded-[24px] bg-[#0a0a0a] px-6 py-14 md:px-14 md:py-20">
			<div aria-hidden="true" class="pointer-events-none absolute -right-[8%] -top-[40%] h-[30rem] w-[30rem] rounded-full opacity-40 blur-[110px]" style="background:radial-gradient(circle, var(--color-accent) 0%, var(--color-accent-deep) 45%, transparent 72%)"></div>
			<span aria-hidden="true" class="display pointer-events-none absolute -bottom-6 left-1/2 w-full -translate-x-1/2 select-none text-center text-[13cqw] leading-none text-white/[0.03]">DRIPSTOREBRO</span>

			<div class="relative flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between">
				<div>
					<div class="mb-5 inline-flex items-center gap-2.5 rounded-full border border-white/15 px-3.5 py-1.5">
						<span class="pulse-dot h-1.5 w-1.5 rounded-full bg-[var(--color-success)]"></span>
						<span class="eyebrow text-white/70">Klaar om te bestellen?</span>
					</div>
					<h2 class="display display-lg max-w-2xl text-white"><?php echo esc_html( (string) ( $dsb_f['headline_1'] ?? '' ) ); ?> <span class="tone-em"><?php echo esc_html( (string) ( $dsb_f['headline_2'] ?? '' ) ); ?></span></h2>
					<?php if ( '' !== (string) ( $dsb_f['text'] ?? '' ) ) : ?>
						<p class="mt-5 max-w-md text-[14.5px] leading-relaxed text-white/50"><?php echo esc_html( (string) $dsb_f['text'] ); ?></p>
					<?php endif; ?>
				</div>

				<div class="flex shrink-0 flex-col gap-3 sm:flex-row lg:flex-col">
					<?php if ( $dsb_primary ) : ?>
						<a class="btn btn--lg btn-light" href="<?php echo esc_url( $dsb_primary ); ?>"><?php echo esc_html( (string) ( $dsb_f['cta_primary']['label'] ?? '' ) ); ?><span class="btn__badge"><?php echo dsb_home_arrow_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></a>
					<?php endif; ?>
					<?php if ( $dsb_secondary ) : ?>
						<a class="btn btn--flat btn-outline justify-center" href="<?php echo esc_url( $dsb_secondary ); ?>"><?php echo esc_html( (string) ( $dsb_f['cta_secondary']['label'] ?? '' ) ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>
