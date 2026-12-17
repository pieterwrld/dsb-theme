<?php
/**
 * The search overlay. The header's search button ([data-search-open]) opens
 * it: a mega-menu that drops from the top with a search field, the brands as
 * pills, and a grid of popular products. assets/js/search.js filters the pills
 * as you type and swaps the popular grid for live results from
 * dsb-theme/v1/search — the same product cards the collection pages use.
 *
 * It is printed whole and readable so it works before its script runs: the
 * brands link straight to their pages and the popular grid is already there.
 */

defined( 'ABSPATH' ) || exit;

$dsb_nav     = dsb_nav_model();
$dsb_brands  = dsb_nav_brands_az( $dsb_nav );
$dsb_popular = dsb_products(
	array(
		'orderby'      => 'popularity',
		'order'        => 'desc',
		'stock_status' => array( 'instock', 'onbackorder' ),
		'per_page'     => 8,
	)
);
$dsb_popular = array_values( array_filter( $dsb_popular, static fn( $p ) => ! empty( $p['images'][0]['src'] ) ) );
?>
<div class="search-root" data-search-root aria-hidden="true" inert>
	<button type="button" class="search-scrim" tabindex="-1" aria-label="Zoeken sluiten" data-search-close></button>

	<div role="dialog" aria-modal="true" aria-label="Zoeken in de collectie" class="search-panel" data-search-panel>
		<div class="search-head">
			<div class="shell">
				<form class="search-field" role="search" data-search-form action="<?php echo esc_url( dsb_nav_search_href() ); ?>" method="get">
					<svg class="search-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5" stroke-linecap="round"/></svg>
					<input type="search" name="s" class="search-field__input" placeholder="Zoek op merk, model of kleur&hellip;" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" aria-label="Zoekterm" data-search-input>
					<button type="button" class="search-field__clear" data-search-clear aria-label="Zoekterm wissen" hidden>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
					</button>
					<button type="button" class="search-close" data-search-close>Sluiten</button>
				</form>
			</div>
		</div>

		<div class="search-body" data-search-body>
			<div class="shell">
				<section class="search-block" data-search-brands>
					<p class="search-eyebrow">Merken</p>
					<div class="search-pills" data-search-pills>
						<?php foreach ( $dsb_brands as $dsb_b ) : ?>
							<a href="<?php echo esc_url( $dsb_b['href'] ); ?>" class="search-pill" data-search-pill data-brand="<?php echo esc_attr( $dsb_b['name'] ); ?>">
								<?php echo esc_html( $dsb_b['name'] ); ?>
							</a>
						<?php endforeach; ?>
					</div>
					<p class="search-note" data-search-brands-empty hidden>Geen merk gevonden met deze zoekterm.</p>
				</section>

				<?php if ( $dsb_popular ) : ?>
					<section class="search-block" data-search-default>
						<p class="search-eyebrow">Populair nu</p>
						<div class="search-grid">
							<?php
							foreach ( $dsb_popular as $dsb_p ) {
								echo dsb_product_card_html( $dsb_p ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							?>
						</div>
					</section>
				<?php endif; ?>

				<section class="search-block" data-search-results hidden>
					<p class="search-eyebrow" data-search-results-head>Resultaten</p>
					<div class="search-grid" data-search-results-grid></div>
					<div class="search-empty" data-search-empty hidden>
						<p class="search-empty__title">Niets gevonden</p>
						<p class="search-note">Geen producten voor &ldquo;<span data-search-echo></span>&rdquo;. Probeer een merk of een model, of kies hierboven een merk.</p>
					</div>
				</section>

				<div class="search-loading" data-search-loading hidden>
					<span class="cart-spinner" aria-hidden="true"></span> Zoeken&hellip;
				</div>
			</div>
		</div>
	</div>
</div>
