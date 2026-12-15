<?php
/**
 * Cart area: the cart drawer, the WhatsApp button, and WooCommerce's own
 * cart, checkout and account pages.
 *
 * The drawer is CartDrawer.tsx on the real WooCommerce cart. Its contents are
 * never rendered here: pages may be cached, and a cart is one visitor's. The
 * markup below is the empty frame plus everything that is the same for every
 * visitor (the shop's promises, the payment and carrier marks, the
 * suggestions); assets/js/cart.js fills it from the Store API
 * (/wc/store/v1/cart) and talks to the same session cookie the checkout uses.
 *
 * One thing the Store API does not say about a cart line is which house made
 * it, so the theme adds that to every cart item as `extensions.dsb_theme`
 * (brand label, clean name, parent product id and slug), computed exactly as
 * the product cards compute it. The pre-order data on a line is the DSB Store
 * Manager's (`extensions.dsb`), never this theme's.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * Store API: the brand on a cart line
 * --------------------------------------------------------------------- */

/**
 * Registers `extensions.dsb_theme` on cart items. WooCommerce may have fired
 * woocommerce_blocks_loaded before the theme loaded, hence both paths.
 */
function dsb_cart_register_store_api(): void {
	static $done = false;
	if ( $done || ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
		return;
	}
	$done = true;
	woocommerce_store_api_register_endpoint_data(
		array(
			'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
			'namespace'       => 'dsb_theme',
			'data_callback'   => 'dsb_cart_item_extension',
			'schema_callback' => 'dsb_cart_item_extension_schema',
			'schema_type'     => ARRAY_A,
		)
	);
}
if ( did_action( 'woocommerce_blocks_loaded' ) ) {
	add_action( 'init', 'dsb_cart_register_store_api', 1 );
} else {
	add_action( 'woocommerce_blocks_loaded', 'dsb_cart_register_store_api' );
}

/**
 * The parent product in the shape dsb_brand_label() reads (name, brands,
 * categories), built the way the Store API builds its term lists.
 */
function dsb_cart_product_shape( WC_Product $product ): array {
	$terms = static function ( int $id, string $taxonomy ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$list    = get_the_terms( $id, $taxonomy );
		$default = (int) get_option( 'default_product_cat', 0 );
		$out     = array();
		foreach ( is_array( $list ) ? $list : array() as $t ) {
			if ( 'product_cat' === $taxonomy && (int) $t->term_id === $default ) {
				continue;
			}
			$out[] = array(
				'id'   => (int) $t->term_id,
				'name' => (string) $t->name,
				'slug' => (string) $t->slug,
			);
		}
		return $out;
	};
	return array(
		'id'         => $product->get_id(),
		'name'       => $product->get_name(),
		'slug'       => $product->get_slug(),
		'brands'     => $terms( $product->get_id(), 'product_brand' ),
		'categories' => $terms( $product->get_id(), 'product_cat' ),
	);
}

/** @param array $cart_item A WooCommerce cart item. */
function dsb_cart_item_extension( $cart_item ): array {
	$empty   = array(
		'brand'      => '',
		'name'       => '',
		'product_id' => 0,
		'slug'       => '',
	);
	$product = is_array( $cart_item ) ? ( $cart_item['data'] ?? null ) : null;
	if ( ! $product instanceof WC_Product ) {
		return $empty;
	}
	$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
	if ( ! $parent instanceof WC_Product ) {
		return $empty;
	}
	$shape = dsb_cart_product_shape( $parent );
	return array(
		'brand'      => dsb_brand_label( $shape ),
		'name'       => dsb_clean_name( (string) $shape['name'] ),
		'product_id' => (int) $shape['id'],
		'slug'       => (string) $shape['slug'],
	);
}

function dsb_cart_item_extension_schema(): array {
	$field = static fn( string $type, string $description ) => array(
		'description' => $description,
		'type'        => $type,
		'context'     => array( 'view', 'edit' ),
		'readonly'    => true,
	);
	return array(
		'brand'      => $field( 'string', 'Brand label, as the product cards show it.' ),
		'name'       => $field( 'string', 'Product name without the admin sort prefix.' ),
		'product_id' => $field( 'integer', 'The parent product id.' ),
		'slug'       => $field( 'string', 'The parent product slug.' ),
	);
}

