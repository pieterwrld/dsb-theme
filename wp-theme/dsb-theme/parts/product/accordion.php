<?php
/**
 * Detail panels under the buy column (ProductAccordion). Hairline rules only —
 * a card for each would compete with the trust block and the delivery track
 * above it. No rule across the top: the delivery card above already ends in a
 * border of its own. One panel open at a time; the script toggles them.
 *
 * @var array $args ctx (dsb_pdp_context).
 */

defined( 'ABSPATH' ) || exit;

$product     = $args['ctx']['product'];
$short       = trim( (string) ( $product['short_description'] ?? '' ) );
$description = '' === $short ? dsb_pdp_describe( $product ) : null;
$link_class  = 'link-draw font-semibold text-foreground';

if ( '' !== $short ) {
	/* The shop's own short description; failing that, a line built from the
	   product's own data. No materials, no origin, no authenticity claims. */
	$details = '<div class="[&_p:first-child]:mt-0 [&_p]:mt-2">' . wp_kses_post( $short ) . '</div>';
} elseif ( $description ) {
	$details = '<p>' . esc_html( $description ) . '</p>';
} else {
	$details = '<p>Meer weten over dit model? Stuur ons een WhatsApp, dan vertellen we je er graag meer over.</p>';
}

$items = array(
	array( 'Productdetails', $details ),
	array( 'Maat &amp; pasvorm', '<p>' . dsb_rich_text_html( (string) dsb_c( 'copy.size_info', '' ) ) . '</p><button type="button" data-pdp-chart-open class="link-draw mt-3 text-[12px] font-semibold text-foreground">Open de maattabel →</button>' ),
	array( 'Verzending', '<p>' . dsb_rich_text_html( (string) dsb_c( 'copy.shipping_info', '' ), array(), $link_class ) . '</p>' ),
	array( 'Ruilen &amp; retourneren', '<p>' . dsb_rich_text_html( (string) dsb_c( 'copy.returns_info', '' ), array(), $link_class ) . '</p>' ),
);
$uid = 'pdp-acc-' . (int) $product['id'];
?>
<div data-pdp-accordion>
	<?php foreach ( $items as $i => list( $title, $body ) ) : ?>
		<div class="border-b border-[var(--color-border-custom)]">
			<button type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-' . $i ); ?>" data-acc-toggle class="w-full flex items-center gap-3 py-3.5 text-left group">
				<span class="text-[13px] font-semibold flex-1"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput -- literal ?></span>
				<span aria-hidden="true" data-acc-icon class="flex-shrink-0 text-muted transition-transform duration-300 group-hover:text-foreground"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
			</button>
			<div class="acc-panel" data-open="false" id="<?php echo esc_attr( $uid . '-' . $i ); ?>" inert>
				<div>
					<div class="pb-4 text-[13px] leading-relaxed text-[#3a3a3a]"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- built above from escaped parts ?></div>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
</div>
