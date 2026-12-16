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
$dsb_checkout = function_exists( 'dsb_is_checkout_form_page' ) && dsb_is_checkout_form_page();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( $dsb_wc_page ? 'wc-page' : 'content-page' ); ?>>
		<?php if ( $dsb_checkout ) : ?>
			<header class="shell dsb-co-head">
				<h1 class="dsb-co-head__title"><?php echo esc_html( dsb_wc_page_title() ); ?></h1>
				<?php if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) : ?>
					<?php // On a phone the order sits below the form: one tap shows what is in it and what it costs. ?>
					<a href="#dsb-co-summary" class="dsb-co-head__jump" data-co-jump>
						<span class="dsb-co-head__jump-label">Je bestelling <span data-co-jump-count>(<?php echo esc_html( (string) WC()->cart->get_cart_contents_count() ); ?>)</span></span>
						<span class="dsb-co-head__jump-total" data-co-jump-total><?php echo wp_kses_post( WC()->cart->get_total() ); ?></span>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
					</a>
				<?php endif; ?>
			</header>
		<?php else : ?>
			<header class="shell pb-6 pt-10 md:pb-10 md:pt-16">
				<?php // Cart, checkout and account are tools, not pages to read: a calmer title. ?>
				<h1 class="<?php echo esc_attr( $dsb_wc_page ? 'display display-md' : 'display display-lg' ); ?>"><?php echo esc_html( $dsb_wc_page ? dsb_wc_page_title() : get_the_title() ); ?></h1>
			</header>
		<?php endif; ?>
		<div class="<?php echo esc_attr( $dsb_checkout ? 'shell dsb-co-shell' : ( $dsb_wc_page ? 'shell pb-20' : 'shell pb-20 md:pb-28' ) ); ?>">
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