/* ------------------------------------------------------------------------
 * The drawer
 * --------------------------------------------------------------------- */

/** Where "Afrekenen" goes: WooCommerce's checkout, else the configured page. */
function dsb_cart_checkout_url(): string {
	return function_exists( 'wc_get_checkout_url' ) ? (string) wc_get_checkout_url() : (string) dsb_c( 'pages.checkout', '' );
}

/**
 * The drawer's product rail (the layout's toSuggestion()): the shop's own
 * bestsellers, in stock, with a photo and a price. Nothing already in the
 * basket is shown; cart.js filters that out against the live cart.
 */
function dsb_cart_suggestions(): array {
	$out = array();
	foreach ( dsb_products(
		array(
			'category' => 'bestsellers',
			'per_page' => 10,
		)
	) as $p ) {
		$img = $p['images'][0] ?? null;
		if ( empty( $img['src'] ) || dsb_is_priceless( $p ) || empty( $p['is_in_stock'] ) ) {
			continue;
		}
		$brand = dsb_brand_label( $p );
		$price = dsb_price( $p );
		$out[] = array(
			'slug'     => (string) ( $p['slug'] ?? '' ),
			'href'     => dsb_product_url( $p ),
			'name'     => dsb_short_name( $p, $brand ),
			'brand'    => $brand,
			'image'    => (string) ( $img['thumbnail'] ?? $img['src'] ),
			'srcset'   => (string) ( $img['thumbnail_srcset'] ?? ( $img['srcset'] ?? '' ) ),
			'price'    => $price['current'],
			'original' => $price['original'],
		);
	}
	return $out;
}

/** What cart.js needs from PHP, printed next to the drawer as JSON. */
function dsb_cart_client_data(): array {
	return array(
		'suggestions' => dsb_cart_suggestions(),
		/* Coupon and shipping amounts come excluding tax; add the tax when the
		   shop shows cart prices including it, as WooCommerce's own cart does. */
		'tax_incl'    => 'incl' === get_option( 'woocommerce_tax_display_cart', 'incl' ),
		/* On WooCommerce's own cart and checkout pages a change made in the
		   drawer is reflected by reloading the page once the drawer closes. */
		'wc_page'     => function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() ) && ! is_order_received_page(),
	);
}

/* ------------------------------------------------------------------------
 * The WhatsApp button
 * --------------------------------------------------------------------- */

/** `loro-piana-weekend-walk-evo-grey` → `Loro Piana Weekend Walk Evo Grey` (nameFromSlug). */
function dsb_cart_name_from_slug( string $slug ): string {
	$words = array_filter( explode( '-', $slug ), 'strlen' );
	return implode(
		' ',
		array_map(
			static fn( $w ) => mb_strlen( $w ) <= 2 ? $w : mb_strtoupper( mb_substr( $w, 0, 1 ) ) . mb_substr( $w, 1 ),
			$words
		)
	);
}

/**
 * The product the visitor is looking at, by name, or null off a product
 * page. The storefront derives it from the URL; here the product itself is
 * at hand, so the question names the shoe exactly as the page does.
 */
function dsb_cart_current_product_name(): ?string {
	if ( 'product' === dsb_routed_view() ) {
		$slug = (string) get_query_var( 'dsb_slug' );
		if ( '' === $slug ) {
			return null;
		}
		$p = dsb_product( $slug );
		return $p && ! empty( $p['name'] ) ? dsb_clean_name( (string) $p['name'] ) : dsb_cart_name_from_slug( $slug );
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$name = dsb_clean_name( get_the_title( $post ) );
			return '' !== $name ? $name : dsb_cart_name_from_slug( $post->post_name );
		}
	}
	return null;
}

/**
 * The prefilled questions (topics() in WhatsAppWidget.tsx), each with its
 * wa.me link. Cutoff and return window come from the configuration.
 *
 * @return array<int, array{label:string, icon:string, href:string}>
 */
