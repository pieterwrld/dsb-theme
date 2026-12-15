<?php
/**
 * The buy experience (ProductPageClient), in the order the owner set:
 *
 *   brand and title · price · size · stock or pre-order status · expected
 *   shipping · the button · payment methods · "Jouw voordelen bij DSB"
 *
 * then the delivery timeline and the product information. The first paint is
 * rendered here for the default selection; assets/js/product.js takes over the
 * parts that react to a click, from the JSON block below.
 *
 * @var array $args dsb_pdp_context() of the product.
 */

defined( 'ABSPATH' ) || exit;

$ctx      = $args;
$product  = $ctx['product'];
$price    = $ctx['price'];
$no_price = $ctx['no_price'];
$name     = $ctx['name'];
$brand    = $ctx['brand'];
$st       = dsb_pdp_state( $ctx, $ctx['selected'] );
$images   = array_values( (array) ( $product['images'] ?? array() ) );

$data = array(
	'id'       => (int) $product['id'],
	'slug'     => (string) ( $product['slug'] ?? '' ),
	'name'     => $name,
	'brand'    => $brand,
	'price'    => $price['current'],
	'noPrice'  => $no_price,
	'inStock'  => $st['in_stock'],
	'selected' => $ctx['selected'],
	'sizes'    => array_map(
		static fn( $s ) => array(
			'name'         => (string) $s['name'],
			'status'       => (string) $s['status'],
			'stock'        => null !== $s['stock'] ? (int) $s['stock'] : null,
			'variation_id' => $s['variation_id'] ? (int) $s['variation_id'] : null,
			'lead_time'    => $s['lead_time'],
		),
		$ctx['sizes']
	),
);
?>
<div class="shell pt-5 pb-14 md:pb-20" data-pdp>
	<script type="application/json" data-pdp-data><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
	<?php
	/* grid-cols-1 at the base matters: an implicit auto track is floored at
	   min-content, and the gallery pushed that past the shell on a phone. */
	?>
	<div class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-14">
		<div class="min-w-0 lg:sticky lg:top-24 lg:self-start">
			<?php
			get_template_part(
				'parts/product/gallery',
				null,
				array(
					'images'   => $images,
					'discount' => $price['discount'],
					'brand'    => $brand,
				)
			);
			?>
		</div>

		<div class="flex min-w-0 flex-col gap-5">
			<header>
				<?php if ( $ctx['rating'] ) : ?>
					<p class="mb-3"><?php echo dsb_stars_html( array( 'rating' => $ctx['rating']['rating'], 'count' => $ctx['rating']['count'], 'size' => 17, 'label' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
				<?php if ( '' !== $brand ) : ?>
					<p class="eyebrow mb-2.5 text-muted"><?php if ( $ctx['brand_href'] ) : ?><a href="<?php echo esc_url( $ctx['brand_href'] ); ?>" class="link-draw hover:text-foreground"><?php echo esc_html( $brand ); ?></a><?php else : ?><?php echo esc_html( $brand ); ?><?php endif; ?></p>
				<?php endif; ?>
				<h1 class="display display-product"><?php echo esc_html( $name ); ?></h1>
			</header>

			<?php /* Price. Mono numerals so digits line up and read as data. */ ?>
			<div>
				<div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
					<span class="<?php echo esc_attr( $no_price ? 'text-[20px] font-semibold leading-none' : 'price-xl text-[28px] font-semibold leading-none' ); ?>"><?php echo $no_price ? 'Prijs op aanvraag' : '€&nbsp;' . esc_html( $price['current'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php if ( ! $no_price && $price['original'] ) : ?>
						<span class="num text-[15px] leading-none text-muted line-through">€&nbsp;<?php echo esc_html( $price['original'] ); ?></span>
					<?php endif; ?>
					<?php if ( ! $no_price && null !== $price['discount'] ) : ?>
						<span class="accent-fill label-mono rounded-[2px] px-1.5 py-1 text-[11px] leading-none">−<?php echo (int) $price['discount']; ?>%</span>
					<?php endif; ?>
				</div>
				<?php if ( ! $no_price ) : ?>
					<p class="mt-2 text-[12px] text-muted">Incl. btw<?php echo dsb_c( 'commerce.free_shipping' ) ? ' · ' . esc_html( dsb_copy( 'free_shipping' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
				<?php
				/* The price-reduction rule: next to a struck-through price, the
				   lowest price of the 30 days before the reduction. The shop's
				   plugin records it; without it nothing is claimed. */
				if ( ! $no_price && $price['original'] && $ctx['reference'] ) :
					?>
					<p class="mt-1 text-[11.5px] text-muted">Laagste prijs van de afgelopen 30 dagen: <span class="num">€&nbsp;<?php echo esc_html( $ctx['reference'] ); ?></span></p>
				<?php endif; ?>
			</div>

			<?php if ( $st['needs_size'] ) : ?>
				<div id="size-selector">
					<?php get_template_part( 'parts/product/size-selector', null, array( 'ctx' => $ctx, 'st' => $st ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( ! $no_price ) : ?>
				<div class="space-y-1" aria-live="polite" data-pdp-status><?php echo dsb_pdp_buy_status_html( $ctx, $st ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>

			<?php if ( $no_price ) : ?>
				<a id="add-to-cart-section" href="<?php echo esc_url( dsb_whatsapp_url( sprintf( 'Hoi! Is de %s nog beschikbaar, en in welke maten?', $name ) ) ); ?>" target="_blank" rel="noopener noreferrer" class="flex h-[58px] items-center justify-center gap-3 rounded-[4px] bg-foreground px-4 text-[13px] font-bold uppercase tracking-[0.1em] text-background transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent)] active:scale-[0.985]">Vraag beschikbaarheid</a>
			<?php else : ?>
				<div id="add-to-cart-section" class="flex items-stretch gap-2.5">
					<div class="flex flex-shrink-0 items-center rounded-[4px] border border-[var(--color-border-custom)]" data-pdp-qty<?php echo $st['unavailable'] ? ' hidden' : ''; ?>>
						<button type="button" data-pdp-qty-dec disabled class="flex h-[58px] w-9 items-center justify-center text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted sm:w-11" aria-label="Aantal verlagen">
							<svg width="13" height="13" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14"/></svg>
						</button>
						<span class="num w-7 text-center text-[14px] font-semibold" aria-live="polite" data-pdp-qty-value>1</span>
						<button type="button" data-pdp-qty-inc<?php echo $st['max_qty'] <= 1 ? ' disabled' : ''; ?> class="flex h-[58px] w-9 items-center justify-center text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted sm:w-11" aria-label="Aantal verhogen">
							<svg width="13" height="13" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
						</button>
					</div>
					<?php
					/* The primary action: a rectangle carrying the label and the
					   price. Bordeaux on hover, the action it owns. A pre-order
					   says so on the button itself. */
					?>
					<button type="button" data-pdp-add<?php echo $st['unavailable'] ? ' disabled' : ''; ?> class="<?php echo esc_attr( 'relative flex h-[58px] min-w-0 flex-1 items-center justify-center rounded-[4px] gap-2 px-3 sm:gap-3 sm:px-4 text-[12px] tracking-[0.05em] sm:text-[13px] sm:tracking-[0.1em] font-bold uppercase transition-[background-color,transform] duration-200 enabled:active:scale-[0.985] ' . dsb_pdp_button_tone( $st['unavailable'], $st['is_preorder'] ) ); ?>"><span class="truncate"><?php echo esc_html( $st['label'] ); ?></span><?php if ( ! $st['unavailable'] ) : ?><span aria-hidden="true" class="h-3.5 w-px flex-shrink-0 bg-current opacity-25"></span><span class="num flex-shrink-0 font-semibold tracking-normal">€&nbsp;<?php echo esc_html( $price['current'] ); ?></span><?php endif; ?></button>
				</div>
			<?php endif; ?>

			<div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2">
				<?php dsb_payment_marks( (array) dsb_c( 'commerce.payment_methods', array() ) ); ?>
				<span class="flex items-center gap-1.5 text-[12px] text-muted"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" class="flex-shrink-0"><rect x="4.2" y="10.4" width="15.6" height="9.4" rx="2"/><path d="M8 10.4V7.6a4 4 0 0 1 8 0v2.8"/></svg>Veilig afrekenen</span>
			</div>

			<?php get_template_part( 'parts/product/trust-block', null, array( 'ctx' => $ctx, 'st' => $st ) ); ?>

			<?php
			if ( ! $no_price ) {
				get_template_part( 'parts/product/delivery-timeline', null, array( 'ctx' => $ctx, 'st' => $st ) );
			}
			get_template_part( 'parts/product/accordion', null, array( 'ctx' => $ctx ) );
			?>

			<?php /* WhatsApp is this shop's real service desk, so it belongs where the last doubt lives: right under the detail panels. */ ?>
			<a href="<?php echo esc_url( dsb_whatsapp_url( sprintf( 'Hoi! Ik heb een vraag over de %s.', $name ) ) ); ?>" target="_blank" rel="noopener noreferrer" class="group -mt-1 flex items-center gap-3 py-1 text-[13px]">
				<span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border border-[var(--color-border-custom)] bg-[var(--color-bg-off)] transition-colors group-hover:border-foreground">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.1 14.9l-.4-.2-2.5.7.7-2.4-.3-.4A8 8 0 0 1 12 4zm-3.3 4c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.3 3.8 2.1.8 2.6.7 3 .6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.6-.3-1.5-.7c-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.5.3-.5v-.4l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.4z"/></svg>
				</span>
				<span class="min-w-0">
					<span class="block font-semibold leading-tight">Hulp nodig bij je bestelling?</span>
					<span class="block text-[12px] leading-tight text-muted">We helpen je graag met vragen over maten, producten en bestellingen.</span>
					<span class="link-draw mt-1 block text-[12px] font-semibold leading-tight text-foreground">Chat met ons via WhatsApp →</span>
				</span>
			</a>
		</div>
	</div>
</div>
<?php
get_template_part( 'parts/product/size-chart' );
if ( ! $no_price ) {
	get_template_part(
		'parts/product/sticky-bar',
		null,
		array(
			'ctx'   => $ctx,
			'st'    => $st,
			'image' => (string) ( $images[0]['thumbnail'] ?? '' ),
		)
	);
}
?>
<template data-pdp-tpl="size-error"><p role="alert" class="mt-2.5 flex items-start gap-2 rounded-[4px] border border-[var(--color-accent)] bg-[var(--color-accent-bg)] px-3 py-2.5 text-[12.5px] leading-snug"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="mt-[1px] flex-shrink-0 text-[var(--color-accent)]"><circle cx="12" cy="12" r="9"/><path d="M12 8v4.5M12 16h.01"/></svg><span><span class="font-semibold text-[var(--color-accent)]"><?php echo esc_html( dsb_copy( 'choose_size' ) ); ?></span> <span class="text-muted"><?php echo esc_html( dsb_copy( 'choose_size_hint' ) ); ?></span></span></p></template>
<template data-pdp-tpl="cart-error"><p role="alert" class="flex items-start gap-2 rounded-[4px] border border-[var(--color-accent)] bg-[var(--color-accent-bg)] px-3 py-2.5 text-[12.5px] leading-snug" data-pdp-cart-error><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="mt-[1px] flex-shrink-0 text-[var(--color-accent)]"><circle cx="12" cy="12" r="9"/><path d="M12 8v4.5M12 16h.01"/></svg><span data-pdp-cart-error-text></span></p></template>
