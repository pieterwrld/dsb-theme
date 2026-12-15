<?php
/**
 * A page written in WordPress: policy pages, contact, about, and the
 * WooCommerce cart, checkout and account pages.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dsb_wc_page = function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() );
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( $dsb_wc_page ? 'wc-page' : 'content-page' ); ?>>
		<header class="shell pb-6 pt-10 md:pb-10 md:pt-16">
			<h1 class="display display-lg"><?php the_title(); ?></h1>
		</header>
		<div class="<?php echo esc_attr( $dsb_wc_page ? 'shell pb-20' : 'shell pb-20 md:pb-28' ); ?>">
			<div class="<?php echo esc_attr( $dsb_wc_page ? 'wc-wrap' : 'prose-dsb max-w-[760px]' ); ?>">
				<?php the_content(); ?>
			</div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
