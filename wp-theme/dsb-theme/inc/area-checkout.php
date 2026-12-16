<?php
/**
 * The checkout: WooCommerce's classic [woocommerce_checkout] in the shop's
 * own layout — "Je gegevens" and "Betaalmethode" on the left, "Je
 * bestelling" with the button on the right, one column on a phone.
 *
 * The markup is in woocommerce/checkout/*.php and woocommerce/cart/
 * cart-shipping.php, the styles in wp-theme/src/checkout.css, the coupon bar
 * and the summary link in assets/js/checkout.js. WooCommerce keeps doing the
 * work: fields and their validation, totals, shipping, the gateways (iDEAL
 * via Nexus on the live shop) and the order. Every id, class and hook its
 * checkout.js and the gateways read is kept.
 */

defined( 'ABSPATH' ) || exit;

/** The checkout form itself: not the order-received page, not the pay-for-order page. */
function dsb_is_checkout_form_page(): bool {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() && ! is_checkout_pay_page();
}

add_filter(
	'dsb_page_areas',
	static function ( array $areas ): array {
		if ( dsb_is_checkout_form_page() ) {
			$areas[] = 'checkout';
		}
		return $areas;
	}
);

add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( dsb_is_checkout_form_page() ) {
			$classes[] = 'dsb-checkout';
		}
		return $classes;
	}
);

/** The page title WooCommerce's pages get, whatever the page is called in WordPress. */
function dsb_wc_page_title(): string {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return 'Bedankt voor je bestelling';
	}
	if ( dsb_is_checkout_form_page() ) {
		return 'Afrekenen';
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return 'Winkelwagen';
	}
	return (string) get_the_title();
}

/* ------------------------------------------------------------------------
 * Fields
 * --------------------------------------------------------------------- */

/*
 * The reference layout: two to a row where fields pair up (postcode and
 * place). Set on the default address fields, because WooCommerce's
 * address-i18n.js re-applies these classes whenever the country changes.
 */
add_filter(
	'woocommerce_default_address_fields',
	static function ( $fields ) {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}
		$labels = array(
			'first_name' => 'Voornaam',
			'last_name'  => 'Achternaam',
			'country'    => 'Land',
			'postcode'   => 'Postcode',
			'city'       => 'Plaats',
		);
		foreach ( $labels as $key => $label ) {
			if ( isset( $fields[ $key ] ) ) {
				$fields[ $key ]['label'] = $label;
			}
		}
		if ( isset( $fields['address_1'] ) ) {
			$fields['address_1']['label']       = 'Straat en huisnummer';
			$fields['address_1']['placeholder'] = '';
		}
		if ( isset( $fields['address_2'] ) ) {
			$fields['address_2']['label']       = 'Toevoeging';
			$fields['address_2']['label_class'] = array();
			$fields['address_2']['placeholder'] = '';
		}
		foreach ( array(
			'postcode' => 'form-row-first',
			'city'     => 'form-row-last',
		) as $key => $half ) {
			if ( isset( $fields[ $key ] ) ) {
				$rest                    = array_diff( (array) ( $fields[ $key ]['class'] ?? array() ), array( 'form-row-wide', 'form-row-first', 'form-row-last' ) );
				$fields[ $key ]['class'] = array_values( array_merge( array( $half ), $rest ) );
			}
		}
		return $fields;
	},
	20
);

add_filter(
	'woocommerce_billing_fields',
	static function ( $fields ) {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}
		$pair = array(
			'billing_phone' => 'form-row-first',
			'billing_email' => 'form-row-last',
		);
		if ( isset( $fields['billing_phone'], $fields['billing_email'] ) ) {
			foreach ( $pair as $key => $half ) {
				$rest                    = array_diff( (array) ( $fields[ $key ]['class'] ?? array() ), array( 'form-row-wide', 'form-row-first', 'form-row-last' ) );
				$fields[ $key ]['class'] = array_values( array_merge( array( $half, 'dsb-row-stack' ), $rest ) );
			}
		}
		if ( isset( $fields['billing_phone'] ) ) {
			$fields['billing_phone']['label'] = 'Telefoonnummer';
		}
		if ( isset( $fields['billing_email'] ) ) {
			$fields['billing_email']['label'] = 'E-mailadres';
		}
		return $fields;
	},
	20
);

