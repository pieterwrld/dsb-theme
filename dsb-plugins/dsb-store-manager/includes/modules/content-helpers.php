<?php
/**
 * Helpers shared by the content pages (homepage, navigation, media, settings):
 * the assets those pages need beyond the core kit, and the small renderers and
 * sanitizers for structures that repeat across forms (CTAs, USP lists, tiles,
 * product pickers). Everything here is pure: it renders or it sanitizes.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * Assets: content.js/css on every DSB page, plus WooCommerce's product
 * search (select2) for the product pickers.
 * --------------------------------------------------------------------- */

add_action(
	'admin_enqueue_scripts',
	static function () {
		if ( ! DSB_SM_Admin::current_page() ) {
			return;
		}
		wp_enqueue_style( 'dsb-sm-content', DSB_SM_URL . 'assets/content.css', array( 'dsb-sm-admin' ), DSB_SM_VERSION );
		wp_enqueue_script( 'dsb-sm-content', DSB_SM_URL . 'assets/content.js', array( 'dsb-sm-admin' ), DSB_SM_VERSION, true );
		if ( wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
		}
		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	},
	20
);

/* ------------------------------------------------------------------------
 * Option lists
 * --------------------------------------------------------------------- */

/** Icons the storefront knows. */
function dsb_sm_icon_options(): array {
	return array(
		'truck'  => __( 'Bezorgbus (verzending)', 'dsb-store-manager' ),
		'clock'  => __( 'Klok (levertijd)', 'dsb-store-manager' ),
		'box'    => __( 'Pakket (gratis verzending)', 'dsb-store-manager' ),
		'return' => __( 'Pijl terug (ruilen en retour)', 'dsb-store-manager' ),
		'chat'   => __( 'Chat (service)', 'dsb-store-manager' ),
		'lock'   => __( 'Slot (veilig betalen)', 'dsb-store-manager' ),
		'star'   => __( 'Ster (kwaliteit)', 'dsb-store-manager' ),
		'tag'    => __( 'Prijskaartje (prijs)', 'dsb-store-manager' ),
	);
}

function dsb_sm_icon( $value ): string {
	$value = sanitize_key( is_string( $value ) ? $value : '' );
	return array_key_exists( $value, dsb_sm_icon_options() ) ? $value : 'star';
}

/** product_cat terms as slug => "Name (count)", with an empty first option. */
function dsb_sm_category_choices( string $empty_label = '' ): array {
	$out = array();
	if ( '' !== $empty_label ) {
		$out[''] = $empty_label;
	}
	return $out + DSB_SM_UI::term_options( 'product_cat' );
}

/* ------------------------------------------------------------------------
 * Defaults lookup
 * --------------------------------------------------------------------- */

/**
 * A value from defaults.json by path, e.g. dsb_sm_default_at( 'hero.image_desktop' ).
 *
 * @return mixed|null
 */
function dsb_sm_default_at( string $path ) {
	$node = DSB_SM_Settings::defaults();
	foreach ( explode( '.', $path ) as $key ) {
		if ( ! is_array( $node ) || ! array_key_exists( $key, $node ) ) {
			return null;
		}
		$node = $node[ $key ];
	}
	return $node;
}

/**
 * The default image for a hero card follows the card's link (brand), not its
 * position, so reordering cards and then removing an image restores the
 * right brand photo.
 */
/**
 * The state line an image field shows when it has no own photo. A default
 * that is a file in the storefront (`/media/…`) can only be previewed once the
 * storefront address is known, so without that the field would say "Geen
 * afbeelding" while the webshop does show a photo.
 */
function dsb_sm_auto_label( array $image, array $default, string $fallback ): string {
	$stored = (int) ( $image['id'] ?? 0 ) > 0 ? '' : (string) ( $image['url'] ?? '' );
	return '' !== $stored || '' !== (string) ( $default['url'] ?? '' )
		? __( 'Standaardfoto van de webshop', 'dsb-store-manager' )
		: $fallback;
}

