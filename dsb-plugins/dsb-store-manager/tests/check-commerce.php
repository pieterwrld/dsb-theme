<?php
/**
 * End-to-end checks for pre-orders, the Store API extension and the Sale
 * Manager, against a served sandbox:
 *
 *   tests/setup-wp.sh commerce 8083 && tests/serve-wp.sh commerce 8083
 *   php wp-cli.phar --path=<site> eval-file tests/seed.php
 *   php wp-cli.phar --path=<site> eval-file tests/check-commerce.php
 *
 * The cart, checkout and product data go over HTTP to the Store API exactly as
 * the storefront sends them (Cart-Token + Nonce). State changes go through
 * WooCommerce's CRUD and the plugin's PHP API; scheduled campaigns run through
 * `wp action-scheduler run`. One line per check; exit code 1 on any failure.
 * Sandbox only.
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'check-commerce.php only runs on a local sandbox (WP_ENVIRONMENT_TYPE=local).' );
}

/** A Store API session, like one browser tab of the storefront. */
final class DSB_Check_Client {

	private string $token = '';
	private string $nonce = '';

	public function __construct() {
		$this->request( 'GET', '/cart' );
	}

	/** @return array{code:int, body:mixed, raw:string} */
	public function request( string $method, string $path, ?array $body = null ): array {
		$args = array(
			'method'  => $method,
			'timeout' => 60,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
		);
		if ( '' !== $this->token ) {
			$args['headers']['Cart-Token'] = $this->token;
		}
		if ( '' !== $this->nonce ) {
			$args['headers']['Nonce'] = $this->nonce;
		}
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( rest_url( 'wc/store/v1' . $path ), $args );
		if ( is_wp_error( $response ) ) {
			return array(
				'code' => 0,
				'body' => null,
				'raw'  => $response->get_error_message(),
			);
		}
		$token = wp_remote_retrieve_header( $response, 'cart-token' );
		$nonce = wp_remote_retrieve_header( $response, 'nonce' );
		if ( $token ) {
			$this->token = (string) $token;
		}
		if ( $nonce ) {
			$this->nonce = (string) $nonce;
		}
		$raw = (string) wp_remote_retrieve_body( $response );
		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => json_decode( $raw, true ),
			'raw'  => $raw,
		);
	}

	public function add( int $id, int $quantity = 1, array $variation = array() ): array {
		$body = array(
			'id'       => $id,
			'quantity' => $quantity,
		);
		if ( $variation ) {
			$body['variation'] = $variation;
		}
		return $this->request( 'POST', '/cart/add-item', $body );
	}

	/** The cart line for an item (variation or simple product), or null. */
	public static function line( array $cart, int $id ): ?array {
		foreach ( (array) ( $cart['items'] ?? array() ) as $line ) {
			if ( (int) $line['id'] === $id ) {
				return $line;
			}
		}
		return null;
	}
}

final class DSB_Commerce_Check {

	private static int $pass  = 0;
	private static array $fail = array();
	private static array $ids  = array();
	private static int $log_offset = 0;

