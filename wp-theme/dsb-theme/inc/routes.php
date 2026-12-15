<?php
/**
 * URLs and the templates behind them.
 *
 * On the shop itself WooCommerce keeps its own URLs — /product/<slug>/,
 * /product-category/<slug>/, /merk/<slug>/ — and the theme's root templates
 * (single-product.php, taxonomy-product_cat.php, taxonomy-product_brand.php,
 * archive-product.php) hand them to the views in views/. Two pages have no
 * WordPress object of their own and are routed here:
 *
 *   /collectie/<slug>/   a collection the owner set up in DSB Store Manager
 *   /merken/             every brand
 *
 * In local development against a remote catalogue (DSB_REMOTE_STORE) the
 * products, categories and brands do not exist in this database, so the
 * theme also routes their three URL patterns itself. None of this writes
 * rewrite rules: see dsb_route_patterns().
 */

defined( 'ABSPATH' ) || exit;

/**
 * The theme's own URLs, as patterns on the request path and the query vars
 * they stand for.
 *
 * They are matched on each request (the `request` filter below) instead of
 * being stored as rewrite rules: nothing is written to the database and no
 * flush is ever needed, so previewing the theme for administrators while
 * customers still get another theme leaves that theme's URLs untouched.
 */
function dsb_route_patterns(): array {
	$routes = array(
		'#^collectie/([^/]+)/?$#' => array( 'dsb_view' => 'collection', 'dsb_kind' => 'collection' ),
		'#^merken/?$#'            => array( 'dsb_view' => 'brands' ),
	);
	if ( dsb_is_remote() ) {
		$routes['#^product-category/(?:.+/)?([^/]+)/?$#'] = array( 'dsb_view' => 'collection', 'dsb_kind' => 'category' );
		$routes['#^merk/([^/]+)/?$#']                     = array( 'dsb_view' => 'collection', 'dsb_kind' => 'brand' );
		$routes['#^product/([^/]+)/?$#']                  = array( 'dsb_view' => 'product' );
	}
	return $routes;
}

/** The request path relative to the site's home, without its leading slash. */
function dsb_request_path(): string {
	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $base && '/' !== $base && 0 === strpos( $path, $base ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	return ltrim( rawurldecode( $path ), '/' );
}

add_filter(
	'request',
	static function ( array $vars ): array {
		$path = dsb_request_path();
		if ( '' === $path ) {
			return $vars;
		}
		foreach ( dsb_route_patterns() as $pattern => $query ) {
			if ( preg_match( $pattern, $path, $m ) ) {
				if ( isset( $m[1] ) ) {
					$query['dsb_slug'] = sanitize_title( $m[1] );
				}
				return $query;
			}
		}
		return $vars;
	}
);

add_filter(
	'query_vars',
	static function ( array $vars ): array {
		return array_merge( $vars, array( 'dsb_view', 'dsb_kind', 'dsb_slug' ) );
	}
);

/** The theme's own view for this request, or '' for an ordinary WordPress page. */
function dsb_routed_view(): string {
	$view = (string) get_query_var( 'dsb_view' );
	return in_array( $view, array( 'collection', 'brands', 'product' ), true ) ? $view : '';
}

// A routed view is a page in its own right: never a 404 for want of posts.
add_filter(
	'pre_handle_404',
	static function ( $handled ) {
		return dsb_routed_view() ? true : $handled;
	}
);

add_action(
	'parse_query',
	static function ( WP_Query $q ) {
		if ( $q->is_main_query() && $q->get( 'dsb_view' ) ) {
			$q->is_home     = false;
			$q->is_archive  = false;
			$q->is_404      = false;
			$q->is_singular = false;
		}
	}
);

add_filter(
	'posts_pre_query',
	static function ( $posts, WP_Query $q ) {
		return ( $q->is_main_query() && $q->get( 'dsb_view' ) ) ? array() : $posts;
	},
	10,
	2
);

add_filter(
	'template_include',
	static function ( string $template ): string {
		$view = dsb_routed_view();
		if ( ! $view ) {
			return $template;
		}
		$file = DSB_THEME_DIR . '/views/route-' . $view . '.php';
		return is_readable( $file ) ? $file : $template;
	},
	99
);

/**
 * Renders a view from views/ with its arguments. A view prints a whole page:
 * header, content, footer.
 */
function dsb_view( string $name, array $args = array() ): void {
	get_template_part( 'views/' . $name, null, $args );
}

/**
 * Sends a real 404 from inside a routed view (unknown collection, product,
 * brand) and renders the theme's not-found page.
 */
function dsb_not_found(): void {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	include DSB_THEME_DIR . '/404.php';
	exit;
}

/** Title for routed views, set by the view before get_header(). */
function dsb_set_title( string $title ): void {
	$GLOBALS['dsb_doc_title'] = $title;
}

add_filter(
	'pre_get_document_title',
	static function ( $title ) {
		return ! empty( $GLOBALS['dsb_doc_title'] ) ? $GLOBALS['dsb_doc_title'] . ' — DripStoreBro' : $title;
	},
	20
);
