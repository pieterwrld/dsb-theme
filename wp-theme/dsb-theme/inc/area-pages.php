<?php
/**
 * Pages written in WordPress: the policy pages, about, contact, and
 * WooCommerce's cart, checkout and account pages (page.php, views/page-*.php).
 *
 * Most of the shop's pages were built with the page builder (Elementor) under
 * the old theme. Three kinds are handled here:
 *
 * - Text pages (only headings, text, spacers and dividers, like the policy
 *   pages): the builder's markup is shown inside the theme's prose without
 *   the builder's styles, minus a first heading that repeats the page title.
 * - WooCommerce's pages: only WooCommerce's own output. The old cart page
 *   also held carousels and banners from the old theme's widgets, which need
 *   that theme to render.
 * - About and contact (the pages the configuration links to as pages.about
 *   and pages.contact): the theme's own templates, built from the same
 *   sections as the rest of the shop, with the shop's current facts. The old
 *   ones used the old theme's widgets and carried outdated claims.
 *
 * Every other page renders as it always has.
 */

defined( 'ABSPATH' ) || exit;

/**
 * 'about' or 'contact' when this request is the page the configuration links
 * to as pages.about or pages.contact; '' otherwise. Turn a template off with
 * the dsb_native_pages filter (return an array without its key).
 */
function dsb_native_page(): string {
	static $kind = null;
	if ( null !== $kind ) {
		return $kind;
	}
	$kind = '';
	if ( is_admin() || ! is_page() ) {
		return $kind;
	}
	$here  = trim( dsb_request_path(), '/' );
	$pages = (array) apply_filters(
		'dsb_native_pages',
		array(
			'about'   => (string) dsb_c( 'pages.about', '' ),
			'contact' => (string) dsb_c( 'pages.contact', '' ),
		)
	);
	foreach ( $pages as $key => $url ) {
		$path = trim( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), '/' );
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
			$path = substr( $path, strlen( $base ) + 1 );
		}
		if ( '' !== $path && $path === $here ) {
			$kind = (string) $key;
			break;
		}
	}
	return $kind;
}

/** The decoded page builder layout of a page, or null when it was not built with it. */
function dsb_builder_data( int $post_id ): ?array {
	static $cache = array();
	if ( array_key_exists( $post_id, $cache ) ) {
		return $cache[ $post_id ];
	}
	$data = null;
	if ( $post_id > 0 && 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
		$raw  = get_post_meta( $post_id, '_elementor_data', true );
		$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
		if ( ! is_array( $data ) ) {
			$data = json_decode( wp_unslash( (string) $raw ), true );
		}
	}
	$cache[ $post_id ] = is_array( $data ) ? $data : null;
	return $cache[ $post_id ];
}

/** Every widget in a builder layout, in reading order. */
function dsb_builder_walk( array $elements ): array {
	$widgets = array();
	foreach ( $elements as $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		if ( 'widget' === ( $el['elType'] ?? '' ) ) {
			$widgets[] = $el;
		}
		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			array_push( $widgets, ...dsb_builder_walk( $el['elements'] ) );
		}
	}
	return $widgets;
}

/** The widget types of a page built with the page builder, or null when it was not. */
function dsb_builder_widgets( int $post_id ): ?array {
	$data = dsb_builder_data( $post_id );
	if ( null === $data ) {
		return null;
	}
	return array_values( array_unique( array_map( static fn( array $w ): string => (string) ( $w['widgetType'] ?? '' ), dsb_builder_walk( $data ) ) ) );
}

/**
 * How page.php shows the current page: 'wc' (WooCommerce's own output),
 * 'text' (builder text in the theme's prose) or 'plain' (the_content as is).
 */
function dsb_page_kind(): string {
	static $kind = null;
	if ( null !== $kind ) {
		return $kind;
	}
	$kind = 'plain';
	if ( ! is_page() ) {
		return $kind;
	}
	$widgets = dsb_builder_widgets( (int) get_queried_object_id() );
	if ( null === $widgets || ! did_action( 'elementor/loaded' ) ) {
		return $kind;
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		$kind = 'wc';
	} elseif ( $widgets && ! array_diff( $widgets, array( 'heading', 'text-editor', 'spacer', 'divider' ) ) ) {
		$kind = 'text';
	}
	return $kind;
}

/** WooCommerce's own output for its cart, checkout or account page. */
function dsb_wc_page_html(): string {
	$code = '';
	if ( is_cart() ) {
		$code = '[woocommerce_cart]';
	} elseif ( is_checkout() ) {
		$code = '[woocommerce_checkout]';
	} elseif ( is_account_page() ) {
		$code = '[woocommerce_my_account]';
	}
	return '' === $code ? '' : do_shortcode( $code );
}

/**
 * A builder text page's text, read from its layout: the headings and text
 * blocks in the theme's prose, without the builder's markup, files or fonts,
 * and without a first heading that repeats the page title.
 */
function dsb_text_page_html(): string {
	$data  = dsb_builder_data( (int) get_queried_object_id() );
	$title = html_entity_decode( trim( wp_strip_all_tags( get_the_title() ) ), ENT_QUOTES );
	$html  = '';
	$first = true;
	foreach ( dsb_builder_walk( (array) $data ) as $w ) {
		$set  = (array) ( $w['settings'] ?? array() );
		$type = (string) ( $w['widgetType'] ?? '' );
		if ( 'heading' === $type ) {
			$text  = (string) ( $set['title'] ?? '' );
			$plain = trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES ) );
			if ( '' === $plain ) {
				continue;
			}
			// The page's title is its h1 already: a first heading that repeats it goes.
			$repeat = $first && 0 === strcasecmp( $plain, $title );
			$first  = false;
			if ( $repeat ) {
				continue;
			}
			$tag   = preg_match( '/^h[2-6]$/', (string) ( $set['header_size'] ?? '' ) ) ? (string) $set['header_size'] : 'h2';
			$inner = wp_kses_post( $text );
			$url   = (string) ( $set['link']['url'] ?? '' );
			if ( '' !== $url ) {
				$inner = '<a href="' . esc_url( $url ) . '">' . $inner . '</a>';
			}
			$html .= '<' . $tag . '>' . $inner . '</' . $tag . ">\n";
		} elseif ( 'text-editor' === $type ) {
			$text = (string) ( $set['editor'] ?? '' );
			if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
				continue;
			}
			if ( ! preg_match( '#<(p|ul|ol|h[1-6]|table|blockquote|div)\b#i', $text ) ) {
				$text = wpautop( $text );
			}
			// As the builder's text widget prints it, without the builder's wrappers.
			$html .= wptexturize( do_shortcode( shortcode_unautop( $text ) ) ) . "\n";
		} elseif ( 'divider' === $type ) {
			$html .= "<hr>\n";
		}
	}
	return $html;
}

// About and contact use the theme's own templates, whatever page template or
// builder layout the page had (the builder takes over template_include for
// its own page templates, hence the late priority).
add_filter(
	'template_include',
	static function ( $template ) {
		$kind = dsb_native_page();
		if ( '' === $kind ) {
			return $template;
		}
		$own = locate_template( 'views/page-' . $kind . '.php' );
		return $own ? $own : $template;
	},
	PHP_INT_MAX - 10
);

// The sections on about and contact (reviews, FAQ) take their behaviour from
// sections.js, as on the homepage and the product page.
add_filter(
	'dsb_page_areas',
	static function ( array $areas ): array {
		if ( '' !== dsb_native_page() && ! in_array( 'sections', $areas, true ) ) {
			$areas[] = 'sections';
		}
		return $areas;
	}
);