add_filter(
	'woocommerce_checkout_fields',
	static function ( $fields ) {
		if ( isset( $fields['order']['order_comments'] ) && is_array( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = 'Opmerking bij je bestelling';
			$fields['order']['order_comments']['placeholder'] = '';
			$fields['order']['order_comments']['custom_attributes'] = array_merge(
				(array) ( $fields['order']['order_comments']['custom_attributes'] ?? array() ),
				array( 'rows' => '3' )
			);
		}
		return $fields;
	},
	20
);

/* ------------------------------------------------------------------------
 * Messages
 * --------------------------------------------------------------------- */

/*
 * WooCommerce names a field in its errors as "Billing Voornaam". The form
 * has one address unless the buyer asks for a second, so the first goes
 * without a prefix and the second says which one it is.
 */
add_filter(
	'gettext_with_context_woocommerce',
	static function ( $translation, $text, $context ) {
		if ( 'checkout-validation' !== $context ) {
			return $translation;
		}
		if ( 'Billing %s' === $text ) {
			return '%s';
		}
		if ( 'Shipping %s' === $text ) {
			return '%s (verzendadres)';
		}
		return $translation;
	},
	10,
	3
);

/* "Vul je postcode in." rather than "Postcode is een verplicht veld." */
add_filter(
	'woocommerce_checkout_required_field_notice',
	static function ( $notice, $label, $key = '' ) {
		if ( ! function_exists( 'WC' ) || ! WC()->checkout() || '' === (string) $key ) {
			return $notice;
		}
		$set   = 0 === strpos( (string) $key, 'shipping_' ) ? 'shipping' : ( 0 === strpos( (string) $key, 'billing_' ) ? 'billing' : 'order' );
		$field = WC()->checkout()->get_checkout_fields( $set )[ $key ] ?? null;
		$name  = is_array( $field ) ? trim( wp_strip_all_tags( (string) ( $field['label'] ?? '' ) ) ) : '';
		if ( '' === $name ) {
			return $notice;
		}
		$type  = (string) ( $field['type'] ?? 'text' );
		$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name );
		$where = 'shipping' === $set ? ' (verzendadres)' : '';
		if ( 'checkbox' === $type ) {
			return '<strong>' . esc_html( $name ) . '</strong> is verplicht.';
		}
		if ( in_array( $type, array( 'country', 'state', 'select', 'radio' ), true ) ) {
			return 'Kies je <strong>' . esc_html( $lower ) . '</strong>' . esc_html( $where ) . '.';
		}
		return 'Vul je <strong>' . esc_html( $lower ) . '</strong> in' . esc_html( $where ) . '.';
	},
	10,
	3
);

/* A code in the totals: "Kortingscode TEST10", and "Verwijderen" without brackets. */
add_filter(
	'woocommerce_cart_totals_coupon_label',
	static function ( $label, $coupon ) {
		return $coupon instanceof WC_Coupon ? 'Kortingscode ' . strtoupper( (string) $coupon->get_code() ) : $label;
	},
	10,
	2
);
add_filter(
	'woocommerce_cart_totals_coupon_html',
	static function ( $html ) {
		return str_replace( array( __( '[Remove]', 'woocommerce' ), '[Remove]' ), 'Verwijderen', (string) $html );
	}
);

/* ------------------------------------------------------------------------
 * The summary card
 * --------------------------------------------------------------------- */

/**
 * What the sale prices in the cart save against the regular prices, in the
 * cart's display prices (with or without tax, as the shop shows them).
 * 0 when nothing in the cart is reduced.
 */
function dsb_checkout_savings(): float {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return 0.0;
	}
	$saved = 0.0;
	foreach ( WC()->cart->get_cart() as $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
			continue;
		}
		$regular = (float) wc_get_price_to_display( $product, array( 'price' => (float) $product->get_regular_price() ) );
		$now     = (float) wc_get_price_to_display( $product );
		if ( $regular > $now ) {
			$saved += ( $regular - $now ) * (float) $item['quantity'];
		}
	}
	return round( $saved, wc_get_price_decimals() );
}

/** Whether the cart holds a pre-order line (DSB Store Manager), so no same-day promise is made. */
function dsb_checkout_has_preorder(): bool {
	if ( class_exists( 'DSB_SM_Preorders' ) && method_exists( 'DSB_SM_Preorders', 'cart_state' ) ) {
		return (bool) DSB_SM_Preorders::cart_state()['has_preorder'];
	}
	return false;
}

/**
 * The place-order block. It sits in the summary card, under the total, and
 * is printed once: WooCommerce re-renders only the review table and the
 * gateways (the two fragments), so this keeps its state between updates.
 * Same markup WooCommerce's payment.php prints, hooks and nonce included.
 */
