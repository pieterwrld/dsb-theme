<?php
/**
 * The cart drawer (CartDrawer.tsx), on the real WooCommerce cart.
 *
 * This prints the frame and what is the same for every visitor: the
 * shipping promise, the payment and carrier marks, the trust line, the empty
 * state and the suggestions. The lines, counts and totals are one visitor's,
 * so assets/js/cart.js fills them from the Store API — never from this page,
 * which may be served from a cache.
 */

defined( 'ABSPATH' ) || exit;

$dsb_free      = (bool) dsb_c( 'commerce.free_shipping', false );
$dsb_carrier   = trim( (string) dsb_c( 'commerce.carrier', '' ) );
$dsb_methods   = array_values( array_filter( array_map( 'strval', (array) dsb_c( 'commerce.payment_methods', array() ) ), 'strlen' ) );
$dsb_customers = trim( (string) dsb_c( 'commerce.customers_served', '' ) );
$dsb_returns   = dsb_copy( 'returns' );
$dsb_all_href  = dsb_link_href(
	array(
		'type'  => 'category',
		'value' => 'alle-producten',
	)
);
$dsb_sale_href = dsb_link_href(
	array(
		'type'  => 'category',
		'value' => 'sale',
	)
);
?>
<div class="cart-root" data-cart-root aria-hidden="true" inert>
	<button type="button" class="cart-scrim" tabindex="-1" aria-label="Winkelwagen sluiten" data-cart-close></button>

	<div role="dialog" aria-modal="true" aria-label="Winkelwagen" class="cart-panel" data-cart-panel>
		<header class="relative flex items-center justify-between gap-3 border-b border-[var(--color-border-custom)] px-5 py-4">
			<h2 class="flex items-baseline gap-2 text-[14px] font-bold tracking-[0.01em]">
				Winkelwagen
				<span class="num text-[12.5px] font-semibold text-[var(--color-muted)]" data-cart-items hidden></span>
			</h2>
			<button type="button" data-cart-close data-cart-close-button aria-label="Winkelwagen sluiten" class="-mr-1.5 flex h-9 w-9 items-center justify-center rounded-full text-[var(--color-muted)] transition-colors hover:bg-[var(--color-surface)] hover:text-foreground">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
			<span class="cart-busy" data-cart-busy hidden></span>
		</header>
		<p class="sr-only" role="status" aria-live="polite" data-cart-status></p>

		<?php
		/* The promise, in green: what shipping costs and how long is left to
		   catch today's van (or when it is expected). cart.js writes the
		   second half; it depends on the clock and on the basket. */
		?>
		<div class="flex flex-wrap items-center gap-x-4 gap-y-1 bg-[var(--color-success-deep)] px-5 py-2.5 text-[12px] text-white" data-cart-strip hidden>
			<?php if ( $dsb_free ) : ?>
				<span class="flex items-center gap-1.5 font-semibold">
					<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="flex-shrink-0"><polyline points="20 6 9 17 4 12"/></svg>
					<?php echo esc_html( dsb_copy( 'free_shipping' ) ); ?>
				</span>
			<?php endif; ?>
			<span class="contents" data-cart-promise></span>
		</div>

		<div class="flex items-start gap-2.5 border-b border-[var(--color-border-custom)] bg-white px-5 py-3 text-[12.5px] leading-snug" data-cart-alert role="alert" hidden>
			<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mt-px flex-shrink-0 text-[var(--color-urgency)]"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.25M12 16.2v.3"/></svg>
			<div class="min-w-0 flex-1 text-foreground" data-cart-alert-text></div>
			<button type="button" data-cart-alert-close aria-label="Melding sluiten" class="-mr-1.5 -mt-1 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full text-[var(--color-muted)] transition-colors hover:bg-[var(--color-surface)] hover:text-foreground">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
		</div>

		<div class="cart-body" data-cart-body></div>

		<footer class="border-t border-[var(--color-border-custom)] px-5 pb-5 pt-4" data-cart-footer hidden>
			<dl class="space-y-1.5 text-[13px]" data-cart-totals></dl>

			<p class="mt-1.5 text-right text-[11px] text-[var(--color-muted)]">Incl. btw</p>

			<a href="<?php echo esc_url( dsb_cart_checkout_url() ); ?>" data-cart-checkout class="mt-3 flex h-[56px] items-center justify-center gap-3 rounded-[4px] bg-[var(--color-accent)] px-4 text-[13px] font-bold uppercase tracking-[0.1em] text-white transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent-deep)] active:scale-[0.99]">
				<span>Afrekenen</span>
				<span aria-hidden="true" class="h-3.5 w-px bg-white/30"></span>
				<span class="num font-semibold tracking-normal" data-cart-checkout-total></span>
			</a>

			<?php if ( $dsb_methods || '' !== $dsb_carrier ) : ?>
				<div class="mt-3.5 flex items-center justify-center gap-1.5">
					<?php
					if ( $dsb_methods ) {
						dsb_payment_marks( $dsb_methods );
					}
					if ( '' !== $dsb_carrier ) :
						?>
						<span class="flex h-[30px] items-center rounded-[4px] border border-[var(--color-border-custom)] bg-white px-2">
							<?php
							if ( 'postnl' === strtolower( $dsb_carrier ) ) {
								dsb_carrier_mark( $dsb_carrier, '', 19 );
							} else {
								echo '<span class="text-[10.5px] font-bold tracking-[0.02em] text-foreground">' . esc_html( $dsb_carrier ) . '</span>';
							}
							?>
						</span>
						<span class="sr-only">Verzonden met <?php echo esc_html( $dsb_carrier ); ?></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $dsb_customers || '' !== $dsb_returns ) : ?>
				<p class="mt-3 flex flex-wrap items-center justify-center gap-x-2.5 gap-y-1 border-t border-[var(--color-border-custom)] pt-3 text-[11.5px] text-[var(--color-muted)]">
					<?php if ( '' !== $dsb_customers ) : ?>
						<span class="flex items-center gap-1.5">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="flex-shrink-0"><path d="M16 20v-1.6a3.4 3.4 0 0 0-3.4-3.4H6.4A3.4 3.4 0 0 0 3 18.4V20"/><circle cx="9.5" cy="7.6" r="3.4"/><path d="M21 20v-1.6a3.4 3.4 0 0 0-2.6-3.3M15.4 4.3a3.4 3.4 0 0 1 0 6.6"/></svg>
							<?php echo esc_html( $dsb_customers ); ?> tevreden klanten
						</span>
					<?php endif; ?>
					<?php if ( '' !== $dsb_customers && '' !== $dsb_returns ) : ?>
						<span aria-hidden="true" class="h-3 w-px bg-[var(--color-border-custom)]"></span>
					<?php endif; ?>
					<?php if ( '' !== $dsb_returns ) : ?>
						<span><?php echo esc_html( $dsb_returns ); ?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</footer>
	</div>
