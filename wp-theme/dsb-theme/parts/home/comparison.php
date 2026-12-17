<?php
/**
 * Comparison — "Daarom shop je bij DSB". The DSB column is the shop's own
 * USPs, the cutoff from the settings; the other column is hedged ("vaak",
 * "meestal") and compares against conditions common in webshops, never a
 * named competitor — the footnote says so. If a row cannot be hedged
 * honestly, it does not belong in the table.
 *
 * Below md the label becomes a strip across the top of each row and the two
 * claims take the full width; from md the pair's wrapper goes
 * `display: contents` and the table is a table again.
 */

defined( 'ABSPATH' ) || exit;

$dsb_cmp = (array) dsb_c( 'homepage.comparison', array() );

/* The two commercial rows stay tied to the shop's settings: when the owner
 * leaves their "us" cell empty the delivery/shipping line is filled from the
 * single source of truth, never typed in by hand. */
$dsb_us_auto = array(
	1 => dsb_copy( 'ship_today_short' ),
	2 => dsb_c( 'commerce.free_shipping' ) ? 'Gratis volgens de verzendvoorwaarden' : 'Duidelijke verzendkosten',
);
$dsb_rows = array();
foreach ( (array) ( $dsb_cmp['rows'] ?? array() ) as $dsb_i => $dsb_r ) {
	if ( ! is_array( $dsb_r ) ) {
		continue;
	}
	$dsb_us = (string) ( $dsb_r['us'] ?? '' );
	if ( '' === $dsb_us && isset( $dsb_us_auto[ $dsb_i ] ) ) {
		$dsb_us = $dsb_us_auto[ $dsb_i ];
	}
	$dsb_rows[] = array( (string) ( $dsb_r['label'] ?? '' ), $dsb_us, (string) ( $dsb_r['them'] ?? '' ) );
}
if ( ! $dsb_rows ) {
	$dsb_rows = array(
		array( 'Prijs', 'De populairste modellen, scherp geprijsd', 'Vaak de volle adviesprijs' ),
		array( 'Levering', dsb_copy( 'ship_today_short' ), 'Meestal een paar werkdagen wachten' ),
		array( 'Verzendkosten', dsb_c( 'commerce.free_shipping' ) ? 'Gratis volgens de verzendvoorwaarden' : 'Duidelijke verzendkosten', 'Vaak pas gratis vanaf een bedrag' ),
		array( 'Voorraad', 'Per maat zie je of het op voorraad is', 'Pas na het bestellen duidelijkheid' ),
		array( 'Collectie', 'Zorgvuldig geselecteerd, geen ruis', 'Eindeloos scrollen door hetzelfde' ),
		array( 'Service', 'Persoonlijk, direct via WhatsApp', 'Contactformulier en afwachten' ),
	);
}

$dsb_title_html = dsb_em_title_html( (string) ( '' !== (string) ( $dsb_cmp['title'] ?? '' ) ? $dsb_cmp['title'] : 'Daarom shop je bij DSB' ) );
$dsb_intro      = (string) ( '' !== (string) ( $dsb_cmp['text'] ?? '' ) ? $dsb_cmp['text'] : 'De items die je zoekt, scherpe prijzen en service waarop je kunt rekenen.' );
$dsb_col_us     = (string) ( '' !== (string) ( $dsb_cmp['col_us'] ?? '' ) ? $dsb_cmp['col_us'] : 'DripStoreBro' );
$dsb_col_them   = (string) ( '' !== (string) ( $dsb_cmp['col_them'] ?? '' ) ? $dsb_cmp['col_them'] : 'Vaak elders' );
$dsb_cta_label  = (string) ( '' !== (string) ( $dsb_cmp['cta_label'] ?? '' ) ? $dsb_cmp['cta_label'] : 'Stel je vraag' );
$dsb_footnote   = (string) ( '' !== (string) ( $dsb_cmp['footnote'] ?? '' ) ? $dsb_cmp['footnote'] : 'Vergeleken met voorwaarden die je vaak bij webshops tegenkomt. Geen uitspraak over een specifieke winkel.' );

