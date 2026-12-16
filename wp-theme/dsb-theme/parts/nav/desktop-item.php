<?php
/**
 * One item of the desktop menu row, with its panel (DesktopPanel in
 * Header.tsx): photo tiles for a link with children, or for Merken the
 * featured brands beside every brand A–Z. The panel opens on hover and on
 * focus (CSS); header.js adds Escape.
 *
 * @var array $args nav (dsb_nav_model()), item (one menu item of the model),
 *                  gender (the department the item belongs to).
 */

defined( 'ABSPATH' ) || exit;

$dsb_nav    = $args['nav'];
$dsb_item   = $args['item'];
$dsb_gid    = (string) ( $args['gender'] ?? '' );
$dsb_brands = 'brands' === $dsb_item['kind'];
$dsb_panel  = $dsb_brands ? (bool) $dsb_nav['brands'] : (bool) $dsb_item['children'];
?>
<div class="<?php echo $dsb_brands ? 'group' : 'group relative'; ?>"<?php echo $dsb_panel ? ' data-nav-menu' : ''; ?>>
	<a href="<?php echo esc_url( $dsb_item['href'] ); ?>" class="flex items-center gap-1 py-2 text-[11.5px] font-semibold uppercase tracking-[0.13em] transition-colors <?php echo $dsb_item['highlight'] ? 'text-[var(--color-accent-lift)] hover:text-white' : 'text-white/80 hover:text-white'; ?>" data-nav-top<?php echo $dsb_item['highlight'] ? ' data-highlight' : ''; ?>>
		<?php echo esc_html( $dsb_item['label'] ); ?>
		<?php if ( $dsb_panel ) : ?>
			<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 9l7 7 7-7" stroke-linecap="round"/></svg>
		<?php endif; ?>
	</a>
	<?php if ( $dsb_panel ) : ?>
		<div class="invisible absolute left-1/2 top-full z-50 -translate-x-1/2 translate-y-1 opacity-0 transition-all duration-300 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100" data-nav-dropdown>
			<div class="mt-1 overflow-hidden rounded-[16px] border border-[var(--color-border-custom)] bg-white shadow-[0_24px_60px_-18px_rgba(0,0,0,0.3)]">
				<?php if ( $dsb_brands ) : ?>
					<div class="w-[min(860px,92vw)] p-5">
						<div class="grid grid-cols-[1.25fr_1fr] gap-7">
							<div>
								<p class="eyebrow mb-3 text-[var(--color-muted)]">Uitgelicht</p>
								<div class="grid grid-cols-3 gap-2.5">
									<?php
									foreach ( dsb_nav_featured_brands( $dsb_nav ) as $dsb_b ) {
										echo dsb_nav_tile_html( $dsb_b['href'], $dsb_b['name'], $dsb_b['images'][ $dsb_gid ] ?? $dsb_b['image'], false ); // phpcs:ignore WordPress.Security.EscapeOutput
									}
									?>
								</div>
							</div>
							<div>
								<p class="eyebrow mb-3 text-[var(--color-muted)]">Alle merken</p>
								<ul class="columns-2 gap-6 text-[13px]">
									<?php foreach ( dsb_nav_brands_az( $dsb_nav ) as $dsb_b ) : ?>
										<li class="break-inside-avoid">
											<a href="<?php echo esc_url( $dsb_b['href'] ); ?>" class="flex items-baseline justify-between gap-3 rounded-[6px] px-2 py-1.5 font-medium text-[#0a0a0a] hover:bg-[var(--color-surface)]"><?php echo esc_html( $dsb_b['name'] ); ?><span class="num text-[11px] text-[var(--color-muted)]"><?php echo (int) $dsb_b['count']; ?></span></a>
										</li>
									<?php endforeach; ?>
								</ul>
								<a href="<?php echo esc_url( dsb_brands_url() ); ?>" class="link-draw mt-3 inline-block text-[12px] font-semibold text-[#0a0a0a]">Bekijk alle merken &rarr;</a>
							</div>
						</div>
					</div>
				<?php else : ?>
					<div class="p-3">
						<div class="grid gap-2.5" style="<?php echo esc_attr( 'grid-template-columns:repeat(' . min( 3, count( $dsb_item['children'] ) ) . ', 140px)' ); ?>">
							<?php
							foreach ( $dsb_item['children'] as $dsb_child ) {
								echo dsb_nav_tile_html( $dsb_child['href'], $dsb_child['label'], $dsb_child['image'], false ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
