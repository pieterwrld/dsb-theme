<?php
/**
 * The site header (Header.tsx). Sticky; ink at the top of the page, white
 * and blurred once scrolled or while the drawer is open, and shorter once
 * scrolled, when the desktop menu row folds away. The markup is printed in
 * its top-of-page state and header.js swaps the same classes the React
 * component swaps.
 *
 * Left: the menu button on a phone, Heren | Dames on a desktop. Centre: the
 * logo. Right: search (the whole catalogue), account, and the cart button the
 * cart drawer listens to ([data-cart-open], [data-cart-count] — cart.js).
 */

defined( 'ABSPATH' ) || exit;

$dsb_nav    = dsb_nav_model();
$dsb_gender = dsb_nav_initial_gender( $dsb_nav );
$dsb_count  = dsb_nav_cart_count();
?>
<header class="dsb-header sticky top-0 z-40 transition-[background-color,box-shadow,border-color] duration-500 border-b border-white/[0.07] bg-[#0a0a0a]" data-header<?php echo $dsb_nav['switch'] ? ' data-gender-switchable' : ''; ?>>
	<div class="shell">
		<div class="relative flex items-center justify-between transition-all duration-500 h-24" data-header-row>
			<div class="flex flex-1 items-center">
				<button type="button" aria-label="Menu openen" aria-expanded="false" aria-controls="dsb-menu" class="-ml-2 flex h-10 w-10 items-center justify-center lg:hidden text-white" data-nav-open>
					<span class="flex flex-col gap-[5px]">
						<span class="block h-[1.5px] w-[22px] bg-current"></span>
						<span class="block h-[1.5px] w-[22px] bg-current"></span>
						<span class="block h-[1.5px] w-[15px] bg-current"></span>
					</span>
				</button>
				<div class="hidden lg:block">
					<?php
					get_template_part(
						'parts/nav/gender-switch',
						null,
						array(
							'nav'    => $dsb_nav,
							'gender' => $dsb_gender,
							'tone'   => 'dark',
							'size'   => 'sm',
							'follow' => true,
						)
					);
					?>
				</div>
			</div>

			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="DripStoreBro home" class="absolute left-1/2 flex -translate-x-1/2 items-center gap-3">
				<?php echo dsb_nav_logo_html( 'w-auto text-white transition-all duration-500 h-16' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="hidden text-[13px] font-bold uppercase tracking-[0.3em] transition-colors duration-500 xl:block text-white" data-header-wordmark>DripStoreBro</span>
			</a>

			<div class="relative z-10 flex flex-1 items-center justify-end gap-1 transition-colors duration-500 text-white" data-header-tools>
				<a href="<?php echo esc_url( dsb_nav_search_href() ); ?>" aria-label="Zoeken in de collectie" class="grid h-10 w-10 place-items-center transition-opacity hover:opacity-60">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5" stroke-linecap="round"/></svg>
				</a>
				<a href="<?php echo esc_url( dsb_nav_account_href() ); ?>" aria-label="Mijn account" class="hidden h-10 w-10 place-items-center transition-opacity hover:opacity-60 sm:grid">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" stroke-linecap="round"/></svg>
				</a>
				<button type="button" aria-label="<?php echo esc_attr( dsb_nav_cart_label( $dsb_count ) ); ?>" class="relative grid h-10 w-10 place-items-center transition-opacity hover:opacity-60" data-cart-open data-header-cart>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 7h14l-1.2 13H6.2L5 7z" stroke-linejoin="round"/><path d="M9 7a3 3 0 016 0" stroke-linecap="round"/></svg>
					<span class="absolute right-1 top-1.5 grid h-[16px] min-w-[16px] place-items-center rounded-full bg-[var(--color-accent)] px-1 font-mono text-[9px] font-bold text-white" data-cart-count<?php echo $dsb_count > 0 ? '' : ' hidden'; ?>><?php echo (int) $dsb_count; ?></span>
				</button>
			</div>
		</div>

		<nav aria-label="Hoofdmenu" class="relative hidden items-center justify-center gap-7 transition-all duration-500 lg:flex h-11 opacity-100" data-header-nav>
			<?php foreach ( $dsb_nav['menus'] as $dsb_id => $dsb_items ) : ?>
				<div class="contents" data-gender-list="<?php echo esc_attr( $dsb_id ); ?>"<?php echo (string) $dsb_id === $dsb_gender ? '' : ' hidden'; ?>>
					<?php
					foreach ( $dsb_items as $dsb_item ) {
						get_template_part(
							'parts/nav/desktop-item',
							null,
							array(
								'nav'  => $dsb_nav,
								'item' => $dsb_item,
							)
						);
					}
					?>
				</div>
			<?php endforeach; ?>
		</nav>
	</div>
</header>
<?php
get_template_part(
	'parts/nav/drawer',
	null,
	array(
		'nav'    => $dsb_nav,
		'gender' => $dsb_gender,
	)
);