</div>

<template data-cart-empty>
	<div class="flex min-h-full flex-col">
		<div class="flex flex-1 flex-col items-center justify-center px-8 py-12 text-center">
			<span class="relative flex h-[72px] w-[72px] items-center justify-center rounded-full bg-[var(--color-bg-off)]">
				<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="text-[var(--color-muted-dark)]"><path d="M6 7h12l-1 12H7L6 7z"/><path d="M9 7V5.5a3 3 0 0 1 6 0V7"/></svg>
				<span aria-hidden="true" class="absolute inset-0 rounded-full ring-1 ring-inset ring-[var(--color-border-custom)]"></span>
			</span>
			<p class="mt-5 text-[15.5px] font-semibold">Je winkelwagen is leeg</p>
			<p class="mt-2 max-w-[26ch] text-[12.5px] leading-relaxed text-[var(--color-muted)]">Alles wat je op de site ziet is op voorraad of op pre-order te bestellen.</p>
			<?php if ( $dsb_all_href ) : ?>
				<a href="<?php echo esc_url( $dsb_all_href ); ?>" data-cart-nav class="btn btn-dark btn--flat mt-7">Shop de collectie</a>
			<?php endif; ?>
			<?php if ( $dsb_sale_href ) : ?>
				<a href="<?php echo esc_url( $dsb_sale_href ); ?>" data-cart-nav class="link-draw mt-4 text-[12.5px] font-semibold text-[var(--color-accent)]">Of bekijk de sale &rarr;</a>
			<?php endif; ?>
		</div>
		<section class="border-t border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-5 py-4" data-cart-picks hidden>
			<h3 class="text-[12px] font-bold tracking-[0.01em]">Waar anderen mee begonnen</h3>
		</section>
	</div>
</template>

<script type="application/json" data-cart-data><?php echo wp_json_encode( dsb_cart_client_data(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
