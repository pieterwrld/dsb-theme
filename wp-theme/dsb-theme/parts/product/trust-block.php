<?php
/**
 * "Jouw voordelen bij DSB" (TrustBlock) — under the button, where the owner
 * wants it. Four claims from the store settings, each one the shop can keep.
 * A pre-order swaps the same-day pair for its own lead time, so the block
 * never promises a speed the chosen size cannot have: both lists are printed
 * when the product has pre-order sizes, the script shows the right one and
 * fills {lead_time} into the slots.
 *
 * Ink and a hairline grid, no colour wash: bordeaux stays with sale and the
 * primary action.
 *
 * @var array $args ctx (dsb_pdp_context), st (dsb_pdp_state).
 */

defined( 'ABSPATH' ) || exit;

$ctx      = $args['ctx'];
$st       = $args['st'];
$has_pre  = (bool) array_filter( $ctx['sizes'], static fn( $s ) => 'preorder' === $s['status'] );
$pre_lead = $st['is_preorder'] ? $st['lead_text'] : '';

$lists = array( 'stock' => (array) dsb_c( 'product.benefits_stock', array() ) );
if ( $has_pre ) {
	$lists['preorder'] = (array) dsb_c( 'product.benefits_preorder', array() );
}
$active = '' !== $pre_lead && $has_pre ? 'preorder' : 'stock';
?>
<div class="overflow-hidden rounded-[4px] border border-[var(--color-border-custom)]" data-pdp-trust>
	<div class="border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-4 py-3">
		<p class="eyebrow text-foreground"><?php echo esc_html( (string) dsb_c( 'product.benefits_title', '' ) ); ?></p>
	</div>
	<?php foreach ( $lists as $key => $items ) : ?>
		<ul class="grid grid-cols-2" data-pdp-trust-list="<?php echo esc_attr( $key ); ?>"<?php echo $key === $active ? '' : ' hidden'; ?>>
			<?php
			foreach ( array_slice( array_values( $items ), 0, 4 ) as $i => $u ) :
				$cls = dsb_cx( 'flex items-start gap-2.5 px-4 py-3.5', 0 === $i % 2 ? 'border-r border-[var(--color-border-custom)]' : '', $i < 2 ? 'border-b border-[var(--color-border-custom)]' : '' );
				?>
				<li class="<?php echo esc_attr( $cls ); ?>">
					<?php dsb_usp_icon( (string) ( $u['icon'] ?? '' ), 15, 'mt-[2px] flex-shrink-0 text-[var(--color-success)]' ); ?>
					<div class="min-w-0">
						<p class="text-[13px] font-semibold leading-tight"><?php echo dsb_pdp_fill_lead_slot_html( (string) ( $u['title'] ?? '' ), $pre_lead ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<p class="mt-0.5 text-[12px] leading-tight text-muted"><?php echo dsb_pdp_fill_lead_slot_html( (string) ( $u['text'] ?? '' ), $pre_lead ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endforeach; ?>
</div>