$dsb_check = '<span class="mt-px grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full bg-[#0a0a0a] text-white"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" aria-hidden="true"><path d="M20 6L9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
$dsb_dash  = '<span class="mt-px grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full border border-[var(--color-border-custom)] text-[var(--color-muted)]"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12h14" stroke-linecap="round"/></svg></span>';
?>
<section class="bg-white py-20 md:py-28">
	<div class="shell">
		<div class="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
			<div class="reveal-quiet">
				<h2 class="display display-lg text-[#0a0a0a]"><?php echo $dsb_title_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
				<p class="mt-5 max-w-sm text-[14.5px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $dsb_intro ); ?></p>

				<p class="mt-6 flex items-center gap-2.5 text-[12.5px] font-semibold text-[#0a0a0a]">
					<span class="grid h-7 w-7 place-items-center rounded-full bg-[var(--color-accent)]/10 text-[var(--color-accent)]"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 20v-1.6a3.2 3.2 0 0 0-3.2-3.2H6.2A3.2 3.2 0 0 0 3 18.4V20"/><circle cx="9.5" cy="7.6" r="3.4"/><path d="M21 20v-1.6a3.2 3.2 0 0 0-2.4-3.1M15.4 4.4a3.2 3.2 0 0 1 0 6.2"/></svg></span><?php echo esc_html( (string) dsb_c( 'commerce.customers_served', '' ) ); ?> tevreden klanten
				</p>

				<a href="<?php echo esc_url( dsb_whatsapp_url( (string) dsb_c( 'contact.whatsapp_message', '' ) ) ); ?>" target="_blank" rel="noopener noreferrer" class="btn btn--lg btn-dark mt-7"><?php echo esc_html( $dsb_cta_label ); ?><span class="btn__badge"><?php echo dsb_home_arrow_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></a>
			</div>

			<div class="reveal-quiet" style="--reveal-delay:140ms">
				<div class="overflow-hidden rounded-[20px] border border-[var(--color-border-custom)]">
					<div class="border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)] md:grid md:grid-cols-[0.72fr_1.28fr_1fr] md:items-center md:gap-3 md:px-6 md:py-4">
						<span class="hidden md:block"></span>
						<div class="grid grid-cols-2 md:contents">
							<span class="flex items-center gap-2 px-3.5 py-3 text-[11.5px] font-bold tracking-[0.02em] text-[#0a0a0a] md:px-0 md:py-0 md:text-[12.5px]"><?php echo $dsb_check; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $dsb_col_us ); ?></span>
							<span class="flex items-center gap-2 border-l border-[var(--color-border-custom)] px-3.5 py-3 text-[11.5px] font-semibold tracking-[0.02em] text-[var(--color-muted)] md:border-l-0 md:px-0 md:py-0 md:text-[12.5px]"><?php echo $dsb_dash; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $dsb_col_them ); ?></span>
						</div>
					</div>

					<?php
					$dsb_last = count( $dsb_rows ) - 1;
					foreach ( $dsb_rows as $dsb_i => $dsb_row ) :
						?>
						<div class="<?php echo esc_attr( $dsb_i < $dsb_last ? 'md:grid md:grid-cols-[0.72fr_1.28fr_1fr] md:items-center md:gap-3 md:px-6 md:py-4 border-b border-[var(--color-border-custom)] transition-colors duration-300 md:hover:bg-[var(--color-bg-off)]/60' : 'md:grid md:grid-cols-[0.72fr_1.28fr_1fr] md:items-center md:gap-3 md:px-6 md:py-4  transition-colors duration-300 md:hover:bg-[var(--color-bg-off)]/60' ); ?>">
							<span class="eyebrow block bg-[var(--color-bg-off)]/55 px-3.5 py-1.5 text-[var(--color-muted)] md:bg-transparent md:px-0 md:py-0 md:text-[11px]"><?php echo esc_html( $dsb_row[0] ); ?></span>
							<div class="grid grid-cols-2 md:contents">
								<span class="flex items-start gap-2 px-3.5 py-3 text-[12.5px] font-semibold leading-snug text-[#0a0a0a] md:px-0 md:py-0 md:text-[13.5px]"><span class="md:hidden"><?php echo $dsb_check; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $dsb_row[1] ); ?></span>
								<span class="flex items-start gap-2 border-l border-[var(--color-border-custom)] px-3.5 py-3 text-[12px] leading-snug text-[var(--color-muted)] md:border-l-0 md:px-0 md:py-0 md:text-[13px]"><span class="md:hidden"><?php echo $dsb_dash; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $dsb_row[2] ); ?></span>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<p class="mt-3.5 px-1 text-[11.5px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $dsb_footnote ); ?></p>
			</div>
		</div>
	</div>
</section>
