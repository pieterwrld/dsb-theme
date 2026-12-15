<?php
/**
 * The collection masthead (CollectionView.tsx). Bordeaux owns the top of
 * this page: AccentBand, its usual region, is not on it, so the licence
 * moves rather than doubles. The title is set huge and barely-there behind
 * itself; the count says how much of it can ship today.
 *
 * @var array $args spec, data.
 */

defined( 'ABSPATH' ) || exit;

$dsb_spec   = $args['spec'];
$dsb_items  = $args['data']['items'];
$dsb_total  = count( $dsb_items );
$dsb_direct = count( array_filter( $dsb_items, static fn( $i ) => 'in_stock' === $i['status'] ) );
$dsb_split  = $args['data']['sizesKnown'] && $dsb_direct > 0 && $dsb_direct < $dsb_total;
?>
<section class="coll-head relative isolate overflow-hidden">
	<span aria-hidden="true" class="coll-head__ghost pointer-events-none absolute -bottom-[0.42em] left-[-0.035em] whitespace-nowrap font-extrabold uppercase"><?php echo esc_html( $dsb_spec['title'] ); ?></span>
	<div class="noise absolute inset-0" aria-hidden="true"></div>
	<div class="shell relative z-10 pb-14 pt-11 md:pb-20 md:pt-16">
		<p class="eyebrow text-white/45"><?php echo esc_html( $dsb_spec['eyebrow'] ); ?></p>
		<h1 class="display display-lg mt-3 text-white"><?php echo esc_html( $dsb_spec['title'] ); ?></h1>
		<?php if ( ! empty( $dsb_spec['subtitle'] ) ) : ?>
			<p class="mt-4 max-w-md text-[15px] leading-relaxed text-white/75"><?php echo esc_html( $dsb_spec['subtitle'] ); ?></p>
		<?php endif; ?>
		<p class="mt-3 max-w-md text-[13.5px] leading-relaxed text-white/55">
			<?php
			if ( 0 === $dsb_total ) {
				echo 'Deze collectie is op dit moment leeg.';
			} else {
				echo '<span class="num text-white">' . (int) $dsb_total . '</span> ' . ( 1 === $dsb_total ? 'model' : 'modellen' );
				if ( $dsb_split ) {
					echo ', waarvan <span class="num text-white">' . (int) $dsb_direct . '</span> direct leverbaar';
				}
				echo '.';
			}
			?>
		</p>
	</div>
</section>
