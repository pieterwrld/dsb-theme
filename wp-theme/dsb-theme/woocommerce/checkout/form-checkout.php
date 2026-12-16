<?php
/**
 * Checkout Form — the shop's layout of WooCommerce's classic checkout.
 *
 * Left: "Je gegevens" (billing, and the delivery address when it differs),
 * "Betaalmethode" (checkout/payment.php: the gateways) and the order note.
 * Right: "Je bestelling" (checkout/review-order.php: lines, shipping,
 * totals), the place-order button and the shop's promises. One column on a
 * phone, in that order, so the button follows the total it pays.
 *
 * Kept for WooCommerce's checkout.js and the gateways: form.checkout,
 * #customer_details, #order_review, the two fragments
 * (.woocommerce-checkout-review-order-table, .woocommerce-checkout-payment),
 * #place_order, the process-checkout nonce and every action hook.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}

/* The gateways stand on the left here, not inside #order_review. */
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
?>

<form name="checkout" method="post" class="checkout woocommerce-checkout dsb-co" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">

	<div class="dsb-co__main">
		<?php if ( $checkout->get_checkout_fields() ) : ?>

			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

			<section class="dsb-co__section" id="customer_details" aria-labelledby="dsb-co-details-title">
				<h2 class="dsb-co__title" id="dsb-co-details-title">Je gegevens</h2>
				<div class="col-1">
					<?php do_action( 'woocommerce_checkout_billing' ); ?>
				</div>
				<div class="col-2">
					<?php do_action( 'woocommerce_checkout_shipping' ); ?>
				</div>
			</section>

			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

		<?php endif; ?>

		<section class="dsb-co__section dsb-co__section--pay" aria-labelledby="dsb-co-pay-title">
			<h2 class="dsb-co__title" id="dsb-co-pay-title">Betaalmethode</h2>
			<?php woocommerce_checkout_payment(); ?>
		</section>

		<?php dsb_checkout_order_notes( $checkout ); ?>
	</div>

	<aside class="dsb-co__aside" id="dsb-co-summary" aria-labelledby="order_review_heading">
		<div class="dsb-co__card">
			<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
			<div class="dsb-co__card-head">
				<h2 id="order_review_heading" class="dsb-co__title">Je bestelling</h2>
				<button type="button" class="dsb-co__edit" data-cart-open>Wijzigen</button>
			</div>

			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

			<div id="order_review" class="woocommerce-checkout-review-order">
				<?php do_action( 'woocommerce_checkout_order_review' ); ?>
			</div>

			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

			<?php dsb_checkout_place_order(); ?>

			<?php dsb_checkout_assurance(); ?>
		</div>
	</aside>

</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
