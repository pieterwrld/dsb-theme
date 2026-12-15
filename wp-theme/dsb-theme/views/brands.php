<?php
/**
 * /merken/ — every brand the shop carries: the featured ones as tiles, then
 * A–Z (src/app/merken/page.tsx).
 */

defined( 'ABSPATH' ) || exit;

dsb_set_title( 'Merken' );
dsb_col_set_description( 'Alle merken bij DripStoreBro, van A tot Z.' );

$dsb_brands   = dsb_col_brand_models();
$dsb_featured = array_values( array_filter( $dsb_brands, static fn( $b ) => $b['featured'] ) );
$dsb_sorted   = $dsb_brands;
usort( $dsb_sorted, static fn( $a, $b ) => dsb_col_compare_nl( $a['name'], $b['name'] ) );
$dsb_letters = array();
foreach ( $dsb_sorted as $dsb_b ) {
	$dsb_l                   = preg_match( '/^[a-z]/i', $dsb_b['name'] ) ? strtoupper( $dsb_b['name'][0] ) : '#';
	$dsb_letters[ $dsb_l ][] = $dsb_b;
}

get_header();
?>
<section class="coll-head relative isolate overflow-hidden">
	<div class="noise absolute inset-0" aria-hidden="true"></div>
	<div class="shell relative z-10 pb-14 pt-11 md:pb-20 md:pt-16">
		<p class="eyebrow text-white/45">Merken</p>
		<h1 class="display display-lg mt-3 text-white">Alle <em>merken</em></h1>
		<p class="mt-4 max-w-md text-[14px] leading-relaxed text-white/60"><span class="num text-white"><?php echo (int) count( $dsb_brands ); ?></span> merken, van A tot Z.</p>
	</div>
</section>

<?php if ( $dsb_featured ) : ?>
<section class="shell pt-10 md:pt-14" aria-labelledby="featured-brands">
	<h2 id="featured-brands" class="eyebrow text-muted">Uitgelicht</h2>
	<ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
		<?php foreach ( $dsb_featured as $dsb_b ) : ?>
		<li>
			<a href="<?php echo esc_url( $dsb_b['href'] ); ?>" class="group block">
				<div class="media-zoom relative aspect-[4/5] overflow-hidden rounded-[14px] bg-[var(--color-surface)]">
					<?php
					if ( $dsb_b['image'] ) {
						echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
							array(
								'src'   => $dsb_b['image'],
								'alt'   => '',
								'sizes' => '(max-width: 640px) 48vw, (max-width: 1024px) 32vw, 23vw',
								'class' => 'object-cover',
							)
						);
					}
					?>
					<span aria-hidden="true" class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-black/60 to-transparent"></span>
					<span class="absolute inset-x-4 bottom-4 flex items-end justify-between gap-2 text-white">
						<span class="text-[15px] font-bold uppercase tracking-[0.04em]"><?php echo esc_html( $dsb_b['name'] ); ?></span>
						<span class="num text-[11px] text-white/70"><?php echo (int) $dsb_b['count']; ?></span>
					</span>
				</div>
			</a>
		</li>
		<?php endforeach; ?>
	</ul>
</section>
<?php endif; ?>

<section class="shell py-12 md:py-16" aria-label="Merken van A tot Z">
	<div class="grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
		<?php foreach ( $dsb_letters as $dsb_letter => $dsb_list ) : ?>
		<div class="border-t border-[var(--color-border-custom)] pt-4">
			<p class="display text-[28px] leading-none text-[var(--color-muted-dark)]"><?php echo esc_html( (string) $dsb_letter ); ?></p>
			<ul class="mt-3">
				<?php foreach ( $dsb_list as $dsb_b ) : ?>
				<li>
					<a href="<?php echo esc_url( $dsb_b['href'] ); ?>" class="group flex min-h-11 items-center justify-between gap-3 py-1.5 text-[15px] font-medium">
						<span class="link-draw"><?php echo esc_html( $dsb_b['name'] ); ?></span>
						<span class="num text-[12px] text-muted"><?php echo (int) $dsb_b['count']; ?></span>
					</a>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php endforeach; ?>
	</div>
</section>
<?php
dsb_brand_strip();
get_footer();