function dsb_sm_card_default_image( array $link ): array {
	foreach ( (array) dsb_sm_default_at( 'hero.cards' ) as $card ) {
		$card_link = (array) ( $card['link'] ?? array() );
		if ( ( $card_link['type'] ?? '' ) === ( $link['type'] ?? '' ) && ( $card_link['value'] ?? '' ) === ( $link['value'] ?? '' ) ) {
			return (array) ( $card['image'] ?? array() );
		}
	}
	return dsb_sm_empty_image();
}

/* ------------------------------------------------------------------------
 * Small renderers
 * --------------------------------------------------------------------- */

/** A range slider with a live value, e.g. the hero overlay strength. */
function dsb_sm_range_field( string $name, int $value, string $label, int $min, int $max, int $step, string $suffix, string $help = '' ): void {
	$id = DSB_SM_UI::id_for( $name );
	echo '<div class="dsb-field dsb-field--range">';
	echo '<label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	printf(
		'<div class="dsb-range"><input type="range" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="%6$d" data-dsb-range><output for="%1$s" data-dsb-range-out data-suffix="%7$s">%3$d%7$s</output></div>',
		esc_attr( $id ),
		esc_attr( $name ),
		(int) $value,
		(int) $min,
		(int) $max,
		(int) $step,
		esc_attr( $suffix )
	);
	if ( '' !== $help ) {
		DSB_SM_UI::help( $help );
	}
	echo '</div>';
}

/** A text field that also names its sortable item in the bar as you type. */
function dsb_sm_title_field( string $name, string $value, string $label, string $help = '', int $max = 60 ): void {
	$id = DSB_SM_UI::id_for( $name );
	echo '<div class="dsb-field"><label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	printf( '<input class="dsb-input" type="text" id="%1$s" name="%2$s" value="%3$s" maxlength="%4$d" data-dsb-title-source>', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), (int) $max );
	if ( '' !== $help ) {
		DSB_SM_UI::help( $help );
	}
	echo '</div>';
}

/** Label + link picker for a call-to-action button. */
function dsb_sm_cta_fields( string $name, array $cta, string $label ): void {
	echo '<div class="dsb-cta">';
	echo '<p class="dsb-cta__title">' . esc_html( $label ) . '</p>';
	DSB_SM_UI::grid_open( 2 );
	DSB_SM_UI::text( $name . '[label]', $cta['label'] ?? '', __( 'Tekst op de knop', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
	DSB_SM_UI::link( $name . '[link]', (array) ( $cta['link'] ?? array() ), __( 'Gaat naar', 'dsb-store-manager' ) );
	DSB_SM_UI::grid_close();
	echo '</div>';
}

/**
 * A fixed number of short USP lines with an icon each.
 *
 * @param array $items list of { text, icon }
 */
function dsb_sm_usp_fields( string $name, array $items, int $count, string $help = '' ): void {
	echo '<div class="dsb-usps">';
	for ( $i = 0; $i < $count; $i++ ) {
		$item = (array) ( $items[ $i ] ?? array() );
		echo '<div class="dsb-usps__row">';
		echo '<span class="dsb-usps__num" aria-hidden="true">' . (int) ( $i + 1 ) . '</span>';
		DSB_SM_UI::text( $name . '[' . $i . '][text]', $item['text'] ?? '', __( 'Tekst', 'dsb-store-manager' ), array( 'maxlength' => 80 ) );
		DSB_SM_UI::select( $name . '[' . $i . '][icon]', $item['icon'] ?? 'star', dsb_sm_icon_options(), __( 'Icoon', 'dsb-store-manager' ) );
		echo '</div>';
	}
	echo '</div>';
	if ( '' !== $help ) {
		DSB_SM_UI::help( $help );
	}
}

/**
 * WooCommerce's product search (select2 + AJAX).
 *
 * @param int[] $ids Selected product IDs.
 */
function dsb_sm_product_search_field( string $name, array $ids, string $label, bool $multiple = false, string $help = '' ): void {
	$id = DSB_SM_UI::id_for( $name );
	echo '<div class="dsb-field dsb-field--product">';
	echo '<label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	printf(
		'<select class="wc-product-search dsb-product-search" id="%1$s" name="%2$s"%3$s data-placeholder="%4$s" data-action="woocommerce_json_search_products" data-allow_clear="true" style="width:100%%">',
		esc_attr( $id ),
		esc_attr( $multiple ? $name . '[]' : $name ),
		$multiple ? ' multiple="multiple"' : '',
		esc_attr__( 'Zoek een product op naam…', 'dsb-store-manager' )
	);
	if ( ! $multiple ) {
		echo '<option value=""></option>';
	}
	foreach ( $ids as $product_id ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $product_id ) : null;
		if ( $product ) {
			printf( '<option value="%1$d" selected>%2$s</option>', (int) $product_id, esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) );
		}
	}
	echo '</select>';
	if ( '' !== $help ) {
		DSB_SM_UI::help( $help );
	}
	echo '</div>';
}

