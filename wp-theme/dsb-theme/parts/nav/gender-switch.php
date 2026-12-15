<?php
/**
 * Heren | Dames (GenderSwitch in Header.tsx): a sliding pill over the
 * department buttons. header.js moves the pill, sets aria-checked and, for
 * the desktop switch (follow), swaps the tone as the header turns white.
 *
 * @var array $args nav (dsb_nav_model()), gender (current id), tone
 *                  ('dark'|'light'), size ('sm'|'lg'), follow (bool).
 */

defined( 'ABSPATH' ) || exit;

$dsb_nav = $args['nav'] ?? array();
if ( empty( $dsb_nav['switch'] ) ) {
	return;
}
$dsb_genders = $dsb_nav['genders'];
$dsb_n       = count( $dsb_genders );
$dsb_dark    = 'dark' === ( $args['tone'] ?? 'dark' );
$dsb_lg      = 'lg' === ( $args['size'] ?? 'sm' );
$dsb_at      = max( 0, (int) array_search( $args['gender'] ?? '', array_column( $dsb_genders, 'id' ), true ) );
?>
<div role="radiogroup" aria-label="Afdeling" class="relative grid rounded-full p-[3px] <?php echo $dsb_dark ? 'bg-white/[0.08] ring-1 ring-white/15' : 'bg-[var(--color-surface)] ring-1 ring-[var(--color-border-custom)]'; ?><?php echo $dsb_lg ? ' w-full' : ''; ?>" style="<?php echo esc_attr( 'grid-template-columns:repeat(' . $dsb_n . ', minmax(0, 1fr))' ); ?>" data-gender-switch data-gender-tone="<?php echo $dsb_dark ? 'dark' : 'light'; ?>"<?php echo ! empty( $args['follow'] ) ? ' data-gender-follow' : ''; ?>>
	<span aria-hidden="true" class="absolute bottom-[3px] top-[3px] rounded-full transition-transform duration-300 [transition-timing-function:cubic-bezier(0.22,1,0.36,1)] <?php echo $dsb_dark ? 'bg-white' : 'bg-[#0a0a0a]'; ?>" style="<?php echo esc_attr( 'left:3px;width:calc((100% - 6px) / ' . $dsb_n . ');transform:translateX(' . ( $dsb_at * 100 ) . '%)' ); ?>" data-gender-pill></span>
	<?php
	foreach ( $dsb_genders as $dsb_i => $dsb_g ) :
		$dsb_on = $dsb_i === $dsb_at;
		if ( $dsb_on ) {
			$dsb_tone = $dsb_dark ? 'text-[#0a0a0a]' : 'text-white';
		} else {
			$dsb_tone = $dsb_dark ? 'text-white/70 hover:text-white' : 'text-[#0a0a0a]/60 hover:text-[#0a0a0a]';
		}
		?>
		<button type="button" role="radio" aria-checked="<?php echo $dsb_on ? 'true' : 'false'; ?>" class="relative z-10 rounded-full font-semibold uppercase transition-colors duration-300 <?php echo $dsb_lg ? 'py-2.5 text-[12.5px] tracking-[0.14em]' : 'px-4 py-1.5 text-[10.5px] tracking-[0.16em]'; ?> <?php echo esc_attr( $dsb_tone ); ?>" data-gender-option="<?php echo esc_attr( $dsb_g['id'] ); ?>"><?php echo esc_html( $dsb_g['label'] ); ?></button>
	<?php endforeach; ?>
</div>
