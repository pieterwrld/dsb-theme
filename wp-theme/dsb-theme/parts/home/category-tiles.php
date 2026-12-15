<?php
/**
 * CategoryTiles — "Shop per categorie.": six upright tiles, one per
 * department. Deliberately a different shape from the brand grid: portrait
 * and even, a row of shelves rather than an editorial spread. Pairs on a
 * phone, three on a tablet, six across on a desktop.
 *
 * $args: tiles (title, href, image, srcset, position), title_html, intro.
 */

defined( 'ABSPATH' ) || exit;

$dsb_tiles = array_slice( (array) $args['tiles'], 0, 6 );
if ( ! $dsb_tiles ) {
	return;
}
?>
<section class="bg-white py-20 md:py-28" aria-label="Shop per categorie">
	<div class="shell">
		<?php
		dsb_section_head(
			array(
				'eyebrow'    => 'Categorieën',
				'title_html' => $args['title_html'],
				'intro'      => $args['intro'],
			)
		);
		?>
		<ul class="mt-10 grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 lg:grid-cols-6">
			<?php foreach ( $dsb_tiles as $dsb_i => $dsb_t ) : ?>
				<li class="reveal" style="--reveal-delay:<?php echo (int) ( $dsb_i * 70 ); ?>ms">
					<a href="<?php echo esc_url( $dsb_t['href'] ); ?>" class="media-zoom group relative block aspect-[3/4] overflow-hidden rounded-[16px] bg-[var(--color-surface)]">
						<?php
						if ( $dsb_t['image'] ) {
							echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
								array(
									'src'    => $dsb_t['image'],
									'srcset' => (string) $dsb_t['srcset'],
									'alt'    => '',
									'sizes'  => '(max-width: 640px) 48vw, (max-width: 1024px) 31vw, 16vw',
									'class'  => 'object-cover transition-transform duration-700 ease-out group-hover:scale-[1.05]',
									'style'  => $dsb_t['position'] ? 'object-position:' . $dsb_t['position'] : '',
								)
							);
						}
						?>
						<span aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></span>
						<span class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 p-3.5"><span class="display text-[clamp(1rem,3.6vw,1.25rem)] text-white"><?php echo esc_html( $dsb_t['title'] ); ?></span><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur-sm transition-colors duration-300 group-hover:bg-white group-hover:text-[#0a0a0a]"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></span></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
