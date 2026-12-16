<?php
/**
 * Small shared helpers: template placeholders, image/link resolving and the
 * sanitizers every settings form uses. Kept as functions so views stay terse.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The placeholder values commercial sentences are filled with. Same rules as
 * the storefront (see CONTRACT.md → Templates).
 *
 * @param array $extra Extra placeholders, e.g. [ 'lead_time' => '7–10 werkdagen' ].
 */
function dsb_sm_template_vars( array $extra = array() ): array {
	$c   = DSB_SM_Settings::get( 'commerce' );
	$min = (int) ( $c['delivery_min_days'] ?? 1 );
	$max = (int) ( $c['delivery_max_days'] ?? 2 );

	$methods = array_values( array_filter( array_map( 'strval', (array) ( $c['payment_methods'] ?? array() ) ) ) );
	$last    = array_pop( $methods );
	$list    = $methods ? implode( ', ', $methods ) . ' en ' . $last : (string) $last;

	return array_merge(
		array(
			'cutoff'          => (string) ( $c['cutoff'] ?? '17:30' ),
			'delivery_min'    => (string) $min,
			'delivery_max'    => (string) $max,
			'delivery_range'  => $min === $max ? (string) $min : $min . '–' . $max,
			'return_days'     => (string) (int) ( $c['return_days'] ?? 14 ),
			'customers'       => (string) ( $c['customers_served'] ?? '' ),
			'email'           => (string) ( DSB_SM_Settings::get( 'contact' )['email'] ?? '' ),
			'payment_methods' => $list,
		),
		$extra
	);
}

/** Replaces {placeholders}; unknown placeholders are left as they are. */
function dsb_sm_fill( string $template, array $extra = array() ): string {
	$vars = dsb_sm_template_vars( $extra );
	return (string) preg_replace_callback(
		'/\{([a-z_]+)\}/',
		static fn( $m ) => array_key_exists( $m[1], $vars ) ? (string) $vars[ $m[1] ] : $m[0],
		$template
	);
}

/** "7–10 werkdagen", "10 werkdagen", or '' when no lead time is set. */
function dsb_sm_format_lead_time( int $min, int $max ): string {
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

/** An empty image value with the shared shape. */
function dsb_sm_empty_image(): array {
	return array(
		'id'      => 0,
		'url'     => '',
		'width'   => 0,
		'height'  => 0,
		'alt'     => '',
		'focal_x' => 50,
		'focal_y' => 50,
	);
}

/**
 * Resolves an image value for public output. Attachments become URL, size,
 * srcset and alt; `id: 0` values pass through untouched (their url is either a
 * storefront path or empty = automatic fallback).
 */
function dsb_sm_resolve_image( $image ): array {
	$image = is_array( $image ) ? array_merge( dsb_sm_empty_image(), $image ) : dsb_sm_empty_image();
	$id    = (int) $image['id'];

	if ( $id > 0 && wp_attachment_is_image( $id ) ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) {
			$alt = trim( (string) $image['alt'] );
			if ( '' === $alt ) {
				$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			}
			$srcset = wp_get_attachment_image_srcset( $id, 'full' );
			return array(
				'id'      => $id,
				'url'     => (string) $src[0],
				'width'   => (int) $src[1],
				'height'  => (int) $src[2],
				'alt'     => $alt,
				'focal_x' => (int) $image['focal_x'],
				'focal_y' => (int) $image['focal_y'],
				'srcset'  => $srcset ? (string) $srcset : '',
			);
		}
	}

	$image['id'] = 0;
	return $image;
}

/** Resolves a link value: page IDs and URLs get an absolute `url`. */
function dsb_sm_resolve_link( $link ): array {
	$link  = is_array( $link ) ? $link : array();
	$type  = (string) ( $link['type'] ?? 'none' );
	$value = (string) ( $link['value'] ?? '' );
	$out   = array(
		'type'  => $type,
		'value' => $value,
	);
	if ( 'page' === $type ) {
		$url        = get_permalink( (int) $value );
		$out['url'] = $url ? (string) $url : '';
	} elseif ( 'url' === $type ) {
		$out['url'] = $value;
	}
	return $out;
}

