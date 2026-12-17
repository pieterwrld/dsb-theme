<?php
/**
 * Theme supports, assets and the clean-up that keeps the storefront light.
 *
 * Scripts are plain deferred files, one per area, enqueued only where the
 * area renders (see dsb_enqueue()). Every script reads window.DSB — the
 * public configuration plus the URLs it needs — and nothing else.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'dsb', DSB_THEME_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'woocommerce',
			array(
				'product_grid' => array(
					'default_columns' => 4,
					'min_columns'     => 2,
					'max_columns'     => 4,
				),
			)
		);
	}
);

/*
 * WooCommerce regenerates every product image in the background when a theme
 * switch changes its image sizes, and resizes on the fly until it is done:
 * slow first pages after the switch. The previous theme's sizes are recorded
 * in dsb_wc_image_sizes before the switch (deploy/server.sh over SSH, or the
 * store manager plugin's theme-switch module after an upload); reporting exactly
 * those keeps every existing thumbnail in use. Without the record, WooCommerce
 * decides as usual.
 */
foreach ( array( 'thumbnail', 'single', 'gallery_thumbnail' ) as $dsb_wc_size ) {
	add_filter(
		'woocommerce_get_image_size_' . $dsb_wc_size,
		static function ( $size ) use ( $dsb_wc_size ) {
			$kept = get_option( 'dsb_wc_image_sizes' );
			$one  = is_array( $kept ) ? ( $kept[ $dsb_wc_size ] ?? null ) : null;
			return ( is_array( $one ) && ! empty( $one['width'] ) ) ? $one : $size;
		}
	);
}

/** The theme's own asset URL with a cache-busting version from the file. */
function dsb_asset( string $path ): string {
	return get_theme_file_uri( 'assets/' . ltrim( $path, '/' ) );
}

function dsb_asset_version( string $path ): string {
	$file = DSB_THEME_DIR . '/assets/' . ltrim( $path, '/' );
	return is_readable( $file ) ? (string) filemtime( $file ) : DSB_THEME_VERSION;
}

/**
 * Which areas this request renders. Area scripts (assets/js/<area>.js) load
 * only on their pages; the always-on ones load everywhere.
 */
function dsb_page_areas(): array {
	$areas = array( 'core', 'header', 'search', 'cart', 'whatsapp' );
	$view  = dsb_routed_view();
	$wc      = function_exists( 'is_product' );
	$product = 'product' === $view || ( $wc && is_product() );
	if ( is_front_page() ) {
		$areas[] = 'home';
	}
	// Sections shared by the homepage and the product page (rails with a
	// brand filter, reviews, FAQ): their behaviour lives in sections.js.
	if ( is_front_page() || $product ) {
		$areas[] = 'sections';
	}
	if ( 'collection' === $view || 'brands' === $view || ( $wc && ( is_product_taxonomy() || is_shop() ) ) ) {
		$areas[] = 'collection';
	}
	if ( $product ) {
		$areas[] = 'product';
	}
	return apply_filters( 'dsb_page_areas', $areas );
}

function dsb_enqueue(): void {
	wp_enqueue_style( 'dsb-app', dsb_asset( 'css/app.css' ), array(), dsb_asset_version( 'css/app.css' ) );

	$deps = array();
	foreach ( dsb_page_areas() as $area ) {
		$path = 'js/' . $area . '.js';
		if ( ! is_readable( DSB_THEME_DIR . '/assets/' . $path ) ) {
			continue;
		}
		$handle = 'dsb-' . $area;
		wp_enqueue_script(
			$handle,
			dsb_asset( $path ),
			'core' === $area ? array() : array( 'dsb-core' ),
			dsb_asset_version( $path ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$deps[] = $handle;
	}

	$data = array(
		'cfg'      => dsb_client_config(),
		'home'     => home_url( '/' ),
		'assets'   => get_theme_file_uri( 'assets/' ),
		'storeApi' => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
		'rail'     => esc_url_raw( rest_url( 'dsb-theme/v1/rail' ) ),
		'search'   => esc_url_raw( rest_url( 'dsb-theme/v1/search' ) ),
		'remote'   => dsb_is_remote(),
		'urls'     => array(
			'checkout' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : (string) dsb_c( 'pages.checkout', '' ),
			'cart'     => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			'account'  => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : (string) dsb_c( 'pages.account', '' ),
			'brands'   => dsb_brands_url(),
			'product'  => home_url( '/product/' ),
		),
	);
	wp_add_inline_script( 'dsb-core', 'window.DSB=' . wp_json_encode( apply_filters( 'dsb_client_data', $data ) ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'dsb_enqueue', 20 );

/* Fonts: the two variable files, preloaded; @font-face is in app.css. */
add_action(
	'wp_head',
	static function () {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( dsb_asset( 'fonts/Geist-Variable.woff2' ) ) );
	},
	1
);

/* WooCommerce's own stylesheets only where its own markup renders. */
add_filter(
	'woocommerce_enqueue_styles',
	static function ( $styles ) {
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) {
			return $styles;
		}
		return array();
	}
);

/* Clean-up: nothing on the storefront uses these. */
add_action(
	'init',
	static function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rsd_link' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_singular( 'page' ) && ! ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) ) {
			return; // Pages written in the editor keep the block styles.
		}
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) {
			return;
		}
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'wc-blocks-style' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	},
	100
);

/* The storefront has no comments or widgets of its own. */
add_filter( 'woocommerce_show_page_title', '__return_false' );
