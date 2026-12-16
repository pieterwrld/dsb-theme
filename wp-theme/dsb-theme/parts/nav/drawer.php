<?php
/**
 * The mobile menu drawer (Header.tsx): logo and close, the customers strip,
 * Heren | Dames, the menu with photo tiles per sub-category, and two promises
 * from the store settings. Printed closed; header.js opens it, staggers the
 * items in, locks the page behind it and returns focus to the menu button.
 *
 * Layer order on this site, high to low: cart drawer 120, this drawer 110,
 * WhatsApp 90, sticky add-to-cart 80, header 40.
 *
 * @var array $args nav (dsb_nav_model()), gender (the department shown).
 */

defined( 'ABSPATH' ) || exit;

$dsb_nav       = $args['nav'];
$dsb_gender    = $args['gender'];
$dsb_customers = trim( (string) dsb_c( 'commerce.customers_served', '' ) );
$dsb_featured  = dsb_nav_featured_brands( $dsb_nav );
$dsb_az        = dsb_nav_brands_az( $dsb_nav );
// The items' entrance: they slide in one after another as the drawer opens.
$dsb_item_style = 'transition:opacity 0.5s ease, transform 0.5s cubic-bezier(0.22,1,0.36,1);transition-delay:0ms;opacity:0;transform:translateX(-18px)';
?>
<div class="fixed inset-0 z-[110] lg:hidden pointer-events-none" aria-hidden="true" inert data-nav-drawer>
	<div class="absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity duration-500 opacity-0" data-nav-scrim></div>
	<div id="dsb-menu" role="dialog" aria-modal="true" aria-label="Menu" class="absolute inset-y-0 left-0 flex w-[88%] max-w-sm flex-col bg-[#0a0a0a] transition-transform duration-[550ms] [transition-timing-function:cubic-bezier(0.22,1,0.36,1)] -translate-x-full" data-nav-panel>
		<div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
			<?php echo dsb_logo_html( 'onDark', 'h-14 w-auto text-white' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<button type="button" aria-label="Menu sluiten" class="grid h-10 w-10 place-items-center rounded-full border border-white/20 text-white transition-colors hover:bg-white/10" data-nav-close>
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
			</button>
		</div>

		<?php if ( '' !== $dsb_customers ) : ?>
			<?php /* Bordeaux owns this strip, and in the drawer it owns nothing else. The number is the shop's own figure, not a review score. */ ?>
			<div class="flex items-center justify-center gap-2 bg-[var(--color-accent)] px-5 py-2.5">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="text-white/85"><circle cx="12" cy="12" r="9"/><path d="M8.2 12.3l2.5 2.5 5.1-5.3"/></svg>
				<span class="text-[11.5px] font-semibold text-white"><?php echo esc_html( $dsb_customers ); ?> tevreden klanten</span>
			</div>
		<?php endif; ?>

		<?php if ( $dsb_nav['switch'] ) : ?>
			<div class="px-5 pt-5">
				<?php
				get_template_part(
					'parts/nav/gender-switch',
					null,
					array(
						'nav'    => $dsb_nav,
						'gender' => $dsb_gender,
						'tone'   => 'dark',
						'size'   => 'lg',
					)
				);
				?>
			</div>
		<?php endif; ?>

		<nav aria-label="Menu" class="scrollbar-hide flex-1 overflow-y-auto px-5 pb-6 pt-3">
			<?php foreach ( $dsb_nav['menus'] as $dsb_id => $dsb_items ) : ?>
				<div data-gender-list="<?php echo esc_attr( $dsb_id ); ?>"<?php echo (string) $dsb_id === $dsb_gender ? '' : ' hidden'; ?>>
					<?php
					foreach ( $dsb_items as $dsb_i => $dsb_item ) :
						$dsb_brands = 'brands' === $dsb_item['kind'];
						$dsb_panel  = $dsb_brands ? (bool) $dsb_nav['brands'] : (bool) $dsb_item['children'];
						$dsb_key    = $dsb_id . '-' . $dsb_i;
						$dsb_tone   = $dsb_item['highlight'] ? 'text-[var(--color-accent-lift)]' : 'text-white';
						?>
						<div class="border-b border-white/[0.07]" style="<?php echo esc_attr( $dsb_item_style ); ?>" data-nav-item>
							<div class="flex items-center justify-between">
								<?php if ( $dsb_panel ) : ?>
									<button type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( 'dsb-menu-' . $dsb_key ); ?>" class="flex flex-1 items-center justify-between py-3.5 text-left text-[14px] font-semibold uppercase tracking-[0.06em] <?php echo esc_attr( $dsb_tone ); ?>" data-nav-toggle="<?php echo esc_attr( $dsb_key ); ?>">
										<?php echo esc_html( $dsb_item['label'] ); ?>
										<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true" class="text-white/50 transition-transform duration-300" data-nav-plus><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
									</button>
								<?php else : ?>
									<a href="<?php echo esc_url( $dsb_item['href'] ); ?>" class="flex-1 py-3.5 text-[14px] font-semibold uppercase tracking-[0.06em] <?php echo esc_attr( $dsb_tone ); ?>"><?php echo esc_html( $dsb_item['label'] ); ?></a>
								<?php endif; ?>
							</div>

							<?php if ( $dsb_panel ) : ?>
								<div id="<?php echo esc_attr( 'dsb-menu-' . $dsb_key ); ?>" class="acc-panel" data-open="false" data-nav-acc="<?php echo esc_attr( $dsb_key ); ?>">
									<div inert>
										<?php if ( $dsb_brands ) : ?>
											<div class="pb-5">
												<div class="grid grid-cols-3 gap-2">
													<?php
													foreach ( $dsb_featured as $dsb_b ) {
														echo dsb_nav_tile_html( $dsb_b['href'], $dsb_b['name'], $dsb_b['images'][ $dsb_id ] ?? $dsb_b['image'], true ); // phpcs:ignore WordPress.Security.EscapeOutput
													}
													?>
												</div>
												<div class="mt-3 flex flex-wrap gap-1.5">
													<?php foreach ( $dsb_az as $dsb_b ) : ?>
														<a href="<?php echo esc_url( $dsb_b['href'] ); ?>" class="rounded-full px-3 py-1.5 text-[12px] font-medium text-white/80 ring-1 ring-white/15 hover:bg-white/10"><?php echo esc_html( $dsb_b['name'] ); ?></a>
													<?php endforeach; ?>
												</div>
												<a href="<?php echo esc_url( dsb_brands_url() ); ?>" class="mt-4 inline-block text-[12.5px] font-semibold text-white underline underline-offset-4">Bekijk alle merken</a>
											</div>
										<?php else : ?>
											<div class="grid grid-cols-2 gap-2.5 pb-5">
												<?php
												foreach ( $dsb_item['children'] as $dsb_child ) {
													echo dsb_nav_tile_html( $dsb_child['href'], $dsb_child['label'], $dsb_child['image'], true ); // phpcs:ignore WordPress.Security.EscapeOutput
												}
												?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</nav>

		<?php /* Two promises from the store settings, on the black the drawer already has. Service is not among them because the floating WhatsApp button answers that question on every screen. */ ?>
		<div class="grid grid-cols-2 border-t border-white/10">
			<div class="flex flex-col gap-2 px-5 py-4">
				<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="text-white/85"><path d="M3 7.5h10.5v9H3zM13.5 10.5h3.6l2.4 3v3h-6z"/><circle cx="6.8" cy="18" r="1.7"/><circle cx="16.4" cy="18" r="1.7"/></svg>
				<div>
					<p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-white">Vandaag verzonden</p>
					<p class="mt-1 text-[11.5px] leading-snug text-white/55">Voor <?php echo esc_html( (string) dsb_c( 'commerce.cutoff', '' ) ); ?> besteld op werkdagen</p>
				</div>
			</div>
			<div class="flex flex-col gap-2 border-l border-white/10 px-5 py-4">
				<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="text-white/85"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.8"/></svg>
				<div>
					<p class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-white"><?php echo esc_html( dsb_copy( 'delivery_window_short' ) ); ?></p>
					<p class="mt-1 text-[11.5px] leading-snug text-white/55"><?php echo esc_html( dsb_c( 'commerce.free_shipping', false ) ? dsb_copy( 'free_shipping' ) . ', met track & trace' : 'Met track & trace' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
