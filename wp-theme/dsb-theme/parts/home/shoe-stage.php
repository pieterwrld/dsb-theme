<?php
/**
 * ShoeStage — the turntable: a 700 KB clip keyed onto pure white and
 * composited with multiply (shoe-clip), so the shoe carries no box on the
 * light surface behind it. preload="none": not a byte is fetched until the
 * section is about to come into view; home.js starts and pauses it, offers
 * "Tik om te draaien" when the browser refuses inline autoplay (iOS Low Power
 * Mode), and leaves reduced motion with the poster frame only.
 */

defined( 'ABSPATH' ) || exit;

$dsb_all = dsb_link_href(
	array(
		'type'  => 'category',
		'value' => 'alle-producten',
	)
);
?>
<section class="relative overflow-hidden bg-[var(--color-bg-off)] py-20 md:py-28">
	<div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 h-[560px] w-[560px] -translate-x-1/2 -translate-y-1/2 rounded-full opacity-[0.7] md:left-[66%] md:h-[760px] md:w-[760px]" style="background:radial-gradient(circle, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0) 68%)"></div>

	<div class="shell relative">
		<div class="grid items-center gap-10 lg:grid-cols-[0.78fr_1.22fr] lg:gap-14">
			<div class="reveal-quiet order-2 lg:order-1">
				<h2 class="display display-lg text-[#0a0a0a]">Van <span class="tone-em">elke kant</span> bekeken.</h2>
				<p class="mt-5 max-w-sm text-[14.5px] leading-relaxed text-[var(--color-muted)]">Bij elk model vind je meerdere foto’s en precies de maten die er zijn. Zo weet je wat je krijgt voordat je bestelt.</p>

				<div class="mt-8 grid max-w-sm grid-cols-2 gap-x-5 gap-y-4 border-t border-[var(--color-border-custom)] pt-6">
					<div>
						<p class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#0a0a0a]">Vandaag verzonden</p>
						<p class="mt-1.5 text-[12.5px] leading-snug text-[var(--color-muted)]">Voor <?php echo esc_html( (string) dsb_c( 'commerce.cutoff', '' ) ); ?> besteld op werkdagen</p>
					</div>
					<div>
						<p class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#0a0a0a]"><?php echo esc_html( dsb_copy( 'delivery_window_short' ) ); ?></p>
						<p class="mt-1.5 text-[12.5px] leading-snug text-[var(--color-muted)]">Na verzending, met track &amp; trace</p>
					</div>
				</div>

				<?php if ( $dsb_all ) : ?>
					<a href="<?php echo esc_url( $dsb_all ); ?>" class="btn btn--lg btn-dark mt-8">Shop de collectie<span class="btn__badge"><?php echo dsb_home_arrow_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></a>
				<?php endif; ?>
			</div>

			<div class="reveal-quiet order-1 lg:order-2" style="--reveal-delay:120ms">
				<div class="relative mx-auto w-full max-w-[660px]" style="aspect-ratio:808 / 452" data-shoe-host>
					<div aria-hidden="true" class="pointer-events-none absolute bottom-[1%] left-1/2 h-[22px] w-[46%] -translate-x-1/2 rounded-[50%] blur-[13px]" style="background:rgba(10,10,10,0.17)"></div>
					<video src="<?php echo esc_url( dsb_asset_url( '/media/sneaker-turntable.mp4' ) ); ?>" poster="<?php echo esc_url( dsb_asset_url( '/media/sneaker-turntable.webp' ) ); ?>" muted loop playsinline preload="none" disablepictureinpicture aria-label="Sneaker die langzaam ronddraait" role="img" class="shoe-clip absolute inset-0 h-full w-full object-contain" data-shoe-clip></video>
				</div>
				<button type="button" class="shoe-tap mx-auto mt-4 flex w-fit items-center gap-2 rounded-full bg-[#0a0a0a] px-4 py-2.5 text-[12px] font-semibold text-white" data-shoe-tap hidden><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>Tik om te draaien</button>
			</div>
		</div>
	</div>
</section>