/** Recursively resolves every image (has `focal_x`) and link (has `type` + `value`) in a settings tree. */
function dsb_sm_resolve_tree( $node ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}
	if ( array_key_exists( 'focal_x', $node ) && array_key_exists( 'id', $node ) ) {
		return dsb_sm_resolve_image( $node );
	}
	if ( array_key_exists( 'type', $node ) && array_key_exists( 'value', $node ) && count( $node ) <= 3 ) {
		return dsb_sm_resolve_link( $node );
	}
	foreach ( $node as $k => $v ) {
		$node[ $k ] = dsb_sm_resolve_tree( $v );
	}
	return $node;
}

/* ------------------------------------------------------------------------
 * Sanitizers. Every form value passes through one of these before it is
 * stored. They never trust shape: missing keys get safe defaults.
 * --------------------------------------------------------------------- */

function dsb_sm_text( $value, int $max = 200 ): string {
	$value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
	return mb_substr( $value, 0, $max );
}

function dsb_sm_textarea( $value, int $max = 1000 ): string {
	$value = sanitize_textarea_field( is_scalar( $value ) ? (string) $value : '' );
	return mb_substr( $value, 0, $max );
}

function dsb_sm_bool( $value ): bool {
	return in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true );
}

function dsb_sm_int( $value, int $min, int $max, int $fallback ): int {
	if ( ! is_numeric( $value ) ) {
		return $fallback;
	}
	return max( $min, min( $max, (int) $value ) );
}

function dsb_sm_color( $value, string $fallback ): string {
	$color = sanitize_hex_color( is_string( $value ) ? $value : '' );
	return $color ? $color : $fallback;
}

/**
 * A URL a link may point to: https/http or a root-relative path. Anything else
 * (javascript:, data:, protocol-relative //host) is rejected.
 */
function dsb_sm_safe_url( $value ): string {
	$value = trim( is_string( $value ) ? $value : '' );
	if ( '' === $value ) {
		return '';
	}
	if ( str_starts_with( $value, '/' ) && ! str_starts_with( $value, '//' ) ) {
		// Let esc_url_raw clean the path by giving it a throwaway origin.
		$base  = 'https://dsb.invalid';
		$clean = esc_url_raw( $base . $value, array( 'https' ) );
		return str_starts_with( $clean, $base . '/' ) ? substr( $clean, strlen( $base ) ) : '';
	}
	$url = esc_url_raw( $value, array( 'http', 'https' ) );
	return $url ? $url : '';
}

/**
 * @param array $default The default image this field falls back to, so that
 *                       removing a chosen image restores the default path.
 */
function dsb_sm_sanitize_image( $raw, array $default = array() ): array {
	$raw     = is_array( $raw ) ? $raw : array();
	$default = array_merge( dsb_sm_empty_image(), $default );
	$id      = absint( $raw['id'] ?? 0 );

	if ( $id && ! wp_attachment_is_image( $id ) ) {
		$id = 0;
	}

	$image            = $default;
	$image['id']      = $id;
	$image['alt']     = dsb_sm_text( $raw['alt'] ?? $default['alt'], 200 );
	$image['focal_x'] = dsb_sm_int( $raw['focal_x'] ?? 50, 0, 100, 50 );
	$image['focal_y'] = dsb_sm_int( $raw['focal_y'] ?? 50, 0, 100, 50 );

	if ( $id ) {
		$src             = wp_get_attachment_image_src( $id, 'full' );
		$image['url']    = $src ? (string) $src[0] : '';
		$image['width']  = $src ? (int) $src[1] : 0;
		$image['height'] = $src ? (int) $src[2] : 0;
	} elseif ( preg_match( '#^/(media|brand)/[\w./-]+\.(webp|jpg|jpeg|png|avif|svg)$#i', (string) ( $raw['url'] ?? '' ) ) ) {
		// A theme-shipped storefront asset (not a WordPress attachment): keep the
		// path and its size so an admin save never wipes a thumbnail set in config.
		$image['url']    = (string) $raw['url'];
		$image['width']  = dsb_sm_int( $raw['width'] ?? 0, 0, 10000, 0 );
		$image['height'] = dsb_sm_int( $raw['height'] ?? 0, 0, 10000, 0 );
	}
	return $image;
}

