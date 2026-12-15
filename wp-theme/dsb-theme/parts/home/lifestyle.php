<?php
/**
 * Lifestyle — "De items die je zoekt.": three photographs dealt out of one
 * point that then float on their own breath (deal-in, float-a/b/c in
 * app.css). The owner sets the three photographs in the store settings;
 * until then the first three bestsellers stand in. The entrance waits for the
 * section to scroll into view (lifestyle-stage + reveal-quiet).
 *
 * $args: products — the bestseller pool of the homepage.
 */

defined( 'ABSPATH' ) || exit;

$dsb_l    = (array) dsb_c( 'lifestyle', array() );
$dsb_num  = static fn( $v ): string => (string) ( 0 + ( is_numeric( $v ) ? $v : 0 ) );
$dsb_pics = array();
foreach ( (array) ( $dsb_l['images'] ?? array() ) as $dsb_im ) {
	if ( dsb_has_image( $dsb_im ) ) {
		$dsb_pics[] = array(
			'src'    => dsb_asset_url( (string) $dsb_im['url'] ),
			'srcset' => dsb_asset_srcset( (string) ( $dsb_im['srcset'] ?? '' ) ),
			'alt'    => (string) ( $dsb_im['alt'] ?? '' ),
			'pos'    => $dsb_num( $dsb_im['focal_x'] ?? 50 ) . '% ' . $dsb_num( $dsb_im['focal_y'] ?? 50 ) . '%',
		);
	}
}
foreach ( (array) ( $args['products'] ?? array() ) as $dsb_p ) {
	$dsb_first = $dsb_p['images'][0] ?? null;
	if ( is_array( $dsb_first ) && ! empty( $dsb_first['src'] ) ) {
		$dsb_pics[] = array(
			'src'    => (string) $dsb_first['src'],
			'srcset' => (string) ( $dsb_first['srcset'] ?? '' ),
			'alt'    => dsb_decode( (string) ( $dsb_p['name'] ?? '' ) ),
			'pos'    => '',
		);
	}
}
$dsb_pics = array_slice( $dsb_pics, 0, 3 );

$dsb_primary   = dsb_link_href( $dsb_l['cta_primary']['link'] ?? null );
$dsb_secondary = dsb_link_href( $dsb_l['cta_secondary']['link'] ?? null );
$dsb_usps      = array_slice(
	array_values( array_filter( (array) ( $dsb_l['usps'] ?? array() ), static fn( $u ) => is_array( $u ) && '' !== (string) ( $u['text'] ?? '' ) ) ),
	0,
	4
);

