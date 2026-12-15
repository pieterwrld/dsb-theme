<?php
/**
 * HeroCampaign — the campaign hero. Everything in it comes from the store
 * settings (Homepage → Hero): the two photographs and their focal points, the
 * overlay, both headline lines, the shimmer, the six brand tiles, both
 * buttons and the three promises. Every part of it sits on the photograph,
 * at every width; the art direction, the entrance and the shimmer are CSS
 * (hero-campaign, line-in, rise-in, hero-shimmer in app.css), so they stop
 * under prefers-reduced-motion exactly as on the storefront.
 */

defined( 'ABSPATH' ) || exit;

$dsb_h       = (array) dsb_c( 'hero', array() );
$dsb_desktop = dsb_has_image( $dsb_h['image_desktop'] ?? null ) ? $dsb_h['image_desktop'] : null;
$dsb_mobile  = dsb_has_image( $dsb_h['image_mobile'] ?? null ) ? $dsb_h['image_mobile'] : $dsb_desktop;
$dsb_photo   = $dsb_mobile ?? $dsb_desktop;
/* "light" = light text on a dark photograph. */
$dsb_light = 'light' === ( $dsb_h['tone'] ?? '' );
$dsb_veil  = min( 80, max( 0, is_numeric( $dsb_h['overlay'] ?? null ) ? (float) $dsb_h['overlay'] : 0 ) ) / 100;
/* The phone photograph's height per unit of width, from its own size. */
$dsb_mw    = (float) ( $dsb_mobile['width'] ?? 0 );
$dsb_mh    = (float) ( $dsb_mobile['height'] ?? 0 );
$dsb_ratio = $dsb_mobile && $dsb_mw > 0 && $dsb_mh > 0 ? $dsb_mh / $dsb_mw : 16 / 9;

/* Each sentence on one line: size the type from the longer sentence. An
   uppercase character in this face averages ~0.6em at this tracking; the
   constant leaves a few percent of air so a wide glyph never wraps it. */
$dsb_l1      = (string) ( $dsb_h['headline_1'] ?? '' );
$dsb_l2      = (string) ( $dsb_h['headline_2'] ?? '' );
$dsb_longest = max( mb_strlen( $dsb_l1 ), mb_strlen( $dsb_l2 ), 8 );
$dsb_hl_em   = round( ( $dsb_longest * 0.6 + 0.3 ) * 100 ) / 100;

/* A number as JavaScript prints it: 50 → "50", 56.5 → "56.5". */
$dsb_num = static fn( $v ): string => (string) ( 0 + ( is_numeric( $v ) ? $v : 0 ) );
$dsb_pos = static fn( $img ): string => $dsb_num( $img['focal_x'] ?? 50 ) . '% ' . $dsb_num( $img['focal_y'] ?? 50 ) . '%';

$dsb_cards = array();
foreach ( (array) ( $dsb_h['cards'] ?? array() ) as $dsb_c ) {
	if ( ! is_array( $dsb_c ) || empty( $dsb_c['enabled'] ) ) {
		continue;
	}
	$dsb_href = dsb_link_href( $dsb_c['link'] ?? null );
	if ( $dsb_href && dsb_has_image( $dsb_c['image'] ?? null ) ) {
		$dsb_cards[] = $dsb_c + array( 'href' => $dsb_href );
	}
}
$dsb_cards = array_slice( $dsb_cards, 0, 6 );

$dsb_primary   = dsb_link_href( $dsb_h['cta_primary']['link'] ?? null );
$dsb_secondary = dsb_link_href( $dsb_h['cta_secondary']['link'] ?? null );
$dsb_usps      = array_slice(
	array_values( array_filter( (array) ( $dsb_h['usps'] ?? array() ), static fn( $u ) => is_array( $u ) && '' !== (string) ( $u['text'] ?? '' ) ) ),
	0,
	3
);

