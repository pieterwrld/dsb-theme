<?php
/**
 * Contact: the page the configuration links to as pages.contact
 * (inc/area-pages.php). WhatsApp first, as everywhere in the shop, then
 * e-mail, the policy pages people usually come here for, and the FAQ.
 *
 * Only the contact details in the settings appear here: no opening hours or
 * response times the settings do not state.
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$dsb_note    = (string) dsb_c( 'contact.service_note', '' );
$dsb_email   = (string) dsb_c( 'contact.email', '' );
$dsb_wa_num  = (string) dsb_c( 'contact.whatsapp_display', '' );
$dsb_wa_href = dsb_whatsapp_url( (string) dsb_c( 'contact.whatsapp_message', '' ) );
$dsb_links   = array_values(
	array_filter(
		array(
			array( 'Verzending', (string) dsb_c( 'pages.shipping', '' ) ),
			array( 'Ruilen & retourneren', (string) dsb_c( 'pages.returns', '' ) ),
			array( 'Bestelling volgen', '#faq-volgen' ),
			array( 'Mijn account', (string) dsb_c( 'pages.account', '' ) ),
		),
		static fn( array $l ): bool => '' !== $l[1]
	)
);
$dsb_arrow = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<article class="content-page">
	<header class="shell pb-8 pt-10 md:pb-12 md:pt-16">
		<p class="eyebrow text-[var(--color-muted)]">Klantenservice</p>
		<h1 class="display display-lg mt-3"><?php the_title(); ?></h1>
		<?php if ( '' !== $dsb_note ) : ?>
			<p class="mt-4 max-w-xl text-[15px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $dsb_note ); ?></p>
		<?php endif; ?>
	</header>

	<div class="shell pb-4 md:pb-6">
		<div class="grid gap-4 md:grid-cols-[1.15fr_1fr] md:gap-5">
			<?php /* WhatsApp: the shop's first channel, in WhatsApp's own green like the floating button. */ ?>
			<div class="reveal relative overflow-hidden rounded-[18px] bg-[#0a0a0a] p-6 text-white md:p-9">
				<div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full opacity-30 blur-[80px]" style="background:radial-gradient(circle, var(--color-wa) 0%, transparent 70%)"></div>
				<div class="relative">
					<span class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-wa)] text-white">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 01-9 8.4 8.6 8.6 0 01-4-1L3 21l2.1-5a8.4 8.4 0 01-1-4 8.5 8.5 0 018.4-8.5h.5a8.5 8.5 0 018 8z" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</span>
					<h2 class="mt-5 text-[20px] font-bold tracking-[-0.02em] md:text-[24px]">App ons via WhatsApp</h2>
					<p class="mt-2 max-w-sm text-[14px] leading-relaxed text-white/60">Vragen over pasvorm, voorraad of je bestelling? Je krijgt antwoord van een mens.</p>
					<?php if ( '' !== $dsb_wa_num ) : ?>
						<p class="num mt-5 text-[15px] font-semibold text-white/85"><?php echo esc_html( $dsb_wa_num ); ?></p>
					<?php endif; ?>
					<a href="<?php echo esc_url( $dsb_wa_href ); ?>" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex h-12 items-center gap-2.5 rounded-full bg-[var(--color-wa)] px-6 text-[13px] font-bold text-white transition-colors hover:bg-[var(--color-wa-deep)]">
						Start een gesprek <?php echo $dsb_arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				</div>
			</div>

			<?php if ( '' !== $dsb_email ) : ?>
				<div class="reveal rounded-[18px] border border-[var(--color-border-custom)] bg-white p-6 md:p-9" style="--delay:90ms">
					<span class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg-off)] text-[#0a0a0a] ring-1 ring-inset ring-[var(--color-border-custom)]">
						<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</span>
					<h2 class="mt-5 text-[20px] font-bold tracking-[-0.02em] text-[#0a0a0a] md:text-[24px]">Liever mailen?</h2>
					<p class="mt-2 max-w-sm text-[14px] leading-relaxed text-[var(--color-muted)]">Zet je ordernummer in je bericht als je vraag over een bestelling gaat.</p>
					<a href="<?php echo esc_url( 'mailto:' . $dsb_email ); ?>" class="link-draw mt-5 inline-block text-[15px] font-semibold text-[#0a0a0a]"><?php echo esc_html( $dsb_email ); ?></a>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $dsb_links ) : ?>
			<nav aria-label="Snel naar" class="reveal mt-10 border-t border-[var(--color-border-custom)] pt-8" style="--delay:140ms">
				<p class="eyebrow text-[var(--color-muted)]">Misschien staat je antwoord hier</p>
				<ul class="mt-4 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
					<?php foreach ( $dsb_links as $dsb_link ) : ?>
						<li>
							<a href="<?php echo esc_url( $dsb_link[1] ); ?>" class="group flex items-center justify-between rounded-[12px] border border-[var(--color-border-custom)] px-4 py-3.5 text-[13.5px] font-semibold text-[#0a0a0a] transition-colors hover:border-[#0a0a0a]/25">
								<?php echo esc_html( $dsb_link[0] ); ?>
								<span class="text-[var(--color-muted)] transition-transform group-hover:translate-x-0.5"><?php echo $dsb_arrow; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</div>

	<?php dsb_faq( array( 'contact' => false ) ); ?>
</article>
<?php
get_footer();