function dsb_checkout_place_order(): void {
	$text = (string) apply_filters( 'woocommerce_order_button_text', 'Bestelling plaatsen' );
	?>
	<div class="form-row place-order dsb-co__place">
		<noscript>
			<?php
			/* translators: $1 and $2 opening and closing emphasis tags respectively */
			printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ), '<em>', '</em>' );
			?>
			<br/><button type="submit" class="button" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
		</noscript>

		<?php wc_get_template( 'checkout/terms.php' ); ?>

		<?php do_action( 'woocommerce_review_order_before_submit' ); ?>

		<?php echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button alt" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $text ) . '" data-value="' . esc_attr( $text ) . '">' . esc_html( $text ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

		<?php do_action( 'woocommerce_review_order_after_submit' ); ?>

		<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
	</div>
	<?php
}

/**
 * Under the button: what the shop promises, from the store settings, and the
 * marks of the payment methods it takes, then a way to ask before paying.
 * A cart with a pre-order gets no delivery promise here: that size has its
 * own lead time, shown on its line and in the notice above the form.
 */
function dsb_checkout_assurance(): void {
	$pre   = dsb_checkout_has_preorder();
	$lines = array();
	if ( ! $pre ) {
		$lines[] = array( 'truck', dsb_copy( 'ship_today_short' ) );
		$lines[] = array( 'clock', dsb_copy( 'delivery_window_short' ) );
	}
	$lines[] = array( 'return', dsb_copy( 'returns' ) );
	$served  = trim( (string) dsb_c( 'commerce.customers_served', '' ) );
	if ( '' !== $served ) {
		$lines[] = array( 'star', $served . ' tevreden klanten' );
	}
	$methods = (array) dsb_c( 'commerce.payment_methods', array() );
	?>
	<ul class="dsb-co__assure">
		<?php foreach ( $lines as $line ) : ?>
			<li><?php dsb_usp_icon( $line[0], 15, 'dsb-co__assure-icon' ); ?><span><?php echo esc_html( $line[1] ); ?></span></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $methods ) : ?>
		<div class="dsb-co__marks">
			<span class="dsb-co__marks-label"><?php dsb_usp_icon( 'lock', 13 ); ?><?php echo esc_html( dsb_copy( 'secure_payment' ) ); ?></span>
			<?php dsb_payment_marks( $methods ); ?>
		</div>
	<?php endif; ?>
	<?php
	if ( '' !== preg_replace( '/\D/', '', (string) dsb_c( 'contact.whatsapp', '' ) ) ) :
		?>
		<a class="dsb-co__help" href="<?php echo esc_url( dsb_whatsapp_url( 'Hoi DripStoreBro, ik heb een vraag over mijn bestelling.' ) ); ?>" target="_blank" rel="noopener noreferrer">
			<span class="dsb-co__help-icon"><?php echo dsb_cart_wa_glyph_html( 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="dsb-co__help-text"><strong>Vraag voor het afrekenen?</strong> Stuur ons een WhatsApp</span>
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
		</a>
		<?php
	endif;
}

/**
 * Under a line's name: the size and, for a pre-order, its lead time — the
 * drawer's two chips — then anything else a plugin adds to the line.
 * WooCommerce leaves the size out of its own list when the variation's
 * title holds it, so it is read from the line's attributes here.
 */
function dsb_checkout_line_meta( array $cart_item ): string {
	$product = $cart_item['data'] ?? null;
	$chips   = '';
	if ( $product instanceof WC_Product && $product->is_type( 'variation' ) && is_array( $cart_item['variation'] ?? null ) ) {
		foreach ( $cart_item['variation'] as $name => $value ) {
			$value = (string) $value;
			if ( '' === $value ) {
				continue;
			}
			$taxonomy = wc_attribute_taxonomy_name( str_replace( 'attribute_pa_', '', urldecode( (string) $name ) ) );
			if ( taxonomy_exists( $taxonomy ) ) {
				$term  = get_term_by( 'slug', $value, $taxonomy );
				$value = $term && ! is_wp_error( $term ) ? $term->name : $value;
				$label = wc_attribute_label( $taxonomy );
			} else {
				$label = wc_attribute_label( str_replace( 'attribute_', '', (string) $name ), $product );
			}
			$chips .= '<span class="dsb-co-chip num">' . esc_html( trim( $label . ' ' . $value ) ) . '</span>';
		}
	}

	$pre_key = class_exists( 'DSB_SM_Preorders' ) && defined( 'DSB_SM_Preorders::CART_KEY' ) ? DSB_SM_Preorders::CART_KEY : '';
	$pre     = '' !== $pre_key && ! empty( $cart_item[ $pre_key ] ) && is_array( $cart_item[ $pre_key ] ) ? $cart_item[ $pre_key ] : null;
	if ( $pre ) {
		$lead   = trim( (string) ( $pre['label'] ?? '' ) );
		$badge  = '' !== $lead ? dsb_copy( 'preorder_cart', array( 'lead_time' => $lead ) ) : dsb_copy( 'stock_preorder' );
		$chips .= '<span class="dsb-co-chip dsb-co-chip--pre">' . esc_html( '' !== $badge ? $badge : 'Pre-order' ) . '</span>';
	}

	/* Whatever else is on the line, minus what the chips already say. */
	$skip = $pre ? array( __( 'Pre-order', 'dsb-store-manager' ), __( 'Verwachte levertijd', 'dsb-store-manager' ) ) : array();
	$rest = '';
	foreach ( (array) apply_filters( 'woocommerce_get_item_data', array(), $cart_item ) as $data ) {
		if ( ! is_array( $data ) || ! empty( $data['hidden'] ) ) {
			continue;
		}
		$key = (string) ( $data['key'] ?? ( $data['name'] ?? '' ) );
		if ( in_array( $key, $skip, true ) ) {
			continue;
		}
		$show  = (string) ( '' !== (string) ( $data['display'] ?? '' ) ? $data['display'] : ( $data['value'] ?? '' ) );
		$rest .= '<span class="dsb-co-line__meta">' . ( '' !== $key ? esc_html( $key ) . ': ' : '' ) . wp_kses_post( $show ) . '</span>';
	}

	return ( '' !== $chips ? '<span class="dsb-co-line__chips">' . $chips . '</span>' : '' ) . $rest;
}

