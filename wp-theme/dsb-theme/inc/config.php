<?php
/**
 * The store configuration and the helpers around it — the PHP twin of
 * src/lib/config.ts and src/lib/store-config.ts.
 *
 * With DSB Store Manager active, the configuration is the plugin's public
 * payload (the owner's edits merged over defaults.json, images resolved), read
 * in-process. Without it, the theme renders from its own copy of the same
 * defaults.json, so a missing plugin never leaves a blank page.
 *
 * Nothing commercial is typed into a template: cutoff, delivery days, return
 * window, contact details and every sentence that states them come from here.
 */

defined( 'ABSPATH' ) || exit;

/** The whole configuration, once per request. */
function dsb_cfg(): array {
	static $cfg = null;
	if ( null !== $cfg ) {
		return $cfg;
	}
	$cfg = array();
	if ( class_exists( 'DSB_SM_Rest' ) && ! ( defined( 'DSB_CONFIG_DEFAULTS' ) && DSB_CONFIG_DEFAULTS ) ) {
		$cfg = (array) DSB_SM_Rest::payload();
	}
	if ( ! $cfg ) {
		$file = DSB_THEME_DIR . '/config/defaults.json';
		$json = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
		$cfg  = is_array( $json ) ? $json : array();
	}
	// Pages of this site as WordPress links them (dsb_local_href()).
	foreach ( (array) ( $cfg['pages'] ?? array() ) as $key => $url ) {
		if ( is_string( $url ) && '' !== $url ) {
			$cfg['pages'][ $key ] = dsb_local_href( $url );
		}
	}
	return $cfg;
}

/**
 * One value by dotted path: dsb_c( 'commerce.cutoff' ). Missing keys return
 * $default, so a half-filled setting never triggers a notice.
 */
function dsb_c( string $path, $default = null ) {
	$node = dsb_cfg();
	foreach ( explode( '.', $path ) as $key ) {
		if ( ! is_array( $node ) || ! array_key_exists( $key, $node ) ) {
			return $default;
		}
		$node = $node[ $key ];
	}
	return $node;
}

/* ------------------------------------------------------------------------
 * Templates
 * --------------------------------------------------------------------- */

function dsb_delivery_range(): string {
	$min = (int) dsb_c( 'commerce.delivery_min_days', 1 );
	$max = max( (int) dsb_c( 'commerce.delivery_max_days', 2 ), $min );
	return $min === $max ? (string) $min : $min . '–' . $max;
}

/** "a, b en c". */
function dsb_join_nl( array $items ): string {
	$list = array_values( array_filter( array_map( 'strval', $items ), 'strlen' ) );
	if ( count( $list ) <= 1 ) {
		return $list[0] ?? '';
	}
	$last = array_pop( $list );
	return implode( ', ', $list ) . ' en ' . $last;
}

function dsb_template_vars( array $extra = array() ): array {
	return array_merge(
		array(
			'cutoff'          => (string) dsb_c( 'commerce.cutoff', '17:30' ),
			'delivery_min'    => (string) (int) dsb_c( 'commerce.delivery_min_days', 1 ),
			'delivery_max'    => (string) (int) dsb_c( 'commerce.delivery_max_days', 2 ),
			'delivery_range'  => dsb_delivery_range(),
			'return_days'     => (string) (int) dsb_c( 'commerce.return_days', 14 ),
			'customers'       => (string) dsb_c( 'commerce.customers_served', '' ),
			'email'           => (string) dsb_c( 'contact.email', '' ),
			'payment_methods' => dsb_join_nl( (array) dsb_c( 'commerce.payment_methods', array() ) ),
		),
		array_map( 'strval', $extra )
	);
}

/** Fills {placeholders}; unknown ones stay visible so a typo is noticed. */
function dsb_fill( string $template, array $extra = array() ): string {
	$vars = dsb_template_vars( $extra );
	return (string) preg_replace_callback(
		'/\{([a-z_]+)\}/',
		static fn( $m ) => array_key_exists( $m[1], $vars ) ? $vars[ $m[1] ] : $m[0],
		$template
	);
}

/** A copy sentence, filled: dsb_copy( 'ship_today' ). */
function dsb_copy( string $key, array $extra = array() ): string {
	return dsb_fill( (string) dsb_c( 'copy.' . $key, '' ), $extra );
}

/** "7–10 werkdagen", or '' when no lead time is set. */
function dsb_format_lead_time( $lead ): string {
	if ( ! is_array( $lead ) ) {
		return '';
	}
	$min = (int) ( $lead['min'] ?? 0 );
	$max = (int) ( $lead['max'] ?? 0 );
	if ( $min <= 0 && $max <= 0 ) {
		return '';
	}
	if ( $min <= 0 ) {
		$min = $max;
	}
	if ( $max < $min ) {
		$max = $min;
	}
	return ( $min === $max ? $min : $min . '–' . $max ) . ' werkdagen';
}

