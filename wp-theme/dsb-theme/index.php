<?php
/** Fallback for anything without a template of its own. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="shell py-16 md:py-24">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'mb-14' ); ?>>
				<h2 class="display display-md"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<div class="prose-dsb mt-4"><?php the_excerpt(); ?></div>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p class="text-[15px] text-[var(--color-muted)]">Er is hier nog niets te zien.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
