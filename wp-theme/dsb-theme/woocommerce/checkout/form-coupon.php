<?php
/**
 * Checkout coupon form — a bar above the checkout: "Kortingscode", the
 * field and "Toepassen", always in view.
 *
 * Its own form, outside form.checkout (forms do not nest). checkout.js
 * (the theme's) applies the code through WooCommerce's apply_coupon
 * endpoint and asks the checkout to update; without JavaScript the form
 * posts to the checkout and WooCommerce applies it there.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.8.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! wc_coupons_enabled() ) { // @codingStandardsIgnoreLine.
	return;
}
?>
<form class="dsb-co-coupon" method="post" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" data-co-coupon>
	<label for="dsb-coupon-code" class="dsb-co-coupon__label">Kortingscode</label>
	<div class="dsb-co-coupon__row">
		<input type="text" name="coupon_code" id="dsb-coupon-code" class="input-text dsb-co-coupon__input" placeholder="Vul je code in" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="dsb-coupon-msg" />
		<button type="submit" class="dsb-co-coupon__btn" name="apply_coupon" value="1">Toepassen</button>
	</div>
	<div class="dsb-co-coupon__msg" id="dsb-coupon-msg" role="status" aria-live="polite" data-co-coupon-msg></div>
	<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
</form>