/** The shop-wide default pre-order lead time, or null. */
function dsb_default_lead_time(): ?array {
	$min = (int) dsb_c( 'commerce.preorder_default_min_days', 0 );
	$max = (int) dsb_c( 'commerce.preorder_default_max_days', 0 );
	if ( $min <= 0 && $max <= 0 ) {
		return null;
	}
	return array(
		'min' => $min > 0 ? $min : $max,
		'max' => max( $max, $min ),
	);
}

/* ------------------------------------------------------------------------
 * Links and images
 * --------------------------------------------------------------------- */

/**
 * True when the theme renders the live catalogue of another WordPress (local
 * development against dripstorebro.com). Categories, brands and products then
 * do not exist in this database, and the theme serves their URLs itself.
 */
function dsb_is_remote(): bool {
	return defined( 'DSB_REMOTE_STORE' ) && DSB_REMOTE_STORE;
}

/** The URL of a product category, by slug. */
function dsb_category_url( string $slug ): string {
	if ( ! dsb_is_remote() ) {
		$link = get_term_link( $slug, 'product_cat' );
		if ( ! is_wp_error( $link ) ) {
			return (string) $link;
		}
	}
	return home_url( '/product-category/' . rawurlencode( $slug ) . '/' );
}

/** The URL of a brand page, by slug. */
function dsb_brand_url( string $slug ): string {
	if ( ! dsb_is_remote() && taxonomy_exists( 'product_brand' ) ) {
		$link = get_term_link( $slug, 'product_brand' );
		if ( ! is_wp_error( $link ) ) {
			return (string) $link;
		}
	}
	return home_url( '/merk/' . rawurlencode( $slug ) . '/' );
}

/** A collection the owner set up in the plugin. */
function dsb_collection_url( string $slug ): string {
	return home_url( '/collectie/' . rawurlencode( $slug ) . '/' );
}

function dsb_brands_url(): string {
	return home_url( '/merken/' );
}

/**
 * A product's URL. The Store API's permalink is the truth on the shop itself;
 * against a remote catalogue the theme serves /product/<slug>/ on this host.
 */
function dsb_product_url( array $product ): string {
	if ( ! dsb_is_remote() && ! empty( $product['permalink'] ) ) {
		return (string) $product['permalink'];
	}
	return home_url( '/product/' . rawurlencode( (string) ( $product['slug'] ?? '' ) ) . '/' );
}

/**
 * Where a configured link goes — linkHref() of the storefront. Category and
 * collection pages take an optional gender filter (?g=heren).
 */
function dsb_link_href( $link, ?string $gender = null ): ?string {
	if ( ! is_array( $link ) ) {
		return null;
	}
	$type  = (string) ( $link['type'] ?? '' );
	$value = (string) ( $link['value'] ?? '' );
	$q     = $gender ? '?g=' . rawurlencode( $gender ) : '';
	switch ( $type ) {
		case 'category':
			if ( '' === $value ) {
				return null;
			}
			// A configured collection of the same name wins, as on the storefront.
			foreach ( (array) dsb_c( 'collections', array() ) as $col ) {
				if ( ( $col['slug'] ?? '' ) === $value && false !== ( $col['enabled'] ?? true )
					&& ( ! empty( $col['categories'] ) || ! empty( $col['brands'] ) ) ) {
					return dsb_collection_url( $value ) . $q;
				}
			}
			return dsb_category_url( $value ) . $q;
		case 'collection':
			return '' !== $value ? dsb_collection_url( $value ) . $q : null;
		case 'brand':
			return '' !== $value ? dsb_brand_url( $value ) : null;
		case 'brands':
			return dsb_brands_url();
		case 'page':
		case 'url':
			$url = (string) ( $link['url'] ?? ( 'url' === $type ? $value : '' ) );
			return '' !== $url ? dsb_local_href( $url ) : null;
		default:
			return null;
	}
}

/**
 * A path on this site (/verzendbeleid) as WordPress links it: on the site's
 * address, with the trailing slash of its permalinks, which saves every
 * visitor a redirect. Other links are returned as they are.
 */
function dsb_local_href( string $url ): string {
	$home = untrailingslashit( home_url() );
	if ( 0 === strpos( $url, $home . '/' ) ) {
		$path = substr( $url, strlen( $home ) );
	} elseif ( preg_match( '#^/(?!/)#', $url ) ) {
		$path = $url;
	} else {
		return $url;
	}
	if ( ! preg_match( '#^(/[^?\#]*)(.*)$#s', $path, $m ) || preg_match( '#\.[a-z0-9]{2,5}$#i', $m[1] ) ) {
		return $url;
	}
	return home_url( user_trailingslashit( '/' . ltrim( $m[1], '/' ) ) ) . $m[2];
}

