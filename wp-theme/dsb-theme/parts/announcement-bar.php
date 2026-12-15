<?php
/**
 * The ticker above the header (AnnouncementBar.tsx). Its messages, their order
 * and the speed are edited in DSB Store Manager → Navigatie →
 * Aankondigingsbalk; {cutoff}-style placeholders fill from the shop settings,
 * so the bar can never state a different cutoff than the product page.
 */

defined( 'ABSPATH' ) || exit;

$dsb_bar      = (array) dsb_c( 'announcement', array() );
$dsb_messages = array();
foreach ( (array) ( $dsb_bar['messages'] ?? array() ) as $dsb_m ) {
	$dsb_text = dsb_fill( (string) ( $dsb_m['text'] ?? '' ) );
	if ( '' !== trim( $dsb_text ) ) {
		$dsb_messages[] = array(
			'text' => $dsb_text,
			'icon' => (string) ( $dsb_m['icon'] ?? '' ),
		);
	}
}
if ( empty( $dsb_bar['enabled'] ) || ! $dsb_messages ) {
	return;
}

$dsb_inner = '';
foreach ( $dsb_messages as $dsb_m ) {
	$dsb_inner .= '<span class="flex items-center gap-2.5 text-[11px] font-medium uppercase tracking-[0.16em] text-white/85">'
		. '<span class="text-white/45">' . dsb_usp_icon_html( $dsb_m['icon'], 13 ) . '</span>'
		. esc_html( $dsb_m['text'] )
		. '<span class="ml-8 text-white/25" aria-hidden="true">✦</span>'
		. '</span>';
}
?>
<div class="relative z-50 bg-[#0a0a0a] py-2.5">
	<?php
	dsb_marquee(
		$dsb_inner,
		array(
			'duration' => max( 8, min( 80, (float) ( $dsb_bar['speed'] ?? 20 ) ) ),
			'gap'      => '2rem',
			'plain'    => true,
		)
	);
	?>
</div>