	public static function run(): void {
		self::$ids = (array) get_option( 'dsb_seed_ids', array() );
		if ( empty( self::$ids['lp'] ) ) {
			WP_CLI::error( 'Run tests/seed.php first.' );
		}
		$log              = WP_CONTENT_DIR . '/debug.log';
		self::$log_offset = file_exists( $log ) ? (int) filesize( $log ) : 0;
		wp_set_current_user( 1 );

		self::section( 'Sizes: only existing variations are sizes (§8)' );
		self::sizes();
		self::section( 'Pre-order rule at add-to-cart (Store API)' );
		self::preorder_rule();
		self::section( 'Sale blocks a pre-order, and the setting survives the sale' );
		self::sale_blocks_preorder();
		self::section( 'WooCommerce backorders cannot open a size on their own' );
		self::backorders();
		self::section( 'Classic cart (same gate, same messages)' );
		self::classic_cart();
		self::section( 'Catalogue visibility of a sold-out simple product' );
		self::visibility();
		self::section( 'Checkout: pre-order line meta, order flags, stock untouched, e-mails' );
		self::checkout();
		self::section( 'Store API never shows cost or minimum prices' );
		self::no_cost_leak();
		self::section( 'Sale Manager: 20% on brand Nike' );
		self::campaign_brand();
		self::section( 'Sale Manager: price protection' );
		self::campaign_floor();
		self::section( 'Sale Manager: scheduled through Action Scheduler' );
		self::campaign_scheduled();
		self::section( '30-day reference price' );
		self::reference_price();
		self::section( 'Dashboard numbers' );
		self::stats();
		self::section( 'PHP notices from the plugin' );
		self::debug_log();

		WP_CLI::log( '' );
		WP_CLI::log( sprintf( '%d passed, %d failed', self::$pass, count( self::$fail ) ) );
		if ( self::$fail ) {
			WP_CLI::error( 'Failed: ' . implode( ' | ', self::$fail ) );
		}
		WP_CLI::success( 'All commerce checks passed.' );
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                              */
	/* ------------------------------------------------------------------ */

	private static function section( string $title ): void {
		WP_CLI::log( '' );
		WP_CLI::log( '== ' . $title );
	}

	private static function check( string $name, bool $ok, string $detail = '' ): void {
		if ( $ok ) {
			++self::$pass;
			WP_CLI::log( 'PASS  ' . $name );
			return;
		}
		self::$fail[] = $name;
		WP_CLI::log( 'FAIL  ' . $name . ( '' !== $detail ? "\n      " . $detail : '' ) );
	}

	/** Forget everything this process cached, and make the server rebuild its summaries. */
	private static function fresh(): void {
		wp_cache_flush();
		DSB_SM_Sales::reset_memo();
		DSB_SM_Preorders::bump_version();
	}

	/** Writes meta on a product or variation through the CRUD API (null deletes). */
	private static function meta( int $id, array $values ): void {
		$product = wc_get_product( $id );
		foreach ( $values as $key => $value ) {
			null === $value ? $product->delete_meta_data( $key ) : $product->update_meta_data( $key, $value );
		}
		$product->save();
		self::fresh();
	}

	private static function product( int $id ): array {
		$response = wp_remote_get( rest_url( 'wc/store/v1/products/' . $id ), array( 'timeout' => 60 ) );
		$raw      = (string) wp_remote_retrieve_body( $response );
		$body     = json_decode( $raw, true );
		return array(
			'product' => is_array( $body ) ? $body : array(),
			'dsb'     => is_array( $body ) ? ( $body['extensions']['dsb'] ?? array() ) : array(),
			'raw'     => $raw,
		);
	}

	private static function size( array $dsb, string $size ): array {
		foreach ( (array) ( $dsb['variations'] ?? array() ) as $row ) {
			if ( (string) $row['size'] === $size ) {
				return $row;
			}
		}
		return array();
	}

	private static function var_id( string $key, string $size ): int {
		$product = wc_get_product( (int) self::$ids[ $key ] );
		foreach ( $product->get_children() as $child ) {
			$variation = wc_get_product( $child );
			if ( $variation && (string) $variation->get_attribute( 'pa_maat' ) === $size ) {
				return (int) $child;
			}
		}
		return 0;
	}

	private static function code( array $response ): string {
		return (string) ( $response['body']['code'] ?? '' );
	}

	private static function message( array $response ): string {
		return (string) ( $response['body']['message'] ?? '' );
	}

	private static function brief( array $response ): string {
		return $response['code'] . ' ' . self::code( $response ) . ' ' . wp_strip_all_tags( self::message( $response ) );
	}

	/* ------------------------------------------------------------------ */
	/* Sizes                                                                */
	/* ------------------------------------------------------------------ */

	private static function sizes(): void {
		$lp    = (int) self::$ids['lp'];
		$data  = self::product( $lp );
		$sizes = array_map( 'strval', array_column( (array) ( $data['dsb']['variations'] ?? array() ), 'size' ) );
		self::check( 'Extension lists exactly the sizes that exist: 39, 40, 41, 42, 44', array( '39', '40', '41', '42', '44' ) === $sizes, wp_json_encode( $sizes ) );

		$terms = array();
		foreach ( (array) ( $data['product']['attributes'] ?? array() ) as $attribute ) {
			$terms = array_merge( $terms, array_column( (array) $attribute['terms'], 'name' ) );
		}
		self::check( 'The size attribute still lists 36–46 (11 terms) without creating sizes', 11 === count( $terms ) && in_array( '36', $terms, true ) && in_array( '46', $terms, true ), wp_json_encode( $terms ) );

		$expect = array(
			'39' => array( 'in_stock', 1 ),
			'40' => array( 'sold_out', 0 ),
			'41' => array( 'in_stock', 2 ),
			'42' => array( 'sold_out', 0 ),
			'44' => array( 'in_stock', 2 ),
		);
		$ok     = true;
		foreach ( $expect as $size => $want ) {
			$row = self::size( $data['dsb'], (string) $size );
			$ok  = $ok && $row && $want[0] === $row['status'] && $want[1] === $row['stock'];
		}
		self::check( 'Statuses: 39 (1), 41 (2), 44 (2) in stock; 40 and 42 sold out', $ok, wp_json_encode( $data['dsb']['variations'] ?? null ) );
		self::check( 'Sold-out sizes without pre-order are reported blocked: disabled', 'disabled' === ( self::size( $data['dsb'], '40' )['blocked'] ?? '' ) && 'disabled' === ( self::size( $data['dsb'], '42' )['blocked'] ?? '' ) );

		$client = new DSB_Check_Client();
		foreach ( array( '36', '46' ) as $size ) {
			$response = $client->add(
				$lp,
				1,
				array(
					array(
						'attribute' => 'pa_maat',
						'value'     => $size,
					),
				)
			);
			self::check( "Size {$size} (a term without a variation) cannot be added", $response['code'] >= 400, self::brief( $response ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* The rule                                                             */
	/* ------------------------------------------------------------------ */

	private static function preorder_rule(): void {
		$lp  = (int) self::$ids['lp'];
		$v39 = self::var_id( 'lp', '39' );
		$v40 = self::var_id( 'lp', '40' );

		$client   = new DSB_Check_Client();
		$response = $client->add( $v39 );
		$line     = DSB_Check_Client::line( (array) $response['body'], $v39 );
		self::check( 'In-stock size 39 adds (201) as an ordinary line', 201 === $response['code'] && $line && false === ( $line['extensions']['dsb']['preorder'] ?? null ), self::brief( $response ) );

		$response = ( new DSB_Check_Client() )->add( $v40 );
		self::check( 'Sold-out size 40 without pre-order is refused with a Dutch message', 400 === $response['code'] && 'dsb_preorder_unavailable' === self::code( $response ) && str_contains( self::message( $response ), 'is uitverkocht en kan niet meer besteld worden' ), self::brief( $response ) );

		// Rules 1 and 2 on, rule 6 not met: no lead time anywhere (shop default is 0).
		self::meta( $lp, array( DSB_SM_Preorders::META_ENABLED => 'yes' ) );
		self::meta( $v40, array( DSB_SM_Preorders::META_ENABLED => 'yes' ) );
		$response = ( new DSB_Check_Client() )->add( $v40 );
		self::check( 'Pre-order on (product + size) but no lead time anywhere: refused', 400 === $response['code'] && 'dsb_preorder_unavailable' === self::code( $response ), self::brief( $response ) );
		$row = self::size( self::product( $lp )['dsb'], '40' );
		self::check( '… and the extension reports 40 as sold_out, blocked: no_lead_time', 'sold_out' === ( $row['status'] ?? '' ) && 'no_lead_time' === ( $row['blocked'] ?? '' ), wp_json_encode( $row ) );

		// Lead time on the product: 7–10 werkdagen.
		self::meta(
			$lp,
			array(
				DSB_SM_Preorders::META_MIN => '7',
				DSB_SM_Preorders::META_MAX => '10',
			)
		);
		$data = self::product( $lp );
		$row  = self::size( $data['dsb'], '40' );
		self::check(
			'Extension: product preorders=true, lead_time 7–10; size 40 status preorder with lead_time 7–10',
			true === ( $data['dsb']['preorders'] ?? null ) && array( 'min' => 7, 'max' => 10 ) === ( $data['dsb']['lead_time'] ?? null ) && 'preorder' === ( $row['status'] ?? '' ) && array( 'min' => 7, 'max' => 10 ) === ( $row['lead_time'] ?? null ) && null === $row['blocked'],
			wp_json_encode( $data['dsb'] )
		);
		self::check( 'Sizes that are not pre-orders keep blocked: null / disabled (42 has the size switch off)', 'disabled' === ( self::size( $data['dsb'], '42' )['blocked'] ?? '' ) && null === self::size( $data['dsb'], '39' )['blocked'] );

		$client   = new DSB_Check_Client();
		$response = $client->add( $v40 );
		$line     = DSB_Check_Client::line( (array) $response['body'], $v40 );
		self::check( 'With a lead time, sold-out size 40 adds as a pre-order (201)', 201 === $response['code'] && null !== $line, self::brief( $response ) );
		$ext = (array) ( $line['extensions']['dsb'] ?? array() );
		self::check(
			'Cart line extensions.dsb = {preorder: true, lead_time 7–10, label "Pre-order · verwachte levertijd 7–10 werkdagen"}',
			true === ( $ext['preorder'] ?? null ) && array( 'min' => 7, 'max' => 10 ) === ( $ext['lead_time'] ?? null ) && 'Pre-order · verwachte levertijd 7–10 werkdagen' === ( $ext['label'] ?? '' ),
			wp_json_encode( $ext )
		);
		$item_data = array();
		foreach ( (array) ( $line['item_data'] ?? array() ) as $pair ) {
			$item_data[ (string) ( $pair['name'] ?? $pair['key'] ?? '' ) ] = wp_strip_all_tags( (string) ( $pair['value'] ?? '' ) );
		}
		self::check( 'Cart line shows "Pre-order: Ja" and "Verwachte levertijd: 7–10 werkdagen"', 'Ja' === ( $item_data['Pre-order'] ?? '' ) && '7–10 werkdagen' === ( $item_data['Verwachte levertijd'] ?? '' ), wp_json_encode( $item_data ) );

		$response = $client->add( $v39 );
		$cart     = (array) ( $response['body']['extensions']['dsb'] ?? array() );
		self::check(
			'Stock line + pre-order line: cart extensions.dsb {has_preorder, mixed} with the mixed-cart sentence',
			true === ( $cart['has_preorder'] ?? null ) && true === ( $cart['mixed'] ?? null ) && DSB_SM_Preorders::mixed_text( true ) === ( $cart['notice'] ?? '' ) && '' !== (string) ( $cart['notice'] ?? '' ),
			wp_json_encode( $cart )
		);

		$line     = DSB_Check_Client::line( (array) $response['body'], $v40 );
		$response = $client->request( 'POST', '/cart/update-item', array( 'key' => $line['key'], 'quantity' => 6 ) );
		self::check(
			'Raising a pre-order line above the maximum (5) is refused',
			400 === $response['code'] && in_array( self::code( $response ), array( 'dsb_preorder_quantity', 'invalid_quantity' ), true ),
			self::brief( $response )
		);
		self::check( '… and the Store API reports maximum 5 for that line, so steppers stop there', 5 === (int) ( $line['quantity_limits']['maximum'] ?? 0 ), wp_json_encode( $line['quantity_limits'] ?? null ) );
		$response = $client->request( 'POST', '/cart/update-item', array( 'key' => $line['key'], 'quantity' => 2 ) );
		self::check( 'Two of a pre-order size is fine', 200 === $response['code'], self::brief( $response ) );

		$response = ( new DSB_Check_Client() )->add( $v40, 6 );
		self::check( 'Adding six of a pre-order size at once is refused with the Dutch maximum message', 400 === $response['code'] && 'dsb_preorder_quantity' === self::code( $response ) && str_contains( self::message( $response ), 'maximaal 5 stuks' ), self::brief( $response ) );

		foreach ( array( '36', '46' ) as $size ) {
			$response = ( new DSB_Check_Client() )->add(
				$lp,
				1,
				array(
					array(
						'attribute' => 'pa_maat',
						'value'     => $size,
					),
				)
			);
			self::check( "With pre-orders on for the product, size {$size} is still not orderable (no variation)", $response['code'] >= 400, self::brief( $response ) );
		}
	}

	private static function sale_blocks_preorder(): void {
		$lp  = (int) self::$ids['lp'];
		$v40 = self::var_id( 'lp', '40' );

		// A shopper who already holds a pre-order line when the sale starts.
		$holder = new DSB_Check_Client();
		$holder->add( $v40 );

		$variation = wc_get_product( $v40 );
		$variation->set_sale_price( '149.95' );
		$variation->set_date_on_sale_from( time() - DAY_IN_SECONDS );
		$variation->set_date_on_sale_to( time() + DAY_IN_SECONDS );
		$variation->save();
		self::fresh();

		$response = ( new DSB_Check_Client() )->add( $v40 );
		self::check( 'Scheduled sale price active on 40: pre-order refused with the sale message', 400 === $response['code'] && 'dsb_preorder_unavailable' === self::code( $response ) && str_contains( self::message( $response ), 'in de sale staat' ), self::brief( $response ) );
		$row = self::size( self::product( $lp )['dsb'], '40' );
		self::check( '… extension reports 40 blocked: sale', 'sold_out' === ( $row['status'] ?? '' ) && 'sale' === ( $row['blocked'] ?? '' ), wp_json_encode( $row ) );

		$cart   = $holder->request( 'GET', '/cart' );
		$errors = wp_list_pluck( (array) ( $cart['body']['errors'] ?? array() ), 'code' );
		$texts  = implode( ' ', wp_list_pluck( (array) ( $cart['body']['errors'] ?? array() ), 'message' ) );
		self::check( '… the existing pre-order line now shows the plugin\'s Dutch sale reason (dsb_preorder_unavailable), not WooCommerce\'s generic stock error', in_array( 'dsb_preorder_unavailable', $errors, true ) && str_contains( $texts, 'in de sale staat' ) && ! in_array( 'woocommerce_rest_product_out_of_stock', $errors, true ), wp_json_encode( $cart['body']['errors'] ?? null ) );
		$checkout = $holder->request( 'POST', '/checkout', self::address() );
		self::check( '… and that cart cannot be checked out', $checkout['code'] >= 400 && str_contains( $checkout['raw'], 'dsb_preorder_unavailable' ), self::brief( $checkout ) );

		// The sale ends (its end date passes).
		$variation = wc_get_product( $v40 );
		$variation->set_date_on_sale_to( time() - MINUTE_IN_SECONDS );
		$variation->save();
		self::fresh();
		$response = ( new DSB_Check_Client() )->add( $v40 );
		self::check( 'After the sale ended, 40 is a pre-order again', 201 === $response['code'], self::brief( $response ) );
		$variation = wc_get_product( $v40 );
		self::check( '… because the setting was never touched (size switch still "yes")', 'yes' === $variation->get_meta( DSB_SM_Preorders::META_ENABLED, true, 'edit' ) && 'yes' === get_post_meta( $lp, DSB_SM_Preorders::META_ENABLED, true ) );

		// Clean up: no sale price on 40.
		$variation->set_sale_price( '' );
		$variation->set_date_on_sale_from( null );
		$variation->set_date_on_sale_to( null );
		$variation->save();
		self::fresh();
	}

	private static function backorders(): void {
		$lp  = (int) self::$ids['lp'];
		$v42 = self::var_id( 'lp', '42' );
		$v44 = self::var_id( 'lp', '44' );

		foreach ( array( $v42, $v44 ) as $id ) {
			$variation = wc_get_product( $id );
			$variation->set_backorders( 'yes' );
			$variation->save();
		}
		self::fresh();

		$response = ( new DSB_Check_Client() )->add( $v42 );
		self::check( 'Backorders "yes" on sold-out 42 (size switch off): still refused', 400 === $response['code'] && 'dsb_preorder_unavailable' === self::code( $response ), self::brief( $response ) );
		self::check( '… WooCommerce itself is told backorders are not allowed', false === wc_get_product( $v42 )->backorders_allowed() );
		$row = self::size( self::product( $lp )['dsb'], '42' );
		self::check( '… extension: 42 sold_out, blocked: disabled', 'sold_out' === ( $row['status'] ?? '' ) && 'disabled' === ( $row['blocked'] ?? '' ), wp_json_encode( $row ) );

		$response = ( new DSB_Check_Client() )->add( $v44, 3 );
		self::check( 'Backorders "yes" on in-stock 44 (2 left): ordering 3 is refused, no negative stock', $response['code'] >= 400, self::brief( $response ) );

		foreach ( array( $v42, $v44 ) as $id ) {
			$variation = wc_get_product( $id );
			$variation->set_backorders( 'no' );
			$variation->save();
		}
		self::fresh();
	}

	private static function classic_cart(): void {
		$lp  = (int) self::$ids['lp'];
		$v40 = self::var_id( 'lp', '40' );
		$v42 = self::var_id( 'lp', '42' );

		wc_load_cart();
		WC()->cart->empty_cart();
		wc_clear_notices();

		$added   = WC()->cart->add_to_cart( $lp, 1, $v42, array( 'attribute_pa_maat' => '42' ) );
		$notices = wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
		self::check( 'Classic add-to-cart refuses sold-out 42 with the Dutch message', false === $added && $notices && str_contains( (string) $notices[0], 'is uitverkocht en kan niet meer besteld worden' ), wp_json_encode( $notices ) );
		wc_clear_notices();

		$key  = WC()->cart->add_to_cart( $lp, 1, $v40, array( 'attribute_pa_maat' => '40' ) );
		$line = $key ? WC()->cart->get_cart_item( $key ) : array();
		self::check( 'Classic add-to-cart makes eligible 40 a pre-order line', (bool) $key && ! empty( $line[ DSB_SM_Preorders::CART_KEY ] ), wp_json_encode( $line[ DSB_SM_Preorders::CART_KEY ] ?? null ) );

		$data = apply_filters( 'woocommerce_get_item_data', array(), $line );
		self::check( 'Classic cart shows "Pre-order: Ja" under the line', in_array( 'Pre-order', array_column( $data, 'key' ), true ) );

		// The owner switches size 40 off while the line sits in the cart; the next request reloads it.
		WC()->cart->calculate_totals(); // Writes the cart to the session.
		self::meta( $v40, array( DSB_SM_Preorders::META_ENABLED => 'no' ) );
		( new WC_Cart_Session( WC()->cart ) )->get_cart_from_session(); // As the next request would: fresh product objects.
		wc_clear_notices();
		self::check( '… the line stays in the cart after the switch went off (nothing removed silently)', (bool) WC()->cart->get_cart_item( $key ) );

		do_action( 'woocommerce_check_cart_items' );
		$notices = array_map( 'strval', wp_list_pluck( wc_get_notices( 'error' ), 'notice' ) );
		self::check(
			'Classic cart check names the reason in Dutch (no longer a pre-order)',
			(bool) array_filter( $notices, static fn( $n ) => str_contains( $n, 'kan niet meer als pre-order besteld worden' ) ),
			wp_json_encode( $notices )
		);
		wc_clear_notices();

		$orders = static fn(): int => count( wc_get_orders( array( 'limit' => -1, 'return' => 'ids', 'status' => array_keys( wc_get_order_statuses() ) ) ) );
		$before = $orders();
		$result = WC()->checkout()->create_order(
			array(
				'payment_method'     => 'bacs',
				'billing_email'      => 'test@example.com',
				'billing_first_name' => 'Test',
				'billing_last_name'  => 'Klant',
				'billing_country'    => 'NL',
			)
		);
		self::check(
			'… and the order-line guard refuses to create the order (classic checkout)',
			is_wp_error( $result ) && str_contains( $result->get_error_message(), 'kan niet meer als pre-order' ) && $orders() === $before,
			is_wp_error( $result ) ? $result->get_error_message() : 'order ' . wp_json_encode( $result )
		);

		self::meta( $v40, array( DSB_SM_Preorders::META_ENABLED => 'yes' ) );
		WC()->cart->empty_cart();
		wc_clear_notices();
	}

	private static function visibility(): void {
		$cap  = (int) self::$ids['cap'];
		$list = static function (): array {
			$response = wp_remote_get( rest_url( 'wc/store/v1/products?per_page=100' ), array( 'timeout' => 60 ) );
			return array_map( 'intval', array_column( (array) json_decode( (string) wp_remote_retrieve_body( $response ), true ), 'id' ) );
		};
		self::check( 'Sold-out cap without pre-order is hidden from the product list (hide out of stock = yes)', ! in_array( $cap, $list(), true ) );

		self::meta(
			$cap,
			array(
				DSB_SM_Preorders::META_ENABLED => 'yes',
				DSB_SM_Preorders::META_MIN     => '5',
				DSB_SM_Preorders::META_MAX     => '8',
			)
		);
		self::check( 'With pre-order on and a lead time it is listed again', in_array( $cap, $list(), true ) );
		$data = self::product( $cap );
		self::check( '… extension: status preorder, lead_time 5–8, variations []', 'preorder' === ( $data['dsb']['status'] ?? '' ) && array( 'min' => 5, 'max' => 8 ) === ( $data['dsb']['lead_time'] ?? null ) && array() === ( $data['dsb']['variations'] ?? null ), wp_json_encode( $data['dsb'] ) );
		$response = ( new DSB_Check_Client() )->add( $cap );
		$line     = DSB_Check_Client::line( (array) $response['body'], $cap );
		self::check( '… and it adds as a pre-order (simple product)', 201 === $response['code'] && true === ( $line['extensions']['dsb']['preorder'] ?? null ), self::brief( $response ) );

		self::meta( $cap, array( DSB_SM_Preorders::META_ENABLED => 'no' ) );
		self::check( 'Pre-order off again: hidden again', ! in_array( $cap, $list(), true ) );
	}

	/** Billing/shipping for a Dutch test customer and bank transfer. */
	private static function address(): array {
		$address = array(
			'first_name' => 'Test',
			'last_name'  => 'Klant',
			'address_1'  => 'Damrak 1',
			'city'       => 'Amsterdam',
			'postcode'   => '1012 LG',
			'country'    => 'NL',
			'phone'      => '0612345678',
		);
		return array(
			'billing_address'  => $address + array( 'email' => 'test@example.com' ),
			'shipping_address' => $address,
			'payment_method'   => 'bacs',
		);
	}

	private static function checkout(): void {
		$v39 = self::var_id( 'lp', '39' );
		$v40 = self::var_id( 'lp', '40' );

		$client = new DSB_Check_Client();
		$client->add( $v39 );
		$client->add( $v40 );
		$response = $client->request( 'POST', '/checkout', self::address() );
		$order_id = (int) ( $response['body']['order_id'] ?? 0 );
		self::check( 'Store API checkout with bank transfer creates an order (stock line + pre-order line)', 200 === $response['code'] && $order_id > 0, self::brief( $response ) );
		if ( ! $order_id ) {
			return;
		}
		self::fresh();
		$order = wc_get_order( $order_id );

		$pre   = null;
		$stock = null;
		foreach ( $order->get_items() as $item ) {
			if ( (int) $item->get_variation_id() === $v40 ) {
				$pre = $item;
			} elseif ( (int) $item->get_variation_id() === $v39 ) {
				$stock = $item;
			}
		}
		self::check(
			'Pre-order line meta: _dsb_preorder=yes, min 7, max 10, "Pre-order: Ja", "Verwachte levertijd: 7–10 werkdagen"',
			$pre && 'yes' === $pre->get_meta( '_dsb_preorder' ) && 7 === (int) $pre->get_meta( '_dsb_preorder_min' ) && 10 === (int) $pre->get_meta( '_dsb_preorder_max' ) && 'Ja' === $pre->get_meta( 'Pre-order' ) && '7–10 werkdagen' === $pre->get_meta( 'Verwachte levertijd' ),
			$pre ? wp_json_encode( wp_list_pluck( $pre->get_meta_data(), 'value', 'key' ) ) : 'no pre-order line'
		);
		self::check( 'The stock line has no pre-order meta', $stock && '' === (string) $stock->get_meta( '_dsb_preorder' ) );
		self::check(
			'Order flags: _dsb_has_preorder=yes, _dsb_mixed=yes, _dsb_preorder_policy=unset',
			'yes' === $order->get_meta( '_dsb_has_preorder' ) && 'yes' === $order->get_meta( '_dsb_mixed' ) && 'unset' === $order->get_meta( '_dsb_preorder_policy' ),
			wp_json_encode( array( $order->get_meta( '_dsb_has_preorder' ), $order->get_meta( '_dsb_mixed' ), $order->get_meta( '_dsb_preorder_policy' ) ) )
		);

		$p39 = wc_get_product( $v39 );
		$p40 = wc_get_product( $v40 );
		self::check( 'Stock: 39 went 1 → 0 (bank transfer puts the order on hold and WooCommerce reduces stock)', 0 === (int) $p39->get_stock_quantity() && $stock && 1 === (int) $stock->get_meta( '_reduced_stock' ), 'status ' . $order->get_status() . ', 39 stock ' . $p39->get_stock_quantity() );
		self::check( 'Stock: pre-order size 40 stays at 0 (never negative) and its line has no _reduced_stock', 0 === (int) $p40->get_stock_quantity() && $pre && '' === (string) $pre->get_meta( '_reduced_stock' ), '40 stock ' . $p40->get_stock_quantity() );

		$notes = wp_list_pluck( wc_get_order_notes( array( 'order_id' => $order_id ) ), 'content' );
		$joint = implode( "\n", $notes );
		self::check( 'Order note lists the pre-order with its lead time and says stock was not changed', str_contains( $joint, 'Pre-order:' ) && str_contains( $joint, '7–10 werkdagen' ) && str_contains( $joint, 'De voorraad is voor deze regels niet aangepast' ), $joint );
		self::check( 'No stock note for the pre-order SKU (LP-WW-GREY-40)', ! str_contains( $joint, 'LP-WW-GREY-40' ) && str_contains( $joint, 'LP-WW-GREY-39' ), $joint );

		// Admin: list column and meta box.
		$columns = apply_filters( 'manage_woocommerce_page_wc-orders_columns', array( 'order_number' => 'Order', 'order_status' => 'Status', 'order_total' => 'Total' ) );
		$keys    = array_keys( $columns );
		ob_start();
		do_action( 'manage_woocommerce_page_wc-orders_custom_column', 'dsb_preorder', $order );
		$badge = (string) ob_get_clean();
		self::check( 'Orders list: a "Pre-order" column after Status with a badge for this order', array_search( 'dsb_preorder', $keys, true ) === array_search( 'order_status', $keys, true ) + 1 && str_contains( $badge, 'Pre-order' ), $badge );
		ob_start();
		DSB_SM_Preorders::render_order_meta_box( $order );
		$box = (string) ob_get_clean();
		self::check( 'Order screen box names the line and the lead time', str_contains( $box, 'Verwachte levertijd:' ) && str_contains( $box, '7–10 werkdagen' ) && str_contains( $box, 'niet verlaagd' ), $box );

		// E-mails: customer (on hold) and admin (new order), captured instead of sent.
		$mails   = array();
		$capture = static function ( $short, $atts ) use ( &$mails ) {
			$mails[] = $atts;
			return true;
		};
		add_filter( 'pre_wp_mail', $capture, 10, 2 );
		add_filter( 'woocommerce_new_order_email_allows_resend', '__return_true' );
		$emails = WC()->mailer()->get_emails();
		$emails['WC_Email_Customer_On_Hold_Order']->trigger( $order_id );
		$emails['WC_Email_New_Order']->trigger( $order_id );
		remove_filter( 'pre_wp_mail', $capture, 10 );
		$ok = 2 === count( $mails );
		foreach ( $mails as $mail ) {
			$text = html_entity_decode( wp_strip_all_tags( (string) $mail['message'] ), ENT_QUOTES, 'UTF-8' );
			$ok   = $ok && str_contains( $text, 'verwachte levertijd 7–10 werkdagen' ) && str_contains( $text, 'Deze bestelling bevat een pre-order.' );
		}
		self::check( 'Customer and admin e-mails both state the pre-order and its lead time', $ok, count( $mails ) . ' mails' );

		// Back to the seeded stock for the next sections.
		$p39->set_stock_quantity( 1 );
		$p39->save();
		self::fresh();
	}

	private static function no_cost_leak(): void {
		$af1 = (int) self::$ids['af1'];
		self::meta(
			$af1,
			array(
				DSB_SM_Preorders::META_COST  => '90',
				DSB_SM_Preorders::META_FLOOR => '100',
			)
		);
		$client = new DSB_Check_Client();
		$client->add( self::var_id( 'af1', '40' ) );
		$raws = array(
			self::product( $af1 )['raw'],
			(string) wp_remote_retrieve_body( wp_remote_get( rest_url( 'wc/store/v1/products?per_page=100' ), array( 'timeout' => 60 ) ) ),
			$client->request( 'GET', '/cart' )['raw'],
		);
		$leak = array();
		foreach ( $raws as $raw ) {
			foreach ( array( '_dsb_cost_price', '_dsb_min_price', 'cost_price', 'min_price', '"cost"', 'margin', '_wc_cog_cost' ) as $needle ) {
				if ( str_contains( $raw, $needle ) ) {
					$leak[] = $needle;
				}
			}
		}
		self::check( 'Product, product list and cart responses contain no cost, minimum price or margin', ! $leak, implode( ', ', array_unique( $leak ) ) );
		self::meta(
			$af1,
			array(
				DSB_SM_Preorders::META_COST  => null,
				DSB_SM_Preorders::META_FLOOR => null,
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Sale Manager                                                         */
	/* ------------------------------------------------------------------ */

	private static function campaign_brand(): void {
		global $wpdb;
		$af1    = (int) self::$ids['af1'];
		$dunk   = (int) self::$ids['dunk'];
		$af1_41 = self::var_id( 'af1', '41' );
		$af1_42 = self::var_id( 'af1', '42' );

		// AF1 41 (sold out) is a pre-order before the campaign.
		self::meta(
			$af1,
			array(
				DSB_SM_Preorders::META_ENABLED => 'yes',
				DSB_SM_Preorders::META_MIN     => '7',
				DSB_SM_Preorders::META_MAX     => '10',
			)
		);
		self::meta( $af1_41, array( DSB_SM_Preorders::META_ENABLED => 'yes' ) );
		self::check( 'Before the campaign AF1 41 is a pre-order', 'preorder' === ( self::size( self::product( $af1 )['dsb'], '41' )['status'] ?? '' ) );

		$id = DSB_SM_Sales::save(
			array(
				'name'           => 'Test Nike -20%',
				'discount_type'  => 'percent',
				'discount_value' => '20',
				'scope_type'     => 'brands',
				'brands'         => array( 'nike' ),
				'priority'       => 10,
			)
		);
		self::check( 'Campaign saved as a draft', is_int( $id ) && 'draft' === DSB_SM_Sales::get( $id )->status, is_wp_error( $id ) ? $id->get_error_message() : '' );
		if ( ! is_int( $id ) ) {
			return;
		}

		$preview = DSB_SM_Sales::preview( DSB_SM_Sales::get( $id ) );
		$s       = $preview['summary'];
		self::check(
			'Preview: 2 products, 7 sizes, 7 price changes, nothing below a floor, 7 without cost price',
			2 === $s['products'] && 7 === $s['variations'] && 7 === $s['change'] && 0 === $s['below_floor'] && 7 === $s['no_cost'],
			wp_json_encode( $s )
		);
		self::check( 'Preview warns that the sale blocks 1 pre-order size (AF1 41)', 1 === $s['preorder'], wp_json_encode( $s ) );
		$af1_rows = array_filter( $preview['rows'], static fn( $r ) => (int) $r['product_id'] === $af1 );
		self::check( 'Preview rows show 119,95 → 95,96 for AF1', $af1_rows && ! array_filter( $af1_rows, static fn( $r ) => abs( (float) $r['new'] - 95.96 ) > 0.001 ), wp_json_encode( array_values( array_map( static fn( $r ) => array( $r['regular'] ?? null, $r['new'] ?? null ), $af1_rows ) ) ) );
		self::check( 'Nothing changed by the preview (AF1 still 119,95, no sale price)', '' === wc_get_product( $af1_42 )->get_sale_price( 'edit' ) );

		$result = DSB_SM_Sales::start( $id );
		self::fresh();
		self::check( 'Campaign starts', true === $result && 'active' === DSB_SM_Sales::get( $id )->status, is_wp_error( $result ) ? $result->get_error_message() : '' );

		$prices = array();
		foreach ( array( $af1, $dunk ) as $pid ) {
			foreach ( wc_get_product( $pid )->get_children() as $child ) {
				$prices[ $child ] = (string) wc_get_product( $child )->get_sale_price( 'edit' );
			}
		}
		$want = array();
		foreach ( wc_get_product( $af1 )->get_children() as $child ) {
			$want[ $child ] = '95.96';
		}
		foreach ( wc_get_product( $dunk )->get_children() as $child ) {
			$want[ $child ] = '87.96';
		}
		self::check( 'Real WooCommerce sale prices written: AF1 95,96 and Dunk 87,96 on every size', $want === $prices, wp_json_encode( $prices ) );

		$data = self::product( $af1 );
		self::check(
			'Store API shows the same price (9596 vs regular 11995) and the campaign',
			'9596' === ( $data['product']['prices']['price'] ?? '' ) && '11995' === ( $data['product']['prices']['regular_price'] ?? '' ) && 'Test Nike -20%' === ( $data['dsb']['campaign']['name'] ?? '' ),
			wp_json_encode( array( $data['product']['prices'] ?? null, $data['dsb']['campaign'] ?? null ) )
		);
		self::check( 'reference_price during the campaign = lowest of the 30 days before it (11995)', 11995 === ( $data['dsb']['reference_price'] ?? null ), wp_json_encode( $data['dsb']['reference_price'] ?? null ) );
		self::check( 'During the campaign AF1 41 is blocked: sale', 'sale' === ( self::size( $data['dsb'], '41' )['blocked'] ?? '' ) );
		$response = ( new DSB_Check_Client() )->add( $af1_41 );
		self::check( '… and cannot be pre-ordered', 400 === $response['code'] && 'dsb_preorder_unavailable' === self::code( $response ), self::brief( $response ) );

		$client = new DSB_Check_Client();
		$client->add( self::var_id( 'af1', '40' ) );
		$response = $client->request( 'POST', '/checkout', self::address() );
		$order    = wc_get_order( (int) ( $response['body']['order_id'] ?? 0 ) );
		self::check( 'An order during the campaign is charged the campaign price (95,96)', $order && abs( (float) $order->get_total() - 95.96 ) < 0.001, $order ? (string) $order->get_total() : self::brief( $response ) );
		$p = wc_get_product( self::var_id( 'af1', '40' ) );
		$p->set_stock_quantity( 5 );
		$p->save();

		// Someone edits a price by hand during the campaign.
		$edited = wc_get_product( $af1_42 );
		$edited->set_sale_price( '99.00' );
		$edited->save();

		$result = DSB_SM_Sales::stop( $id );
		self::fresh();
		self::check( 'Campaign stops', true === $result && 'ended' === DSB_SM_Sales::get( $id )->status );

		$restored = true;
		foreach ( array( $af1, $dunk ) as $pid ) {
			foreach ( wc_get_product( $pid )->get_children() as $child ) {
				if ( $child === $af1_42 ) {
					continue;
				}
				$v        = wc_get_product( $child );
				$restored = $restored && '' === (string) $v->get_sale_price( 'edit' ) && (float) $v->get_price( 'edit' ) === (float) $v->get_regular_price( 'edit' );
			}
		}
		self::check( 'Stop restores every untouched size to its regular price', $restored );
		self::check( 'The hand-edited price (99,00 on AF1 42) is left alone', '99.00' === (string) wc_get_product( $af1_42 )->get_sale_price( 'edit' ) );
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}dsb_campaign_items WHERE campaign_id = %d AND item_id = %d ORDER BY id DESC LIMIT 1", $id, $af1_42 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::check( '… its campaign row is marked conflict', 'conflict' === $status, (string) $status );
		$logged = array_filter( DSB_SM_Log::recent( 50, 'price' ), static fn( $row ) => (int) $row->object_id === $af1_42 && str_contains( $row->message, 'handmatig aangepast' ) );
		self::check( '… and the conflict is in the change log (type price)', (bool) $logged );
		self::check( 'After the campaign AF1 41 is a pre-order again', 'preorder' === ( self::size( self::product( $af1 )['dsb'], '41' )['status'] ?? '' ) );

		$campaign_log = wp_list_pluck( DSB_SM_Log::recent( 50, 'campaign' ), 'message' );
		self::check( 'Campaign log has created, started and stopped entries', (bool) preg_grep( '/aangemaakt/', $campaign_log ) && (bool) preg_grep( '/gestart voor 7 artikelen/', $campaign_log ) && (bool) preg_grep( '/gestopt, 6 prijzen teruggezet/', $campaign_log ), wp_json_encode( $campaign_log ) );

		$edited = wc_get_product( $af1_42 );
		$edited->set_sale_price( '' );
		$edited->save();
		self::meta( $af1_41, array( DSB_SM_Preorders::META_ENABLED => 'no' ) );
		self::meta( $af1, array( DSB_SM_Preorders::META_ENABLED => 'no' ) );
	}

	private static function campaign_floor(): void {
		$af1  = (int) self::$ids['af1'];
		$dunk = (int) self::$ids['dunk'];
		self::meta( $af1, array( DSB_SM_Preorders::META_FLOOR => '100' ) );

		$id = DSB_SM_Sales::save(
			array(
				'name'           => 'Test AF1 -20% onder minimum',
				'discount_type'  => 'percent',
				'discount_value' => '20',
				'scope_type'     => 'products',
				'products'       => array( $af1 ),
			)
		);
		$s = DSB_SM_Sales::preview( DSB_SM_Sales::get( $id ) )['summary'];
		self::check( 'Minimum price 100 on AF1: preview counts 4 prices below the floor', 4 === $s['below_floor'], wp_json_encode( $s ) );

		$result = DSB_SM_Sales::start( $id );
		self::check( 'Starting without confirmation is blocked', is_wp_error( $result ) && 'dsb_campaign_floor' === $result->get_error_code(), is_wp_error( $result ) ? $result->get_error_message() : 'started' );
		self::check( '… nothing was written', '' === (string) wc_get_product( self::var_id( 'af1', '40' ) )->get_sale_price( 'edit' ) && 'draft' === DSB_SM_Sales::get( $id )->status );

		$manager = get_user_by( 'login', 'dsb_shop_manager' );
		if ( ! $manager ) {
			$manager = get_user_by( 'id', wp_insert_user( array( 'user_login' => 'dsb_shop_manager', 'user_pass' => wp_generate_password(), 'user_email' => 'manager@example.com', 'role' => 'shop_manager' ) ) );
		}
		wp_set_current_user( $manager->ID );
		$result = DSB_SM_Sales::start( $id, true );
		self::check( 'A shop manager (no manage_options) cannot confirm prices below the floor', is_wp_error( $result ) && 'dsb_campaign_floor' === $result->get_error_code() );
		wp_set_current_user( 1 );

		$result = DSB_SM_Sales::start( $id, true );
		self::fresh();
		self::check( 'An administrator who confirms can start it; 95,96 is written below the 100 floor', true === $result && '95.96' === (string) wc_get_product( self::var_id( 'af1', '40' ) )->get_sale_price( 'edit' ), is_wp_error( $result ) ? $result->get_error_message() : '' );
		$confirmed = preg_grep( '/bewust bevestigd/', wp_list_pluck( DSB_SM_Log::recent( 20, 'campaign' ), 'message' ) );
		self::check( '… and the confirmation is logged', (bool) $confirmed );
		DSB_SM_Sales::stop( $id );
		self::fresh();
		self::check( '… stop restores 119,95', '' === (string) wc_get_product( self::var_id( 'af1', '40' ) )->get_sale_price( 'edit' ) );
		self::meta( $af1, array( DSB_SM_Preorders::META_FLOOR => null ) );

		// Cost price + minimum margin.
		self::meta( $dunk, array( DSB_SM_Preorders::META_COST => '90' ) );
		DSB_SM_Sales::update_settings( array( 'min_margin' => 10 ) );
		$floor = DSB_SM_Sales::floor_for( wc_get_product( self::var_id( 'dunk', '37' ) ) );
		self::check( 'Cost 90 + minimum margin 10% gives a floor of 99,00 (cost read from the product for its sizes)', abs( (float) $floor['floor'] - 99.0 ) < 0.001 && 90.0 === (float) $floor['cost'], wp_json_encode( $floor ) );
		$id2 = DSB_SM_Sales::save(
			array(
				'name'           => 'Test Dunk -20% marge',
				'discount_type'  => 'percent',
				'discount_value' => '20',
				'scope_type'     => 'products',
				'products'       => array( $dunk ),
			)
		);
		$s   = DSB_SM_Sales::preview( DSB_SM_Sales::get( $id2 ) )['summary'];
		self::check( 'Preview: 3 Dunk sizes at 87,96 are below that floor', 3 === $s['below_floor'] && 0 === $s['no_cost'], wp_json_encode( $s ) );
		DSB_SM_Sales::delete( $id2 );
		DSB_SM_Sales::update_settings( array( 'min_margin' => 0 ) );
		self::meta( $dunk, array( DSB_SM_Preorders::META_COST => null ) );

		// A foreign cost field is read when ours is empty.
		self::meta( $dunk, array( '_wc_cog_cost' => '80' ) );
		$cost = DSB_SM_Preorders::cost_price( wc_get_product( $dunk ) );
		self::check( 'An existing cost field (_wc_cog_cost) is used read-only when no DSB cost is set', 80.0 === (float) $cost['value'] && '_wc_cog_cost' === $cost['source'], wp_json_encode( $cost ) );
		self::meta( $dunk, array( '_wc_cog_cost' => null ) );
	}

	private static function campaign_scheduled(): void {
		global $wpdb;
		$lp  = (int) self::$ids['lp'];
		$v40 = self::var_id( 'lp', '40' );
		$v39 = self::var_id( 'lp', '39' );
		$tz  = DSB_SM_Sales::timezone();

		$id = DSB_SM_Sales::save(
			array(
				'name'           => 'Test Loro Piana -10% gepland',
				'discount_type'  => 'percent',
				'discount_value' => '10',
				'scope_type'     => 'brands',
				'brands'         => array( 'loro-piana' ),
				'starts_at'      => ( new DateTime( '+10 minutes', $tz ) )->format( 'Y-m-d\TH:i' ),
				'ends_at'        => ( new DateTime( '+1 day', $tz ) )->format( 'Y-m-d\TH:i' ),
			)
		);
		$s = DSB_SM_Sales::preview( DSB_SM_Sales::get( $id ) )['summary'];
		self::check( 'Preview of the Loro Piana campaign flags the pre-order size 40', 1 === $s['preorder'] && 6 === $s['items'], wp_json_encode( $s ) );

		$result = DSB_SM_Sales::schedule( $id );
		$c      = DSB_SM_Sales::get( $id );
		$next   = as_next_scheduled_action( 'dsb_sm_campaign_start', array( $id ), DSB_SM_Sales::GROUP );
		self::check( 'Scheduled: status scheduled, start action queued at the start time', true === $result && 'scheduled' === $c->status && (int) $next === (int) strtotime( $c->starts_at . ' UTC' ), wp_json_encode( array( $next, $c->starts_at ) ) );
		self::check( '… end action queued too, and the reconcile action is recurring', (bool) as_next_scheduled_action( 'dsb_sm_campaign_end', array( $id ), DSB_SM_Sales::GROUP ) && (bool) as_next_scheduled_action( 'dsb_sm_sales_reconcile', array(), DSB_SM_Sales::GROUP ) );
		self::check( 'Nothing changes before the start time', '' === (string) wc_get_product( $v39 )->get_sale_price( 'edit' ) );

		// The clock reaches the start time: move the start (row + queued action) into the past.
		self::shift_clock( $id, 'starts_at', 'dsb_sm_campaign_start' );
		$out = self::run_scheduler();
		self::fresh();
		$expected = (string) DSB_SM_Sales::new_price( 189.95, 'percent', 10 );
		self::check( 'wp action-scheduler run starts it: status active, 39 at ' . $expected, 'active' === DSB_SM_Sales::get( $id )->status && (float) $expected === (float) wc_get_product( $v39 )->get_sale_price( 'edit' ), $out );
		self::check( 'Pre-order 40 is blocked while the sale runs', 'sale' === ( self::size( self::product( $lp )['dsb'], '40' )['blocked'] ?? '' ) );

		// The clock reaches the end time.
		self::shift_clock( $id, 'ends_at', 'dsb_sm_campaign_end' );
		$out = self::run_scheduler();
		self::fresh();
		self::check( 'wp action-scheduler run ends it: status ended, 39 back to 189,95', 'ended' === DSB_SM_Sales::get( $id )->status && '' === (string) wc_get_product( $v39 )->get_sale_price( 'edit' ) && 189.95 === (float) wc_get_product( $v39 )->get_price( 'edit' ), $out );
		$row = self::size( self::product( $lp )['dsb'], '40' );
		self::check( 'After the sale, 40 is a pre-order again without anyone touching it', 'preorder' === ( $row['status'] ?? '' ), wp_json_encode( $row ) );
		self::check( 'The pre-order sizes were never stocked (40 still 0)', 0 === (int) wc_get_product( $v40 )->get_stock_quantity() );
	}

	/** Moves a campaign time and its queued action one minute into the past. */
	private static function shift_clock( int $id, string $column, string $hook ): void {
		global $wpdb;
		$past = gmdate( 'Y-m-d H:i:s', time() - MINUTE_IN_SECONDS );
		$wpdb->update( $wpdb->prefix . 'dsb_campaigns', array( $column => $past ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}actionscheduler_actions SET scheduled_date_gmt = %s, scheduled_date_local = %s WHERE hook = %s AND status = 'pending' AND args = %s",
				$past,
				$past,
				$hook,
				wp_json_encode( array( $id ) )
			)
		);
	}

	private static function run_scheduler(): string {
		$result = WP_CLI::runcommand(
			'action-scheduler run --group=' . DSB_SM_Sales::GROUP,
			array(
				'launch'     => true,
				'return'     => 'all',
				'exit_error' => false,
			)
		);
		return trim( $result->stdout . ' ' . $result->stderr );
	}

	/* ------------------------------------------------------------------ */
	/* Reference price, stats, log                                          */
	/* ------------------------------------------------------------------ */

	private static function reference_price(): void {
		$data = self::product( (int) self::$ids['dior'] );
		self::check(
			'Dior B27 on sale at 159,95 (regular 199,95, 179,95 25 days ago): reference_price 17995',
			17995 === ( $data['dsb']['reference_price'] ?? null ) && '15995' === ( $data['product']['prices']['price'] ?? '' ),
			wp_json_encode( array( $data['dsb']['reference_price'] ?? null, $data['product']['prices'] ?? null ) )
		);
		// array_key_exists, not ??: the null this asserts is exactly what ?? would swallow.
		$lp = self::product( (int) self::$ids['lp'] )['dsb'] ?? array();
		self::check(
			'Not reduced → reference_price null (Loro Piana)',
			is_array( $lp ) && array_key_exists( 'reference_price', $lp ) && null === $lp['reference_price'],
			wp_json_encode( $lp['reference_price'] ?? 'missing' )
		);
	}

	private static function stats(): void {
		self::fresh();
		$s = DSB_SM_Preorders::stats();
		self::check( 'stats(): 1 product (Loro Piana) and 1 size (40) with pre-order, none blocked or missing a lead time', 1 === $s['products'] && 1 === $s['variations'] && 0 === $s['missing_lead_time'] && 0 === $s['blocked_by_sale'], wp_json_encode( $s ) );
		$sales = DSB_SM_Sales::stats();
		self::check( 'Sales stats are real counts (no active or scheduled campaigns left)', 0 === $sales['active'] && 0 === $sales['scheduled'] && isset( $sales['draft'], $sales['paused'] ), wp_json_encode( $sales ) );
	}

	private static function debug_log(): void {
		$log = WP_CONTENT_DIR . '/debug.log';
		$new = '';
		if ( file_exists( $log ) ) {
			$handle = fopen( $log, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			fseek( $handle, self::$log_offset );
			$new = (string) stream_get_contents( $handle );
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$ours = array_filter( explode( "\n", $new ), static fn( $line ) => str_contains( $line, 'dsb-store-manager' ) );
		self::check( 'No PHP notices, warnings or errors from the plugin in debug.log during the run', ! $ours, implode( "\n      ", array_slice( $ours, 0, 5 ) ) );
	}
}

DSB_Commerce_Check::run();
