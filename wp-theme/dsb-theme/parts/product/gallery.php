<?php
/**
 * Gallery (ProductGallery): one scroll-snap stage with the thumbnails under
 * it. The stage is the same strip at every width — a phone swipes it, a
 * desktop arrow scrolls it — so there is one source of truth for the image on
 * screen. It never changes height between images, so the buy column beside it
 * never jumps. Behaviour in assets/js/product.js.
 *
 * @var array $args images (Store API), discount (int|null), brand.
 */

defined( 'ABSPATH' ) || exit;

$images   = array_values( (array) ( $args['images'] ?? array() ) );
$discount = $args['discount'] ?? null;
$brand    = (string) ( $args['brand'] ?? '' );
$count    = count( $images );

if ( 0 === $count ) {
	echo '<div class="aspect-[4/5] rounded-[4px] bg-surface"></div>';
	return;
}
?>
<div class="flex flex-col gap-2.5" data-pdp-gallery>
	<div class="relative">
		<div class="scrollbar-hide flex snap-x snap-mandatory overflow-x-auto rounded-[4px] bg-surface lg:h-[clamp(440px,66vh,680px)]" data-gallery-stage>
			<?php foreach ( $images as $i => $img ) : ?>
				<div class="media-zoom relative aspect-[4/5] w-full flex-shrink-0 snap-center lg:aspect-auto lg:h-full">
					<?php
					echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
						array(
							'src'      => (string) ( $img['src'] ?? '' ),
							'srcset'   => (string) ( $img['srcset'] ?? '' ),
							'alt'      => dsb_decode( (string) ( ( $img['alt'] ?? '' ) ?: ( '' !== $brand ? $brand : 'Product' ) ) ),
							'sizes'    => '(max-width: 1024px) 100vw, 46vw',
							'class'    => 'object-cover',
							'priority' => 0 === $i,
						)
					);
					?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( null !== $discount ) : /* Bordeaux is the sale voice across the whole site. */ ?>
			<span class="accent-fill label-mono absolute left-3 top-3 z-10 rounded-[2px] px-2 py-1 text-[11px]">−<?php echo (int) $discount; ?>%</span>
		<?php endif; ?>

		<?php if ( $count > 1 ) : ?>
			<span class="glass-pill label-mono absolute bottom-3 right-3 z-10 tabular-nums" data-gallery-count>1/<?php echo (int) $count; ?></span>
			<?php /* Glass, and on a phone too: the one device that can swipe needs a sign that there is something to swipe to. */ ?>
			<button type="button" data-gallery-prev aria-label="Vorige afbeelding" class="glass-nav left-2.5 sm:left-3"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>
			<button type="button" data-gallery-next aria-label="Volgende afbeelding" class="glass-nav right-2.5 sm:right-3"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg></button>
		<?php endif; ?>
	</div>

	<?php if ( $count > 1 ) : /* Thumbnails, under the photo. */ ?>
		<div class="scrollbar-hide flex gap-2 overflow-x-auto" role="tablist" aria-label="Afbeeldingen" data-gallery-thumbs>
			<?php foreach ( $images as $i => $img ) : ?>
				<button type="button" role="tab" aria-label="<?php echo esc_attr( sprintf( 'Afbeelding %d van %d', $i + 1, $count ) ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" class="<?php echo esc_attr( 'relative aspect-square w-[58px] flex-shrink-0 overflow-hidden rounded-[3px] bg-surface transition-[opacity,box-shadow] duration-200 sm:w-[66px] ' . ( 0 === $i ? 'opacity-100 shadow-[inset_0_0_0_1.5px_var(--color-foreground)]' : 'opacity-55 hover:opacity-100' ) ); ?>">
					<?php
					echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
						array(
							'src'   => (string) ( $img['thumbnail'] ?? ( $img['src'] ?? '' ) ),
							'alt'   => '',
							'sizes' => '66px',
							'class' => 'object-cover',
						)
					);
					?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