function dsb_is_external( string $href ): bool {
	if ( ! preg_match( '#^https?://#i', $href ) ) {
		return false;
	}
	$host = wp_parse_url( $href, PHP_URL_HOST );
	return $host && $host !== wp_parse_url( home_url(), PHP_URL_HOST );
}

/** target/rel for a link that leaves the site; '' otherwise. */
function dsb_external_attrs( string $href ): string {
	return dsb_is_external( $href ) ? ' target="_blank" rel="noopener"' : '';
}

function dsb_has_image( $img ): bool {
	return is_array( $img ) && is_string( $img['url'] ?? null ) && '' !== trim( $img['url'] );
}

/**
 * The storefront keeps its own images under /media and /brand; in the theme
 * they ship in assets/. Absolute URLs (WordPress uploads) pass through.
 */
function dsb_asset_url( string $url ): string {
	$url = trim( $url );
	if ( preg_match( '#^/(media|brand)/#', $url ) ) {
		return get_theme_file_uri( 'assets' . $url );
	}
	return $url;
}

/** A srcset of storefront paths, each rewritten like dsb_asset_url(). */
function dsb_asset_srcset( string $srcset ): string {
	if ( '' === trim( $srcset ) ) {
		return '';
	}
	$parts = array_map( 'trim', explode( ',', $srcset ) );
	$out   = array();
	foreach ( $parts as $part ) {
		$bits = preg_split( '/\s+/', $part, 2 );
		$out[] = dsb_asset_url( $bits[0] ) . ( isset( $bits[1] ) ? ' ' . $bits[1] : '' );
	}
	return implode( ', ', $out );
}

function dsb_object_position( $img ): string {
	$x = min( 100, max( 0, (int) ( $img['focal_x'] ?? 50 ) ) );
	$y = min( 100, max( 0, (int) ( $img['focal_y'] ?? 50 ) ) );
	return $x . '% ' . $y . '%';
}

/** Resolves `[label](page:returns)` targets in owner-written text. */
function dsb_resolve_page_ref( string $target ): ?string {
	if ( str_starts_with( $target, 'page:' ) ) {
		$url = dsb_c( 'pages.' . substr( $target, 5 ) );
		return is_string( $url ) && '' !== $url ? $url : null;
	}
	return preg_match( '#^(https?://|/(?!/))#', $target ) ? $target : null;
}

/* ------------------------------------------------------------------------
 * Gender
 * --------------------------------------------------------------------- */

/** gender id => category slugs. */
function dsb_gender_categories(): array {
	$out = array();
	foreach ( (array) dsb_c( 'navigation.genders', array() ) as $g ) {
		$out[ (string) ( $g['id'] ?? '' ) ] = array_map( 'strval', (array) ( $g['categories'] ?? array() ) );
	}
	return $out;
}

/**
 * Whether a product belongs in a gender's view: it carries one of that
 * gender's categories, or none of any gender's (unisex).
 */
function dsb_product_in_gender( array $category_slugs, string $gender ): bool {
	$map = dsb_gender_categories();
	if ( ! isset( $map[ $gender ] ) ) {
		return true;
	}
	if ( array_intersect( $map[ $gender ], $category_slugs ) ) {
		return true;
	}
	foreach ( $map as $id => $cats ) {
		if ( $id !== $gender && array_intersect( $cats, $category_slugs ) ) {
			return false;
		}
	}
	return true;
}

/** The gender the visitor is shopping, from ?g= (validated), else null. */
function dsb_current_gender(): ?string {
	$g = isset( $_GET['g'] ) ? sanitize_key( wp_unslash( $_GET['g'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return '' !== $g && isset( dsb_gender_categories()[ $g ] ) ? $g : null;
}

/* ------------------------------------------------------------------------
 * Contact
 * --------------------------------------------------------------------- */

/** wa.me link for the configured number, optionally with a prefilled message. */
function dsb_whatsapp_url( string $message = '' ): string {
	$digits = preg_replace( '/\D/', '', (string) dsb_c( 'contact.whatsapp', '' ) );
	return 'https://wa.me/' . $digits . ( '' !== $message ? '?text=' . rawurlencode( $message ) : '' );
}

/**
 * What the browser scripts receive (ClientConfig on the storefront): no
 * homepage content, nothing private — the same public payload the plugin's
 * REST route already serves.
 */
function dsb_client_config(): array {
	$cfg  = dsb_cfg();
	$keys = array( 'commerce', 'contact', 'pages', 'copy', 'navigation', 'faq', 'product', 'size_sets', 'collections' );
	$out  = array();
	foreach ( $keys as $k ) {
		$out[ $k ] = $cfg[ $k ] ?? array();
	}
	return $out;
}
