<?php
/**
 * The storefront's shared components, as PHP functions that print markup —
 * one function per React component in src/components, same markup, same
 * classes, so the one compiled stylesheet fits both.
 *
 * Functions that return a string say so in their name (dsb_*_html); every
 * other dsb_* component echoes. All text is escaped here, at output.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * Small helpers
 * --------------------------------------------------------------------- */

/** Joins class names, dropping empties. */
function dsb_cx( ...$parts ): string {
	return trim( implode( ' ', array_filter( array_map( 'trim', array_map( 'strval', $parts ) ), 'strlen' ) ) );
}

/** "--a:1;--b:2" from an array, values escaped for an attribute. */
function dsb_style( array $vars ): string {
	$out = array();
	foreach ( $vars as $k => $v ) {
		if ( null === $v || '' === $v ) {
			continue;
		}
		$out[] = $k . ':' . $v;
	}
	return esc_attr( implode( ';', $out ) );
}

/** Dutch number formatting with up to $max decimals: 4.5 → "4,5", 5 → "5". */
function dsb_num_nl( float $n, int $max = 1 ): string {
	$s = number_format( $n, $max, ',', '.' );
	return str_contains( $s, ',' ) ? rtrim( rtrim( $s, '0' ), ',' ) : $s;
}

/* ------------------------------------------------------------------------
 * Icons
 * --------------------------------------------------------------------- */

/**
 * The generic line icons (arrows, close, plus …). Area-specific drawings
 * live with their area.
 */
function dsb_icon_html( string $name, int $size = 15, float $stroke = 2, string $class = '' ): string {
	$paths = array(
		'arrow-right'  => '<path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>',
		'arrow-left'   => '<path d="M19 12H5M11 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/>',
		'chevron-right' => '<path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>',
		'chevron-left' => '<path d="m15 6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/>',
		'close'        => '<path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/>',
		'plus'         => '<path d="M12 5v14M5 12h14" stroke-linecap="round"/>',
		'minus'        => '<path d="M5 12h14" stroke-linecap="round"/>',
		'check'        => '<path d="m5 12.5 4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="%2$s"%3$s aria-hidden="true">%4$s</svg>',
		$size,
		esc_attr( (string) $stroke ),
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		$paths[ $name ]
	);
}

/**
 * The small line icons configured USPs use (UspIcon): truck, clock, box,
 * return, chat, lock, star, tag, shield; anything else is a check mark.
 */
function dsb_usp_icon_html( string $name, int $size = 14, string $class = '' ): string {
	$shapes = array(
		'truck'  => '<path d="M1.5 5.5h12v10h-12zM13.5 9h4.2l3.3 3.4v3.1h-7.5"/><circle cx="6" cy="17.5" r="2"/><circle cx="17.5" cy="17.5" r="2"/>',
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'box'    => '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
		'return' => '<path d="M3 5v5h5"/><path d="M4.5 14.5a8 8 0 1 0 1.9-8.2L3 10"/>',
		'lock'   => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
		'shield' => '<path d="M12 21.5s7.5-3.6 7.5-9.4V5.5L12 2.5l-7.5 3v6.6c0 5.8 7.5 9.4 7.5 9.4z"/><path d="m8.8 12 2.3 2.3 4.2-4.4"/>',
		'star'   => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
		'tag'    => '<path d="M3 12.2V3.5h8.7l9 9-8.7 8.7z"/><circle cx="7.6" cy="8" r="1.4"/>',
		'chat'   => '<path d="M20.5 11.6a8.3 8.3 0 0 1-12.4 7.3L3.5 20.5l1.6-4.3a8.3 8.3 0 1 1 15.4-4.6z"/>',
	);
	$shape = $shapes[ $name ] ?? '<path d="m5 12.5 4.5 4.5L19 7.5"/>';
	return sprintf(
		'<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"%2$s aria-hidden="true">%3$s</svg>',
		$size,
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		$shape
	);
}