/* ------------------------------------------------------------------------
 * Sanitizers for repeated structures
 * --------------------------------------------------------------------- */

/**
 * dsb_sm_sanitize_link() plus a count of links that were chosen but could not
 * be kept: an unsafe address, or a category, brand, collection or page that
 * does not exist (any more). Savers report the count with
 * dsb_sm_warn_dropped_links(), so nothing disappears without a word.
 */
function dsb_sm_link( $raw, bool $allow_brands = false ): array {
	$clean = dsb_sm_sanitize_link( $raw, $allow_brands );
	if ( 'none' === $clean['type'] && is_array( $raw ) ) {
		$type = sanitize_key( (string) ( $raw['type'] ?? 'none' ) );
		if ( '' !== $type && 'none' !== $type ) {
			dsb_sm_dropped_links( 1 );
		}
	}
	return $clean;
}

function dsb_sm_dropped_links( int $add = 0 ): int {
	static $count = 0;
	$count += $add;
	return $count;
}

function dsb_sm_warn_dropped_links(): void {
	$count = dsb_sm_dropped_links();
	if ( $count > 0 ) {
		DSB_SM_Admin::notice(
			sprintf(
				/* translators: %d: number of links */
				_n(
					'%d link wees naar iets dat niet bestaat of was niet veilig, en staat nu op “Geen link”. Kies hem opnieuw.',
					'%d links wezen naar iets dat niet bestaat of waren niet veilig, en staan nu op “Geen link”. Kies ze opnieuw.',
					$count,
					'dsb-store-manager'
				),
				$count
			),
			'warning'
		);
	}
}

function dsb_sm_sanitize_cta( $raw, array $default ): array {
	$raw   = is_array( $raw ) ? $raw : array();
	$label = dsb_sm_text( $raw['label'] ?? '', 40 );
	return array(
		'label' => '' !== $label ? $label : (string) ( $default['label'] ?? '' ),
		'link'  => dsb_sm_link( $raw['link'] ?? array() ),
	);
}

