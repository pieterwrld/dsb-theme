<?php
/**
 * The site footer (Footer.tsx): brand and contact, three link columns, the
 * newsletter strip, payment and carrier marks, the legal line and the giant
 * watermark.
 *
 * Payment marks show only the methods configured under Winkelinstellingen;
 * they must match what the checkout actually offers.
 *
 * The newsletter strip posts to the shop's Mailchimp for WP form, the one the
 * old footer used, with MC4WP's own anti-spam fields; MC4WP handles the
 * sign-up and its messages show under the field. Without MC4WP or a published
 * form the strip is left out: no form with nothing behind it.
 */

defined( 'ABSPATH' ) || exit;

$dsb_email   = (string) dsb_c( 'contact.email', '' );
$dsb_carrier = (string) dsb_c( 'commerce.carrier', '' );
$dsb_nl_form = dsb_newsletter_form_id();
$dsb_nl_done = dsb_newsletter_result( $dsb_nl_form );
$dsb_social  = 'grid h-9 w-9 place-items-center rounded-full border border-white/15 text-white/70 transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-accent)] hover:text-white';
?>
<footer class="noise relative overflow-hidden bg-[#0a0a0a] pt-20">
	<div class="shell relative">
		<div class="grid gap-12 lg:grid-cols-[1.3fr_repeat(3,1fr)] lg:gap-10">
			<div>
				<?php echo dsb_logo_html( 'onDark', 'h-16 w-auto text-white' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="mt-5 max-w-xs text-[13px] leading-relaxed text-white/45">
					DripStoreBro is jouw bestemming voor de populairste sneakers,
					kleding en accessoires. Scherpe prijzen, snelle levering en gratis
					verzending.
				</p>

				<div class="mt-6 flex gap-2.5">
					<a href="<?php echo esc_url( dsb_whatsapp_url() ); ?>" aria-label="WhatsApp" class="<?php echo esc_attr( $dsb_social ); ?>">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 01-9 8.4 8.6 8.6 0 01-4-1L3 21l2.1-5a8.4 8.4 0 01-1-4 8.5 8.5 0 018.4-8.5h.5a8.5 8.5 0 018 8z" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
					<a href="<?php echo esc_url( 'mailto:' . $dsb_email ); ?>" aria-label="E-mail" class="<?php echo esc_attr( $dsb_social ); ?>">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				</div>
			</div>

			<?php foreach ( dsb_nav_footer_columns() as $dsb_col ) : ?>
				<div>
					<h3 class="eyebrow mb-5 text-white/40"><?php echo esc_html( $dsb_col['title'] ); ?></h3>
					<ul class="space-y-2.5">
						<?php foreach ( $dsb_col['links'] as $dsb_link ) : ?>
							<li>
								<a href="<?php echo esc_url( $dsb_link[1] ); ?>" class="link-draw text-[13px] text-white/50 transition-colors hover:text-white"><?php echo esc_html( $dsb_link[0] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $dsb_nl_form ) : ?>
			<div id="dsb-newsletter" class="mt-14 flex scroll-mt-28 flex-col gap-5 rounded-[18px] border border-white/10 bg-white/[0.03] px-6 py-6 md:flex-row md:items-center md:justify-between md:px-8">
				<div>
					<p class="text-[14px] font-bold uppercase tracking-[0.04em] text-white">Mis geen enkele drop</p>
					<p class="mt-1 text-[12.5px] text-white/45">
						Ontvang als eerste onze nieuwste releases, restocks en exclusieve
						aanbiedingen.
					</p>
				</div>
				<div class="w-full md:w-auto">
					<?php if ( ! $dsb_nl_done || ! $dsb_nl_done['ok'] ) : ?>
						<form method="post" action="#dsb-newsletter" class="flex w-full gap-2 md:w-auto">
							<input type="hidden" name="_mc4wp_form_id" value="<?php echo (int) $dsb_nl_form; ?>">
							<input type="hidden" name="_mc4wp_form_element_id" value="dsb-newsletter">
							<input type="hidden" name="_mc4wp_timestamp" value="<?php echo (int) time(); ?>">
							<label hidden>Laat dit veld leeg <input type="text" name="_mc4wp_honeypot" value="" tabindex="-1" autocomplete="off"></label>
							<input type="email" name="EMAIL" required autocomplete="email" placeholder="jouw@email.nl" aria-label="E-mailadres" class="min-w-0 flex-1 rounded-full border border-white/15 bg-white/[0.06] px-4 py-3 text-[13px] text-white placeholder:text-white/35 focus:border-[var(--color-accent)] focus:outline-none md:w-64">
							<button type="submit" class="accent-fill shrink-0 rounded-full px-5 py-3 text-[11.5px] font-bold uppercase tracking-[0.1em] transition-colors hover:bg-[var(--color-accent-deep)]">Aanmelden</button>
						</form>
					<?php endif; ?>
					<?php if ( $dsb_nl_done ) : ?>
						<div class="<?php echo $dsb_nl_done['ok'] ? '' : 'mt-3 '; ?>text-[12.5px] leading-snug text-white/80 md:max-w-[22rem] [&_a]:underline [&_p]:m-0 [&_.mc4wp-alert]:flex [&_.mc4wp-alert]:items-start [&_.mc4wp-alert]:gap-2 [&_.mc4wp-alert]:before:mt-[5px] [&_.mc4wp-alert]:before:h-2 [&_.mc4wp-alert]:before:w-2 [&_.mc4wp-alert]:before:shrink-0 [&_.mc4wp-alert]:before:rounded-full [&_.mc4wp-alert]:before:bg-[#f87171] [&_.mc4wp-success]:before:bg-[#4ade80]">
							<?php echo wp_kses_post( $dsb_nl_done['html'] ); ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php /* Payment and carrier: the real marks, and only the ones this shop actually uses. White chips so full-colour logos read on ink. */ ?>
		<div class="mt-10 flex flex-wrap items-center justify-center gap-x-5 gap-y-3 border-t border-white/[0.07] pt-8">
			<div class="flex items-center gap-2.5">
				<span class="text-[11px] text-white/40">Betaal met</span>
				<?php dsb_payment_marks( (array) dsb_c( 'commerce.payment_methods', array() ) ); ?>
			</div>
			<div class="flex items-center gap-2.5">
				<span class="text-[11px] text-white/40">Verzonden met</span>
				<span class="flex h-[30px] items-center rounded-[4px] border border-[var(--color-border-custom)] bg-white px-2">
					<?php dsb_carrier_mark( $dsb_carrier, '', 19 ); ?>
					<?php if ( 'postnl' !== strtolower( $dsb_carrier ) ) : ?>
						<span class="text-[11px] font-bold text-foreground"><?php echo esc_html( $dsb_carrier ); ?></span>
					<?php endif; ?>
				</span>
			</div>
			<span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.05] px-4 py-2 text-[11.5px] text-white/50">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="4.2" y="10.4" width="15.6" height="9.4" rx="2"/><path d="M8 10.4V7.6a4 4 0 0 1 8 0v2.8" stroke-linecap="round"/></svg>
				Veilig afrekenen
			</span>
		</div>

		<div class="flex flex-col gap-2 pb-8 pt-8 text-center text-[11px] text-white/30 md:flex-row md:justify-between md:text-left">
			<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> DripStoreBro. Alle rechten voorbehouden.</p>
			<p><?php echo esc_html( $dsb_email ); ?> &middot; WhatsApp <?php echo esc_html( (string) dsb_c( 'contact.whatsapp_display', '' ) ); ?></p>
		</div>
	</div>

	<div aria-hidden="true" class="pointer-events-none select-none overflow-hidden">
		<span class="display block whitespace-nowrap text-center text-[12.8vw] leading-[0.78] text-white/[0.035]">DRIPSTOREBRO</span>
	</div>
</footer>