/* The three cards: position, entrance vector, float, frame and photo sizes. */
$dsb_slots = array(
	array( 'deal-in absolute left-[2%] top-[7%] w-[58%]', '--delay:240ms;--from-x:14%;--from-y:2.5rem;--from-r:-9deg', 'float-a overflow-hidden rounded-[18px] bg-white p-2 shadow-[0_28px_60px_-20px_rgba(10,10,10,0.3)] ring-1 ring-[#0a0a0a]/[0.07]', 'relative aspect-square overflow-hidden rounded-[12px] bg-[var(--color-surface)]', '(max-width: 1024px) 60vw, 30vw' ),
	array( 'deal-in absolute right-[1%] top-[-1%] w-[44%]', '--delay:370ms;--from-x:-20%;--from-y:3.5rem;--from-r:11deg', 'float-b overflow-hidden rounded-[16px] bg-white p-1.5 shadow-[0_22px_45px_-18px_rgba(10,10,10,0.28)] ring-1 ring-[#0a0a0a]/[0.07]', 'relative aspect-square overflow-hidden rounded-[11px] bg-[var(--color-surface)]', '(max-width: 1024px) 45vw, 22vw' ),
	array( 'deal-in absolute bottom-[3%] right-[6%] w-[48%]', '--delay:500ms;--from-x:-16%;--from-y:-2.5rem;--from-r:8deg', 'float-c overflow-hidden rounded-[16px] bg-white p-1.5 shadow-[0_24px_48px_-18px_rgba(10,10,10,0.28)] ring-1 ring-[#0a0a0a]/[0.07]', 'relative aspect-square overflow-hidden rounded-[11px] bg-[var(--color-surface)]', '(max-width: 1024px) 48vw, 24vw' ),
);
?>
<section class="relative isolate overflow-hidden bg-[var(--color-bg-off)]" aria-labelledby="lifestyle-title">
	<div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 z-0 flex select-none justify-center">
		<span class="display whitespace-nowrap text-[11vw] leading-none text-[#0a0a0a]/[0.045]">DRIPSTOREBRO</span>
	</div>

	<div class="shell relative z-10">
		<div class="lifestyle-stage reveal-quiet grid items-center gap-x-8 gap-y-10 py-20 lg:grid-cols-[1.05fr_1fr] lg:py-28">
			<div class="max-w-xl lg:col-start-1 lg:row-start-1 lg:self-end">
				<h2 id="lifestyle-title" class="display display-hero text-[#0a0a0a]">
					<span class="line line-in" style="--ld:120ms"><span><?php echo esc_html( (string) ( $dsb_l['headline_1'] ?? '' ) ); ?></span></span>
					<?php if ( '' !== (string) ( $dsb_l['headline_2'] ?? '' ) ) : ?>
						<span class="line line-in" style="--ld:260ms"><span class="tone-em"><?php echo esc_html( (string) $dsb_l['headline_2'] ); ?></span></span>
					<?php endif; ?>
				</h2>
				<?php if ( '' !== (string) ( $dsb_l['text'] ?? '' ) ) : ?>
					<p class="rise-in mt-6 max-w-lg text-[15px] leading-relaxed text-[var(--color-muted)]" style="--delay:420ms"><?php echo esc_html( (string) $dsb_l['text'] ); ?></p>
				<?php endif; ?>
			</div>

			<div class="relative h-[21rem] sm:h-[26rem] lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:h-[33rem]">
				<?php
				foreach ( $dsb_pics as $dsb_i => $dsb_pic ) :
					$dsb_slot = $dsb_slots[ $dsb_i ];
					?>
					<div class="<?php echo esc_attr( $dsb_slot[0] ); ?>" style="<?php echo esc_attr( $dsb_slot[1] ); ?>">
						<div class="<?php echo esc_attr( $dsb_slot[2] ); ?>">
							<div class="<?php echo esc_attr( $dsb_slot[3] ); ?>">
								<?php
								echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
									array(
										'src'    => $dsb_pic['src'],
										'srcset' => $dsb_pic['srcset'],
										'alt'    => $dsb_pic['alt'],
										'sizes'  => $dsb_slot[4],
										'class'  => 'object-cover',
										'style'  => '' !== $dsb_pic['pos'] ? 'object-position:' . $dsb_pic['pos'] : '',
									)
								);
								?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>

				<?php if ( ! empty( $dsb_l['show_badge'] ) && $dsb_pics ) : ?>
					<div class="rise-in absolute bottom-[15%] left-[-3%] z-10 flex items-center gap-2.5 rounded-full bg-[#0a0a0a] py-2 pl-2.5 pr-4 shadow-[0_14px_30px_-14px_rgba(10,10,10,0.5)]" style="--delay:780ms">
						<span aria-hidden="true" class="relative block h-8 w-8 flex-shrink-0">
							<svg viewBox="0 0 32 32" class="h-full w-full">
								<defs>
									<linearGradient id="dsb-cup" x1="0" y1="0" x2="1" y2="1">
										<stop offset="0" stop-color="#f3dca4"/>
										<stop offset="0.45" stop-color="#d9b870"/>
										<stop offset="1" stop-color="#b08e45"/>
									</linearGradient>
									<clipPath id="dsb-cup-clip"><path d="M10 6h12v6.2a6 6 0 0 1-12 0z"/></clipPath>
								</defs>
								<path d="M10 7.6H7.4a2.6 2.6 0 0 0 2.6 4.3M22 7.6h2.6a2.6 2.6 0 0 1-2.6 4.3" fill="none" stroke="url(#dsb-cup)" stroke-width="1.5" stroke-linecap="round"/>
								<path d="M10 6h12v6.2a6 6 0 0 1-12 0z" fill="url(#dsb-cup)"/>
								<path d="M16 18.2v3.4M12.4 24.6h7.2" stroke="url(#dsb-cup)" stroke-width="1.8" stroke-linecap="round"/>
								<rect x="11.4" y="25.4" width="9.2" height="1.8" rx="0.9" fill="url(#dsb-cup)"/>
								<g clip-path="url(#dsb-cup-clip)"><rect class="cup-shine" x="-9" y="4" width="5.4" height="12" fill="#fffdf6" opacity="0.72" transform="skewX(-18)"/></g>
								<circle class="cup-spark" cx="24.8" cy="5.2" r="1.05" fill="#f6e4b4"/>
								<circle class="cup-spark cup-spark--late" cx="6.6" cy="14.6" r="0.8" fill="#f6e4b4"/>
							</svg>
						</span>
						<div>
							<p class="font-mono text-[13.5px] font-bold leading-none text-white"><?php echo esc_html( (string) dsb_c( 'commerce.customers_served', '' ) ); ?></p>
							<p class="mt-1 text-[10px] font-semibold uppercase leading-none tracking-[0.07em] text-white/45">tevreden klanten</p>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="max-w-xl lg:col-start-1 lg:row-start-2 lg:self-start">
				<?php if ( $dsb_usps ) : ?>
					<ul class="rise-in grid grid-cols-2 gap-x-5 gap-y-3" style="--delay:560ms">
						<?php foreach ( $dsb_usps as $dsb_u ) : ?>
							<li class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.1em] text-[#3d3a36]"><span class="grid h-7 w-7 flex-shrink-0 place-items-center rounded-full bg-white ring-1 ring-[var(--color-border-custom)]"><?php echo dsb_usp_icon_html( (string) ( $dsb_u['icon'] ?? '' ), 13 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( (string) $dsb_u['text'] ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ( $dsb_primary || $dsb_secondary ) : ?>
					<div class="rise-in mt-8 flex flex-wrap items-center gap-3" style="--delay:680ms">
						<?php if ( $dsb_primary ) : ?>
							<a class="btn btn--lg btn-dark" href="<?php echo esc_url( $dsb_primary ); ?>"><?php echo esc_html( (string) ( $dsb_l['cta_primary']['label'] ?? '' ) ); ?><span class="btn__badge"><?php echo dsb_home_arrow_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></a>
						<?php endif; ?>
						<?php if ( $dsb_secondary ) : ?>
							<a class="btn btn--flat btn-outline-dark" href="<?php echo esc_url( $dsb_secondary ); ?>"><?php echo esc_html( (string) ( $dsb_l['cta_secondary']['label'] ?? '' ) ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