function dsb_usp_icon( string $name, int $size = 14, string $class = '' ): void {
	echo dsb_usp_icon_html( $name, $size, $class ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ------------------------------------------------------------------------
 * Logo and marks
 * --------------------------------------------------------------------- */

/**
 * The DripStoreBro sticker. onDark: white script only (currentColor).
 * onLight: the full black-outlined sticker.
 */
function dsb_logo_html( string $tone = 'onDark', string $class = '', string $title = 'DripStoreBro' ): string {
	$body = 'M14 133C12 131 12 129 12 127C13 123 12 123 9 121C-1 116-1 98 9 94C11 93 11 93 9 88C5 80 9 71 21 65C26 62 26 62 24 59C20 54 20 48 23 42C26 37 26 36 25 34C15 7 65-13 77 13C79 17 80 18 84 17C86 17 87 16 88 14C92 5 107 5 107 14C107 15 108 16 111 15C128 14 138 32 124 39C121 40 118 42 117 44C115 46 112 48 110 48C105 50 105 51 108 58C109 60 110 62 110 63C110 63 111 64 113 64C119 64 124 70 123 76C122 80 123 80 125 80C139 80 144 95 133 106C126 112 118 114 89 120C61 125 56 126 46 131C40 133 35 134 33 134C28 134 25 134 20 135C17 135 16 135 14 133Z';
	$ink  = 'M19 128C18 128 20 126 23 125C27 123 28 121 28 119C30 112 47 107 94 100C104 99 116 97 119 96C131 94 131 90 119 92C108 94 103 93 102 88C101 85 101 85 99 86C95 88 93 87 93 84C95 76 95 76 93 78C91 80 87 92 87 95C87 96 83 97 82 96C81 96 82 91 84 85C86 81 86 81 84 82C83 83 81 85 81 87C78 97 67 103 65 95C65 92 64 92 62 96C56 106 47 103 50 92C52 86 52 87 45 88C38 89 36 88 36 85C36 84 37 83 39 82C43 82 52 73 52 71C52 67 41 70 28 77C18 82 18 82 30 88C46 95 46 106 32 113C18 120 4 116 8 105C9 101 11 100 11 103C11 109 35 107 36 101C36 99 34 98 28 95C10 87 9 79 24 70C48 57 67 64 50 80C46 83 46 83 49 83C53 83 55 81 56 77C57 74 58 73 59 73C62 74 62 75 61 79C60 80 60 81 62 81C66 82 65 84 61 85C58 85 58 86 56 91C53 101 61 95 67 83C71 77 78 74 81 78C83 80 83 80 85 78C88 75 93 74 92 77C91 78 92 77 94 76C99 72 101 74 99 80C97 85 101 84 103 79C106 72 111 69 115 72C119 74 116 80 110 83C103 86 107 90 116 88C129 86 134 88 133 95C131 103 120 108 86 114C65 118 51 121 42 125C34 128 32 129 30 126C28 125 28 125 24 127C19 129 19 129 19 128ZM70 115C71 114 70 108 69 107C66 104 63 107 63 112C63 117 65 118 70 115ZM75 113C75 111 75 111 76 112C77 113 78 114 79 114C80 114 80 112 79 111C78 111 78 110 79 109C81 106 79 104 75 105C72 106 70 115 73 115C74 115 75 114 75 113ZM89 111C90 110 91 108 91 106C90 101 81 103 81 108C81 113 86 115 89 111ZM84 108C85 104 88 104 88 107C88 109 87 110 86 110C84 110 84 109 84 108ZM18 100C16 98 17 97 20 98C22 99 23 100 23 101C23 101 18 101 18 100ZM75 90C76 87 76 83 74 82C73 82 70 89 71 91C71 93 73 92 75 90ZM111 78C112 77 113 76 113 76C113 74 111 75 109 77C107 80 108 81 111 78ZM68 66C62 65 62 65 68 65C71 65 74 65 74 66C75 67 75 67 75 67C75 67 72 66 68 66ZM36 61C36 61 35 60 34 59C23 55 27 41 40 34C46 32 50 27 50 23C50 20 53 21 54 23C55 24 55 26 54 27C53 31 53 31 55 31C58 32 57 34 54 34C50 34 44 41 44 46C44 47 43 48 42 48C38 48 38 45 41 40C43 36 36 39 34 43C25 60 52 50 62 34C72 15 54 11 36 27C31 32 31 32 31 29C28 19 41 8 54 8C77 7 78 29 58 48C54 52 50 57 50 58C50 59 50 59 49 58C49 57 47 57 44 58C39 60 37 61 38 62C38 63 38 63 37 63C36 63 36 62 36 61ZM64 61C59 59 64 58 73 58C82 59 83 59 83 57C83 56 82 56 82 56C81 57 80 56 80 56C80 55 79 55 78 55C77 56 77 56 78 55C80 53 88 56 88 58C88 59 90 59 92 59C99 58 99 59 93 61C87 62 67 62 64 61ZM94 55C92 52 92 51 93 44C94 42 95 39 95 39C95 39 94 39 93 40C92 40 91 41 90 41C89 42 88 43 88 45C88 47 87 45 87 40C88 33 88 31 90 28C91 26 92 24 92 24C92 23 95 23 96 24C96 25 95 28 94 31C93 34 92 36 92 37C94 38 99 31 101 26C102 22 104 21 105 23C106 24 107 23 109 22C112 21 115 21 116 24C117 24 118 25 119 25C120 25 122 25 123 26C125 27 124 32 122 31C121 31 120 31 120 32C119 33 119 33 119 32C119 30 116 31 115 34C113 39 108 43 105 43C100 42 102 34 109 30C112 28 112 26 110 25C106 24 100 38 100 49C99 58 99 59 94 55ZM70 44C69 40 74 24 77 23C80 23 80 29 78 32C77 34 76 36 76 37C76 38 75 41 73 45C71 47 71 47 70 44ZM81 36C80 33 81 31 81 30C82 29 82 28 81 28C79 27 83 24 85 24C87 24 88 27 86 30C85 31 86 32 86 32C87 33 87 33 85 34C84 34 83 35 82 37C81 39 81 39 81 36ZM109 35C110 33 111 32 110 32C109 32 104 37 105 38C106 40 107 39 109 35ZM94 21C93 16 97 11 99 14C101 15 101 16 98 19C96 21 95 22 94 21Z';
	$light = 'onLight' === $tone;
	return sprintf(
		'<svg viewBox="0 0 140 136" role="img" aria-label="%1$s"%2$s focusable="false">%3$s<path fill="%4$s" d="%5$s"/></svg>',
		esc_attr( $title ),
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		$light ? '<path fill="#0a0a0a" d="' . $body . '"/>' : '',
		$light ? '#ffffff' : 'currentColor',
		$ink
	);
}

/**
 * The payment methods this shop takes, as their real marks (Marks.tsx). A
 * method with no file is set in text in the same pill.
 */
function dsb_payment_marks( array $methods, string $class = '' ): void {
	$files = array(
		'iDEAL' => array( 'brand/ideal.svg', 22, 19 ),
		'Wero'  => array( 'brand/wero.svg', 52, 12 ),
	);
	echo '<ul class="' . esc_attr( dsb_cx( 'flex flex-wrap items-center gap-1.5', $class ) ) . '">';
	foreach ( $methods as $m ) {
		$m = (string) $m;
		echo '<li class="flex h-[30px] min-w-[46px] items-center justify-center rounded-[4px] border border-[var(--color-border-custom)] bg-white px-2">';
		if ( isset( $files[ $m ] ) ) {
			list( $src, $w, $h ) = $files[ $m ];
			printf(
				'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d" loading="lazy" decoding="async" style="height:%4$dpx;width:%3$dpx">',
				esc_url( dsb_asset( $src ) ),
				esc_attr( $m ),
				(int) $w,
				(int) $h
			);
		} else {
			echo '<span class="text-[10.5px] font-bold tracking-[0.02em] text-foreground">' . esc_html( $m ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ul>';
}

/** The carrier's mark (PostNL only; another carrier is named in text by the caller). */
function dsb_carrier_mark( string $carrier, string $class = '', int $height = 18 ): void {
	if ( 'postnl' !== strtolower( $carrier ) ) {
		return;
	}
	printf(
		'<img src="%1$s" alt="%2$s" width="%3$d" height="%3$d" loading="lazy" decoding="async"%4$s style="height:%3$dpx;width:auto">',
		esc_url( dsb_asset( 'brand/postnl.svg' ) ),
		esc_attr( $carrier ),
		(int) $height,
		$class ? ' class="' . esc_attr( $class ) . '"' : ''
	);
}

/* ------------------------------------------------------------------------
 * Text
 * --------------------------------------------------------------------- */

/** A title with the house emphasis: the last word in italic (EmTitle). */
function dsb_em_title_html( string $text ): string {
	$t = trim( $text );
	$i = strrpos( $t, ' ' );
	if ( false === $i ) {
		return '<span class="tone-em">' . esc_html( $t ) . '</span>';
	}
	return esc_html( substr( $t, 0, $i ) ) . ' <span class="tone-em">' . esc_html( substr( $t, $i + 1 ) ) . '</span>';
}

/**
 * Owner-written text: {placeholders} filled, [label](page:returns) and
 * [label](https://…) turned into links; an unresolvable target renders as its
 * plain label (RichText).
 */
function dsb_rich_text_html( string $text, array $extra = array(), string $link_class = 'font-semibold underline underline-offset-2' ): string {
	$filled = dsb_fill( $text, $extra );
	$out    = '';
	$last   = 0;
	if ( preg_match_all( '/\[([^\]]+)\]\(([^)\s]+)\)/', $filled, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $i => $whole ) {
			$at   = $whole[1];
			$out .= esc_html( substr( $filled, $last, $at - $last ) );
			$href = dsb_resolve_page_ref( $m[2][ $i ][0] );
			$out .= $href
				? '<a href="' . esc_url( $href ) . '" class="' . esc_attr( $link_class ) . '"' . dsb_external_attrs( $href ) . '>' . esc_html( $m[1][ $i ][0] ) . '</a>'
				: esc_html( $m[1][ $i ][0] );
			$last = $at + strlen( $whole[0] );
		}
	}
	return $out . esc_html( substr( $filled, $last ) );
}

/* ------------------------------------------------------------------------
 * Ratings
 * --------------------------------------------------------------------- */

/**
 * Five stars filled to the real score, and the number of reviews (Stars).
 * Only ever called with real data.
 *
 * @param array $a rating (float, default 5), count (int|null), size (int, 14),
 *                 show_count (bool, true), label (bool, false), tone ('accent'|'light').
 */
function dsb_stars_html( array $a = array() ): string {
	$rating     = (float) ( $a['rating'] ?? 5 );
	$count      = isset( $a['count'] ) ? (int) $a['count'] : null;
	$size       = (int) ( $a['size'] ?? 14 );
	$show_count = $a['show_count'] ?? true;
	$label      = ! empty( $a['label'] );
	$light      = 'light' === ( $a['tone'] ?? 'accent' );

	$score      = min( 5, max( 0, $rating ) );
	$with_count = $show_count && null !== $count && $count > 0;
	$colour     = $light ? 'text-white' : 'text-[var(--color-accent)]';
	$muted      = $light ? 'text-white/70' : 'text-[var(--color-muted)]';
	$width      = (int) round( $size * 5.22 );
	$spoken     = dsb_num_nl( $score, 1 );

	$tail = 'l3.09 6.26 6.91 1-5 4.87 1.18 6.88-6.18-3.25-6.18 3.25 1.18-6.88-5-4.87 6.91-1z';
	$five = '';
	foreach ( array( 0, 24, 48, 72, 96 ) as $x ) {
		$five .= 'M' . ( 12 + $x ) . ' 1.8' . $tail;
	}
	$svg = static fn( string $cls ) => sprintf( '<svg width="%1$d" height="%2$d" viewBox="0 0 120 23" class="%3$s" fill="currentColor"><path d="%4$s"/></svg>', $width, $size, esc_attr( $cls ), $five );

	$aria = $with_count ? sprintf( '%s van 5 sterren, %d reviews', $spoken, $count ) : sprintf( '%s van 5 sterren', $spoken );
	$html = '<span class="inline-flex items-center gap-2" role="img" aria-label="' . esc_attr( $aria ) . '">'
		. '<span class="relative inline-block" style="width:' . $width . 'px;height:' . $size . 'px" aria-hidden="true">'
		. $svg( $colour . ' opacity-25' )
		. '<span class="absolute inset-y-0 left-0 overflow-hidden" style="width:' . esc_attr( (string) ( $score / 5 * 100 ) ) . '%">' . $svg( $colour ) . '</span>'
		. '</span>';
	if ( $with_count ) {
		$html .= '<span class="text-[12px] font-medium leading-none ' . esc_attr( $muted ) . '" style="letter-spacing:0.01em">'
			. (int) $count . ( $label ? ( 1 === $count ? ' review' : ' reviews' ) : '' ) . '</span>';
	}
	return $html . '</span>';
}

/* ------------------------------------------------------------------------
 * Section head
 * --------------------------------------------------------------------- */

/**
 * @param array $a eyebrow, title_html (trusted HTML, e.g. dsb_em_title_html()),
 *                 intro, link (['label','href']), dark, align ('left'|'center'), class.
 */
function dsb_section_head( array $a ): void {
	$dark     = ! empty( $a['dark'] );
	$centered = 'center' === ( $a['align'] ?? 'left' );
	echo '<div class="' . esc_attr( dsb_cx( 'flex flex-col gap-5 md:flex-row md:items-end md:justify-between', $centered ? 'md:flex-col md:items-center' : '', $a['class'] ?? '' ) ) . '">';
	echo '<div class="' . esc_attr( dsb_cx( 'reveal-quiet', $centered ? 'text-center' : '' ) ) . '">';
	if ( ! empty( $a['eyebrow'] ) ) {
		echo '<p class="' . esc_attr( dsb_cx( 'eyebrow eyebrow-rule mb-4', $dark ? 'text-white/45' : 'text-[var(--color-muted)]' ) ) . '">' . esc_html( $a['eyebrow'] ) . '</p>';
	}
	echo '<h2 class="' . esc_attr( dsb_cx( 'display display-lg', $dark ? 'text-white' : 'text-[#0a0a0a]' ) ) . '">' . ( $a['title_html'] ?? '' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( ! empty( $a['intro'] ) ) {
		echo '<p class="' . esc_attr( dsb_cx( 'mt-4 max-w-lg text-[14.5px] leading-relaxed', $centered ? 'mx-auto' : '', $dark ? 'text-white/50' : 'text-[var(--color-muted)]' ) ) . '">' . esc_html( $a['intro'] ) . '</p>';
	}
	echo '</div>';
	if ( ! empty( $a['link']['href'] ) ) {
		echo '<a href="' . esc_url( $a['link']['href'] ) . '" class="' . esc_attr( dsb_cx( 'reveal-quiet link-draw shrink-0 text-[12px] font-semibold uppercase tracking-[0.14em]', $dark ? 'text-white hover:text-white/60' : 'text-[#0a0a0a] hover:text-[var(--color-muted)]' ) ) . '">' . esc_html( $a['link']['label'] ?? '' ) . ' →</a>';
	}
	echo '</div>';
}

/* ------------------------------------------------------------------------
 * Photo
 * --------------------------------------------------------------------- */

/**
 * A product photograph (Photo): a plain img with WordPress's own srcset and
 * an honest `sizes`, absolutely filling its positioned parent.
 *
 * @param array $a src, srcset, alt, sizes (required), class, priority, style.
 */
function dsb_photo_html( array $a ): string {
	$priority = ! empty( $a['priority'] );
	$srcset   = (string) ( $a['srcset'] ?? '' );
	return sprintf(
		'<img src="%1$s"%2$s alt="%3$s" loading="%4$s" decoding="%5$s" fetchpriority="%6$s" class="%7$s"%8$s>',
		esc_url( (string) ( $a['src'] ?? '' ) ),
		'' !== $srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( (string) ( $a['sizes'] ?? '100vw' ) ) . '"' : '',
		esc_attr( (string) ( $a['alt'] ?? '' ) ),
		$priority ? 'eager' : 'lazy',
		$priority ? 'sync' : 'async',
		$priority ? 'high' : 'auto',
		esc_attr( dsb_cx( 'absolute inset-0 h-full w-full', $a['class'] ?? '' ) ),
		! empty( $a['style'] ) ? ' style="' . esc_attr( $a['style'] ) . '"' : ''
	);
}

/* ------------------------------------------------------------------------
 * Product card
 * --------------------------------------------------------------------- */

/**
 * A product card (ProductCard).
 *
 * @param array $product A Store API product.
 * @param array $o       priority (bool), class, sizes (['in_stock'=>[], 'preorder'=>[]]|null),
 *                       highlight (sizes the shopper filtered on), sold_out (bool|null).
 */
function dsb_product_card( array $product, array $o = array() ): void {
	echo dsb_product_card_html( $product, $o ); // phpcs:ignore WordPress.Security.EscapeOutput
}

function dsb_product_card_html( array $product, array $o = array() ): string {
	$price     = dsb_price( $product );
	$no_price  = dsb_is_priceless( $product );
	$brand     = dsb_brand_label( $product );
	$rating    = dsb_rating( $product );
	$name      = dsb_short_name( $product, $brand );
	$images    = array_values( (array) ( $product['images'] ?? array() ) );
	$primary   = $images[0] ?? null;
	$secondary = $images[1] ?? null;
	$href      = dsb_product_url( $product );
	$sold_out  = array_key_exists( 'sold_out', $o ) && null !== $o['sold_out'] ? (bool) $o['sold_out'] : ( false === ( $product['is_in_stock'] ?? true ) );
	$sizes_px  = '(max-width: 640px) 48vw, (max-width: 1024px) 32vw, 23vw';

	$h  = '<article class="' . esc_attr( dsb_cx( 'group', $o['class'] ?? '' ) ) . '">';
	$h .= '<a href="' . esc_url( $href ) . '" class="block">';
	$h .= '<div class="' . esc_attr( dsb_cx( 'media-zoom relative aspect-square overflow-hidden rounded-[14px] bg-[var(--color-surface)]', $secondary ? 'swap-img' : '' ) ) . '">';
	if ( $primary ) {
		$h .= dsb_photo_html(
			array(
				'src'      => $primary['src'] ?? '',
				'srcset'   => $primary['srcset'] ?? '',
				'alt'      => dsb_decode( (string) ( ( $primary['alt'] ?? '' ) ?: ( $product['name'] ?? '' ) ) ),
				'sizes'    => $sizes_px,
				'priority' => ! empty( $o['priority'] ),
				'class'    => 'swap-img__a object-cover',
			)
		);
	}
	if ( $secondary ) {
		$h .= dsb_photo_html(
			array(
				'src'    => $secondary['src'] ?? '',
				'srcset' => $secondary['srcset'] ?? '',
				'alt'    => '',
				'sizes'  => $sizes_px,
				'class'  => 'swap-img__b object-cover',
			)
		);
	}
	$h .= '<div class="absolute left-3 top-3 flex flex-col gap-1.5">';
	if ( null !== $price['discount'] ) {
		$h .= '<span class="accent-fill rounded-full px-2.5 py-1 font-mono text-[10px] font-bold">✦ −' . (int) $price['discount'] . '%</span>';
	}
	if ( $sold_out ) {
		$h .= '<span class="rounded-full bg-[#0a0a0a] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-white">Uitverkocht</span>';
	}
	$h .= '</div>';
	$h .= '<span class="pointer-events-none absolute bottom-3 right-3 grid h-9 w-9 translate-y-2 place-items-center rounded-full bg-white text-[#0a0a0a] opacity-0 shadow-lg transition-all duration-500 group-hover:translate-y-0 group-hover:opacity-100">'
		. '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
	$h .= '</div>';

	$h .= '<div class="pt-3.5">';
	if ( $rating ) {
		$h .= '<p class="mb-1.5">' . dsb_stars_html(
			array(
				'rating' => $rating['rating'],
				'count'  => $rating['count'],
				'size'   => 13,
			)
		) . '</p>';
	}
	$h .= '<p class="text-[10.5px] font-semibold uppercase tracking-[0.16em] text-[var(--color-muted)]">' . esc_html( $brand ) . '</p>';
	$h .= '<h3 class="clamp-2 mt-1 text-[13.5px] font-medium leading-snug text-[#0a0a0a] transition-colors duration-300 group-hover:text-[var(--color-muted)]">' . esc_html( $name ) . '</h3>';
	$h .= '<div class="mt-2 flex items-baseline gap-2">';
	if ( $no_price ) {
		$h .= '<span class="text-[13px] font-semibold text-[var(--color-muted)]">Prijs op aanvraag</span>';
	} else {
		$h .= '<span class="num text-[14px] font-bold text-[#0a0a0a]">€' . esc_html( $price['current'] ) . '</span>';
		if ( $price['original'] ) {
			$h .= '<span class="num text-[11.5px] text-[var(--color-muted)] line-through">€' . esc_html( $price['original'] ) . '</span>';
		}
	}
	$h .= '</div>';
	if ( ! empty( $o['sizes'] ) && ! $sold_out ) {
		$h .= dsb_size_strip_html( (array) ( $o['sizes']['in_stock'] ?? array() ), (array) ( $o['sizes']['preorder'] ?? array() ), (array) ( $o['highlight'] ?? array() ) );
	}
	$h .= '</div></a></article>';
	return $h;
}

/**
 * "40 · 41 · 42 · 43 · +3": the sizes a card can be ordered in. Pre-order
 * sizes in the pre-order amber with a dotted underline; with a size filter on,
 * the window slides so the shopper's size stays in it.
 */
function dsb_size_strip_html( array $in_stock, array $preorder, array $highlight = array() ): string {
	$stock = array_flip( array_map( 'dsb_norm_size', $in_stock ) );
	$all   = array();
	foreach ( $in_stock as $s ) {
		$all[] = array(
			's'   => dsb_norm_size( $s ),
			'pre' => false,
		);
	}
	foreach ( $preorder as $s ) {
		$n = dsb_norm_size( $s );
		if ( ! isset( $stock[ $n ] ) ) {
			$all[] = array(
				's'   => $n,
				'pre' => true,
			);
		}
	}
	usort( $all, static fn( $a, $b ) => dsb_size_rank( $a['s'] ) <=> dsb_size_rank( $b['s'] ) );
	if ( ! $all || ( 1 === count( $all ) && preg_match( '/^(ONE ?SIZE|OS|TU)$/i', $all[0]['s'] ) ) ) {
		return '';
	}
	$wanted = array_flip( array_map( 'dsb_norm_size', $highlight ) );
	$shown_n = 4;
	$room    = count( $all ) <= $shown_n + 1 ? count( $all ) : $shown_n;
	$first   = -1;
	foreach ( $all as $i => $x ) {
		if ( isset( $wanted[ $x['s'] ] ) ) {
			$first = $i;
			break;
		}
	}
	$start = $first < 0 ? 0 : max( 0, min( $first - 1, count( $all ) - $room ) );
	$shown = array_slice( $all, $start, $room );
	$rest  = count( $all ) - count( $shown );

	$h = '<p class="num mt-1.5 flex flex-wrap items-baseline gap-x-1 text-[11px] leading-snug text-[var(--color-muted)]"><span class="sr-only">Te bestellen in maat </span>';
	foreach ( $shown as $i => $x ) {
		if ( $i > 0 ) {
			$h .= '<span aria-hidden="true" class="text-[var(--color-muted-dark)]">·</span>';
		}
		$cls = dsb_cx( isset( $wanted[ $x['s'] ] ) ? 'font-bold text-[#0a0a0a]' : '', $x['pre'] ? 'text-[var(--color-preorder)] underline decoration-dotted underline-offset-[3px]' : '' );
		$h  .= '<span' . ( $x['pre'] ? ' title="Beschikbaar als pre-order"' : '' ) . ( $cls ? ' class="' . esc_attr( $cls ) . '"' : '' ) . '>' . esc_html( $x['s'] ) . ( $x['pre'] ? '<span class="sr-only"> (pre-order)</span>' : '' ) . '</span>';
	}
	if ( $rest > 0 ) {
		$h .= '<span aria-hidden="true" class="text-[var(--color-muted-dark)]">·</span><span>+' . (int) $rest . '<span class="sr-only"> meer</span></span>';
	}
	return $h . '</p>';
}

/* ------------------------------------------------------------------------
 * Carousel
 * --------------------------------------------------------------------- */

/**
 * A horizontal rail with arrows and a seekable progress bar (Carousel). The
 * behaviour is in assets/js/core.js; this prints the markup around the items.
 *
 * @param string[] $items_html One HTML string per slide (trusted markup).
 * @param array    $o          cols (['base'=>2.2,'sm'=>3,'lg'=>4]), dark (bool), class.
 */
function dsb_carousel( array $items_html, array $o = array() ): void {
	$dark = ! empty( $o['dark'] );
	$cols = (array) ( $o['cols'] ?? array() );
	$vars = array(
		'--cols'    => isset( $cols['base'] ) ? (string) $cols['base'] : null,
		'--cols-sm' => isset( $cols['sm'] ) ? (string) $cols['sm'] : null,
		'--cols-lg' => isset( $cols['lg'] ) ? (string) $cols['lg'] : null,
	);
	$arrow = dsb_cx(
		'grid h-11 w-11 place-items-center rounded-full border transition-all duration-300 disabled:opacity-25 disabled:cursor-not-allowed',
		$dark
			? 'border-white/25 text-white hover:enabled:bg-white hover:enabled:text-[#0a0a0a] hover:enabled:border-transparent'
			: 'border-[var(--color-border-custom)] text-[#0a0a0a] hover:enabled:bg-[#0a0a0a] hover:enabled:text-white hover:enabled:border-transparent'
	);
	$style = dsb_style( $vars );
	echo '<div class="' . esc_attr( (string) ( $o['class'] ?? '' ) ) . '" data-carousel>';
	echo '<div class="rail scrollbar-hide" data-rail' . ( $style ? ' style="' . $style . '"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	foreach ( $items_html as $item ) {
		echo '<div>' . $item . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';
	echo '<div class="mt-8 flex h-11 items-center gap-5"><div class="contents" data-rail-controls hidden>';
	echo '<div class="flex gap-2.5">';
	echo '<button type="button" data-rail-prev disabled aria-label="Vorige" class="' . esc_attr( $arrow ) . '">' . dsb_icon_html( 'arrow-left', 15, 2 ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<button type="button" data-rail-next aria-label="Volgende" class="' . esc_attr( $arrow ) . '">' . dsb_icon_html( 'arrow-right', 15, 2 ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
	echo '<div class="rail-seek relative flex-1 py-3" data-rail-seek>';
	echo '<div class="' . esc_attr( dsb_cx( 'relative h-[2px] overflow-hidden rounded-full', $dark ? 'bg-white/15' : 'bg-[var(--color-surface-2)]' ) ) . '">';
	echo '<span class="absolute inset-y-0 left-0 rounded-full bg-[var(--color-accent)] transition-transform duration-150" data-rail-thumb></span>';
	echo '</div></div>';
	echo '</div></div></div>';
}

/* ------------------------------------------------------------------------
 * Marquees
 * --------------------------------------------------------------------- */

/**
 * Seamless marquee (Marquee): the track is printed twice and translated -50%.
 *
 * @param string $inner_html Trusted markup for one track.
 * @param array  $o          duration (s, 40), gap ('3rem'), reverse, plain, class.
 */
function dsb_marquee( string $inner_html, array $o = array() ): void {
	$style = dsb_style(
		array(
			'--marquee-duration' => ( (float) ( $o['duration'] ?? 40 ) ) . 's',
			'--marquee-gap'      => (string) ( $o['gap'] ?? '3rem' ),
		)
	);
	echo '<div class="' . esc_attr( dsb_cx( 'marquee', ! empty( $o['reverse'] ) ? 'marquee--reverse' : '', ! empty( $o['plain'] ) ? 'marquee-plain' : '', $o['class'] ?? '' ) ) . '" style="' . $style . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="marquee__track">' . $inner_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="marquee__track" aria-hidden="true">' . $inner_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
}

/**
 * Every brand term with products, hidden ones dropped, the owner's featured
 * brands first, then by product count. Each: name, slug, count, href.
 */
function dsb_brand_list(): array {
	$hidden   = array_flip( array_map( 'strval', (array) dsb_c( 'navigation.brands.hidden', array() ) ) );
	$featured = array_values( array_map( 'strval', (array) dsb_c( 'navigation.brands.featured', array() ) ) );
	$list     = array();
	foreach ( dsb_brand_terms() as $b ) {
		$slug = (string) ( $b['slug'] ?? '' );
		if ( '' === $slug || (int) ( $b['count'] ?? 0 ) <= 0 || isset( $hidden[ $slug ] ) ) {
			continue;
		}
		$list[] = array(
			'name'  => dsb_decode( (string) ( $b['name'] ?? $slug ) ),
			'slug'  => $slug,
			'count' => (int) $b['count'],
			'href'  => dsb_brand_url( $slug ),
		);
	}
	usort(
		$list,
		static function ( $a, $b ) use ( $featured ) {
			$fa = array_search( $a['slug'], $featured, true );
			$fb = array_search( $b['slug'], $featured, true );
			$fa = false === $fa ? 99 : $fa;
			$fb = false === $fb ? 99 : $fb;
			return ( $fa <=> $fb ) ?: ( $b['count'] <=> $a['count'] );
		}
	);
	return $list;
}

/**
 * The bordeaux band (BrandStrip): the ONE region the accent colour owns. The
 * shop's own brand terms, featured first, each linking to its brand page.
 */
function dsb_brand_strip( string $class = '' ): void {
	$list = dsb_brand_list();
	if ( ! $list ) {
		return;
	}
	$inner = '';
	foreach ( $list as $b ) {
		$inner .= '<a href="' . esc_url( $b['href'] ) . '" class="group shrink-0 px-1"><span class="flex items-center gap-[3.25rem] whitespace-nowrap">'
			. '<span class="text-[clamp(0.95rem,1.5vw,1.2rem)] font-bold uppercase tracking-[0.04em] text-white/70 transition-colors duration-300 group-hover:text-white">' . esc_html( $b['name'] ) . '</span>'
			. '<span aria-hidden="true" class="text-[0.6rem] text-white/30">◆</span></span></a>';
	}
	echo '<div class="' . esc_attr( dsb_cx( 'accent-fill relative overflow-hidden py-4 md:py-[1.15rem]', $class ) ) . '">';
	dsb_marquee(
		$inner,
		array(
			'duration' => 22,
			'gap'      => '3.25rem',
		)
	);
	echo '</div>';
}

/**
 * The ink band (AccentBand) — deliberately not bordeaux. Defaults to the
 * announcement messages, filled from the settings.
 */
function dsb_accent_band( ?array $items = null, int $duration = 34 ): void {
	if ( null === $items ) {
		$items = array();
		foreach ( (array) dsb_c( 'announcement.messages', array() ) as $m ) {
			$t = dsb_fill( (string) ( $m['text'] ?? '' ) );
			if ( '' !== $t ) {
				$items[] = $t;
			}
		}
	}
	if ( ! $items ) {
		return;
	}
	$inner = '';
	foreach ( $items as $t ) {
		$inner .= '<span class="flex shrink-0 items-center gap-10"><span class="display whitespace-nowrap text-[clamp(1.15rem,2.6vw,1.9rem)] text-white">' . esc_html( $t ) . '</span><span class="text-[13px] text-white/25">✦</span></span>';
	}
	echo '<div class="relative overflow-hidden bg-[#0a0a0a] py-5 md:py-6">';
	dsb_marquee(
		$inner,
		array(
			'duration' => $duration,
			'gap'      => '2.5rem',
			'plain'    => true,
		)
	);
	echo '</div>';
}
