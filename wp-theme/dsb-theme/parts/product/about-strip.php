<?php
/**
 * "Over DripStoreBro" on the product page (AboutStrip). It sits after the
 * reviews and before the FAQ, where the question arrives: someone has seen
 * the shoe, seen that other people bought one, and wants to know who they
 * would be buying from.
 *
 * The product page's one bordeaux region — a slow drift of colour behind ink,
 * nowhere near the buy button.
 */

defined( 'ABSPATH' ) || exit;

$icon = static function ( string $name ): string {
	$open = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
	if ( 'box' === $name ) {
		return $open . '<path d="M3.4 7.4L12 3l8.6 4.4v9.2L12 21l-8.6-4.4z"/><path d="M3.4 7.4L12 11.9l8.6-4.5M12 11.9V21"/></svg>';
	}
	if ( 'clock' === $name ) {
		return $open . '<circle cx="12" cy="12" r="8.6"/><path d="M12 6.8V12l3.3 2.1"/></svg>';
	}
	return $open . '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-1L3 21l2.1-5a8.4 8.4 0 0 1-1-4 8.5 8.5 0 0 1 8.4-8.5h.5a8.5 8.5 0 0 1 8 8z"/></svg>';
};

$facts = array(
	array(
		'icon'  => 'box',
		'title' => 'Eerlijk per maat',
		'text'  => 'Op voorraad, pre-order of uitverkocht: je ziet het bij elke maat, voordat je bestelt.',
	),
	array(
		'icon'  => 'clock',
		'title' => dsb_copy( 'ship_today_short' ),
		'text'  => 'Op werkdagen, voor artikelen op voorraad. ' . dsb_copy( 'delivery_window' ),
	),
	array(
		'icon'  => 'chat',
		'title' => 'Een mens aan de lijn',
		/* "meestal binnen een paar minuten" was a response time nobody measured. */
		'text'  => 'App ons over pasvorm, voorraad of je bestelling. Je krijgt antwoord van een mens.',
	),
);
$all_href     = dsb_link_href(
	array(
		'type'  => 'category',
		'value' => 'alle-producten',
	)
);
$returns_href = (string) dsb_c( 'pages.returns', '' );
?>
<section class="relative overflow-hidden bg-[#0a0a0a] text-white">
	<div aria-hidden="true" class="about-blob about-blob--a"></div>
	<div aria-hidden="true" class="about-blob about-blob--b"></div>

	<div class="shell relative py-14 md:py-20">
		<div class="grid gap-10 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16">
			<div class="reveal">
				<p class="eyebrow text-white/40">Over DripStoreBro</p>
				<h2 class="display display-md mt-3 text-white">Je koopt bij <span class="tone-em">mensen</span>, niet bij een magazijn.</h2>

				<?php /* The shop's own figure, shown as the owner gives it. */ ?>
				<?php if ( '' !== (string) dsb_c( 'commerce.customers_served', '' ) ) : ?>
					<p class="mt-6 flex flex-wrap items-center gap-x-3 gap-y-1.5">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="text-white/80"><circle cx="12" cy="12" r="9"/><path d="M8.2 12.3l2.5 2.5 5.1-5.3"/></svg>
						<span class="text-[12.5px] font-semibold text-white/85"><?php echo esc_html( (string) dsb_c( 'commerce.customers_served', '' ) ); ?> tevreden klanten</span>
					</p>
				<?php endif; ?>
			</div>

			<div class="reveal" style="--delay:90ms">
				<p class="max-w-xl text-[14.5px] leading-relaxed text-white/60">DripStoreBro is een Nederlandse winkel voor sneakers en designer accessoires. We houden de selectie klein en de voorraad eerlijk: elk model op deze site ligt er ook echt, in de maten die je ziet staan. Twijfel je over pasvorm of wil je weten of een maat terugkomt? Je krijgt een mens aan de lijn, geen ticketnummer.</p>

				<dl class="mt-9 grid gap-px overflow-hidden rounded-[4px] bg-white/10 sm:grid-cols-3">
					<?php foreach ( $facts as $i => $f ) : ?>
						<div class="reveal bg-[#0a0a0a] px-4 py-5" style="<?php echo esc_attr( '--delay:' . ( 140 + $i * 70 ) . 'ms' ); ?>">
							<span class="mb-3 grid h-9 w-9 place-items-center rounded-full bg-[var(--color-accent)]/25 text-white ring-1 ring-inset ring-white/15"><?php echo $icon( $f['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<dt class="text-[13px] font-semibold leading-tight"><?php echo esc_html( $f['title'] ); ?></dt>
							<dd class="mt-1.5 text-[12px] leading-snug text-white/50"><?php echo esc_html( $f['text'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>

				<div class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-3">
					<a href="<?php echo esc_url( dsb_whatsapp_url( (string) dsb_c( 'contact.whatsapp_message', '' ) ) ); ?>" target="_blank" rel="noopener noreferrer" class="btn btn--md btn-light">Stuur ons een WhatsApp<span class="btn__badge"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></span></a>
					<?php if ( $all_href ) : ?>
						<a href="<?php echo esc_url( $all_href ); ?>" class="link-draw text-[13px] font-semibold text-white/60 hover:text-white">Bekijk de hele collectie</a>
					<?php endif; ?>
					<?php if ( '' !== $returns_href ) : ?>
						<a href="<?php echo esc_url( $returns_href ); ?>" target="_blank" rel="noopener noreferrer" class="text-[12px] text-white/35 underline-offset-4 hover:text-white/70 hover:underline"><?php echo esc_html( dsb_copy( 'returns' ) ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>
