<?php
/**
 * Pre-orders per product and per size.
 *
 * One rule decides whether a sold-out size can be ordered (see CONTRACT.md →
 * Pre-order eligibility); every gate below asks `evaluate()`:
 *
 *   1. the product has "Pre-orders toestaan voor dit product" on;
 *   2. the size (variation) has "Pre-order toestaan voor deze maat" on;
 *   3. the size is sold out;
 *   4. no sale price is active on it (WooCommerce schedules and campaigns count);
 *   5. it is published and purchasable;
 *   6. a lead time is set (size → product → shop default).
 *
 * Stock: a pre-order never touches stock. A sold-out size stays at its stock
 * level; the order line carries `_dsb_preorder` meta instead. WooCommerce sees
 * a pre-order line as "not stock managed", so it neither reserves, reduces nor
 * (on cancellation) restores stock for it, writes no "0→0" note and sends no
 * out-of-stock e-mail. WooCommerce's own backorder setting is overruled: while
 * this plugin is active a sold-out size is orderable only through the rule
 * above, and no in-stock size can be oversold into negative stock.
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;

final class DSB_SM_Preorders {

	public const META_ENABLED  = '_dsb_preorder_enabled';
	public const META_EXCLUDED = '_dsb_preorder_excluded';
	public const META_MIN      = '_dsb_preorder_min_days';
	public const META_MAX      = '_dsb_preorder_max_days';
	public const META_COST    = '_dsb_cost_price';
	public const META_FLOOR   = '_dsb_min_price';

	/**
	 * Public custom fields, shown in the WooCommerce phone app's "Custom Fields"
	 * section (no leading underscore, so the app lists them). The owner flips
	 * META_MOBILE to "ja" to put a whole shoe on pre-order from the phone; it is
	 * the authoritative product-level switch whenever it holds a clear yes/no,
	 * and otherwise the desktop checkbox (META_ENABLED) decides. META_MOBILE_DAYS
	 * is an optional lead time ("7-14" or "10") entered the same way.
	 */
	public const META_MOBILE      = 'pre-order';
	public const META_MOBILE_DAYS = 'pre-order-dagen';
	public const SEED_OPTION      = 'dsb_sm_preorder_mobile_seeded';
	public const SEED_HOOK        = 'dsb_sm_seed_preorder_mobile';
	public const AS_GROUP         = 'dsb-store-manager';

	/** Cost fields of other plugins, read as a fallback, never written. */
	public const FOREIGN_COST_KEYS = array( '_wc_cog_cost', '_alg_wc_cog_cost', '_purchase_price' );

	public const CART_KEY  = 'dsb_preorder';
	public const ITEM_FLAG = '_dsb_preorder';
	public const ITEM_MIN  = '_dsb_preorder_min';
	public const ITEM_MAX  = '_dsb_preorder_max';

	public const OPTION        = 'dsb_sm_preorder_settings';
	public const VERSION_KEY   = 'dsb_sm_sapi_version';
	public const VISIBLE_IDS   = 'dsb_sm_preorder_visible_ids';
	public const MAX_LEAD_DAYS = 365;

	/** @var array<int, array{enabled:bool, lead:?array, status:string, title:string}> */
	private static array $parent_memo = array();

	/** Product objects handed out for pre-order order lines (see `order_line_product`). */
	private static ?WeakMap $order_line_products = null;

	/**
	 * Product objects of cart lines that carry the pre-order flag (see `sync_cart`).
	 *
	 * WooCommerce checks stock before it lets plugins validate a cart line, so a
	 * pre-order line that stopped being eligible (a sale started, the switch went
	 * off) would only ever get the generic "out of stock" error. For these objects
	 * the stock filters stand aside, and `check_line` — which runs in every path
	 * that can turn the line into an order — refuses it with the actual reason.
	 */
	private static ?WeakMap $preorder_lines = null;

	public static function init(): void {
		// Stock and purchasability.
		add_filter( 'woocommerce_product_is_in_stock', array( self::class, 'filter_is_in_stock' ), 20, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( self::class, 'filter_backorders_allowed' ), 20, 3 );
		add_filter( 'woocommerce_product_backorders_require_notification', array( self::class, 'filter_backorder_notification' ), 20, 2 );
		add_filter( 'woocommerce_get_availability_text', array( self::class, 'filter_availability_text' ), 20, 2 );

		// Cart: the gate, the session sync, validation, quantity limits.
		add_filter( 'woocommerce_add_cart_item_data', array( self::class, 'gate_add_to_cart' ), 99, 4 );
		add_action( 'woocommerce_cart_loaded_from_session', array( self::class, 'sync_cart' ), 20 );
		add_action( 'woocommerce_store_api_validate_cart_item', array( self::class, 'validate_store_api_item' ), 10, 2 );
		add_action( 'woocommerce_check_cart_items', array( self::class, 'validate_classic_cart' ), 20 );
		add_filter( 'woocommerce_update_cart_validation', array( self::class, 'validate_classic_quantity' ), 20, 4 );
		add_filter( 'woocommerce_store_api_cart_item_quantity_validation', array( self::class, 'validate_store_api_quantity' ), 10, 4 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( self::class, 'filter_quantity_maximum' ), 20, 3 );
		add_filter( 'woocommerce_quantity_input_args', array( self::class, 'filter_quantity_input_args' ), 20, 2 );
		add_filter( 'woocommerce_get_item_data', array( self::class, 'cart_item_data' ), 20, 2 );
		add_action( 'woocommerce_before_cart', array( self::class, 'print_mixed_notice' ) );
		add_action( 'woocommerce_before_checkout_form', array( self::class, 'print_mixed_notice' ), 5 );

		// Orders: line meta, order flags, stock left alone, admin and e-mails.
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'create_order_line_item' ), 20, 4 );
		add_action( 'woocommerce_before_order_object_save', array( self::class, 'derive_order_flags' ), 20 );
		add_filter( 'woocommerce_order_item_product', array( self::class, 'order_line_product' ), 20, 2 );
		add_filter( 'woocommerce_product_get_manage_stock', array( self::class, 'filter_manage_stock' ), 999, 2 );
		add_filter( 'woocommerce_product_variation_get_manage_stock', array( self::class, 'filter_manage_stock' ), 999, 2 );
		add_filter( 'woocommerce_order_item_quantity', array( self::class, 'filter_order_item_quantity' ), 20, 3 );
		add_filter( 'woocommerce_prevent_adjust_line_item_product_stock', array( self::class, 'prevent_stock_adjust' ), 20, 2 );
		add_action( 'woocommerce_checkout_order_created', array( self::class, 'note_order' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( self::class, 'note_order' ) );
		add_action( 'woocommerce_email_before_order_table', array( self::class, 'email_block' ), 20, 4 );
		add_filter( 'manage_edit-shop_order_columns', array( self::class, 'order_columns' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( self::class, 'order_column_legacy' ), 20, 2 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( self::class, 'order_columns' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( self::class, 'order_column_hpos' ), 20, 2 );
		add_action( 'add_meta_boxes', array( self::class, 'order_meta_box' ), 30, 2 );

		// Product screen.
		add_filter( 'woocommerce_product_data_tabs', array( self::class, 'product_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( self::class, 'product_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save_product' ), 20 );
		add_action( 'woocommerce_product_after_variable_attributes', array( self::class, 'variation_fields' ), 20, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( self::class, 'save_variation' ), 20, 2 );
		add_action( 'admin_head', array( self::class, 'product_screen_css' ) );

		// Catalogue: a size that can be pre-ordered is not hidden as "out of stock".
		add_filter( 'posts_clauses', array( self::class, 'store_api_visibility' ), 20, 2 );

		// Caches.
		foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_new_product_variation' ) as $hook ) {
			add_action( $hook, array( self::class, 'flush_product' ), 5 );
		}
		foreach ( array( 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock' ) as $hook ) {
			add_action( $hook, array( self::class, 'flush_product' ), 5 );
		}
		foreach ( array( 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status' ) as $hook ) {
			add_action( $hook, array( self::class, 'flush_product' ), 5 );
		}
		add_action( 'woocommerce_delete_product_variation', array( self::class, 'flush_product' ), 5 );
		add_action( 'woocommerce_trash_product_variation', array( self::class, 'flush_product' ), 5 );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'meta_changed' ), 10, 3 );
		}
		add_action( 'dsb_sm_settings_saved', array( self::class, 'settings_saved' ), 10, 1 );

		// Phone app: keep the "pre-order" custom field present on every product so
		// the owner can flip it from the WooCommerce app. Seeds existing products
		// once (in batches) and backfills any newly created product.
		add_action( self::SEED_HOOK, array( self::class, 'run_seed_batch' ), 10, 1 );
		// Schedule on both admin and front-end/REST requests (idempotent and
		// cheap once seeded) so the field appears even if the owner only ever
		// touches the shop through the WooCommerce app, which never hits admin.
		add_action( 'admin_init', array( self::class, 'ensure_mobile_seed' ) );
		add_action( 'init', array( self::class, 'ensure_mobile_seed' ), 99 );
		add_action( 'woocommerce_new_product', array( self::class, 'ensure_mobile_field_on_product' ), 20 );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                             */
	/* ------------------------------------------------------------------ */

	/** Plugin-own pre-order settings (the lead time default lives in Winkelinstellingen). */
	public static function settings(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'max_qty' => isset( $stored['max_qty'] ) ? max( 0, min( 99, (int) $stored['max_qty'] ) ) : 5,
		);
	}

	public static function max_quantity(): int {
		return self::settings()['max_qty'];
	}

	/** The shop default lead time from Winkelinstellingen; null when not set. */
	public static function default_lead(): ?array {
		$c = DSB_SM_Settings::get( 'commerce' );
		return self::normalise_lead( $c['preorder_default_min_days'] ?? 0, $c['preorder_default_max_days'] ?? 0 );
	}

	/** min/max werkdagen → [ 'min' => 7, 'max' => 10 ] or null for "none". */
	public static function normalise_lead( $min, $max ): ?array {
		$min = is_numeric( $min ) ? (int) $min : 0;
		$max = is_numeric( $max ) ? (int) $max : 0;
		if ( $min <= 0 && $max <= 0 ) {
			return null;
		}
		if ( $min <= 0 ) {
			$min = $max;
		}
		if ( $max < $min ) {
			$max = $min;
		}
		return array(
			'min' => min( self::MAX_LEAD_DAYS, $min ),
			'max' => min( self::MAX_LEAD_DAYS, $max ),
		);
	}

	public static function lead_label( ?array $lead ): string {
		return $lead ? dsb_sm_format_lead_time( (int) $lead['min'], (int) $lead['max'] ) : '';
	}

	/* ------------------------------------------------------------------ */
	/* Phone app: the "pre-order" custom field                              */
	/* ------------------------------------------------------------------ */

	/**
	 * The product-level switch as set from the WooCommerce phone app, or null
	 * when the "pre-order" custom field is empty or not a clear yes/no. Dutch
	 * and English spellings are both accepted so the owner can type what they
	 * expect ("ja"/"nee", "yes"/"no", "aan"/"uit", 1/0).
	 */
	public static function mobile_switch( int $id ): ?bool {
		$raw = get_post_meta( $id, self::META_MOBILE, true );
		if ( ! is_scalar( $raw ) ) {
			return null;
		}
		$val = strtolower( trim( (string) $raw ) );
		if ( '' === $val ) {
			return null;
		}
		if ( in_array( $val, array( 'ja', 'yes', 'aan', 'on', '1', 'true', 'waar', 'j', 'y' ), true ) ) {
			return true;
		}
		if ( in_array( $val, array( 'nee', 'no', 'uit', 'off', '0', 'false', 'onwaar', 'n' ), true ) ) {
			return false;
		}
		return null;
	}

	/**
	 * Whether pre-orders are switched on for a product (by id). The phone-app
	 * custom field wins whenever it holds a clear yes/no; otherwise the desktop
	 * checkbox (META_ENABLED) decides.
	 */
	public static function product_switch( int $id ): bool {
		$mobile = self::mobile_switch( $id );
		if ( null !== $mobile ) {
			return $mobile;
		}
		return 'yes' === get_post_meta( $id, self::META_ENABLED, true );
	}

	/** Optional product-level lead time from the phone app ("7-14" or "10"); null when unset or unparsable. */
	public static function mobile_lead( int $id ): ?array {
		$raw = trim( (string) get_post_meta( $id, self::META_MOBILE_DAYS, true ) );
		if ( '' === $raw ) {
			return null;
		}
		if ( preg_match( '/(\d+)\D+(\d+)/', $raw, $m ) ) {
			return self::normalise_lead( $m[1], $m[2] );
		}
		if ( preg_match( '/(\d+)/', $raw, $m ) ) {
			return self::normalise_lead( $m[1], $m[1] );
		}
		return null;
	}

	/* ------------------------------------------------------------------ */
	/* The rule                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Everything the shop needs to know about one sellable item.
	 *
	 * @return array{status:string, eligible:bool, blocked:?string, lead:?array, sold_out:bool, stock:?int}
	 */
	public static function evaluate( WC_Product $product ): array {
		$result = array(
			'status'   => 'in_stock',
			'eligible' => false,
			'blocked'  => null,
			'lead'     => null,
			'sold_out' => false,
			'stock'    => self::visible_stock( $product ),
		);

		if ( ! self::is_sold_out( $product ) ) {
			return $result;
		}

		$result['sold_out'] = true;
		$result['status']   = 'sold_out';
		$result['blocked']  = self::block_reason( $product );

		if ( null === $result['blocked'] ) {
			$result['status']   = 'preorder';
			$result['eligible'] = true;
			$result['lead']     = self::lead_time( $product );
		}
		return $result;
	}

	/** Rule 3: the size has no sellable stock (WooCommerce's backorder status counts as sold out). */
	public static function is_sold_out( WC_Product $product ): bool {
		if ( 'instock' !== $product->get_stock_status() ) {
			return true;
		}
		if ( $product->managing_stock() ) {
			$qty = $product->get_stock_quantity();
			if ( null !== $qty && $qty <= absint( get_option( 'woocommerce_notify_no_stock_amount', 0 ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Why a sold-out item cannot be pre-ordered: rules 1, 2, 4, 5, 6 in that order; null when it can. */
	public static function block_reason( WC_Product $product ): ?string {
		$is_variation = $product->is_type( 'variation' );
		$parent       = $is_variation ? self::parent_data( $product->get_parent_id() ) : null;

		$product_on = $is_variation ? $parent['enabled'] : self::product_switch( $product->get_id() );
		if ( ! $product_on ) {
			return 'disabled';
		}
		// With the product switched on, every sold-out size is offered as a
		// pre-order unless this size is explicitly excluded (opt-out per maat).
		if ( $is_variation && self::variation_excluded( $product ) ) {
			return 'disabled';
		}
		if ( self::sale_blocks( $product ) ) {
			return 'sale';
		}
		if ( ! self::is_orderable( $product, $parent ) ) {
			return 'disabled';
		}
		if ( null === self::lead_time( $product ) ) {
			return 'no_lead_time';
		}
		return null;
	}

	/** Rule 4: a sale price that applies now, or a place in an active campaign. */
	public static function sale_active( WC_Product $product ): bool {
		if ( $product->is_on_sale( 'edit' ) ) {
			return true;
		}
		return class_exists( 'DSB_SM_Sales' ) && DSB_SM_Sales::item_in_active_campaign( $product->get_id() );
	}

	/**
	 * Store policy: a sold-out size that is on sale may still be offered as a
	 * pre-order. Pre-order is opt-in per product and per size, so the owner's
	 * switch is the only control; a sale (native price or campaign) no longer
	 * blocks it, and the pre-order is placed at the sale price. Kept as one
	 * predicate so the rule and every dashboard report stay in step.
	 */
	public static function allow_preorder_on_sale(): bool {
		return true;
	}

	/** Whether a sale is currently a reason a sold-out size cannot be pre-ordered (policy-aware). */
	public static function sale_blocks( WC_Product $product ): bool {
		return ! self::allow_preorder_on_sale() && self::sale_active( $product );
	}

	/** Rule 5: published (parent too) and purchasable at a price. */
	private static function is_orderable( WC_Product $product, ?array $parent ): bool {
		if ( 'publish' !== $product->get_status( 'edit' ) ) {
			return false;
		}
		if ( null !== $parent && 'publish' !== $parent['status'] ) {
			return false;
		}
		if ( '' === (string) $product->get_price( 'edit' ) ) {
			return false;
		}
		return (bool) $product->is_purchasable();
	}

	/** Rule 6: size → product (phone app, then desktop) → shop default. */
	public static function lead_time( WC_Product $product ): ?array {
		$is_variation = $product->is_type( 'variation' );
		// A size's own lead time (only a variation carries one) wins.
		if ( $is_variation ) {
			$size = self::normalise_lead( $product->get_meta( self::META_MIN, true, 'edit' ), $product->get_meta( self::META_MAX, true, 'edit' ) );
			if ( $size ) {
				return $size;
			}
		}
		$pid = $is_variation ? $product->get_parent_id() : $product->get_id();
		// A product-level lead time set from the phone app is authoritative.
		$mobile = self::mobile_lead( $pid );
		if ( $mobile ) {
			return $mobile;
		}
		// Desktop product-level lead time, then the shop default.
		$parent = self::parent_data( $pid );
		if ( $parent['lead'] ) {
			return $parent['lead'];
		}
		return self::default_lead();
	}

	/** Lead time of the product itself (phone app → desktop → shop default), for the product-level API field. */
	public static function product_lead_time( WC_Product $product ): ?array {
		$id     = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$mobile = self::mobile_lead( $id );
		if ( $mobile ) {
			return $mobile;
		}
		$p = self::parent_data( $id );
		return $p['lead'] ? $p['lead'] : self::default_lead();
	}

	public static function product_enabled( WC_Product $product ): bool {
		$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		return self::parent_data( $id )['enabled'];
	}

	/**
	 * A size is pre-orderable by default once its product is switched on; only an
	 * explicit opt-out excludes it. The pre-opt-out per-size flag is ignored on
	 * purpose, so enabling a product offers every sold-out size without a second
	 * click per maat.
	 */
	public static function variation_excluded( WC_Product $variation ): bool {
		return 'yes' === $variation->get_meta( self::META_EXCLUDED, true, 'edit' );
	}

	/** Product-level flags read from post meta, memoised per request. */
	private static function parent_data( int $id ): array {
		if ( ! isset( self::$parent_memo[ $id ] ) ) {
			self::$parent_memo[ $id ] = array(
				'enabled' => self::product_switch( $id ),
				'lead'    => self::normalise_lead( get_post_meta( $id, self::META_MIN, true ), get_post_meta( $id, self::META_MAX, true ) ),
				'status'  => (string) get_post_status( $id ),
				'title'   => (string) get_the_title( $id ),
			);
		}
		return self::$parent_memo[ $id ];
	}

	/** Stock to show: only when managed and at or below 5, never negative. */
	public static function visible_stock( WC_Product $product ): ?int {
		if ( ! $product->managing_stock() ) {
			return null;
		}
		$qty = $product->get_stock_quantity();
		if ( null === $qty ) {
			return null;
		}
		$qty = (int) $qty;
		return $qty <= 5 ? max( 0, $qty ) : null;
	}

	/* ------------------------------------------------------------------ */
	/* Sizes                                                                */
	/* ------------------------------------------------------------------ */

	/** The size a variation stands for: its size attribute's term name, "Maat: 42" → "42". */
	public static function size_of( WC_Product $variation ): string {
		$attributes = $variation->get_attributes();
		if ( ! is_array( $attributes ) || ! $attributes ) {
			return '';
		}
		$key = '';
		foreach ( array_keys( $attributes ) as $name ) {
			if ( preg_match( '/maat|maten|size|grootte/i', (string) $name ) ) {
				$key = (string) $name;
				break;
			}
		}
		if ( '' === $key ) {
			$key = (string) array_key_first( $attributes );
		}
		$value = (string) $attributes[ $key ];
		if ( '' === $value ) {
			return '';
		}
		if ( taxonomy_exists( $key ) ) {
			$term = get_term_by( 'slug', $value, $key );
			if ( $term && ! is_wp_error( $term ) ) {
				$value = $term->name;
			}
		}
		return self::normalise_size( $value );
	}

	public static function normalise_size( string $value ): string {
		$value = trim( wp_strip_all_tags( $value ) );
		if ( str_contains( $value, ':' ) ) {
			$value = trim( substr( $value, strrpos( $value, ':' ) + 1 ) );
		}
		$value = (string) preg_replace( '/^(maat|size|eu|grootte)\s+/i', '', $value );
		return trim( $value );
	}

	/** Sort key: 36 < 36.5 < 37 … letters XS < S < … after numbers, the rest last. */
	public static function size_rank( string $size ): float {
		$clean = str_replace( ',', '.', $size );
		if ( preg_match( '/^(\d+(?:\.\d+)?)(?:\s+(\d)\/(\d))?/', $clean, $m ) ) {
			$rank = (float) $m[1];
			if ( ! empty( $m[2] ) && ! empty( $m[3] ) ) {
				$rank += (int) $m[2] / max( 1, (int) $m[3] );
			}
			return $rank;
		}
		$letters = array( 'XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '3XL', '4XL' );
		$i       = array_search( strtoupper( trim( $size ) ), $letters, true );
		return false === $i ? 10000.0 : 5000.0 + (float) $i;
	}

	/* ------------------------------------------------------------------ */
	/* Per-product summary (cached), shared by the Store API and the filters */
	/* ------------------------------------------------------------------ */

	public static function cache_version(): string {
		$v = get_option( self::VERSION_KEY );
		if ( ! $v ) {
			$v = (string) time();
			update_option( self::VERSION_KEY, $v, true );
		}
		// Fold in the plugin version so a code release (which can change
		// eligibility logic) invalidates the per-product pre-order cache on its
		// own, without waiting for a settings save or the transient's TTL.
		$code = defined( 'DSB_SM_VERSION' ) ? DSB_SM_VERSION : '';
		return $code . ':' . (string) $v;
	}

	/** Invalidates every cached summary at once (campaigns, shop defaults). */
	public static function bump_version(): void {
		update_option( self::VERSION_KEY, (string) microtime( true ), true );
		delete_transient( self::VISIBLE_IDS );
		self::$parent_memo = array();
	}

	/**
	 * @return array{preorders:bool, lead_time:?array, status:string, variations:array<int, array>}
	 */
	public static function summary( WC_Product $product ): array {
		$key    = 'dsb_sm_po_' . $product->get_id();
		$cached = get_transient( $key );
		if ( is_array( $cached ) && ( $cached['v'] ?? '' ) === self::cache_version() && isset( $cached['data'] ) ) {
			return $cached['data'];
		}
		$built = self::build_summary( $product );
		set_transient( $key, array( 'v' => self::cache_version(), 'data' => $built['data'] ), $built['ttl'] );
		return $built['data'];
	}

	/** @return array{data:array, ttl:int} */
	private static function build_summary( WC_Product $product ): array {
		$now      = time();
		$boundary = $now + HOUR_IN_SECONDS;
		$track    = static function ( WC_Product $p ) use ( &$boundary, $now ) {
			foreach ( array( $p->get_date_on_sale_from( 'edit' ), $p->get_date_on_sale_to( 'edit' ) ) as $date ) {
				if ( $date && $date->getTimestamp() > $now ) {
					$boundary = min( $boundary, $date->getTimestamp() + 1 );
				}
			}
		};

		$enabled = self::product_enabled( $product );
		$rows    = array();
		$orderable_prices = array();

		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation || ! $variation->is_type( 'variation' ) || 'publish' !== $variation->get_status( 'edit' ) ) {
					continue;
				}
				$track( $variation );
				$eval   = self::evaluate( $variation );
				$rows[] = array(
					'id'        => $variation->get_id(),
					'size'      => self::size_of( $variation ),
					'status'    => $eval['status'],
					'stock'     => $eval['stock'],
					'lead_time' => 'preorder' === $eval['status'] ? $eval['lead'] : null,
					'blocked'   => 'sold_out' === $eval['status'] ? $eval['blocked'] : null,
				);
				// Keep the display price of every size a customer can actually buy
				// (in stock or pre-order). When every size is sold out, WooCommerce
				// leaves the variable parent's price at 0, so the storefront needs
				// this to price a pre-order product instead of hiding it.
				if ( in_array( $eval['status'], array( 'in_stock', 'preorder' ), true ) ) {
					$disp = wc_get_price_to_display( $variation );
					if ( is_numeric( $disp ) && (float) $disp > 0 ) {
						$orderable_prices[] = (float) $disp;
					}
				}
			}
			usort(
				$rows,
				static fn( $a, $b ) => array( self::size_rank( $a['size'] ), $a['id'] ) <=> array( self::size_rank( $b['size'] ), $b['id'] )
			);
			$statuses = array_column( $rows, 'status' );
			$status   = in_array( 'in_stock', $statuses, true ) ? 'in_stock' : ( in_array( 'preorder', $statuses, true ) ? 'preorder' : 'sold_out' );
		} else {
			$track( $product );
			$status = self::evaluate( $product )['status'];
		}

		// Minor units (cents), matching the Store API's price fields, so the
		// storefront can format it with the product's currency_minor_unit.
		$price = $orderable_prices
			? (int) round( min( $orderable_prices ) * ( 10 ** wc_get_price_decimals() ) )
			: null;

		return array(
			'data' => array(
				'preorders'  => $enabled,
				'lead_time'  => $enabled ? self::product_lead_time( $product ) : null,
				'status'     => $status,
				'price'      => $price,
				'variations' => $rows,
			),
			'ttl'  => max( 60, min( HOUR_IN_SECONDS, $boundary - $now ) ),
		);
	}

	public static function flush_product( $product_or_id ): void {
		$id = $product_or_id instanceof WC_Product ? $product_or_id->get_id() : (int) $product_or_id;
		if ( $id <= 0 ) {
			return;
		}
		delete_transient( 'dsb_sm_po_' . $id );
		$parent = (int) wp_get_post_parent_id( $id );
		if ( $parent > 0 ) {
			delete_transient( 'dsb_sm_po_' . $parent );
			unset( self::$parent_memo[ $parent ] );
		}
		unset( self::$parent_memo[ $id ] );
		delete_transient( self::VISIBLE_IDS );
	}

	/** Our own meta keys change → drop the caches of that product (and its parent). */
	public static function meta_changed( $meta_id, $object_id, $meta_key ): void {
		if ( in_array( $meta_key, array( self::META_ENABLED, self::META_EXCLUDED, self::META_MIN, self::META_MAX, self::META_MOBILE, self::META_MOBILE_DAYS, '_sale_price', '_price', '_stock', '_stock_status' ), true ) ) {
			self::flush_product( (int) $object_id );
		}
	}

	public static function settings_saved( $area ): void {
		if ( in_array( $area, array( 'commerce', 'copy' ), true ) ) {
			self::bump_version();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Phone app: seed the "pre-order" custom field                         */
	/* ------------------------------------------------------------------ */

	/** Schedule the one-time seed (in admin) once Action Scheduler is available. */
	public static function ensure_mobile_seed(): void {
		if ( get_option( self::SEED_OPTION ) ) {
			return;
		}
		if ( ! function_exists( 'as_schedule_single_action' ) || ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}
		if ( as_has_scheduled_action( self::SEED_HOOK, null, self::AS_GROUP ) ) {
			return;
		}
		as_schedule_single_action( time() + MINUTE_IN_SECONDS, self::SEED_HOOK, array( 0 ), self::AS_GROUP );
	}

	/**
	 * Fill the phone-app "pre-order" custom field on every product that lacks it,
	 * mirroring the current desktop switch, in batches of 100. Runs once (guarded
	 * by SEED_OPTION) so the field is present to flip in the WooCommerce app.
	 *
	 * @param int $offset Where this batch starts.
	 */
	public static function run_seed_batch( $offset = 0 ): void {
		$offset = max( 0, (int) $offset );
		$batch  = 100;
		$ids    = get_posts(
			array(
				'post_type'        => 'product',
				'post_status'      => 'any',
				'posts_per_page'   => $batch,
				'offset'           => $offset,
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		foreach ( $ids as $id ) {
			self::ensure_mobile_field_on_product( (int) $id );
		}
		if ( count( $ids ) >= $batch && function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + 30, self::SEED_HOOK, array( $offset + $batch ), self::AS_GROUP );
		} else {
			update_option( self::SEED_OPTION, 1, false );
		}
	}

	/**
	 * Add the "pre-order" custom field to a product when it has none yet,
	 * reflecting the current desktop switch. Never overwrites an owner's value.
	 *
	 * @param int $product_id Product id.
	 */
	public static function ensure_mobile_field_on_product( $product_id ): void {
		$id = (int) $product_id;
		if ( $id <= 0 || 'product' !== get_post_type( $id ) ) {
			return;
		}
		$existing = get_post_meta( $id, self::META_MOBILE, true );
		if ( '' === $existing || null === $existing ) {
			$on = 'yes' === get_post_meta( $id, self::META_ENABLED, true );
			update_post_meta( $id, self::META_MOBILE, $on ? 'ja' : 'nee' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Stock filters                                                        */
	/* ------------------------------------------------------------------ */

	public static function filter_is_in_stock( $in_stock, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $in_stock;
		}
		$type = $product->get_type();
		if ( 'variable' === $type ) {
			if ( 'instock' === $product->get_stock_status( 'edit' ) ) {
				return $in_stock;
			}
			// All sizes sold out, or some only "on backorder": orderable if a size is in stock or pre-orderable.
			return 'sold_out' !== self::summary( $product )['status'];
		}
		if ( 'simple' !== $type && 'variation' !== $type ) {
			return $in_stock;
		}
		if ( ! self::is_sold_out( $product ) ) {
			return $in_stock;
		}
		if ( self::is_preorder_line( $product ) ) {
			return true; // check_line decides, with a Dutch reason (see $preorder_lines).
		}
		return self::evaluate( $product )['eligible'];
	}

	/** WooCommerce backorders never open a size on their own: only an eligible pre-order may go below stock. */
	public static function filter_backorders_allowed( $allowed, $product_id = 0, $product = null ) {
		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( $product_id );
		}
		if ( ! $product instanceof WC_Product || ! in_array( $product->get_type(), array( 'simple', 'variation' ), true ) ) {
			return $allowed;
		}
		if ( ! self::is_sold_out( $product ) ) {
			return false;
		}
		if ( self::is_preorder_line( $product ) ) {
			return true; // check_line decides, with a Dutch reason (see $preorder_lines).
		}
		return self::evaluate( $product )['eligible'];
	}

	/** Whether this object is the product of a cart line that carries the pre-order flag. */
	private static function is_preorder_line( WC_Product $product ): bool {
		return null !== self::$preorder_lines && isset( self::$preorder_lines[ $product ] );
	}

	/** No "Backordered" line meta or "Available on backorder" text: our own pre-order data says it. */
	public static function filter_backorder_notification( $notify, $product ) {
		if ( $product instanceof WC_Product && in_array( $product->get_type(), array( 'simple', 'variation' ), true ) && self::is_sold_out( $product ) ) {
			return false;
		}
		return $notify;
	}

	public static function filter_availability_text( $text, $product ) {
		if ( ! $product instanceof WC_Product || ! in_array( $product->get_type(), array( 'simple', 'variation' ), true ) || ! self::is_sold_out( $product ) ) {
			return $text;
		}
		$eval = self::evaluate( $product );
		$copy = DSB_SM_Settings::get( 'copy' );
		if ( $eval['eligible'] ) {
			return trim( ( $copy['stock_preorder'] ?? 'Beschikbaar als pre-order' ) . ' · ' . sprintf( 'verwachte levertijd %s', self::lead_label( $eval['lead'] ) ) );
		}
		return (string) ( $copy['stock_soldout'] ?? 'Uitverkocht' );
	}

	/* ------------------------------------------------------------------ */
	/* Cart                                                                 */
	/* ------------------------------------------------------------------ */

	/** Name for messages: "Loro Piana Weekend Walk in maat 42". */
	private static function describe( WC_Product $product ): string {
		if ( $product->is_type( 'variation' ) ) {
			$title = self::parent_data( $product->get_parent_id() )['title'];
			$size  = self::size_of( $product );
			return '' !== $size ? sprintf( '%1$s in maat %2$s', $title, $size ) : $title;
		}
		return $product->get_name();
	}

	private static function refusal( WC_Product $product, array $eval ): string {
		$what = self::describe( $product );
		if ( 'sale' === $eval['blocked'] ) {
			/* translators: %s: product and size */
			return sprintf( __( '%s is uitverkocht. Omdat dit artikel in de sale staat, kan deze maat niet als pre-order besteld worden.', 'dsb-store-manager' ), $what );
		}
		if ( 'no_lead_time' === $eval['blocked'] ) {
			/* translators: %s: product and size */
			return sprintf( __( '%s is uitverkocht en kan op dit moment niet als pre-order besteld worden.', 'dsb-store-manager' ), $what );
		}
		/* translators: %s: product and size */
		return sprintf( __( '%s is uitverkocht en kan niet meer besteld worden.', 'dsb-store-manager' ), $what );
	}

	private static function quantity_message( WC_Product $product, int $max ): string {
		/* translators: 1: maximum quantity, 2: product and size */
		return sprintf( __( 'Je kunt maximaal %1$d stuks van %2$s als pre-order bestellen.', 'dsb-store-manager' ), $max, self::describe( $product ) );
	}

	public static function cart_payload( array $lead ): array {
		return array(
			'min'   => (int) $lead['min'],
			'max'   => (int) $lead['max'],
			'label' => self::lead_label( $lead ),
		);
	}

	/** How many of this exact item the cart holds already. */
	private static function quantity_in_cart( int $item_id, string $except_key = '' ): float {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0;
		}
		$total = 0.0;
		foreach ( WC()->cart->get_cart() as $key => $line ) {
			if ( $key === $except_key ) {
				continue;
			}
			$line_id = (int) ( ! empty( $line['variation_id'] ) ? $line['variation_id'] : $line['product_id'] );
			if ( $line_id === $item_id ) {
				$total += (float) $line['quantity'];
			}
		}
		return $total;
	}

	/**
	 * The add-to-cart gate, for the classic cart and the Store API alike: this
	 * filter runs before WooCommerce's own stock checks in both. A sold-out
	 * size becomes a pre-order line when the rule allows it and is refused with
	 * a Dutch message when it does not. Client-sent pre-order data is ignored.
	 */
	public static function gate_add_to_cart( $data, $product_id, $variation_id = 0, $quantity = 1 ) {
		$data = (array) $data;
		unset( $data[ self::CART_KEY ] );

		$product = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $product instanceof WC_Product || ! in_array( $product->get_type(), array( 'simple', 'variation' ), true ) ) {
			return $data;
		}
		if ( ! self::is_sold_out( $product ) ) {
			return $data;
		}

		$eval = self::evaluate( $product );
		if ( ! $eval['eligible'] ) {
			throw new RouteException( 'dsb_preorder_unavailable', self::refusal( $product, $eval ), 400 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$max = self::max_quantity();
		if ( $max > 0 && self::quantity_in_cart( $product->get_id() ) + (float) $quantity > $max ) {
			throw new RouteException( 'dsb_preorder_quantity', self::quantity_message( $product, $max ), 400 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$data[ self::CART_KEY ] = self::cart_payload( $eval['lead'] );
		return $data;
	}

	/** After the cart is restored: a restocked size is an ordinary line again, lead times follow the settings. */
	public static function sync_cart( $cart ): void {
		if ( ! $cart instanceof WC_Cart ) {
			return;
		}
		$contents = $cart->get_cart_contents();
		$changed  = false;
		foreach ( $contents as $key => $line ) {
			if ( empty( $line[ self::CART_KEY ] ) || ! ( $line['data'] ?? null ) instanceof WC_Product ) {
				continue;
			}
			$product = $line['data'];
			if ( ! self::is_sold_out( $product ) ) {
				unset( $contents[ $key ][ self::CART_KEY ] );
				$changed = true;
				continue;
			}
			$eval = self::evaluate( $product );
			if ( $eval['eligible'] && $eval['lead'] ) {
				$payload = self::cart_payload( $eval['lead'] );
				if ( $payload !== $line[ self::CART_KEY ] ) {
					$contents[ $key ][ self::CART_KEY ] = $payload;
					$changed                            = true;
				}
			}
		}
		if ( $changed ) {
			$cart->set_cart_contents( $contents );
		}
		foreach ( $contents as $line ) {
			if ( ! empty( $line[ self::CART_KEY ] ) && ( $line['data'] ?? null ) instanceof WC_Product ) {
				self::$preorder_lines ??= new WeakMap();
				self::$preorder_lines[ $line['data'] ] = true;
			}
		}
	}

	/**
	 * What is wrong with one cart line, if anything.
	 *
	 * @return array{code:string, message:string}|null
	 */
	public static function check_line( WC_Product $product, array $line ): ?array {
		if ( ! in_array( $product->get_type(), array( 'simple', 'variation' ), true ) ) {
			return null;
		}
		$flagged  = ! empty( $line[ self::CART_KEY ] );
		$sold_out = self::is_sold_out( $product );

		if ( ! $sold_out ) {
			return null;
		}
		$eval = self::evaluate( $product );
		if ( ! $flagged ) {
			// It was in stock when added. Never turn it into a pre-order silently.
			$message = $eval['eligible']
				/* translators: %s: product and size */
				? sprintf( __( '%s is net uitverkocht. Verwijder het artikel uit je winkelwagen; je kunt deze maat opnieuw toevoegen als pre-order.', 'dsb-store-manager' ), self::describe( $product ) )
				/* translators: %s: product and size */
				: sprintf( __( '%s is net uitverkocht. Verwijder het artikel uit je winkelwagen om verder te gaan.', 'dsb-store-manager' ), self::describe( $product ) );
			return array( 'code' => 'dsb_preorder_sold_out', 'message' => $message );
		}
		if ( ! $eval['eligible'] ) {
			return array(
				'code'    => 'dsb_preorder_unavailable',
				/* translators: %s: product and size */
				'message' => 'sale' === $eval['blocked']
					? self::refusal( $product, $eval )
					: sprintf( __( '%s kan niet meer als pre-order besteld worden. Verwijder het artikel uit je winkelwagen om verder te gaan.', 'dsb-store-manager' ), self::describe( $product ) ),
			);
		}
		$max = self::max_quantity();
		if ( $max > 0 && (float) ( $line['quantity'] ?? 0 ) > $max ) {
			return array( 'code' => 'dsb_preorder_quantity', 'message' => self::quantity_message( $product, $max ) );
		}
		return null;
	}

	public static function validate_store_api_item( $product, $cart_item ): void {
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$problem = self::check_line( $product, (array) $cart_item );
		if ( $problem ) {
			throw new RouteException( $problem['code'], $problem['message'], 409 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	public static function validate_classic_cart(): void {
		if ( ! WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $line ) {
			$product = $line['data'] ?? null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$problem = self::check_line( $product, $line );
			if ( $problem ) {
				wc_add_notice( $problem['message'], 'error' );
			}
		}
	}

	public static function validate_classic_quantity( $passed, $cart_item_key, $values, $quantity ) {
		if ( empty( $values[ self::CART_KEY ] ) || ! ( $values['data'] ?? null ) instanceof WC_Product ) {
			return $passed;
		}
		$max = self::max_quantity();
		if ( $max > 0 && (float) $quantity > $max ) {
			wc_add_notice( self::quantity_message( $values['data'], $max ), 'error' );
			return false;
		}
		return $passed;
	}

	public static function validate_store_api_quantity( $valid, $quantity, $product, $cart_item ) {
		if ( empty( $cart_item[ self::CART_KEY ] ) || ! $product instanceof WC_Product ) {
			return $valid;
		}
		$max = self::max_quantity();
		if ( $max > 0 && (float) $quantity > $max ) {
			return new WP_Error( 'dsb_preorder_quantity', self::quantity_message( $product, $max ) );
		}
		return $valid;
	}

	/** The Store API's quantity limits know the pre-order maximum, so steppers stop there. */
	public static function filter_quantity_maximum( $value, $product, $cart_item = null ) {
		$max = self::max_quantity();
		if ( $max <= 0 || ! $product instanceof WC_Product ) {
			return $value;
		}
		$is_preorder = is_array( $cart_item ) ? ! empty( $cart_item[ self::CART_KEY ] ) : ( in_array( $product->get_type(), array( 'simple', 'variation' ), true ) && self::is_sold_out( $product ) && self::evaluate( $product )['eligible'] );
		return $is_preorder ? min( (float) $value, $max ) : $value;
	}

	public static function filter_quantity_input_args( $args, $product ) {
		$max = self::max_quantity();
		if ( $max > 0 && $product instanceof WC_Product && in_array( $product->get_type(), array( 'simple', 'variation' ), true ) && self::is_sold_out( $product ) && self::evaluate( $product )['eligible'] ) {
			$args['max_value'] = isset( $args['max_value'] ) && $args['max_value'] > 0 ? min( (int) $args['max_value'], $max ) : $max;
		}
		return $args;
	}

	/** "Pre-order: Ja" and "Verwachte levertijd: 7–10 werkdagen" under the line, in the cart and the Store API. */
	public static function cart_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item[ self::CART_KEY ] ) ) {
			return $item_data;
		}
		$item_data   = (array) $item_data;
		$item_data[] = array(
			'key'   => __( 'Pre-order', 'dsb-store-manager' ),
			'value' => __( 'Ja', 'dsb-store-manager' ),
		);
		if ( ! empty( $cart_item[ self::CART_KEY ]['label'] ) ) {
			$item_data[] = array(
				'key'   => __( 'Verwachte levertijd', 'dsb-store-manager' ),
				'value' => (string) $cart_item[ self::CART_KEY ]['label'],
			);
		}
		return $item_data;
	}

	/** @return array{has_preorder:bool, mixed:bool} for the current cart. */
	public static function cart_state(): array {
		$state = array(
			'has_preorder' => false,
			'mixed'        => false,
		);
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $state;
		}
		$stock_lines = 0;
		foreach ( WC()->cart->get_cart() as $line ) {
			if ( ! empty( $line[ self::CART_KEY ] ) ) {
				$state['has_preorder'] = true;
			} else {
				++$stock_lines;
			}
		}
		$state['mixed'] = $state['has_preorder'] && $stock_lines > 0;
		return $state;
	}

	/** The mixed-cart sentence for the configured shipping policy ('' when the cart is not mixed). */
	public static function mixed_text( bool $mixed, ?string $policy = null ): string {
		if ( ! $mixed ) {
			return '';
		}
		$policy = null === $policy ? (string) ( DSB_SM_Settings::get( 'commerce' )['preorder_mixed_cart'] ?? '' ) : $policy;
		$copy   = DSB_SM_Settings::get( 'copy' );
		$key    = in_array( $policy, array( 'together', 'separate' ), true ) ? 'mixed_cart_' . $policy : 'mixed_cart_unset';
		return dsb_sm_fill( (string) ( $copy[ $key ] ?? '' ) );
	}

	public static function print_mixed_notice(): void {
		$state = self::cart_state();
		$text  = self::mixed_text( $state['mixed'] );
		if ( '' !== $text && function_exists( 'wc_print_notice' ) ) {
			wc_print_notice( $text, 'notice' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Orders                                                               */
	/* ------------------------------------------------------------------ */

	/** Final guard and the line meta, for the classic checkout and the Store API checkout. */
	public static function create_order_line_item( $item, $cart_item_key, $values, $order ): void {
		$product = $values['data'] ?? null;
		if ( ! $item instanceof WC_Order_Item_Product || ! $product instanceof WC_Product ) {
			return;
		}
		$problem = self::check_line( $product, (array) $values );
		if ( $problem ) {
			throw new RouteException( $problem['code'], $problem['message'], 409 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		if ( empty( $values[ self::CART_KEY ] ) || ! self::is_sold_out( $product ) ) {
			return; // An ordinary stock line (a pre-order whose size came back in stock ships from stock).
		}

		$lead = self::evaluate( $product )['lead'];
		$item->add_meta_data( self::ITEM_FLAG, 'yes', true );
		$item->add_meta_data( self::ITEM_MIN, (int) $lead['min'], true );
		$item->add_meta_data( self::ITEM_MAX, (int) $lead['max'], true );
		$item->add_meta_data( 'Pre-order', __( 'Ja', 'dsb-store-manager' ), true );
		$item->add_meta_data( 'Verwachte levertijd', self::lead_label( $lead ), true );
	}

	public static function is_preorder_item( $item ): bool {
		return $item instanceof WC_Order_Item_Product && 'yes' === $item->get_meta( self::ITEM_FLAG, true );
	}

	/** Order-level flags, derived from the lines on every save; the shipping policy is fixed once. */
	public static function derive_order_flags( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$pre   = 0;
		$stock = 0;
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			self::is_preorder_item( $item ) ? ++$pre : ++$stock;
		}
		if ( 0 === $pre ) {
			if ( $order->get_meta( '_dsb_has_preorder', true ) ) {
				$order->delete_meta_data( '_dsb_has_preorder' );
				$order->delete_meta_data( '_dsb_mixed' );
			}
			return;
		}
		$order->update_meta_data( '_dsb_has_preorder', 'yes' );
		$order->update_meta_data( '_dsb_mixed', $stock > 0 ? 'yes' : 'no' );
		if ( $stock > 0 && '' === (string) $order->get_meta( '_dsb_preorder_policy', true ) ) {
			$policy = (string) ( DSB_SM_Settings::get( 'commerce' )['preorder_mixed_cart'] ?? '' );
			$order->update_meta_data( '_dsb_preorder_policy', '' !== $policy ? $policy : 'unset' );
		}
	}

	/** Pre-order lines hand WooCommerce a product that is "not stock managed", so stock is never touched. */
	public static function order_line_product( $product, $item ) {
		if ( $product instanceof WC_Product && self::is_preorder_item( $item ) ) {
			self::$order_line_products ??= new WeakMap();
			self::$order_line_products[ $product ] = true;
		}
		return $product;
	}

	public static function filter_manage_stock( $value, $product ) {
		if ( self::$order_line_products && $product instanceof WC_Product && isset( self::$order_line_products[ $product ] ) ) {
			return ''; // Falsy, and not `false`, so a variation does not inherit its parent's stock either.
		}
		return $value;
	}

	/** Second line of defence for code that loads the product itself. */
	public static function filter_order_item_quantity( $qty, $order, $item ) {
		return self::is_preorder_item( $item ) ? 0 : $qty;
	}

	public static function prevent_stock_adjust( $prevent, $item ) {
		return self::is_preorder_item( $item ) ? true : $prevent;
	}

	/** @return array<int, array{name:string, qty:float, lead:string}> */
	public static function order_preorder_lines( WC_Order $order ): array {
		$lines = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( self::is_preorder_item( $item ) ) {
				$lines[] = array(
					'name' => $item->get_name(),
					'qty'  => (float) $item->get_quantity(),
					'lead' => dsb_sm_format_lead_time( (int) $item->get_meta( self::ITEM_MIN, true ), (int) $item->get_meta( self::ITEM_MAX, true ) ),
				);
			}
		}
		return $lines;
	}

	public static function order_policy_text( WC_Order $order ): string {
		if ( 'yes' !== $order->get_meta( '_dsb_mixed', true ) ) {
			return '';
		}
		$policy = (string) $order->get_meta( '_dsb_preorder_policy', true );
		return self::mixed_text( true, 'unset' === $policy ? '' : $policy );
	}

	public static function note_order( $order ): void {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order || $order->get_meta( '_dsb_preorder_noted', true ) ) {
			return;
		}
		$lines = self::order_preorder_lines( $order );
		if ( ! $lines ) {
			return;
		}
		$parts = array();
		foreach ( $lines as $line ) {
			$parts[] = sprintf( '%1$s × %2$s (%3$s)', $line['name'], wc_stock_amount( $line['qty'] ), $line['lead'] );
		}
		$note = sprintf(
			/* translators: %s: list of pre-order lines */
			__( 'Pre-order: %s. De voorraad is voor deze regels niet aangepast.', 'dsb-store-manager' ),
			implode( '; ', $parts )
		);
		$policy = self::order_policy_text( $order );
		if ( '' !== $policy ) {
			$note .= ' ' . $policy;
		}
		$order->add_order_note( $note );
		$order->update_meta_data( '_dsb_preorder_noted', 'yes' );
		$order->save_meta_data();
	}

	public static function email_block( $order, $sent_to_admin = false, $plain_text = false, $email = null ): void {
		if ( ! $order instanceof WC_Order || 'yes' !== $order->get_meta( '_dsb_has_preorder', true ) ) {
			return;
		}
		$lines  = self::order_preorder_lines( $order );
		$intro  = count( $lines ) > 1 ? __( 'Deze bestelling bevat pre-orders.', 'dsb-store-manager' ) : __( 'Deze bestelling bevat een pre-order.', 'dsb-store-manager' );
		$policy = self::order_policy_text( $order );

		if ( $plain_text ) {
			echo "\n" . esc_html( $intro ) . "\n";
			foreach ( $lines as $line ) {
				echo '- ' . esc_html( $line['name'] ) . ': ' . esc_html__( 'verwachte levertijd', 'dsb-store-manager' ) . ' ' . esc_html( $line['lead'] ) . "\n";
			}
			if ( '' !== $policy ) {
				echo esc_html( $policy ) . "\n";
			}
			echo "\n";
			return;
		}
		echo '<div style="margin:0 0 24px;padding:12px 16px;border:1px solid #e5e2dc;border-radius:6px;background:#faf8f5;">';
		echo '<p style="margin:0 0 6px;font-weight:600;">' . esc_html( $intro ) . '</p>';
		echo '<ul style="margin:0;padding-left:18px;">';
		foreach ( $lines as $line ) {
			echo '<li>' . esc_html( $line['name'] ) . ': ' . esc_html__( 'verwachte levertijd', 'dsb-store-manager' ) . ' ' . esc_html( $line['lead'] ) . '</li>';
		}
		echo '</ul>';
		if ( '' !== $policy ) {
			echo '<p style="margin:6px 0 0;">' . esc_html( $policy ) . '</p>';
		}
		echo '</div>';
	}

	public static function order_columns( $columns ) {
		$out = array();
		foreach ( (array) $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$out['dsb_preorder'] = __( 'Pre-order', 'dsb-store-manager' );
			}
		}
		if ( ! isset( $out['dsb_preorder'] ) ) {
			$out['dsb_preorder'] = __( 'Pre-order', 'dsb-store-manager' );
		}
		return $out;
	}

	private static function column_badge( $order ): void {
		if ( $order instanceof WC_Order && 'yes' === $order->get_meta( '_dsb_has_preorder', true ) ) {
			$mixed = 'yes' === $order->get_meta( '_dsb_mixed', true );
			printf(
				'<mark class="order-status status-on-hold dsb-po-badge" title="%2$s"><span>%1$s</span></mark>',
				esc_html__( 'Pre-order', 'dsb-store-manager' ),
				esc_attr( $mixed ? __( 'Bevat ook artikelen op voorraad', 'dsb-store-manager' ) : __( 'Alleen pre-orderartikelen', 'dsb-store-manager' ) )
			);
		}
	}

	public static function order_column_legacy( $column, $post_id ): void {
		if ( 'dsb_preorder' === $column ) {
			self::column_badge( wc_get_order( $post_id ) );
		}
	}

	public static function order_column_hpos( $column, $order ): void {
		if ( 'dsb_preorder' === $column ) {
			self::column_badge( $order instanceof WC_Order ? $order : wc_get_order( $order ) );
		}
	}

	public static function order_meta_box( $screen_or_type = '', $object = null ): void {
		if ( ! function_exists( 'wc_get_page_screen_id' ) ) {
			return;
		}
		$order = $object instanceof WP_Post ? wc_get_order( $object->ID ) : ( $object instanceof WC_Order ? $object : null );
		if ( ! $order || 'yes' !== $order->get_meta( '_dsb_has_preorder', true ) ) {
			return;
		}
		add_meta_box(
			'dsb-preorder',
			__( 'Pre-order', 'dsb-store-manager' ),
			array( self::class, 'render_order_meta_box' ),
			wc_get_page_screen_id( 'shop-order' ),
			'side',
			'high'
		);
	}

	public static function render_order_meta_box( $object ): void {
		$order = $object instanceof WP_Post ? wc_get_order( $object->ID ) : ( $object instanceof WC_Order ? $object : null );
		if ( ! $order ) {
			return;
		}
		echo '<ul style="margin:0 0 8px;">';
		foreach ( self::order_preorder_lines( $order ) as $line ) {
			printf(
				'<li><strong>%1$s</strong> × %2$s<br><span style="color:#646970;">%3$s %4$s</span></li>',
				esc_html( $line['name'] ),
				esc_html( (string) wc_stock_amount( $line['qty'] ) ),
				esc_html__( 'Verwachte levertijd:', 'dsb-store-manager' ),
				esc_html( $line['lead'] )
			);
		}
		echo '</ul>';
		$policy = self::order_policy_text( $order );
		if ( '' !== $policy ) {
			echo '<p>' . esc_html( $policy ) . '</p>';
		}
		echo '<p style="color:#646970;">' . esc_html__( 'De voorraad is voor pre-orderregels niet verlaagd. Komt de bestelde maat binnen, verstuur hem dan naar deze klant in plaats van hem als vrije voorraad te boeken.', 'dsb-store-manager' ) . '</p>';
	}

	/* ------------------------------------------------------------------ */
	/* Catalogue visibility (Store API hides "outofstock" products)         */
	/* ------------------------------------------------------------------ */

	/** Product and variation IDs that are sold out but can be pre-ordered now. @return int[] */
	public static function preorderable_ids(): array {
		$cached = get_transient( self::VISIBLE_IDS );
		if ( is_array( $cached ) && ( $cached['v'] ?? '' ) === self::cache_version() ) {
			return $cached['ids'];
		}
		global $wpdb;
		$product_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = 'yes' WHERE p.post_type = 'product' AND p.post_status = 'publish'",
				self::META_ENABLED
			)
		);
		$ids = array();
		foreach ( array_map( 'intval', $product_ids ) as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$summary = self::summary( $product );
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $summary['variations'] as $row ) {
					if ( 'preorder' === $row['status'] ) {
						$ids[] = (int) $row['id'];
						$ids[] = $id;
					}
				}
			} elseif ( 'preorder' === $summary['status'] ) {
				$ids[] = $id;
			}
		}
		$ids = array_values( array_unique( $ids ) );
		set_transient( self::VISIBLE_IDS, array( 'v' => self::cache_version(), 'ids' => $ids ), 10 * MINUTE_IN_SECONDS );
		return $ids;
	}

	public static function store_api_visibility( $clauses, $query ) {
		$needle = " AND wc_product_meta_lookup.stock_status NOT IN ('outofstock')";
		if ( ! is_array( $clauses ) || empty( $clauses['where'] ) || ! str_contains( $clauses['where'], $needle ) ) {
			return $clauses;
		}
		$ids = self::preorderable_ids();
		if ( ! $ids ) {
			return $clauses;
		}
		global $wpdb;
		$list              = implode( ',', array_map( 'absint', $ids ) );
		$clauses['where']  = str_replace(
			$needle,
			" AND ( wc_product_meta_lookup.stock_status NOT IN ('outofstock') OR {$wpdb->posts}.ID IN ({$list}) )",
			$clauses['where']
		);
		return $clauses;
	}

	/* ------------------------------------------------------------------ */
	/* Product screen                                                        */
	/* ------------------------------------------------------------------ */

	public static function product_tab( $tabs ) {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			return $tabs; // Pre-order settings are for shop managers, like every other DSB Store Manager screen.
		}
		$tabs['dsb_preorder'] = array(
			'label'    => __( 'DSB pre-order', 'dsb-store-manager' ),
			'target'   => 'dsb_preorder_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/** Cost price from our field, else another plugin's field (read-only). @return array{value:?float, source:string} */
	public static function cost_price( WC_Product $product ): array {
		$own = $product->get_meta( self::META_COST, true, 'edit' );
		if ( '' !== (string) $own && is_numeric( $own ) ) {
			return array( 'value' => (float) $own, 'source' => self::META_COST );
		}
		foreach ( self::FOREIGN_COST_KEYS as $key ) {
			$val = $product->get_meta( $key, true, 'edit' );
			if ( '' !== (string) $val && is_numeric( $val ) && (float) $val > 0 ) {
				return array( 'value' => (float) $val, 'source' => $key );
			}
		}
		return array( 'value' => null, 'source' => '' );
	}

	public static function product_panel(): void {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		if ( ! $product || ! current_user_can( DSB_SM_Admin::CAP ) ) {
			return;
		}
		$default = self::default_lead();

		echo '<div id="dsb_preorder_data" class="panel woocommerce_options_panel hidden">';
		echo '<input type="hidden" name="_dsb_po_present" value="1">';
		echo '<div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_ENABLED,
				'value'       => self::product_switch( $product->get_id() ) ? 'yes' : 'no',
				'label'       => __( 'Pre-orders toestaan voor dit product', 'dsb-store-manager' ),
				'description' => $product->is_type( 'variable' )
					? __( 'Eén vinkje voor de hele schoen: zet dit aan en elke uitverkochte maat wordt automatisch als pre-order aangeboden. Wil je één maat niet aanbieden, vink die dan uit onder Variaties.', 'dsb-store-manager' )
					: __( 'Standaard uit. Is het product uitverkocht, dan kan het als pre-order besteld worden.', 'dsb-store-manager' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_MIN,
				'value'             => (string) $product->get_meta( self::META_MIN, true, 'edit' ),
				'label'             => __( 'Levertijd van', 'dsb-store-manager' ),
				'type'              => 'number',
				'placeholder'       => $default ? (string) $default['min'] : '',
				'custom_attributes' => array( 'min' => 0, 'max' => self::MAX_LEAD_DAYS, 'step' => 1 ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_MAX,
				'value'             => (string) $product->get_meta( self::META_MAX, true, 'edit' ),
				'label'             => __( 'Levertijd tot', 'dsb-store-manager' ),
				'type'              => 'number',
				'placeholder'       => $default ? (string) $default['max'] : '',
				'custom_attributes' => array( 'min' => 0, 'max' => self::MAX_LEAD_DAYS, 'step' => 1 ),
				'description'       => $default
					/* translators: %s: lead time */
					? sprintf( __( 'In werkdagen. Leeg laten om de winkelstandaard te gebruiken (%s).', 'dsb-store-manager' ), self::lead_label( $default ) )
					: __( 'In werkdagen. Er is nog geen standaard pre-orderlevertijd ingesteld: zonder levertijd (hier, per maat of in Winkelinstellingen) kan niemand een pre-order plaatsen.', 'dsb-store-manager' ),
			)
		);
		echo '<p class="form-field dsb-po-rule"><span>' . esc_html__( 'Een uitverkochte maat wordt als pre-order aangeboden zodra pre-order aan staat voor het product, de maat niet los is uitgezet en er een levertijd bekend is. Dit geldt ook tijdens een sale: de pre-order loopt dan tegen de sale-prijs. Een pre-order verlaagt de voorraad niet.', 'dsb-store-manager' ) . '</span></p>';

		$campaign = class_exists( 'DSB_SM_Sales' ) ? DSB_SM_Sales::campaign_for_product( $product->get_id(), array( 'active', 'scheduled' ) ) : null;
		if ( $campaign && self::product_switch( $product->get_id() ) ) {
			$text = 'active' === $campaign->status
				/* translators: %s: campaign name */
				? sprintf( __( 'Dit product zit in de lopende sale-campagne "%s". Uitverkochte maten blijven als pre-order te bestellen tegen de sale-prijs.', 'dsb-store-manager' ), $campaign->name )
				/* translators: 1: campaign name, 2: start date and time */
				: sprintf( __( 'Dit product staat in de geplande sale-campagne "%1$s" (vanaf %2$s). Uitverkochte maten blijven dan als pre-order te bestellen tegen de sale-prijs.', 'dsb-store-manager' ), $campaign->name, DSB_SM_Sales::human( $campaign->starts_at ) );
			printf( '<p class="form-field dsb-po-rule"><span>%s</span></p>', esc_html( $text ) );
		}
		echo '</div>';

		if ( current_user_can( DSB_SM_Admin::CAP ) ) {
			echo '<div class="options_group">';
			echo '<p class="form-field dsb-po-rule"><strong>' . esc_html__( 'Prijsbescherming', 'dsb-store-manager' ) . '</strong><br><span>' . esc_html__( 'Optioneel. De Sale Manager waarschuwt en blokkeert een campagne die onder deze grens zakt. Deze bedragen zijn nooit zichtbaar in de webshop.', 'dsb-store-manager' ) . '</span></p>';
			woocommerce_wp_text_input(
				array(
					'id'        => self::META_COST,
					'value'     => wc_format_localized_price( (string) $product->get_meta( self::META_COST, true, 'edit' ) ),
					'label'     => __( 'Inkoopprijs', 'dsb-store-manager' ) . ' (' . get_woocommerce_currency_symbol() . ')',
					'data_type' => 'price',
				)
			);
			$cost = self::cost_price( $product );
			if ( '' !== $cost['source'] && self::META_COST !== $cost['source'] ) {
				echo '<p class="form-field dsb-po-rule"><span>' . esc_html(
					sprintf(
						/* translators: 1: price, 2: meta key */
						__( 'Gevonden in een andere plugin: %1$s (%2$s). Die wordt gebruikt zolang je hier niets invult.', 'dsb-store-manager' ),
						wp_strip_all_tags( wc_price( (float) $cost['value'] ) ),
						$cost['source']
					)
				) . '</span></p>';
			}
			woocommerce_wp_text_input(
				array(
					'id'          => self::META_FLOOR,
					'value'       => wc_format_localized_price( (string) $product->get_meta( self::META_FLOOR, true, 'edit' ) ),
					'label'       => __( 'Minimale verkoopprijs', 'dsb-store-manager' ) . ' (' . get_woocommerce_currency_symbol() . ')',
					'data_type'   => 'price',
					'description' => $product->is_type( 'variable' ) ? __( 'Geldt voor alle maten, tenzij een maat een eigen bedrag heeft.', 'dsb-store-manager' ) : '',
				)
			);
			echo '</div>';
		}
		echo '</div>';
	}

	private static function sanitize_days( $raw ): string {
		if ( '' === trim( (string) $raw ) ) {
			return '';
		}
		$days = (int) $raw;
		return $days > 0 ? (string) min( self::MAX_LEAD_DAYS, $days ) : '';
	}

	private static function sanitize_money( $raw ): string {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		$value = wc_format_decimal( $raw );
		return is_numeric( $value ) && (float) $value >= 0 ? (string) $value : '';
	}

	/** Writes the flags on a product or variation and logs what changed. */
	private static function apply_fields( WC_Product $product, string $enabled, string $min, string $max, ?string $cost, ?string $floor ): void {
		$is_variation = $product->is_type( 'variation' );
		$before       = array(
			'enabled' => ( $is_variation ? ! self::variation_excluded( $product ) : self::product_switch( $product->get_id() ) ) ? 'yes' : 'no',
			'min'     => (string) $product->get_meta( self::META_MIN, true, 'edit' ),
			'max'     => (string) $product->get_meta( self::META_MAX, true, 'edit' ),
		);
		$after        = array(
			'enabled' => $enabled,
			'min'     => $min,
			'max'     => $max,
		);

		if ( $is_variation ) {
			// A size is included by default; store only the explicit opt-out, and
			// clear the obsolete per-size enable flag so it never blocks again.
			'yes' === $enabled ? $product->delete_meta_data( self::META_EXCLUDED ) : $product->update_meta_data( self::META_EXCLUDED, 'yes' );
			$product->delete_meta_data( self::META_ENABLED );
		} else {
			$product->update_meta_data( self::META_ENABLED, $enabled );
			// Mirror the desktop switch to the phone-app custom field so both
			// surfaces always show the same state (last save wins).
			$product->update_meta_data( self::META_MOBILE, 'yes' === $enabled ? 'ja' : 'nee' );
		}
		foreach ( array( self::META_MIN => $min, self::META_MAX => $max ) as $key => $value ) {
			'' === $value ? $product->delete_meta_data( $key ) : $product->update_meta_data( $key, $value );
		}

		if ( null !== $cost && current_user_can( DSB_SM_Admin::CAP ) ) {
			'' === $cost ? $product->delete_meta_data( self::META_COST ) : $product->update_meta_data( self::META_COST, $cost );
		}
		if ( null !== $floor && current_user_can( DSB_SM_Admin::CAP ) ) {
			'' === $floor ? $product->delete_meta_data( self::META_FLOOR ) : $product->update_meta_data( self::META_FLOOR, $floor );
		}

		if ( $before !== $after ) {
			self::log_change( $product, $before, $after );
		}
	}

	public static function log_change( WC_Product $product, array $before, array $after, string $via = 'product', bool $notify = true ): void {
		$name = $product->is_type( 'variation' ) ? self::describe( $product ) : $product->get_name();
		if ( $before['enabled'] !== $after['enabled'] ) {
			$message = 'yes' === $after['enabled']
				/* translators: %s: product */
				? sprintf( __( 'Pre-order aangezet voor %s', 'dsb-store-manager' ), $name )
				/* translators: %s: product */
				: sprintf( __( 'Pre-order uitgezet voor %s', 'dsb-store-manager' ), $name );
		} else {
			$message = sprintf(
				/* translators: 1: product, 2: old lead time, 3: new lead time */
				__( 'Pre-orderlevertijd van %1$s aangepast: %2$s → %3$s', 'dsb-store-manager' ),
				$name,
				self::lead_label( self::normalise_lead( $before['min'], $before['max'] ) ) ?: __( 'standaard', 'dsb-store-manager' ),
				self::lead_label( self::normalise_lead( $after['min'], $after['max'] ) ) ?: __( 'standaard', 'dsb-store-manager' )
			);
		}
		DSB_SM_Log::add(
			'preorder',
			$message,
			array(
				'before' => $before,
				'after'  => $after,
				'via'    => $via,
			),
			$product->get_id()
		);
		if ( $notify ) {
			dsb_sm_storefront_changed( array( 'products' ) );
		}
	}

	public static function save_product( $product ): void {
		// WooCommerce verified its meta-box nonce and edit_post before this action.
		if ( ! $product instanceof WC_Product || empty( $_POST['_dsb_po_present'] ) || ! current_user_can( DSB_SM_Admin::CAP ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$enabled = isset( $_POST[ self::META_ENABLED ] ) && 'yes' === sanitize_key( wp_unslash( $_POST[ self::META_ENABLED ] ) ) ? 'yes' : 'no';
		$min     = self::sanitize_days( isset( $_POST[ self::META_MIN ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_MIN ] ) ) : '' );
		$max     = self::sanitize_days( isset( $_POST[ self::META_MAX ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::META_MAX ] ) ) : '' );
		$cost    = isset( $_POST[ self::META_COST ] ) ? self::sanitize_money( sanitize_text_field( wp_unslash( $_POST[ self::META_COST ] ) ) ) : null;
		$floor   = isset( $_POST[ self::META_FLOOR ] ) ? self::sanitize_money( sanitize_text_field( wp_unslash( $_POST[ self::META_FLOOR ] ) ) ) : null;
		// phpcs:enable
		self::apply_fields( $product, $enabled, $min, $max, $cost, $floor );
	}

	public static function variation_fields( $loop, $variation_data, $variation ): void {
		$v = wc_get_product( $variation instanceof WP_Post ? $variation->ID : $variation );
		if ( ! $v || ! current_user_can( DSB_SM_Admin::CAP ) ) {
			return; // Without the fields there is no presence marker, so a save leaves the settings alone.
		}
		$parent      = self::parent_data( $v->get_parent_id() );
		$inherit     = $parent['lead'] ? $parent['lead'] : self::default_lead();
		$sold_out    = self::is_sold_out( $v );
		$eval        = self::evaluate( $v );
		$status_text = ! $sold_out ? __( 'Op voorraad: deze maat wordt gewoon verkocht.', 'dsb-store-manager' ) : ( $eval['eligible'] ? __( 'Uitverkocht en nu te bestellen als pre-order.', 'dsb-store-manager' ) : self::blocked_text( (string) $eval['blocked'] ) );

		echo '<div class="dsb-po-variation">';
		echo '<input type="hidden" name="dsb_po_present[' . esc_attr( (string) $loop ) . ']" value="1">';
		woocommerce_wp_checkbox(
			array(
				'id'            => 'dsb_preorder_enabled' . $loop,
				'name'          => 'dsb_preorder_enabled[' . $loop . ']',
				// Checked by default: once the product is on, every sold-out size
				// is offered. Unchecking a size is the per-maat opt-out.
				'value'         => self::variation_excluded( $v ) ? 'no' : 'yes',
				'label'         => __( 'Pre-order toestaan voor deze maat', 'dsb-store-manager' ),
				'wrapper_class' => 'form-row form-row-full dsb-po-variation__check',
				'description'   => $parent['enabled'] ? $status_text : __( 'Zet eerst "Pre-orders toestaan voor dit product" aan in het tabblad DSB pre-order. Daarna staat elke uitverkochte maat automatisch als pre-order aan.', 'dsb-store-manager' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'dsb_preorder_min' . $loop,
				'name'              => 'dsb_preorder_min[' . $loop . ']',
				'value'             => (string) $v->get_meta( self::META_MIN, true, 'edit' ),
				'label'             => __( 'Levertijd van (werkdagen)', 'dsb-store-manager' ),
				'type'              => 'number',
				'placeholder'       => $inherit ? (string) $inherit['min'] : '',
				'wrapper_class'     => 'form-row form-row-first',
				'custom_attributes' => array( 'min' => 0, 'max' => self::MAX_LEAD_DAYS, 'step' => 1 ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'dsb_preorder_max' . $loop,
				'name'              => 'dsb_preorder_max[' . $loop . ']',
				'value'             => (string) $v->get_meta( self::META_MAX, true, 'edit' ),
				'label'             => __( 'Levertijd tot (werkdagen)', 'dsb-store-manager' ),
				'type'              => 'number',
				'placeholder'       => $inherit ? (string) $inherit['max'] : '',
				'wrapper_class'     => 'form-row form-row-last',
				'custom_attributes' => array( 'min' => 0, 'max' => self::MAX_LEAD_DAYS, 'step' => 1 ),
			)
		);
		if ( current_user_can( DSB_SM_Admin::CAP ) ) {
			woocommerce_wp_text_input(
				array(
					'id'            => 'dsb_cost_price' . $loop,
					'name'          => 'dsb_cost_price[' . $loop . ']',
					'value'         => wc_format_localized_price( (string) $v->get_meta( self::META_COST, true, 'edit' ) ),
					'label'         => __( 'Inkoopprijs', 'dsb-store-manager' ) . ' (' . get_woocommerce_currency_symbol() . ')',
					'data_type'     => 'price',
					'wrapper_class' => 'form-row form-row-first',
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'            => 'dsb_min_price' . $loop,
					'name'          => 'dsb_min_price[' . $loop . ']',
					'value'         => wc_format_localized_price( (string) $v->get_meta( self::META_FLOOR, true, 'edit' ) ),
					'label'         => __( 'Minimale verkoopprijs', 'dsb-store-manager' ) . ' (' . get_woocommerce_currency_symbol() . ')',
					'data_type'     => 'price',
					'wrapper_class' => 'form-row form-row-last',
				)
			);
		}
		echo '</div>';
	}

	public static function save_variation( $variation, $i ): void {
		// WooCommerce verified the save-variations nonce and edit_products before this action.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! $variation instanceof WC_Product || empty( $_POST['dsb_po_present'][ $i ] ) || ! current_user_can( DSB_SM_Admin::CAP ) ) {
			return;
		}
		$enabled = isset( $_POST['dsb_preorder_enabled'][ $i ] ) && 'yes' === sanitize_key( wp_unslash( $_POST['dsb_preorder_enabled'][ $i ] ) ) ? 'yes' : 'no';
		$min     = self::sanitize_days( isset( $_POST['dsb_preorder_min'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['dsb_preorder_min'][ $i ] ) ) : '' );
		$max     = self::sanitize_days( isset( $_POST['dsb_preorder_max'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['dsb_preorder_max'][ $i ] ) ) : '' );
		$cost    = isset( $_POST['dsb_cost_price'][ $i ] ) ? self::sanitize_money( sanitize_text_field( wp_unslash( $_POST['dsb_cost_price'][ $i ] ) ) ) : null;
		$floor   = isset( $_POST['dsb_min_price'][ $i ] ) ? self::sanitize_money( sanitize_text_field( wp_unslash( $_POST['dsb_min_price'][ $i ] ) ) ) : null;
		// phpcs:enable
		self::apply_fields( $variation, $enabled, $min, $max, $cost, $floor );
	}

	/** Dutch explanation of a block reason, for admin screens. */
	public static function blocked_text( string $reason ): string {
		switch ( $reason ) {
			case 'sale':
				return __( 'Uitverkocht. Pre-order geblokkeerd zolang de sale loopt; de instelling blijft bewaard.', 'dsb-store-manager' );
			case 'no_lead_time':
				return __( 'Uitverkocht. Pre-order staat aan, maar er is geen levertijd ingesteld.', 'dsb-store-manager' );
			default:
				return __( 'Uitverkocht en niet te bestellen.', 'dsb-store-manager' );
		}
	}

	public static function product_screen_css(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}
		echo '<style>#woocommerce-product-data ul.wc-tabs li.dsb_preorder_options a::before{content:"\f508";}'
			. '.dsb-po-rule span,.dsb-po-warning span{display:block;color:#646970;line-height:1.5;}'
			. '.dsb-po-warning span{color:#6b4a00;background:#fcf6e8;border-left:3px solid #dba617;padding:8px 10px;}'
			. '.dsb-po-variation{clear:both;border-top:1px solid #eee;margin-top:8px;padding-top:4px;}'
			. '#woocommerce-product-data .dsb-po-variation__check input.checkbox{margin:2px 8px 0 0!important;}'
			. '.dsb-po-variation__check label{font-weight:600;}'
			. '.dsb-po-variation__check .description{display:block;margin:4px 0 0;}</style>';
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard numbers                                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Real counts for the dashboard: products with pre-orders on, sizes
	 * (variations) the pre-order rule covers under such a product (every
	 * published size that is not individually excluded), and of those sizes
	 * plus the simple products with pre-orders on: the ones without any lead
	 * time and the ones blocked by an active sale.
	 *
	 * @return array{products:int, variations:int, missing_lead_time:int, blocked_by_sale:int}
	 */
	public static function stats(): array {
		global $wpdb;
		$products = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = 'yes' WHERE p.post_type = 'product' AND p.post_status = 'publish'",
				self::META_ENABLED
			)
		);
		$variations = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT v.ID FROM {$wpdb->posts} v
				INNER JOIN {$wpdb->posts} p ON p.ID = v.post_parent AND p.post_status = 'publish'
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value = 'yes'
				LEFT JOIN {$wpdb->postmeta} vx ON vx.post_id = v.ID AND vx.meta_key = %s
				WHERE v.post_type = 'product_variation' AND v.post_status = 'publish'
				AND ( vx.meta_value IS NULL OR vx.meta_value <> 'yes' )",
				self::META_ENABLED,
				self::META_EXCLUDED
			)
		);

		$missing = 0;
		$blocked = 0;
		$items   = $variations;
		foreach ( $products as $id ) {
			if ( 'simple' === WC_Product_Factory::get_product_type( (int) $id ) ) {
				$items[] = $id;
			}
		}
		foreach ( array_map( 'intval', $items ) as $id ) {
			$item = wc_get_product( $id );
			if ( ! $item ) {
				continue;
			}
			if ( null === self::lead_time( $item ) ) {
				++$missing;
			}
			if ( self::sale_blocks( $item ) ) {
				++$blocked;
			}
		}

		return array(
			'products'          => count( $products ),
			'variations'        => count( $variations ),
			'missing_lead_time' => $missing,
			'blocked_by_sale'   => $blocked,
		);
	}
}

add_action( 'dsb_sm_loaded', array( 'DSB_SM_Preorders', 'init' ) );
