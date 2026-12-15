<?php
/** Not found. */
defined( 'ABSPATH' ) || exit;
dsb_set_title( 'Pagina niet gevonden' );
get_header();
?>
<section class="shell flex min-h-[55vh] flex-col items-start justify-center py-20">
	<p class="eyebrow eyebrow-rule mb-4 text-[var(--color-muted)]">404</p>
	<h1 class="display display-lg">Deze pagina bestaat <span class="tone-em">niet.</span></h1>
	<p class="mt-4 max-w-md text-[15px] leading-relaxed text-[var(--color-muted)]">De link klopt niet meer of het artikel is uit de collectie. Kijk verder in de winkel.</p>
	<a href="<?php echo esc_url( dsb_category_url( 'alle-producten' ) ); ?>" class="btn btn-dark btn--lg mt-8">Naar de collectie <?php echo dsb_icon_html( 'arrow-right', 15, 2 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
</section>
<?php
get_footer();
