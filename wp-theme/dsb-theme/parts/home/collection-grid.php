<?php
/**
 * CollectionGrid — "Shop jouw favoriete merk.": desktop keeps the editorial
 * asymmetry (one tile two columns wide and two rows tall, the rest single);
 * a phone stays a strict 2×2×2, pairs all the way down.
 *
 * $args: tiles (title, href, image, srcset, position), title_html, intro, link.
 */

defined( 'ABSPATH' ) || exit;

$dsb_tiles = array_slice( (array) $args['tiles'], 0, 6 );
if ( ! $dsb_tiles ) {
	return;
}

$dsb_spans   = array(
	'lg:col-span-2 lg:row-span-2',
	'lg:col-span-1',
	'lg:col-span-1',
	'lg:col-span-1',
	'lg:col-span-1',
	'lg:col-span-1',
);
$dsb_heights = array(
	'h-[13.5rem] sm:h-[16rem] lg:h-full lg:min-h-[33rem]',
	'h-[13.5rem] sm:h-[16rem] lg:h-[16rem]',
	'h-[13.5rem] sm:h-[16rem] lg:h-[16rem]',
	'h-[13.5rem] sm:h-[16rem] lg:h-[16rem]',
	'h-[13.5rem] sm:h-[16rem] lg:h-[16rem]',
	'h-[13.5rem] sm:h-[16rem] lg:h-[16rem]',
);
?>
<section class="bg-white py-20 md:py-28">
	<div class="shell">
		<?php
		dsb_section_head(
			array(
				'eyebrow'    => 'Merken',
				'title_html' => $args['title_html'],
				'intro'      => $args['intro'],
				'link'       => $args['link'],
			)
		);
		?>

		<div class="mt-12 grid auto-rows-min grid-cols-2 gap-2.5 sm:gap-3.5 lg:grid-cols-3">
			<?php foreach ( $dsb_tiles as $dsb_i => $dsb_t ) : ?>
				<a href="<?php echo esc_url( $dsb_t['href'] ); ?>" class="<?php echo esc_attr( 'reveal media-zoom group relative overflow-hidden rounded-[18px] bg-[#0a0a0a] ' . $dsb_spans[ $dsb_i ] . ' ' . $dsb_heights[ $dsb_i ] ); ?>" style="--reveal-delay:<?php echo (int) ( $dsb_i * 90 ); ?>ms">
					<?php
					if ( $dsb_t['image'] ) {
						echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
							array(
								'src'    => $dsb_t['image'],
								'srcset' => (string) $dsb_t['srcset'],
								'alt'    => $dsb_t['title'],
								'sizes'  => 0 === $dsb_i ? '(max-width: 1024px) 100vw, 55vw' : '(max-width: 640px) 50vw, (max-width: 1024px) 50vw, 28vw',
								'class'  => 'object-cover opacity-85 transition-opacity duration-700 group-hover:opacity-100',
								'style'  => $dsb_t['position'] ? 'object-position:' . $dsb_t['position'] : '',
							)
						);
					}
					?>
					<div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-black/10"></div>
					<div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 p-3.5 md:gap-4 md:p-6">
						<div>
							<h3 class="<?php echo esc_attr( 0 === $dsb_i ? 'display text-white text-[clamp(0.95rem,3.4vw,1.6rem)] lg:text-[clamp(1.6rem,2.6vw,2.9rem)]' : 'display text-white text-[clamp(0.95rem,3.4vw,1.6rem)]' ); ?>"><?php echo esc_html( $dsb_t['title'] ); ?></h3>
						</div>
						<span class="hidden h-10 w-10 shrink-0 place-items-center rounded-full border border-white/25 bg-white/10 text-white backdrop-blur-sm transition-all duration-500 group-hover:border-transparent group-hover:bg-white group-hover:text-[#0a0a0a] sm:grid"><?php echo dsb_home_arrow_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
