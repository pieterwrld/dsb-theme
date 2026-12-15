<?php
/**
 * The size chart (SizeChartModal): tabs sneakers / tops / broeken, each with a
 * calculator — foot length, length + weight, waist — and the matching row
 * highlighted. Escape closes, the page behind stops scrolling, focus returns
 * to whatever opened it. The tables live here; assets/js/product.js reads
 * them for the calculators.
 */

defined( 'ABSPATH' ) || exit;

/* EU size against foot length in cm. A table, not a formula: feet aren't linear. */
$sneakers = array( array( '36', 22.5 ), array( '37', 23.2 ), array( '38', 24.0 ), array( '39', 24.7 ), array( '40', 25.4 ), array( '41', 26.1 ), array( '42', 26.8 ), array( '43', 27.5 ), array( '44', 28.2 ), array( '45', 29.0 ), array( '46', 29.7 ) );
$tops     = array( array( 'S', '88–96', '168–176' ), array( 'M', '96–104', '174–182' ), array( 'L', '104–112', '180–188' ), array( 'XL', '112–120', '186–194' ), array( 'XXL', '120–128', '192–200' ) );
$pants    = array( array( 'S', '76–81', '46–48' ), array( 'M', '81–86', '48–50' ), array( 'L', '86–94', '50–52' ), array( 'XL', '94–102', '52–54' ), array( 'XXL', '102–110', '54–56' ) );

