<?php
/**
 * The checkout's own footer: the policies a buyer may want to read before
 * paying, and the legal line. The full footer stays on every other page.
 */

defined( 'ABSPATH' ) || exit;

$dsb_links = array(
	array( 'Verzendbeleid', (string) dsb_c( 'pages.shipping', '' ) ),
	array( 'Retourbeleid', (string) dsb_c( 'pages.returns', '' ) ),
	array( 'Algemene voorwaarden', (string) dsb_c( 'pages.terms', '' ) ),
	array( 'Privacybeleid', (string) dsb_c( 'pages.privacy', '' ) ),
	array( 'Contact', (string) dsb_c( 'pages.contact', '' ) ),
);
?>
<footer class="dsb-co-foot">
	<div class="shell dsb-co-foot__row">
		<ul class="dsb-co-foot__links">
			<?php foreach ( $dsb_links as $dsb_link ) : ?>
				<?php if ( '' !== $dsb_link[1] ) : ?>
					<li><a href="<?php echo esc_url( dsb_local_href( $dsb_link[1] ) ); ?>"><?php echo esc_html( $dsb_link[0] ); ?></a></li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
		<p class="dsb-co-foot__legal">© <?php echo esc_html( wp_date( 'Y' ) ); ?> DripStoreBro</p>
	</div>
</footer>