/** A sale line's price before the sale, for the line total (''). */
function dsb_checkout_line_regular( array $cart_item ): string {
	$product = $cart_item['data'] ?? null;
	if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return '';
	}
	$regular = (float) wc_get_price_to_display( $product, array( 'price' => (float) $product->get_regular_price() ) );
	$now     = (float) wc_get_price_to_display( $product );
	return $regular > $now ? wc_price( $regular * (float) $cart_item['quantity'] ) : '';
}

/** The order note, moved under the payment methods (form-shipping.php leaves it out). */
function dsb_checkout_order_notes( WC_Checkout $checkout ): void {
	?>
	<div class="woocommerce-additional-fields dsb-co__section dsb-co__section--notes">
		<?php do_action( 'woocommerce_before_order_notes', $checkout ); ?>
		<?php if ( apply_filters( 'woocommerce_enable_order_notes_field', 'yes' === get_option( 'woocommerce_enable_order_comments', 'yes' ) ) ) : ?>
			<div class="woocommerce-additional-fields__field-wrapper">
				<?php
				foreach ( $checkout->get_checkout_fields( 'order' ) as $key => $field ) {
					woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
				}
				?>
			</div>
		<?php endif; ?>
		<?php do_action( 'woocommerce_after_order_notes', $checkout ); ?>
	</div>
	<?php
}

/** The number of items in the cart (quantities added up). */
function dsb_checkout_item_count(): int {
	return function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/*
 * WooCommerce's own price output (checkout, cart page, account, the e-mails
 * sent while a customer orders) in the theme's notation, € 1.299,95: the
 * shop's settings print € 1,299.95, which the drawer and the product pages
 * do not. Only on the storefront: the dashboard keeps the shop's settings.
 */
add_filter(
	'wc_price_args',
	static function ( $args ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $args;
		}
		$currency = '' !== (string) ( $args['currency'] ?? '' ) ? (string) $args['currency'] : get_woocommerce_currency();
		if ( 'EUR' !== $currency ) {
			return $args;
		}
		$args['decimal_separator']  = ',';
		$args['thousand_separator'] = '.';
		$args['price_format']       = '%1$s&nbsp;%2$s';
		return $args;
	}
);

// The newsletter plugin's checkbox at the order button, in the shop's language.
add_filter(
	'woocommerce_form_field_args',
	static function ( $args, $key ) {
		if ( 'sender_newsletter' === $key && 'checkbox' === ( $args['type'] ?? '' ) ) {
			$args['label'] = 'Ja, ik wil de nieuwsbrief ontvangen';
		}
		return $args;
	},
	10,
	2
);

// A code that does not exist, said the way the coupon field says it.
add_filter(
	'woocommerce_coupon_error',
	static function ( $message, $code, $coupon ) {
		if ( class_exists( 'WC_Coupon' ) && (int) $code === WC_Coupon::E_WC_COUPON_NOT_EXIST ) {
			$name = $coupon instanceof WC_Coupon ? strtoupper( $coupon->get_code() ) : '';
			return '' !== $name ? sprintf( 'De kortingscode %s bestaat niet. Controleer de spelling.', esc_html( $name ) ) : 'Deze kortingscode bestaat niet. Controleer de spelling.';
		}
		return $message;
	},
	10,
	3
);
