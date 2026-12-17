<?php
/**
 * Steps — "Van bestelling tot voordeur": four steps, the delivery promise
 * filled from the settings (copy.ship_today, copy.delivery_window).
 */

defined( 'ABSPATH' ) || exit;

$dsb_st          = (array) dsb_c( 'homepage.steps', array() );
$dsb_icons_order = array( 'shoe', 'card', 'truck', 'chat' );
/* The delivery step's text stays tied to the shipping settings when empty. */
$dsb_text_auto   = array( 2 => trim( dsb_copy( 'ship_today' ) . ' ' . dsb_copy( 'delivery_window' ) ) );
$dsb_steps       = array();
foreach ( (array) ( $dsb_st['items'] ?? array() ) as $dsb_i => $dsb_it ) {
	if ( ! is_array( $dsb_it ) || ! isset( $dsb_icons_order[ $dsb_i ] ) ) {
		continue;
	}
	$dsb_txt = (string) ( $dsb_it['text'] ?? '' );
	if ( '' === $dsb_txt && isset( $dsb_text_auto[ $dsb_i ] ) ) {
		$dsb_txt = $dsb_text_auto[ $dsb_i ];
	}
	$dsb_steps[] = array( $dsb_icons_order[ $dsb_i ], (string) ( $dsb_it['label'] ?? '' ), $dsb_txt );
}
if ( ! $dsb_steps ) {
	$dsb_steps = array(
		array( 'shoe', 'Kies jouw favoriet', 'Selecteer je favoriete model en beschikbare maat.' ),
		array( 'card', 'Bestel eenvoudig online', 'Reken veilig af met jouw gewenste betaalmethode.' ),
		array( 'truck', dsb_c( 'commerce.free_shipping' ) ? 'Snel en gratis bezorgd' : 'Snel bezorgd', trim( dsb_copy( 'ship_today' ) . ' ' . dsb_copy( 'delivery_window' ) ) ),
		array( 'chat', 'Wij staan voor je klaar', 'Vragen over je bestelling? Onze klantenservice helpt je graag.' ),
	);
}

$dsb_eyebrow    = (string) ( '' !== (string) ( $dsb_st['eyebrow'] ?? '' ) ? $dsb_st['eyebrow'] : 'Service' );
$dsb_title_html = dsb_em_title_html( (string) ( '' !== (string) ( $dsb_st['title'] ?? '' ) ? $dsb_st['title'] : 'Van bestelling tot voordeur' ) );
$dsb_intro      = (string) ( '' !== (string) ( $dsb_st['text'] ?? '' ) ? $dsb_st['text'] : 'Eenvoudig bestellen, veilig betalen en snel in huis.' );

/* A sneaker, not a cursor: this step is "pick your pair". */
$dsb_icons = array(
	'shoe'  => '<path d="M2.6 17.3V12c0-.56.42-1.03.98-1.1l2.44-.3 3.06-3.2c.5-.52 1.34-.47 1.77.1l1.84 2.44c.43.56 1.05.93 1.74 1.04l4.1.65a2.7 2.7 0 0 1 2.27 2.67v2.0a1.6 1.6 0 0 1-1.6 1.6H4.2a1.6 1.6 0 0 1-1.6-1.6z"/><path d="M7.2 11.1l1.9 2.2"/><path d="M10.1 8.1l2 2.3"/><path d="M2.9 15.2h18.9"/>',
	'card'  => '<rect x="2.4" y="5.4" width="19.2" height="13.2" rx="2.1"/><path d="M2.4 10.1h19.2"/><path d="M6 14.6h3.4"/>',
	'truck' => '<path d="M1.8 5.2h11.6v10.4H1.8z"/><path d="M13.4 8.8h4.4L22 11.6v4h-8.6z"/><circle cx="6.2" cy="18.3" r="2.1"/><circle cx="17.6" cy="18.3" r="2.1"/>',
	'chat'  => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-1L3 21l2.1-5a8.4 8.4 0 0 1-1-4 8.5 8.5 0 0 1 8.4-8.5h.5a8.5 8.5 0 0 1 8 8z"/>',
);
$dsb_last  = count( $dsb_steps ) - 1;
?>
<section class="bg-[var(--color-surface)] py-20 md:py-24">
	<div class="shell">
		<div class="reveal-quiet max-w-xl">
			<p class="eyebrow eyebrow-rule mb-4 text-[var(--color-muted)]"><?php echo esc_html( $dsb_eyebrow ); ?></p>
			<h2 class="display display-md text-[#0a0a0a]"><?php echo $dsb_title_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
			<p class="mt-4 text-[14.5px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $dsb_intro ); ?></p>
		</div>

		<div class="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
			<?php foreach ( $dsb_steps as $dsb_i => $dsb_s ) : ?>
				<div class="reveal relative" style="--reveal-delay:<?php echo (int) ( $dsb_i * 110 ); ?>ms">
					<?php if ( $dsb_i < $dsb_last ) : ?>
						<span aria-hidden="true" class="absolute left-[3.25rem] top-[1.5rem] hidden h-px w-[calc(100%-2.5rem)] bg-[var(--color-surface-2)] lg:block"></span>
					<?php endif; ?>
					<span class="relative z-10 grid h-12 w-12 place-items-center rounded-full bg-[var(--color-accent)] text-white"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $dsb_icons[ $dsb_s[0] ]; // phpcs:ignore WordPress.Security.EscapeOutput ?></svg></span>
					<p class="num mt-5 text-[11px] font-bold text-[var(--color-muted-dark)]"><?php echo esc_html( str_pad( (string) ( $dsb_i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></p>
					<h3 class="mt-1.5 text-[15px] font-bold uppercase tracking-[-0.01em] text-[#0a0a0a]"><?php echo esc_html( $dsb_s[1] ); ?></h3>
					<p class="mt-2 max-w-[17rem] text-[13px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $dsb_s[2] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