function dsb_cart_wa_topics( ?string $product ): array {
	$cutoff = (string) dsb_c( 'commerce.cutoff', '' );
	$days   = (string) dsb_c( 'commerce.return_days', '' );
	$topics = array(
		array(
			'label'   => 'Welke maat moet ik hebben?',
			'icon'    => 'ruler',
			'message' => $product
				? 'Hoi! Ik twijfel over mijn maat voor de ' . $product . '. Kunnen jullie me helpen kiezen?'
				: 'Hoi! Ik twijfel over mijn maat. Kunnen jullie me helpen kiezen?',
		),
		array(
			'label'   => 'Is dit op voorraad?',
			'icon'    => 'box',
			'message' => $product
				? 'Hoi! Is de ' . $product . ' op voorraad in mijn maat?'
				: 'Hoi! Ik wil graag weten of een model op voorraad is.',
		),
		array(
			'label'   => 'Wanneer is het bezorgd?',
			'icon'    => 'truck',
			'message' => 'Hoi! Wanneer kan ik mijn bestelling verwachten als ik vandaag voor ' . $cutoff . ' bestel?',
		),
		array(
			'label'   => 'Ruilen of retourneren',
			'icon'    => 'chat',
			'message' => 'Hoi! Ik wil graag iets ruilen of retourneren binnen de ' . $days . ' dagen bedenktijd.',
		),
	);
	return array_map(
		static fn( $t ) => array(
			'label' => $t['label'],
			'icon'  => $t['icon'],
			'href'  => dsb_whatsapp_url( $t['message'] ),
		),
		$topics
	);
}

/** The WhatsApp glyph (WaGlyph). */
function dsb_cart_wa_glyph_html( int $size ): string {
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.32 4.96L2 22l5.25-1.38a9.87 9.87 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm0 1.67c2.2 0 4.27.86 5.83 2.42a8.2 8.2 0 0 1 2.41 5.82c0 4.54-3.7 8.24-8.25 8.24a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.11.82.83-3.04-.2-.31a8.19 8.19 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24zm-3.2 3.9c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.69 2.58 4.1 3.62.57.25 1.02.4 1.37.5.58.19 1.1.16 1.52.1.46-.07 1.43-.59 1.63-1.15.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28-.24-.12-1.43-.7-1.65-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.37-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.02-.37.1-.49.11-.11.25-.28.37-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.19-.46-.39-.4-.54-.41h-.46z"/></svg>';
}

/** The four small topic icons (TopicIcon). */
function dsb_cart_wa_topic_icon_html( string $kind ): string {
	$shapes = array(
		'ruler' => '<path d="M3.2 14.2 14.2 3.2l6.6 6.6-11 11z"/><path d="M7.4 10.2 9 11.8M10.2 7.4l1.6 1.6M13 4.6l1.6 1.6"/>',
		'box'   => '<path d="M20.5 7.8 12 3.4 3.5 7.8v8.4L12 20.6l8.5-4.4z"/><path d="M3.5 7.8 12 12.2l8.5-4.4M12 12.2v8.4"/>',
		'truck' => '<path d="M3 7.5h10.5v9H3zM13.5 10.5h3.6l2.4 3v3h-6z"/><circle cx="6.8" cy="18" r="1.7"/><circle cx="16.4" cy="18" r="1.7"/>',
		'chat'  => '<path d="M20.5 11.6a7.6 7.6 0 0 1-8.2 7.6l-5 1.4 1.4-4.2a7.6 7.6 0 1 1 11.8-4.8z"/>',
	);
	return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $shapes[ $kind ] ?? $shapes['chat'] ) . '</svg>';
}

/* ------------------------------------------------------------------------
 * WooCommerce's own pages
 * --------------------------------------------------------------------- */

/**
 * A body class for the cart, checkout and account pages, so checkout.css can
 * scope everything to them (wc-shop-page) without touching other pages.
 */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			$classes[] = 'dsb-wc';
		}
		return $classes;
	}
);
