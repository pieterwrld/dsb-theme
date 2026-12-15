<?php
/**
 * Faq — one FAQ for the whole site: the homepage and every product page print
 * this same part, so an answer is written once (store settings → FAQ) and
 * cannot drift. The first answer is open; sections.js keeps one open at a
 * time and opens /#faq-<id> on arrival (the footer links there).
 *
 * Called through dsb_faq(): $args = items (id, q, a), title, text, contact
 * (false leaves out the "Neem contact op" button, as on the contact page).
 */

defined( 'ABSPATH' ) || exit;

$dsb_title = (string) preg_replace( '/\.$/', '', $args['title'] );
$dsb_words = explode( ' ', $dsb_title );
$dsb_first = array_shift( $dsb_words );
?>
<section id="faq" class="scroll-mt-24 bg-white py-20 md:py-28">
	<div class="shell">
		<div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
			<div class="reveal-quiet">
				<h2 class="display display-lg text-[#0a0a0a]"><?php echo esc_html( (string) $dsb_first ); ?><?php if ( $dsb_words ) : ?> <span class="tone-em"><br class="hidden lg:block"><?php echo esc_html( implode( ' ', $dsb_words ) ); ?></span><?php endif; ?></h2>
				<?php if ( '' !== $args['text'] ) : ?>
					<p class="mt-5 max-w-xs text-[14.5px] leading-relaxed text-[var(--color-muted)]"><?php echo esc_html( $args['text'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $args['contact'] ) ) : ?>
					<a href="<?php echo esc_url( (string) dsb_c( 'pages.contact', '' ) ); ?>" class="btn btn--flat btn-outline-dark mt-8">Neem contact op</a>
				<?php endif; ?>
			</div>

			<div class="reveal-quiet space-y-2.5" style="--reveal-delay:120ms" data-faq>
				<?php
				foreach ( $args['items'] as $dsb_i => $dsb_item ) :
					$dsb_open = 0 === $dsb_i;
					?>
					<div id="<?php echo esc_attr( 'faq-' . $dsb_item['id'] ); ?>" class="<?php echo esc_attr( $dsb_open ? 'overflow-hidden rounded-[14px] border transition-colors duration-400 border-[var(--color-accent)]/35 bg-[var(--color-accent-bg)]' : 'overflow-hidden rounded-[14px] border transition-colors duration-400 border-[var(--color-border-custom)] bg-white hover:border-[#0a0a0a]/20' ); ?>" style="scroll-margin-top:6rem" data-faq-item="<?php echo esc_attr( $dsb_item['id'] ); ?>">
						<button type="button" aria-expanded="<?php echo $dsb_open ? 'true' : 'false'; ?>" class="flex w-full items-center gap-4 px-5 py-4 text-left md:px-6" data-faq-toggle>
							<span class="font-mono text-[11px] font-bold text-[var(--color-muted)]"><?php echo esc_html( str_pad( (string) ( $dsb_i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<span class="<?php echo esc_attr( $dsb_open ? 'flex-1 text-[13.5px] font-semibold leading-snug transition-colors md:text-[14.5px] text-[var(--color-accent)]' : 'flex-1 text-[13.5px] font-semibold leading-snug transition-colors md:text-[14.5px] text-[#0a0a0a]' ); ?>" data-faq-q><?php echo esc_html( $dsb_item['q'] ); ?></span>
							<span class="<?php echo esc_attr( $dsb_open ? 'grid h-7 w-7 shrink-0 place-items-center rounded-full transition-all duration-400 rotate-45 bg-[var(--color-accent)] text-white' : 'grid h-7 w-7 shrink-0 place-items-center rounded-full transition-all duration-400 border border-[var(--color-border-custom)] text-[#0a0a0a]' ); ?>" data-faq-icon>
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
							</span>
						</button>
						<div class="acc-panel" data-open="<?php echo $dsb_open ? 'true' : 'false'; ?>">
							<div>
								<div class="px-5 pb-5 pl-[3.1rem] text-[13px] leading-relaxed text-[#3a3a3a] md:px-6 md:pl-[3.6rem]">
									<p><?php echo dsb_rich_text_html( $dsb_item['a'], array(), 'font-semibold text-[var(--color-accent)] underline underline-offset-2' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
