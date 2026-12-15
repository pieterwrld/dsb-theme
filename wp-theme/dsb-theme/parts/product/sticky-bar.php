<?php
/**
 * The sticky add-to-cart bar (StickyCartBar). It appears once the real button
 * has scrolled out of view above the viewport — the script watches
 * #add-to-cart-section rather than a pixel offset — and publishes its height
 * as --sticky-bar-h so the WhatsApp button rides above it.
 *
 * @var array $args ctx (dsb_pdp_context), st (dsb_pdp_state), image (thumbnail URL).
 */

defined( 'ABSPATH' ) || exit;

$ctx      = $args['ctx'];
$st       = $args['st'];
$price    = $ctx['price'];
$image    = (string) ( $args['image'] ?? '' );
$selected = $st['selected'];
?>
<div aria-hidden="true" data-pdp-sticky class="fixed bottom-0 inset-x-0 z-[80] bg-background/95 backdrop-blur-md border-t border-[var(--color-border-custom)] transition-[transform,opacity] duration-300 ease-out translate-y-full opacity-0 pointer-events-none">
	<div class="shell flex items-center gap-3 py-2.5">
		<?php if ( '' !== $image ) : ?>
			<div class="relative w-11 h-11 flex-shrink-0 rounded-[3px] overflow-hidden bg-surface hidden sm:block">
				<?php
				echo dsb_photo_html( // phpcs:ignore WordPress.Security.EscapeOutput
					array(
						'src'   => $image,
						'alt'   => '',
						'sizes' => '44px',
						'class' => 'object-cover',
					)
				);
				?>
			</div>
		<?php endif; ?>

		<div class="min-w-0 flex-1">
			<p class="eyebrow text-muted text-[10px] leading-none"><?php echo esc_html( $ctx['brand'] ); ?></p>
			<p class="text-[13px] font-semibold truncate leading-tight mt-1"><?php echo esc_html( $ctx['name'] ); ?></p>
			<?php /* On a phone the price column is hidden, so it belongs here — the button needs its label back. */ ?>
			<p class="mt-0.5 flex items-baseline gap-2 sm:hidden">
				<span class="num text-[12.5px] font-semibold">€&nbsp;<?php echo esc_html( $price['current'] ); ?></span>
				<?php if ( $price['original'] ) : ?>
					<span class="num text-[11px] text-muted line-through">€&nbsp;<?php echo esc_html( $price['original'] ); ?></span>
				<?php endif; ?>
			</p>
		</div>

		<div class="hidden sm:flex flex-col items-end flex-shrink-0 leading-tight">
			<span class="num text-[14px] font-semibold">€&nbsp;<?php echo esc_html( $price['current'] ); ?></span>
			<?php if ( $price['original'] ) : ?>
				<span class="num text-[11px] text-muted line-through">€&nbsp;<?php echo esc_html( $price['original'] ); ?></span>
			<?php endif; ?>
		</div>

		<button type="button" data-pdp-sticky-add tabindex="-1"<?php echo $st['unavailable'] ? ' disabled' : ''; ?> class="flex h-11 flex-shrink-0 items-center gap-2.5 rounded-[4px] bg-foreground px-4 text-[12px] font-bold uppercase tracking-[0.09em] text-background transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent)] active:scale-[0.985] disabled:cursor-not-allowed disabled:bg-[var(--color-surface-2)] disabled:text-[var(--color-muted)] disabled:hover:bg-[var(--color-surface-2)]"><span data-pdp-sticky-label><?php echo esc_html( $st['label'] ); ?></span><span aria-hidden="true" data-pdp-sticky-size class="<?php echo esc_attr( 'num flex-shrink-0 rounded-[2px] px-1.5 py-0.5 text-[11px] font-semibold tracking-normal ' . ( $st['is_preorder'] ? 'bg-[var(--color-preorder)] text-white' : 'bg-background/15' ) ); ?>"<?php echo $selected ? '' : ' hidden'; ?>><?php echo esc_html( $selected['name'] ?? '' ); ?></span></button>
	</div>
</div>
