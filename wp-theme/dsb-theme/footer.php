<?php
/**
 * Everything below the page content: the site footer, the cart drawer and
 * the WhatsApp button, then the scripts.
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<?php
if ( function_exists( 'dsb_is_checkout_form_page' ) && dsb_is_checkout_form_page() ) {
	get_template_part( 'parts/footer-checkout' );
} else {
	get_template_part( 'parts/footer' );
}
get_template_part( 'parts/search-overlay' );
get_template_part( 'parts/cart-drawer' );
get_template_part( 'parts/whatsapp-widget' );
wp_footer();
?>
</body>
</html>
