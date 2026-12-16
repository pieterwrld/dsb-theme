<?php
/**
 * Review order table — "Je bestelling": each line with its photo, size and
 * price, then subtotal, what the sale saves, coupons, shipping (as cards,
 * cart/cart-shipping.php), fees, tax and the total.
 *
 * Still the table WooCommerce re-renders as a fragment
 * (.woocommerce-checkout-review-order-table), and still a table, so rows
 * other plugins print into its hooks keep their shape.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 5.2.0
 */

defined( 'ABSPATH' ) || exit;

$dsb_saved = dsb_checkout_savings();
?>
<table class="shop_table woocommerce-checkout-review-order-table dsb-co-review">
	<caption class="screen-reader-text">Je bestelling</caption>
	<thead class="screen-reader-text">
		<tr>
			<th class="product-name">Artikel</th>
			<th class="product-total">Subtotaal</th>
		</tr>
	</thead>
	<tbody>
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				$dsb_ext   = dsb_cart_item_extension( $cart_item );
				$dsb_name  = apply_filters( 'woocommerce_cart_item_name', '' !== $dsb_ext['name'] ? $dsb_ext['name'] : $_product->get_name(), $cart_item, $cart_item_key );
				$dsb_thumb = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail', array( 'class' => 'dsb-co-line__img' ) ), $cart_item, $cart_item_key );
				$dsb_qty   = (int) $cart_item['quantity'];
				?>
				<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
					<td class="product-name">
						<div class="dsb-co-line">
							<span class="dsb-co-line__media">
								<?php echo wp_kses_post( $dsb_thumb ); ?>
								<span class="dsb-co-line__qty" aria-label="<?php echo esc_attr( sprintf( 'Aantal: %d', $dsb_qty ) ); ?>"><?php echo (int) $dsb_qty; ?></span>
							</span>
							<span class="dsb-co-line__text">
								<?php if ( '' !== $dsb_ext['brand'] ) : ?>
									<span class="dsb-co-line__brand"><?php echo esc_html( $dsb_ext['brand'] ); ?></span>
								<?php endif; ?>
								<span class="dsb-co-line__name"><?php echo wp_kses_post( $dsb_name ); ?></span>
								<?php echo dsb_checkout_line_meta( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
							</span>
						</div>
					</td>
					<td class="product-total">
						<?php $dsb_was = dsb_checkout_line_regular( $cart_item ); ?>
						<?php if ( '' !== $dsb_was ) : ?>
							<del class="dsb-co-line__was" aria-label="Was"><?php echo wp_kses_post( $dsb_was ); ?></del>
						<?php endif; ?>
						<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</td>
				</tr>
				<?php
			}
		}

		do_action( 'woocommerce_review_order_after_cart_contents' );
		?>
	</tbody>
	<tfoot>

		<tr class="cart-subtotal">
			<th>Subtotaal</th>
			<td><?php wc_cart_totals_subtotal_html(); ?></td>
		</tr>

		<?php if ( $dsb_saved > 0 ) : ?>
			<tr class="dsb-co-saved">
				<th>Je bespaart</th>
				<td><?php echo wp_kses_post( wc_price( $dsb_saved ) ); ?></td>
			</tr>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<th><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
				<td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>

			<?php do_action( 'woocommerce_review_order_before_shipping' ); ?>

			<?php wc_cart_totals_shipping_html(); ?>

			<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>

		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th><?php echo esc_html( $fee->name ); ?></th>
				<td><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
			<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
				<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited ?>
					<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
						<th><?php echo esc_html( $tax->label ); ?></th>
						<td><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr class="tax-total">
					<th><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></th>
					<td><?php wc_cart_totals_taxes_total_html(); ?></td>
				</tr>
			<?php endif; ?>
		<?php endif; ?>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>

		<tr class="order-total">
			<th>
				Totaal
				<?php if ( ! ( wc_tax_enabled() && WC()->cart->display_prices_including_tax() ) ) : ?>
					<span class="dsb-co-review__vat">Incl. btw</span>
				<?php endif; ?>
			</th>
			<td><?php wc_cart_totals_order_total_html(); ?></td>
		</tr>

		<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>

	</tfoot>
</table>
