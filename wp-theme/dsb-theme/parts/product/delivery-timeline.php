<?php
/**
 * "Wanneer ontvang ik mijn bestelling?" (DeliveryTimeline). Real dates beat
 * "een paar werkdagen". The arithmetic is dsb_pdp_delivery_plan() here and the
 * same engine in assets/js/product.js, which keeps the labels live on a cached
 * page and swaps in a pre-order size's own window. Delivery is an expected
 * window, never a guaranteed date; a sold-out size gets no timeline at all.
 *
 * @var array $args ctx (dsb_pdp_context), st (dsb_pdp_state).
 */

defined( 'ABSPATH' ) || exit;

$ctx     = $args['ctx'];
$st      = $args['st'];
$plan    = $ctx['plan'];
$pre     = $st['is_preorder'] && '' !== $st['lead_text'] && $st['window'];
$carrier = (string) dsb_c( 'commerce.carrier', '' );
$free    = (bool) dsb_c( 'commerce.free_shipping' );
$check   = '<svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
?>
<div class="rounded-[4px] border border-[var(--color-border-custom)]" data-pdp-timeline<?php echo $st['unavailable'] ? ' hidden' : ''; ?>>
	<p class="px-4 pt-3.5 text-[13px] font-semibold">Wanneer ontvang ik mijn bestelling?</p>
	<p class="px-4 pt-1.5 text-[12px] text-muted" data-tl-lead><?php echo esc_html( dsb_pdp_timeline_lead( $plan, $st ) ); ?></p>

	<div class="px-4 pb-1 pt-4">
		<div class="relative">
			<div aria-hidden="true" class="absolute left-[12%] right-[12%] top-[7px] h-px bg-[var(--color-surface-2)]"></div>
			<div aria-hidden="true" class="absolute left-[12%] top-[7px] h-px bg-foreground" style="width:38%"></div>

			<ol class="relative grid grid-cols-3">
				<li class="flex flex-col items-center text-center">
					<span class="flex h-[15px] w-[15px] items-center justify-center rounded-full bg-foreground text-background"><?php echo $check; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="mt-2 text-[12px] font-semibold leading-tight">Besteld</span>
					<span class="label-mono mt-0.5 text-[11px] leading-tight text-muted">Vandaag</span>
				</li>
				<li class="flex flex-col items-center text-center">
					<span class="<?php echo esc_attr( 'flex h-[15px] w-[15px] items-center justify-center rounded-full ' . ( $pre ? 'bg-[var(--color-preorder)] text-white' : 'bg-[var(--color-accent)] text-white' ) ); ?>" data-tl-active><span class="h-[5px] w-[5px] rounded-full bg-white"></span></span>
					<span class="mt-2 text-[12px] font-semibold leading-tight">Verzonden</span>
					<span class="label-mono mt-0.5 text-[11px] leading-tight text-muted" data-tl-ship><?php echo esc_html( $pre ? 'Zodra binnen' : $plan['ship_label'] ); ?></span>
				</li>
				<li class="flex flex-col items-center text-center">
					<span class="flex h-[15px] w-[15px] items-center justify-center rounded-full border border-[var(--color-surface-2)] bg-background"></span>
					<span class="mt-2 text-[12px] font-semibold leading-tight">Bezorgd</span>
					<span class="label-mono mt-0.5 text-[11px] leading-tight text-muted"><span class="sr-only">verwacht </span><span data-tl-deliver><?php echo esc_html( $pre ? $st['window'] : $plan['delivery_label'] ); ?></span></span>
				</li>
			</ol>
		</div>
	</div>

	<div class="flex items-start gap-2.5 border-t border-[var(--color-border-custom)] px-4 py-3">
		<?php dsb_carrier_mark( $carrier, 'mt-[1px] flex-shrink-0', 18 ); ?>
		<p class="text-[12px] leading-relaxed text-muted"><?php echo esc_html( ( $free ? 'Gratis verzonden' : 'Verzonden' ) . ( '' !== $carrier ? ' met ' . $carrier : '' ) . '. ' . dsb_copy( 'track_trace' ) ); ?></p>
	</div>
</div>
