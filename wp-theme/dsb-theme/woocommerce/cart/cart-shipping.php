<?php
/**
 * Shipping Methods Display.
 *
 * On the checkout: the methods as cards in "Je bestelling" — the carrier's
 * mark, the method's own name and its price ("Gratis" when it costs
 * nothing). The inputs are WooCommerce's (name, data-index, id, class), so
 * checkout.js sends the choice as it always does. On the cart page
 * WooCommerce's own template prints, calculator included.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.8.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_checkout() ) {
	include WC()->plugin_path() . '/templates/cart/cart-shipping.php';
	return;
}

$formatted_destination   = isset( $formatted_destination ) ? $formatted_destination : WC()->countries->get_formatted_address( $package['destination'], ', ' );
$has_calculated_shipping = ! empty( $has_calculated_shipping );
$dsb_carrier             = (string) dsb_c( 'commerce.carrier', '' );
?>
<tr class="woocommerce-shipping-totals shipping dsb-co-ship">
	<td colspan="2" data-title="<?php echo esc_attr( wp_strip_all_tags( $package_name ) ); ?>">
		<p class="dsb-co-ship__label"><?php echo esc_html( 0 === (int) $index ? 'Verzending' : 'Verzending ' . ( (int) $index + 1 ) ); ?></p>
		<?php if ( ! empty( $available_methods ) && is_array( $available_methods ) ) : ?>
			<ul id="shipping_method" class="woocommerce-shipping-methods dsb-co-ship__list">
				<?php foreach ( $available_methods as $method ) : ?>
					<?php
					$dsb_id    = sprintf( 'shipping_method_%1$d_%2$s', $index, sanitize_title( $method->id ) );
					$dsb_cost  = (float) $method->cost;
					$dsb_price = $dsb_cost > 0
						? wc_price( WC()->cart->display_prices_including_tax() ? $dsb_cost + (float) $method->get_shipping_tax() : $dsb_cost )
						: '<span class="dsb-co-ship__free">Gratis</span>';
					$dsb_label = (string) $method->get_label();
					$dsb_mark  = '' !== $dsb_carrier && 0 === stripos( $dsb_label, $dsb_carrier );
					?>
					<li class="dsb-co-ship__opt">
						<?php
						if ( 1 < count( $available_methods ) ) {
							printf( '<input type="radio" name="shipping_method[%1$d]" data-index="%1$d" id="%2$s" value="%3$s" class="shipping_method" %4$s />', (int) $index, esc_attr( $dsb_id ), esc_attr( $method->id ), checked( $method->id, $chosen_method, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						} else {
							printf( '<input type="hidden" name="shipping_method[%1$d]" data-index="%1$d" id="%2$s" value="%3$s" class="shipping_method" />', (int) $index, esc_attr( $dsb_id ), esc_attr( $method->id ) ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
						<label for="<?php echo esc_attr( $dsb_id ); ?>" class="dsb-co-ship__card">
							<span class="dsb-co-ship__dot" aria-hidden="true"></span>
							<?php if ( $dsb_mark ) : ?>
								<?php dsb_carrier_mark( $dsb_carrier, 'dsb-co-ship__mark', 18 ); ?>
							<?php endif; ?>
							<span class="dsb-co-ship__name"><?php echo esc_html( $dsb_label ); ?></span>
							<span class="dsb-co-ship__price"><?php echo wp_kses_post( $dsb_price ); ?></span>
						</label>
						<?php do_action( 'woocommerce_after_shipping_rate', $method, $index ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php elseif ( ! $has_calculated_shipping || ! $formatted_destination ) : ?>
			<p class="dsb-co-ship__note"><?php echo wp_kses_post( apply_filters( 'woocommerce_shipping_may_be_available_html', 'Vul je adres in om de verzendopties te zien.' ) ); ?></p>
		<?php else : ?>
			<p class="dsb-co-ship__note"><?php echo wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', 'We kunnen niet naar dit adres verzenden. Controleer je adres, of stuur ons een bericht als je hulp nodig hebt.' ) ); ?></p>
		<?php endif; ?>

		<?php if ( $show_package_details ) : ?>
			<?php echo '<p class="woocommerce-shipping-contents"><small>' . esc_html( $package_details ) . '</small></p>'; ?>
		<?php endif; ?>
	</td>
</tr>