$dsb_style = dsb_style(
	array(
		'--hero-from'  => (string) ( $dsb_h['highlight_from'] ?? '' ),
		'--hero-to'    => (string) ( $dsb_h['highlight_to'] ?? '' ),
		'--hero-glint' => (string) ( $dsb_h['highlight_glint'] ?? '' ),
		'--pos-m'      => $dsb_mobile ? $dsb_pos( $dsb_mobile ) : null,
		'--pos-d'      => $dsb_desktop ? $dsb_pos( $dsb_desktop ) : null,
		'--m-ratio'    => number_format( $dsb_ratio, 4, '.', '' ),
		'--veil'       => number_format( $dsb_veil, 2, '.', '' ),
		'--hl-em'      => $dsb_num( $dsb_hl_em ),
	)
);
?>
<section class="hero-campaign" data-tone="<?php echo $dsb_light ? 'light' : 'dark'; ?>"<?php echo $dsb_photo ? ' data-photo=""' : ''; ?> style="<?php echo $dsb_style; // phpcs:ignore WordPress.Security.EscapeOutput ?>" aria-labelledby="hero-title">
	<?php if ( $dsb_photo ) : ?>
		<div class="hero-media">
			<div class="hero-frame">
				<picture>
					<?php
					if ( $dsb_desktop ) :
						$dsb_d_set = dsb_asset_srcset( (string) ( $dsb_desktop['srcset'] ?? '' ) );
						?>
						<source media="(min-width: 1024px), (min-width: 768px) and (orientation: landscape)" srcset="<?php echo esc_attr( '' !== $dsb_d_set ? $dsb_d_set : dsb_asset_url( (string) $dsb_desktop['url'] ) ); ?>" sizes="100vw"<?php echo ! empty( $dsb_desktop['width'] ) ? ' width="' . (int) $dsb_desktop['width'] . '"' : ''; ?><?php echo ! empty( $dsb_desktop['height'] ) ? ' height="' . (int) $dsb_desktop['height'] . '"' : ''; ?>>
					<?php endif; ?>
					<?php $dsb_p_set = dsb_asset_srcset( (string) ( $dsb_photo['srcset'] ?? '' ) ); ?>
					<img src="<?php echo esc_url( dsb_asset_url( (string) $dsb_photo['url'] ) ); ?>"<?php echo '' !== $dsb_p_set ? ' srcset="' . esc_attr( $dsb_p_set ) . '"' : ''; ?> sizes="100vw"<?php echo ! empty( $dsb_photo['width'] ) ? ' width="' . (int) $dsb_photo['width'] . '"' : ''; ?><?php echo ! empty( $dsb_photo['height'] ) ? ' height="' . (int) $dsb_photo['height'] . '"' : ''; ?> alt="<?php echo esc_attr( (string) ( ( $dsb_desktop ?? $dsb_photo )['alt'] ?? '' ) ); ?>" fetchpriority="high" decoding="async" class="hero-photo">
				</picture>
				<div aria-hidden="true" class="hero-veil"></div>
			</div>
		</div>
	<?php endif; ?>

	<div class="shell hero-inner">
		<div class="hero-grid">
			<div class="hero-copy">
				<h1 id="hero-title" class="hero-title display">
					<span class="line line-in" style="--ld:160ms"><span><?php echo esc_html( $dsb_l1 ); ?></span></span>
					<?php if ( '' !== $dsb_l2 ) : ?>
						<span class="line line-in" style="--ld:300ms"><span><span class="<?php echo esc_attr( ! empty( $dsb_h['shimmer'] ) ? 'hero-shimmer hero-shimmer--on' : 'hero-shimmer ' ); ?>"><?php echo esc_html( $dsb_l2 ); ?></span></span></span>
					<?php endif; ?>
				</h1>
				<?php if ( '' !== (string) ( $dsb_h['subheadline'] ?? '' ) ) : ?>
					<p class="hero-sub rise-in" style="--delay:480ms"><?php echo esc_html( (string) $dsb_h['subheadline'] ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $dsb_cards ) : ?>
				<nav aria-label="Shop per merk" class="hero-shop">
					<ul class="hero-tiles">
						<?php
						foreach ( $dsb_cards as $dsb_i => $dsb_c ) :
							$dsb_img = $dsb_c['image'];
							$dsb_set = dsb_asset_srcset( (string) ( $dsb_img['srcset'] ?? '' ) );
							?>
							<li class="rise-in min-w-0" style="--delay:<?php echo (int) ( 560 + $dsb_i * 60 ); ?>ms">
								<a class="glass-tile" href="<?php echo esc_url( $dsb_c['href'] ); ?>">
									<span class="glass-tile__media"><img src="<?php echo esc_url( dsb_asset_url( (string) $dsb_img['url'] ) ); ?>"<?php echo '' !== $dsb_set ? ' srcset="' . esc_attr( $dsb_set ) . '"' : ''; ?> sizes="(max-width: 767px) 31vw, 9rem" alt="" loading="<?php echo $dsb_i < 3 ? 'eager' : 'lazy'; ?>" decoding="async" style="<?php echo esc_attr( 'object-position:' . $dsb_pos( $dsb_img ) ); ?>"></span>
									<span class="glass-tile__label"><span class="min-w-0 truncate"><?php echo esc_html( (string) ( $dsb_c['label'] ?? '' ) ); ?></span><span class="glass-tile__arrow" aria-hidden="true"><?php echo dsb_home_arrow_html( 9 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></span>
									<span class="sr-only"><?php echo esc_html( '' !== (string) ( $dsb_c['title'] ?? '' ) ? (string) $dsb_c['title'] : 'Shop ' . (string) ( $dsb_c['label'] ?? '' ) ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ( $dsb_primary || $dsb_secondary ) : ?>
				<div class="hero-actions rise-in" style="--delay:940ms">
					<?php if ( $dsb_primary ) : ?>
						<a class="<?php echo esc_attr( $dsb_light ? 'btn btn--lg btn-light hero-actions__primary' : 'btn btn--lg btn-dark hero-actions__primary' ); ?>" href="<?php echo esc_url( $dsb_primary ); ?>"><?php echo esc_html( (string) ( $dsb_h['cta_primary']['label'] ?? '' ) ); ?><span class="btn__badge"><?php echo dsb_home_arrow_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></a>
					<?php endif; ?>
					<?php if ( $dsb_secondary ) : ?>
						<a class="btn btn--flat hero-ghost" href="<?php echo esc_url( $dsb_secondary ); ?>"><?php echo esc_html( (string) ( $dsb_h['cta_secondary']['label'] ?? '' ) ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $dsb_usps ) : ?>
				<ul class="hero-usps rise-in" style="--delay:1040ms">
					<?php foreach ( $dsb_usps as $dsb_u ) : ?>
						<li><?php echo dsb_usp_icon_html( (string) ( $dsb_u['icon'] ?? '' ), 13, 'flex-shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( dsb_fill( (string) $dsb_u['text'] ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</section>
