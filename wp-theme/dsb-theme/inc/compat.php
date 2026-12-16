<?php
/**
 * Getting along with the plugins of the live shop.
 *
 * dripstorebro.com still runs the page builder and add-ons of its previous
 * theme (Elementor, ElementsKit, Qi, Premium and Essential Addons, Header &
 * Footer Elementor, Ecomus Addons …), a WhatsApp chat plugin and a few
 * WooCommerce UI plugins. They stay installed: the plain pages may be built
 * with them, and switching back to the old theme must keep working. On the
 * theme's own templates their front-end files have nothing to style or run,
 * so they are left out there; the theme's own WhatsApp button replaces the
 * chat plugin's everywhere.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages the theme renders entirely itself: the homepage, products,
 * collections, categories, brands, the shop and the not-found page. Plain
 * pages (page.php) and WooCommerce's cart, checkout and account are not:
 * their content may come from the page builder or another plugin.
 */
function dsb_is_own_template(): bool {
	if ( is_admin() ) {
		return false;
	}
	if ( '' !== dsb_routed_view() || is_front_page() || is_404() ) {
		return true;
	}
	// About and contact on the theme's templates, and builder text pages shown
	// as the theme's prose (inc/area-pages.php): the builder's files are not
	// used there.
	if ( function_exists( 'dsb_native_page' ) && ( '' !== dsb_native_page() || 'text' === dsb_page_kind() ) ) {
		return true;
	}
	return function_exists( 'is_woocommerce' ) && ( is_product() || is_product_taxonomy() || is_shop() );
}

/** The page builder and its add-ons: their front-end files serve builder markup only. */
const DSB_BUILDER_PLUGINS = array(
	'elementor',
	'elementor-pro',
	'elementskit-lite',
	'essential-addons-for-elementor-lite',
	'header-footer-elementor',
	'premium-addons-for-elementor',
	'qi-addons-for-elementor',
	'gutenkit-blocks-addon',
	'ecomus-addons',
);

/** Other plugin folders whose front-end files serve only their own markup. */
const DSB_FOREIGN_UI_PLUGINS = array(
	'menu-image',
	'astra-sites',
	'contact-form-7',
	'wcboost-variation-swatches',
	'vwa-uitverkocht',
	'woo-discount-rules',
	'oneclick-whatsapp-order',
	'wp-whatsapp-chat',
);

/**
 * Scripts that only register a block for the editor. The newsletter plugin
 * queues its block on every page, which pulls React and the whole block
 * library into the storefront; where the theme renders the page, and on
 * WooCommerce's pages, no such block can appear.
 */
const DSB_EDITOR_ONLY_HANDLES = array(
	'subscribe-newsletter-block',
);

/** WooCommerce's own front-end files, which drive markup the theme does not use. */
const DSB_FOREIGN_WC_HANDLES = array(
	'wc-cart-fragments',
	'woocommerce',
	'wc-add-to-cart',
	'wc-add-to-cart-variation',
	'wc-single-product',
	'wc-jquery-blockui',
	'jquery-blockui',
	'wc-js-cookie',
	'js-cookie',
	'select2',
	'selectWoo',
	'wc-select2',
	'brands-styles',
	'photoswipe',
	'photoswipe-ui-default',
	'photoswipe-default-skin',
	'wc-photoswipe',
	'wc-photoswipe-ui-default',
	'zoom',
	'wc-zoom',
	'flexslider',
	'wc-flexslider',
);

/**
 * Whether a script or style points into this theme at a file the theme does
 * not have. The previous theme's add-ons load files of that theme by the
 * active theme's address (assets/css/plugins/drift-basic.css …): with this
 * theme active, every one of them would be a 404.
 */
