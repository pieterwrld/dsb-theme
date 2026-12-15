<?php
/**
 * A page written in WordPress: policy pages and other owner pages, and the
 * WooCommerce cart, checkout and account pages. About and contact have their
 * own templates (views/page-about.php, views/page-contact.php). How a page
 * built with the page builder is shown: inc/area-pages.php.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dsb_kind    = dsb_page_kind();
$dsb_wc_page = function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() );
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( $dsb_wc_page ? 'wc-page' : 'content-page' ); ?>>
		<header class="shell pb-6 pt-10 md:pb-10 md:pt-16">
			<?php // Cart, checkout and account are tools, not pages to read: a calmer title. ?>
			<h1 class="<?php echo esc_attr( $dsb_wc_page ? 'display display-md' : 'display display-lg' ); ?>"><?php the_title(); ?></h1>
		</header>
		<div class="<?php echo esc_attr( $dsb_wc_page ? 'shell pb-20' : 'shell pb-20 md:pb-28' ); ?>">
			<div class="<?php echo esc_attr( $dsb_wc_page ? 'wc-wrap' : ( 'text' === $dsb_kind ? 'prose-dsb prose-dsb--builder max-w-[760px]' : 'prose-dsb max-w-[760px]' ) ); ?>">
				<?php
				if ( 'wc' === $dsb_kind ) {
					echo dsb_wc_page_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's own markup.
				} elseif ( 'text' === $dsb_kind ) {
					echo dsb_text_page_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- the page's content, as the_content() prints it.
				} else {
					the_content();
				}
				?>
			</div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
