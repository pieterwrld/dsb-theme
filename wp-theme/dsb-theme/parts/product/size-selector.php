<?php
/**
 * The size grid (SizeSelector). Three states, each one the cart will honour:
 *
 *   in stock  — ink outline, the default.
 *   pre-order — an amber wash and a dot; only when the shop's plugin allows
 *               it for this product and this size (it decides, the grid
 *               reports).
 *   sold out  — struck through and set back. It can still be tapped, so the
 *               page can say so plainly, but nothing can be ordered in it.
 *
 * Amber is a status colour, like the green of "op voorraad", never a second
 * accent. The script swaps the tones and the error state on every pick.
 *
 * @var array $args ctx (dsb_pdp_context), st (dsb_pdp_state).
 */

defined( 'ABSPATH' ) || exit;

$ctx      = $args['ctx'];
$selected = $args['st']['selected'];
$sr       = array(
	'in_stock' => dsb_copy( 'stock_in' ),
	'preorder' => dsb_copy( 'stock_preorder' ),
	'sold_out' => dsb_copy( 'stock_soldout' ),
);
?>
<div>
	<div class="mb-2.5 flex items-baseline justify-between gap-3">
		<p class="text-[13px] font-semibold">Selecteer je maat<span class="num font-normal text-muted" data-pdp-size-label<?php echo $selected ? '' : ' hidden'; ?>> · <?php echo esc_html( $selected['name'] ?? '' ); ?></span></p>
		<button type="button" data-pdp-chart-open class="link-draw text-[12px] font-medium text-muted hover:text-foreground">Maattabel</button>
	</div>

	<div role="group" aria-label="Maten" class="grid grid-cols-5 gap-1.5 rounded-[4px] transition-shadow duration-200 sm:grid-cols-6" data-pdp-size-grid>
		<?php
		foreach ( $ctx['sizes'] as $size ) :
			$on     = $selected && $selected['name'] === $size['name'];
			$status = (string) $size['status'];
			?>
			<button type="button" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>" data-size="<?php echo esc_attr( $size['name'] ); ?>" data-status="<?php echo esc_attr( $status ); ?>" class="<?php echo esc_attr( 'num relative h-11 rounded-[3px] border text-[13px] font-medium transition-[background-color,border-color,color] duration-150 ' . dsb_pdp_size_tone( $status, $on ) ); ?>"><span<?php echo 'sold_out' === $status ? ' class="line-through decoration-1"' : ''; ?>><?php echo esc_html( $size['name'] ); ?></span><?php if ( 'preorder' === $status ) : ?><span aria-hidden="true" data-pdp-dot class="<?php echo esc_attr( 'absolute right-1.5 top-1.5 h-1 w-1 rounded-full ' . ( $on ? 'bg-white/75' : 'bg-[var(--color-preorder)]' ) ); ?>"></span><?php endif; ?><span class="sr-only"> — <?php echo esc_html( $sr[ $status ] ?? $sr['sold_out'] ); ?></span></button>
		<?php endforeach; ?>
	</div>
</div>