function dsb_compat_missing_theme_file( string $src ): bool {
	static $base = null;
	if ( null === $base ) {
		$url  = untrailingslashit( get_template_directory_uri() );
		$base = array( $url, (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}
	$plain = (string) strtok( $src, '?#' );
	foreach ( $base as $prefix ) {
		if ( '' !== $prefix && 0 === strpos( $plain, $prefix . '/' ) ) {
			$rel = rawurldecode( substr( $plain, strlen( $prefix ) ) );
			return false === strpos( $rel, '..' ) && ! is_file( DSB_THEME_DIR . $rel );
		}
	}
	return false;
}

/** Dequeues every queued script and style a foreign UI plugin registered. */
function dsb_compat_dequeue_foreign(): void {
	$own = dsb_is_own_template();
	// The cart, checkout and account pages show only WooCommerce's own markup,
	// whether or not they were made with the page builder (inc/area-pages.php):
	// the builder's files go (left alone, they load without their settings and
	// throw), every other plugin's stay, payment and discount plugins included.
	$wc_page = ! $own && function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	$plugins = $own ? array_merge( DSB_BUILDER_PLUGINS, DSB_FOREIGN_UI_PLUGINS ) : ( $wc_page ? DSB_BUILDER_PLUGINS : array() );
	// The builder's generated files (uploads/elementor and the add-ons' own
	// folder there) and its web fonts go with it.
	$regex = $plugins ? '#/wp-content/(plugins/(' . implode( '|', array_map( 'preg_quote', $plugins ) ) . ')|uploads/(elementor|premium-addons-elementor))/#' : '';
	foreach ( array( wp_scripts(), wp_styles() ) as $deps ) {
		foreach ( (array) $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) ? (string) $deps->registered[ $handle ]->src : '';
			// The chat plugin's button duplicates the theme's: gone on every page.
			$chat = 0 === strpos( $handle, 'qlwapp' ) || false !== strpos( $src, '/plugins/wp-whatsapp-chat/' );
			$builder = '' !== $regex && ( preg_match( $regex, $src ) || 0 === strpos( $handle, 'elementor-gf-' ) );
			$editor = ( $own || $wc_page ) && in_array( $handle, DSB_EDITOR_ONLY_HANDLES, true );
			if ( $chat || $builder || $editor || dsb_compat_missing_theme_file( $src ) || ( $own && in_array( $handle, DSB_FOREIGN_WC_HANDLES, true ) ) ) {
				$deps->dequeue( $handle );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'dsb_compat_dequeue_foreign', PHP_INT_MAX );
// The builder adds its web fonts from wp_head (7), after the queue above:
// once more just before the head prints its styles and scripts.
add_action( 'wp_print_styles', 'dsb_compat_dequeue_foreign', PHP_INT_MAX );
add_action( 'wp_print_scripts', 'dsb_compat_dequeue_foreign', PHP_INT_MAX );
// Some plugins enqueue while the page renders; catch those before the footer
// prints. The chat plugin enqueues again from its own wp_footer callback (10),
// so run once more just before the footer scripts print (20).
add_action( 'wp_footer', 'dsb_compat_dequeue_foreign', 1 );
add_action( 'wp_footer', 'dsb_compat_dequeue_foreign', 19 );

// The chat plugin (WP WhatsApp Chat) mounts its button from a footer element:
// the theme has its own WhatsApp button, so its element is not printed at
// all. Older versions that skip this hook are hidden by wp-base.css.
add_action(
	'qlwapp_load',
	static function (): void {
		$frontend = 'QuadLayers\QLWAPP\Controllers\Frontend';
		remove_action( 'wp_footer', array( $frontend, 'add_app' ) );
		remove_action( 'wp_enqueue_scripts', array( $frontend, 'enqueue_frontend' ), 20 );
	},
	11
);

/**
 * The theme's own template for the current request, as the template
 * hierarchy finds it in this theme; '' where the theme has none of its own.
 */
function dsb_compat_own_template(): string {
	$view = dsb_routed_view();
	if ( '' !== $view ) {
		$file = 'views/route-' . $view . '.php';
	} elseif ( is_front_page() ) {
		$file = 'front-page.php';
	} elseif ( is_404() ) {
		$file = '404.php';
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$file = 'single-product.php';
	} elseif ( is_tax( 'product_brand' ) ) {
		$file = 'taxonomy-product_brand.php';
	} elseif ( is_tax( 'product_cat' ) ) {
		$file = 'taxonomy-product_cat.php';
	} elseif ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
		$file = 'archive-product.php';
	} elseif ( is_page() && function_exists( 'dsb_page_kind' ) && in_array( dsb_page_kind(), array( 'wc', 'text' ), true ) ) {
		$file = 'page.php';
	} else {
		return '';
	}
	return (string) locate_template( $file );
}

// The page builder and the previous theme's add-ons swap in templates of
// their own: the add-ons' product builder renders the old product layout
// from the builder, and that layout fails without the old theme. Where the
// theme renders the page itself, its own template is put back. Templates
// from any other plugin are left alone.
add_filter(
	'template_include',
	static function ( $template ) {
		$path = wp_normalize_path( (string) $template );
		if ( ! preg_match( '#/plugins/(' . implode( '|', array_map( 'preg_quote', DSB_BUILDER_PLUGINS ) ) . ')/#', $path ) ) {
			return $template;
		}
		$own = dsb_compat_own_template();
		return '' !== $own ? $own : $template;
	},
	PHP_INT_MAX - 20
);

// The page builder's global styles hang off body classes (elementor-kit-N):
// on the theme's own templates they would restyle its headings and buttons.
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( ! dsb_is_own_template() ) {
			return $classes;
		}
		return array_values(
			array_filter(
				$classes,
				static fn( $c ) => ! preg_match( '/^(elementor-|ehf-|qodef-|qi-addons-|gutenkit|ecomus-|single-product-elementor$)/', (string) $c )
			)
		);
	},
	PHP_INT_MAX
);

/*
 * All in One SEO describes the queried WordPress object. The theme's own
 * routes (/collectie/<slug>/, /merken/) have none, so it would fall back to
 * the homepage's canonical URL and title: give it the page's own.
 */
add_filter(
	'aioseo_canonical_url',
	static function ( $url ) {
		return dsb_routed_view() ? home_url( '/' . dsb_request_path() ) : $url;
	}
);
add_filter(
	'aioseo_title',
	static function ( $title ) {
		return ( dsb_routed_view() && ! empty( $GLOBALS['dsb_doc_title'] ) ) ? $GLOBALS['dsb_doc_title'] . ' | DripStoreBro' : $title;
	}
);

/*
 * LiteSpeed caches public REST GETs (seven days on the live site). The Store
 * API's cart answers with a per-visitor cart and nonce: served from a shared
 * cache, every new visitor would get the same, soon expired, nonce and adding
 * to the cart would fail. Cart and checkout routes are never cached.
 */
add_filter(
	'rest_pre_dispatch',
	static function ( $result, $server, $request ) {
		if ( preg_match( '#^/wc/store(?:/v\d+)?/(?:cart|checkout|batch)#', (string) $request->get_route() ) ) {
			do_action( 'litespeed_control_set_nocache', 'dsb: store api cart' );
			if ( ! headers_sent() ) {
				header( 'X-LiteSpeed-Cache-Control: no-cache' );
			}
		}
		return $result;
	},
	10,
	3
);

// Every page of the theme's own shows products, prices and stock: tag it, so
// a catalogue change purges exactly these from LiteSpeed (dsb_flush_cache()).
add_action(
	'template_redirect',
	static function () {
		if ( dsb_is_own_template() ) {
			do_action( 'litespeed_tag_add', 'dsb_catalog' );
		}
	}
);