$field = static function ( string $label, string $suffix, string $key, string $placeholder ): void {
	?>
	<label class="block">
		<span class="block text-[12px] text-muted mb-1.5"><?php echo esc_html( $label ); ?></span>
		<span class="relative flex items-center">
			<input type="text" inputmode="decimal" placeholder="<?php echo esc_attr( $placeholder ); ?>" data-chart-input="<?php echo esc_attr( $key ); ?>" class="w-full h-11 px-3 pr-10 text-[14px] num bg-background border border-[var(--color-border-custom)] rounded-[3px] outline-none transition-colors focus:border-foreground">
			<span class="absolute right-3 label-mono text-[11px] text-muted"><?php echo esc_html( $suffix ); ?></span>
		</span>
	</label>
	<?php
};
$result = static function ( string $tab ): void {
	echo '<div class="mt-3 flex items-center gap-3 px-4 py-3 rounded-[4px] bg-[var(--color-bg-off)] border border-[var(--color-border-custom)]" data-chart-result="' . esc_attr( $tab ) . '" hidden><span class="display text-[22px] leading-none text-[var(--color-accent)]" data-chart-big></span><span class="text-[12px] text-muted leading-snug" data-chart-note></span></div>';
};
/** @param array $rows [ [key, cells…] ] where each row: key and its printed cells. */
$table = static function ( array $head, array $rows, string $tab ): void {
	echo '<table class="w-full mt-5 text-[13px] border-collapse" data-chart-table="' . esc_attr( $tab ) . '"><thead><tr>';
	foreach ( $head as $h ) {
		echo '<th class="text-left eyebrow text-muted pb-2 border-b border-[var(--color-border-custom)] font-semibold">' . esc_html( $h ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$attrs = '';
		foreach ( $r['data'] as $k => $v ) {
			$attrs .= ' data-' . $k . '="' . esc_attr( (string) $v ) . '"';
		}
		echo '<tr data-row="' . esc_attr( $r['cells'][0] ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $r['cells'] as $i => $cell ) {
			echo '<td class="' . esc_attr( 'py-2 border-b border-[var(--color-border-custom)] num ' . ( 0 === $i ? 'font-semibold' : 'text-muted' ) ) . '">' . esc_html( $cell ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
};
$tips = static function ( array $items ): void {
	echo '<ul class="mt-4 space-y-1.5">';
	foreach ( $items as $t ) {
		echo '<li class="flex gap-2 text-[12px] text-muted leading-relaxed"><span aria-hidden="true" class="text-foreground">·</span>' . esc_html( $t ) . '</li>';
	}
	echo '</ul>';
};
$tabs = array(
	'sneakers' => 'Sneakers',
	'tops'     => 'Tops',
	'broeken'  => 'Broeken',
);
?>
<div class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center" role="dialog" aria-modal="true" aria-label="Maattabel" data-pdp-chart hidden>
	<button type="button" aria-label="Sluiten" tabindex="-1" data-chart-close class="absolute inset-0 bg-[rgba(10,10,10,0.5)] fade-in" style="--delay:0ms"></button>

	<div tabindex="-1" data-chart-panel class="relative w-full sm:max-w-[560px] max-h-[92vh] sm:max-h-[86vh] overflow-y-auto bg-background rounded-t-[10px] sm:rounded-[6px] outline-none rise-in">
		<div class="sticky top-0 z-10 bg-background border-b border-[var(--color-border-custom)]">
			<div class="flex items-center justify-between px-5 pt-5 pb-3">
				<h2 class="display display-sm">Maattabel</h2>
				<button type="button" aria-label="Sluiten" data-chart-close class="w-8 h-8 -mr-1 flex items-center justify-center text-muted hover:text-foreground transition-colors"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
			</div>
			<div class="flex px-5 gap-5">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<?php $on = 'sneakers' === $key; ?>
					<button type="button" data-chart-tab="<?php echo esc_attr( $key ); ?>" aria-current="<?php echo $on ? 'true' : 'false'; ?>" class="<?php echo esc_attr( 'relative pb-2.5 text-[13px] font-semibold transition-colors ' . ( $on ? 'text-foreground' : 'text-muted hover:text-foreground' ) ); ?>"><?php echo esc_html( $label ); ?><span class="<?php echo esc_attr( 'absolute left-0 right-0 -bottom-px h-[2px] transition-transform duration-200 origin-left ' . ( $on ? 'bg-foreground scale-x-100' : 'scale-x-0' ) ); ?>"></span></button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="px-5 py-5">
			<div data-chart-pane="sneakers">
				<?php
				$field( 'Meet je voet van hiel tot langste teen', 'cm', 'foot', '26,5' );
				$result( 'sneakers' );
				$table(
					array( 'EU maat', 'Voetlengte' ),
					array_map(
						static fn( $r ) => array(
							'cells' => array( $r[0], number_format( $r[1], 1, ',', '' ) . ' cm' ),
							'data'  => array( 'cm' => $r[1] ),
						),
						$sneakers
					),
					'sneakers'
				);
				$tips( array( 'Meet aan het eind van de dag — je voet is dan op zijn grootst.', 'Brede voet? Neem een halve maat groter.', 'Twijfel je tussen twee maten? Neem de grotere.' ) );
				?>
			</div>

			<div data-chart-pane="tops" hidden>
				<div class="grid grid-cols-2 gap-3">
					<?php
					$field( 'Lengte', 'cm', 'length', '182' );
					$field( 'Gewicht', 'kg', 'weight', '78' );
					?>
				</div>
				<?php
				$result( 'tops' );
				$table(
					array( 'Maat', 'Borstomvang', 'Lengte' ),
					array_map(
						static fn( $r ) => array(
							'cells' => array( $r[0], $r[1] . ' cm', $r[2] . ' cm' ),
							'data'  => array(),
						),
						$tops
					),
					'tops'
				);
				$tips( array( 'Onze tops vallen regular fit.', 'Wil je hem oversized dragen? Neem een maat groter.' ) );
				?>
			</div>

			<div data-chart-pane="broeken" hidden>
				<?php
				$field( 'Meet je taille op de smalste plek', 'cm', 'waist', '84' );
				$result( 'broeken' );
				$table(
					array( 'Maat', 'Taille', 'EU' ),
					array_map(
						static function ( $r ) {
							list( $lo, $hi ) = array_map( 'intval', explode( '–', $r[1] ) );
							return array(
								'cells' => array( $r[0], $r[1] . ' cm', $r[2] ),
								'data'  => array(
									'lo' => $lo,
									'hi' => $hi,
								),
							);
						},
						$pants
					),
					'broeken'
				);
				$tips( array( 'Meet over je onderbroek, niet over een spijkerbroek.', 'Tussen twee maten in? Neem de grotere — de band geeft mee.' ) );
				?>
			</div>
		</div>
	</div>
</div>