/** @return array<int, array{text:string, icon:string}> */
function dsb_sm_sanitize_usps( $raw, int $max ): array {
	$out = array();
	foreach ( is_array( $raw ) ? $raw : array() as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$text = dsb_sm_text( $item['text'] ?? '', 80 );
		if ( '' === $text ) {
			continue;
		}
		$out[] = array(
			'text' => $text,
			'icon' => dsb_sm_icon( $item['icon'] ?? '' ),
		);
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/**
 * Tiles (brand and category tiles): enabled, label, link, image. An empty
 * image means "automatic": the storefront uses a product photo.
 */
function dsb_sm_sanitize_tiles( $raw, int $max ): array {
	$out = array();
	foreach ( dsb_sm_sorted_items( $raw ) as $item ) {
		$label = dsb_sm_text( $item['label'] ?? '', 40 );
		if ( '' === $label ) {
			continue;
		}
		$out[] = array(
			'enabled' => dsb_sm_bool( $item['enabled'] ?? false ),
			'label'   => $label,
			'link'    => dsb_sm_link( $item['link'] ?? array() ),
			'image'   => dsb_sm_sanitize_image( $item['image'] ?? array() ),
		);
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/** A product_cat slug that exists, or ''. */
function dsb_sm_sanitize_category( $value ): string {
	$slug = sanitize_title( is_string( $value ) ? $value : '' );
	return ( '' !== $slug && term_exists( $slug, 'product_cat' ) ) ? $slug : '';
}

/** Published product IDs only, deduplicated, in the posted order. */
function dsb_sm_sanitize_product_ids( $raw, int $max ): array {
	$out = array();
	foreach ( is_array( $raw ) ? $raw : array() as $id ) {
		$id = absint( $id );
		if ( ! $id || in_array( $id, $out, true ) ) {
			continue;
		}
		if ( 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$out[] = $id;
		}
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/** Labels of the WordPress weekdays, ISO numbering (1 = maandag). */
function dsb_sm_weekdays(): array {
	return array(
		1 => __( 'ma', 'dsb-store-manager' ),
		2 => __( 'di', 'dsb-store-manager' ),
		3 => __( 'wo', 'dsb-store-manager' ),
		4 => __( 'do', 'dsb-store-manager' ),
		5 => __( 'vr', 'dsb-store-manager' ),
		6 => __( 'za', 'dsb-store-manager' ),
		7 => __( 'zo', 'dsb-store-manager' ),
	);
}

/** "Voor 17:30 besteld, vandaag verzonden · Binnen 1–2 werkdagen in huis" */
function dsb_sm_shipping_promise_preview(): string {
	$copy = (array) DSB_SM_Settings::get( 'copy' );
	return dsb_sm_fill( (string) ( $copy['ship_today_short'] ?? '' ) ) . ' · ' . dsb_sm_fill( (string) ( $copy['delivery_window_short'] ?? '' ) );
}

/** The resolved preview URL of an image value (attachment or storefront path). */
function dsb_sm_image_preview_src( array $image, string $size = 'medium' ): string {
	$id = (int) ( $image['id'] ?? 0 );
	if ( $id > 0 ) {
		$url = wp_get_attachment_image_url( $id, $size );
		return $url ? (string) $url : '';
	}
	return DSB_SM_UI::preview_url( (string) ( $image['url'] ?? '' ) );
}

/* ------------------------------------------------------------------------
 * References between settings
 * --------------------------------------------------------------------- */

/**
 * Points every link to collection $from at $to, in every settings area but
 * the collection list itself. $to = '' clears the link ("Geen link").
 * Passing $from as $to finds where a collection is used without changing it.
 *
 * @return array<string, mixed> area => new value, only for areas that link to $from
 */
function dsb_sm_relink_collection( string $from, string $to ): array {
	$changed = array();
	if ( '' === $from ) {
		return $changed;
	}
	foreach ( DSB_SM_Settings::areas() as $area ) {
		if ( 'collections' === $area ) {
			continue;
		}
		$hits  = 0;
		$value = dsb_sm_relink_walk( DSB_SM_Settings::get( $area ), $from, $to, $hits );
		if ( $hits ) {
			$changed[ $area ] = $value;
		}
	}
	return $changed;
}

function dsb_sm_relink_walk( $node, string $from, string $to, int &$hits ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}
	if ( isset( $node['type'], $node['value'] ) && count( $node ) <= 3 && 'collection' === $node['type'] && $from === (string) $node['value'] ) {
		++$hits;
		return '' === $to
			? array( 'type' => 'none', 'value' => '' )
			: array( 'type' => 'collection', 'value' => $to );
	}
	foreach ( $node as $key => $child ) {
		$node[ $key ] = dsb_sm_relink_walk( $child, $from, $to, $hits );
	}
	return $node;
}
