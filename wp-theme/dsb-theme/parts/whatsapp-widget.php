<?php
/**
 * The WhatsApp button, bottom right (WhatsAppWidget.tsx).
 *
 * On a product page the questions name the product, so whoever answers does
 * not have to ask "which one?" first. The button rides above the product
 * page's sticky add-to-cart bar through --sticky-bar-h, which that bar sets
 * on <html> while it is on screen (see .wa-root in globals.css).
 *
 * The number, the cutoff and the return window come from the configuration;
 * the panel promises nothing about how fast anyone answers. Behaviour:
 * assets/js/whatsapp.js.
 */

defined( 'ABSPATH' ) || exit;

if ( '' === preg_replace( '/\D/', '', (string) dsb_c( 'contact.whatsapp', '' ) ) ) {
	return;
}

$dsb_product = dsb_cart_current_product_name();
$dsb_topics  = dsb_cart_wa_topics( $dsb_product );
$dsb_open    = dsb_whatsapp_url( (string) dsb_c( 'contact.whatsapp_message', '' ) );
?>
<div class="wa-root" data-wa-root>
	<div role="dialog" aria-label="Vraag stellen via WhatsApp" aria-hidden="true" inert class="wa-panel" id="dsb-wa-panel" data-wa-panel>
		<div class="flex items-start gap-3 bg-[var(--color-wa-deep)] px-4 py-3.5">
			<span class="grid h-9 w-9 flex-shrink-0 place-items-center rounded-full bg-white/15 text-white">
				<?php echo dsb_cart_wa_glyph_html( 19 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</span>
			<div class="min-w-0 flex-1 pt-0.5">
				<p class="text-[13px] font-bold leading-none text-white">DripStoreBro</p>
				<p class="mt-1.5 text-[11.5px] leading-snug text-white/75">Stel je vraag, we helpen je graag verder.</p>
			</div>
			<button type="button" data-wa-close aria-label="Sluiten" class="-mr-1 -mt-1 grid h-7 w-7 flex-shrink-0 place-items-center rounded-full text-white/60 transition-colors hover:bg-white/10 hover:text-white">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
		</div>

		<div class="px-3.5 pb-3.5 pt-3">
			<?php if ( $dsb_product ) : ?>
				<p class="mb-2.5 truncate rounded-[4px] bg-[var(--color-bg-off)] px-2.5 py-1.5 text-[11px] text-[var(--color-muted)]">
					Over: <span class="font-semibold text-foreground"><?php echo esc_html( $dsb_product ); ?></span>
				</p>
			<?php endif; ?>

			<ul class="flex flex-col gap-1.5">
				<?php foreach ( $dsb_topics as $dsb_topic ) : ?>
					<li>
						<a href="<?php echo esc_url( $dsb_topic['href'] ); ?>" target="_blank" rel="noopener noreferrer" tabindex="-1" data-wa-link class="group flex items-center gap-2.5 rounded-[6px] border border-[var(--color-border-custom)] px-3 py-2.5 text-left text-[12.5px] font-medium leading-snug transition-colors hover:border-[var(--color-wa)] hover:bg-[var(--color-wa)]/[0.07]">
							<span class="grid h-7 w-7 flex-shrink-0 place-items-center rounded-full bg-[var(--color-bg-off)] text-[var(--color-wa-deep)] transition-colors group-hover:bg-[var(--color-wa)]/15">
								<?php echo dsb_cart_wa_topic_icon_html( $dsb_topic['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</span>
							<span class="min-w-0 flex-1"><?php echo esc_html( $dsb_topic['label'] ); ?></span>
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="flex-shrink-0 text-[var(--color-muted-dark)] transition-transform duration-200 group-hover:translate-x-0.5"><path d="M9 6l6 6-6 6"/></svg>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>

			<a href="<?php echo esc_url( $dsb_open ); ?>" target="_blank" rel="noopener noreferrer" tabindex="-1" data-wa-link class="mt-2.5 flex h-11 items-center justify-center gap-2 rounded-[6px] bg-[var(--color-wa)] text-[12.5px] font-bold text-white transition-colors hover:bg-[var(--color-wa-deep)]">
				<?php echo dsb_cart_wa_glyph_html( 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				Open WhatsApp
			</a>
		</div>
	</div>

	<button type="button" data-wa-fab aria-expanded="false" aria-controls="dsb-wa-panel" aria-label="Stel je vraag via WhatsApp" class="wa-fab">
		<span class="wa-fab__icon" data-wa-icon><?php echo dsb_cart_wa_glyph_html( 27 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<span class="wa-fab__icon wa-fab__icon--close" data-wa-icon>
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
		</span>
	</button>
</div>
