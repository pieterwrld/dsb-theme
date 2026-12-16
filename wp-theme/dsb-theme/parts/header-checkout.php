<?php
/**
 * The checkout's own header: the logo, a way back to the shop and the
 * promise that paying here is safe — no menu, no search, no announcement
 * bar. Ink, like the site header at the top of the page.
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="dsb-co-bar">
	<div class="shell dsb-co-bar__row">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dsb-co-bar__back">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
			<span>Verder winkelen</span>
		</a>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dsb-co-bar__logo" aria-label="DripStoreBro home">
			<?php echo dsb_logo_html( 'onDark', 'h-11 w-auto text-white md:h-12' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</a>
		<span class="dsb-co-bar__secure">
			<?php dsb_usp_icon( 'lock', 15 ); ?>
			<span>Veilig afrekenen</span>
		</span>
	</div>
</header>
