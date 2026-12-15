<?php
/**
 * The filter drawer, slid in from the right (FilterDrawer.tsx).
 *
 * It is a panel, not a modal that swallows the page: the grid behind it
 * stays visible and recounts live. collection.js fills the groups; every
 * count in them is cross-filtered, so it tells the truth about a click.
 *
 * @var array $args total.
 */

defined( 'ABSPATH' ) || exit;

$dsb_total = (int) ( $args['total'] ?? 0 );
?>
<div class="drawer-veil fixed inset-0 z-[110] bg-[rgba(10,10,10,0.42)] backdrop-blur-[2px]" data-open="false" aria-hidden="true" data-col-veil></div>
<div id="dsb-col-filters" class="col-drawer drawer-panel fixed right-0 top-0 z-[111] flex h-[100dvh] w-full max-w-[400px] flex-col bg-background shadow-[-18px_0_60px_-24px_rgba(10,10,10,0.5)]" data-open="false" role="dialog" aria-modal="true" aria-label="Filters" aria-hidden="true" inert data-col-panel>
	<header class="flex flex-shrink-0 items-center justify-between border-b border-[var(--color-border-custom)] px-5 py-4">
		<p class="eyebrow text-foreground" data-col-head>Filters</p>
		<button type="button" data-act="close" data-col-close aria-label="Filters sluiten" class="-mr-1.5 grid h-10 w-10 place-items-center rounded-full text-muted transition-colors hover:bg-[var(--color-bg-off)] hover:text-foreground"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"></path></svg></button>
	</header>
	<div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-6" data-col-body></div>
	<footer class="flex flex-shrink-0 items-center gap-3 border-t border-[var(--color-border-custom)] bg-background px-5 py-4" data-col-foot><button type="button" data-act="clear" disabled class="min-h-10 text-[12px] font-semibold uppercase tracking-[0.1em] text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted">Wis filters</button><button type="button" data-act="close" class="btn btn--md btn-dark ml-auto flex-1 justify-center"><?php echo esc_html( 0 === $dsb_total ? 'Geen resultaten' : sprintf( 'Toon %d %s', $dsb_total, 1 === $dsb_total ? 'model' : 'modellen' ) ); ?></button></footer>
</div>
