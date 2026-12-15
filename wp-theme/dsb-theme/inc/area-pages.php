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

/** The widget types of a page built with the page builder, or null when it was not. */
function dsb_builder_widgets( int $post_id ): ?array {
	if ( $post_id <= 0 || 'builder' !== get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
		return null;
	}
	$raw  = get_post_meta( $post_id, '_elementor_data', true );
	$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		$data = json_decode( wp_unslash( (string) $raw ), true );
	}
	if ( ! is_array( $data ) ) {
		return null;
	}
	$types = array();
	$walk  = static function ( array $elements ) use ( &$walk, &$types ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( 'widget' === ( $el['elType'] ?? '' ) ) {
				$types[] = (string) ( $el['widgetType'] ?? '' );
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$walk( $el['elements'] );
			}
		}
	};
	$walk( $data );
	return array_values( array_unique( $types ) );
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

/** A builder text page's content, without a first heading that repeats the page title. */
function dsb_text_page_html(): string {
	ob_start();
	the_content();
	$html  = (string) ob_get_clean();
	$title = trim( wp_strip_all_tags( get_the_title() ) );
	if ( '' === $title ) {
		return $html;
	}
	return (string) preg_replace_callback(
		'#<h([1-6])\b[^>]*>(.*?)</h\1>#is',
		static function ( array $m ) use ( $title ): string {
			$text = trim( html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES ) );
			return 0 === strcasecmp( $text, html_entity_decode( $title, ENT_QUOTES ) ) ? '' : $m[0];
		},
		$html,
		1
	);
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
