<?php
/**
 * Over ons: the page the configuration links to as pages.about
 * (inc/area-pages.php). Built from the shop's own sections, so every fact on
 * it comes from the same settings as the rest of the site: the about strip
 * from the product page, the customer photos, the FAQ and the closing call
 * to action. The page's title is the one set in WordPress.
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
?>
<article class="content-page">
	<header class="shell pb-10 pt-10 md:pb-14 md:pt-16">
		<h1 class="display display-lg"><?php the_title(); ?></h1>
	</header>

	<?php get_template_part( 'parts/product/about-strip' ); ?>

	<?php dsb_photo_reviews( dsb_home_reviews() ); ?>

	<?php dsb_faq(); ?>

	<?php get_template_part( 'parts/home/final-cta' ); ?>
</article>
<?php
get_footer();