/** Link types a form may store. `brands` is the brands menu (nav only). */
function dsb_sm_link_types(): array {
	return array(
		'category'   => __( 'Categorie', 'dsb-store-manager' ),
		'brand'      => __( 'Merk', 'dsb-store-manager' ),
		'collection' => __( 'Collectie', 'dsb-store-manager' ),
		'page'       => __( 'Pagina', 'dsb-store-manager' ),
		'url'        => __( 'Eigen link', 'dsb-store-manager' ),
		'none'       => __( 'Geen link', 'dsb-store-manager' ),
	);
}

/**
 * Sanitizes a posted link control. The control posts `type` plus one value
 * field per type (`v_category`, `v_brand`, …); only the chosen one is kept and
 * it must exist.
 */
function dsb_sm_sanitize_link( $raw, bool $allow_brands_menu = false ): array {
	$raw  = is_array( $raw ) ? $raw : array();
	$type = sanitize_key( $raw['type'] ?? 'none' );

	$allowed = array_keys( dsb_sm_link_types() );
	if ( $allow_brands_menu ) {
		$allowed[] = 'brands';
	}
	if ( ! in_array( $type, $allowed, true ) ) {
		$type = 'none';
	}

	$value = $raw[ 'v_' . $type ] ?? ( $raw['value'] ?? '' );
	switch ( $type ) {
		case 'category':
			$value = sanitize_title( (string) $value );
			if ( ! $value || ! term_exists( $value, 'product_cat' ) ) {
				return array( 'type' => 'none', 'value' => '' );
			}
			break;
		case 'brand':
			$value = sanitize_title( (string) $value );
			if ( ! $value || ! taxonomy_exists( 'product_brand' ) || ! term_exists( $value, 'product_brand' ) ) {
				return array( 'type' => 'none', 'value' => '' );
			}
			break;
		case 'collection':
			$value = sanitize_title( (string) $value );
			$known = wp_list_pluck( (array) DSB_SM_Settings::get( 'collections' ), 'slug' );
			if ( ! $value || ! in_array( $value, $known, true ) ) {
				return array( 'type' => 'none', 'value' => '' );
			}
			break;
		case 'page':
			$value = (string) absint( $value );
			if ( ! $value || 'publish' !== get_post_status( (int) $value ) ) {
				return array( 'type' => 'none', 'value' => '' );
			}
			break;
		case 'url':
			$value = dsb_sm_safe_url( $value );
			if ( '' === $value ) {
				return array( 'type' => 'none', 'value' => '' );
			}
			break;
		default:
			$value = '';
	}
	return array(
		'type'  => $type,
		'value' => (string) $value,
	);
}

/** Sorts posted list items by their hidden `_order` field and drops it. */
function dsb_sm_sorted_items( $items ): array {
	$items = is_array( $items ) ? array_values( array_filter( $items, 'is_array' ) ) : array();
	usort( $items, static fn( $a, $b ) => (int) ( $a['_order'] ?? 0 ) <=> (int) ( $b['_order'] ?? 0 ) );
	foreach ( $items as &$item ) {
		unset( $item['_order'] );
	}
	return $items;
}

/** Tells every listener (the revalidation webhook) that storefront data changed. */
function dsb_sm_storefront_changed( array $tags = array( 'dsb-config' ) ): void {
	delete_transient( 'dsb_sm_storefront' );
	do_action( 'dsb_sm_storefront_changed', array_values( array_unique( $tags ) ) );
}
