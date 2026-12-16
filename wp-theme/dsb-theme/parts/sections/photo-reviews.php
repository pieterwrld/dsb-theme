<?php
/**
 * PhotoReviews — "Gedragen door onze klanten.": real photos from real orders
 * and the shop's published reviews, every card a picture over its words. Nothing is
 * ever filled in: no name, star or quote appears unless the customer gave it.
 *
 * Called through dsb_photo_reviews(): $args = reviews, title, text.
 */

defined( 'ABSPATH' ) || exit;

$dsb_title = (string) preg_replace( '/\.$/', '', $args['title'] );
$dsb_words = explode( ' ', $dsb_title );
$dsb_last  = array_pop( $dsb_words );
?>
<section class="bg-[var(--color-bg-off)] py-20 md:py-28" aria-labelledby="reviews-title">
	<div class="shell">
		<div class="reveal-quiet max-w-2xl">
			<h2 id="reviews-title" class="display display-lg text-[#0a0a0a]"><?php echo esc_html( implode( ' ', $dsb_words ) ); ?> <span class="tone-em"><?php echo esc_html( (string) $dsb_last ); ?></span></h2>
			<?php if ( '' !== $args['text'] ) : ?>
				<p class="mt-4 text-[14.5px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $args['text'] ); ?></p>
			<?php endif; ?>
		</div>

		<div class="reveal-quiet mt-10 md:mt-12" style="--reveal-delay:100ms">
			<?php
			dsb_carousel(
				array_map( 'dsb_home_review_tile_html', $args['reviews'] ),
				array(
					'cols' => array(
						'base' => 1.45,
						'sm'   => 2.6,
						'lg'   => 4.2,
					),
				)
			);
			?>
		</div>
	</div>
</section>
