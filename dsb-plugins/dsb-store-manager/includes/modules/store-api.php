<?php
/**
 * WooCommerce Store API extension (namespace `dsb`), see CONTRACT.md.
 *
 * Products: `extensions.dsb` = { preorders, lead_time, status, variations[],
 * reference_price, campaign }. Cart items and the cart get a small additive
 * block so the storefront can label pre-order lines and the mixed-cart policy.
 * Nothing here is writable and no cost, margin or floor price is ever exposed.
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

final class DSB_SM_Store_API {

	public const NAMESPACE = 'dsb';

	private static bool $registered = false;

	public static function register(): void {
		if ( self::$registered || ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		self::$registered = true;

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => ProductSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE,
				'data_callback'   => array( self::class, 'product_data' ),
				'schema_callback' => array( self::class, 'product_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartItemSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE,
				'data_callback'   => array( self::class, 'cart_item_data' ),
				'schema_callback' => array( self::class, 'cart_item_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE,
				'data_callback'   => array( self::class, 'cart_data' ),
				'schema_callback' => array( self::class, 'cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Products                                                             */
	/* ------------------------------------------------------------------ */

	/** @param WC_Product $product */
	public static function product_data( $product ): array {
		if ( ! $product instanceof WC_Product ) {
			return self::empty_product();
		}
		$summary = DSB_SM_Preorders::summary( $product );

		return array(
			'preorders'       => (bool) $summary['preorders'],
			'lead_time'       => $summary['lead_time'],
			'status'          => (string) $summary['status'],
			'price'           => isset( $summary['price'] ) && null !== $summary['price'] ? (int) $summary['price'] : null,
			'variations'      => array_map(
				static fn( array $row ) => array(
					'id'        => (int) $row['id'],
					'size'      => (string) $row['size'],
					'status'    => (string) $row['status'],
					'stock'     => null === $row['stock'] ? null : (int) $row['stock'],
					'lead_time' => $row['lead_time'],
					'blocked'   => $row['blocked'],
				),
				$summary['variations']
			),
			'reference_price' => self::reference_price( $product ),
			'campaign'        => self::campaign( $product ),
		);
	}

	private static function empty_product(): array {
		return array(
			'preorders'       => false,
			'lead_time'       => null,
			'status'          => 'in_stock',
			'price'           => null,
			'variations'      => array(),
			'reference_price' => null,
			'campaign'        => null,
		);
	}

	/**
	 * Minor units of the lowest price of the 30 days before the current
	 * reduction, or null when the shown price is not reduced. For a variable
	 * product: the size that sets the "from" price.
	 */
	public static function reference_price( WC_Product $product ): ?int {
		$target = $product;
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices( true );
			if ( empty( $prices['price'] ) ) {
				return null;
			}
			asort( $prices['price'] );
			$target = wc_get_product( (int) array_key_first( $prices['price'] ) );
			if ( ! $target ) {
				return null;
			}
		}
		$reference = DSB_SM_Price_History::reference_price( $target );
		return null === $reference ? null : DSB_SM_Price_History::to_minor( $reference );
	}

	private static function campaign( WC_Product $product ): ?array {
		if ( ! class_exists( 'DSB_SM_Sales' ) ) {
			return null;
		}
		$campaign = DSB_SM_Sales::active_campaign_for_product( $product );
		if ( ! $campaign ) {
			return null;
		}
		return array(
			'id'      => (int) $campaign->id,
			'name'    => (string) $campaign->name,
			'ends_at' => $campaign->ends_at ? DSB_SM_Sales::to_local_iso( (string) $campaign->ends_at ) : null,
		);
	}

	public static function product_schema(): array {
		$lead = array(
			'description' => __( 'Verwachte levertijd in werkdagen, of null.', 'dsb-store-manager' ),
			'type'        => array( 'object', 'null' ),
			'context'     => array( 'view', 'edit' ),
			'readonly'    => true,
			'properties'  => array(
				'min' => array( 'type' => 'integer' ),
				'max' => array( 'type' => 'integer' ),
			),
		);
		return array(
			'preorders'       => array(
				'description' => __( 'Of pre-orders voor dit product aan staan.', 'dsb-store-manager' ),
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'lead_time'       => $lead,
			'status'          => array(
				'description' => __( 'in_stock als er een maat op voorraad is, anders preorder als er een pre-ordermaat is, anders sold_out.', 'dsb-store-manager' ),
				'type'        => 'string',
				'enum'        => array( 'in_stock', 'preorder', 'sold_out' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'price'           => array(
				'description' => __( 'Laagste prijs (minor units) van een bestelbare maat; de "vanaf"-prijs waarmee een volledig uitverkocht pre-orderproduct toch geprijsd wordt. Null als er geen is.', 'dsb-store-manager' ),
				'type'        => array( 'integer', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'variations'      => array(
				'description' => __( 'Elke gepubliceerde maat, ook uitverkochte.', 'dsb-store-manager' ),
				'type'        => 'array',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
				'items'       => array(
					'type'       => 'object',
					'properties' => array(
						'id'        => array( 'type' => 'integer' ),
						'size'      => array( 'type' => 'string' ),
						'status'    => array(
							'type' => 'string',
							'enum' => array( 'in_stock', 'preorder', 'sold_out' ),
						),
						'stock'     => array( 'type' => array( 'integer', 'null' ) ),
						'lead_time' => $lead,
						'blocked'   => array(
							'type' => array( 'string', 'null' ),
							'enum' => array( 'sale', 'no_lead_time', 'disabled', null ),
						),
					),
				),
			),
			'reference_price' => array(
				'description' => __( 'Laagste prijs van de 30 dagen vóór de huidige korting, in centen; null zonder korting.', 'dsb-store-manager' ),
				'type'        => array( 'integer', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'campaign'        => array(
				'description' => __( 'De actieve sale-campagne van dit product.', 'dsb-store-manager' ),
				'type'        => array( 'object', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
				'properties'  => array(
					'id'      => array( 'type' => 'integer' ),
					'name'    => array( 'type' => 'string' ),
					'ends_at' => array( 'type' => array( 'string', 'null' ) ),
				),
			),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Cart                                                                 */
	/* ------------------------------------------------------------------ */

	/** @param array $cart_item */
	public static function cart_item_data( $cart_item ): array {
		$data = is_array( $cart_item ) ? ( $cart_item[ DSB_SM_Preorders::CART_KEY ] ?? null ) : null;
		if ( ! is_array( $data ) ) {
			return array(
				'preorder'  => false,
				'lead_time' => null,
				'label'     => null,
			);
		}
		$lead  = array(
			'min' => (int) $data['min'],
			'max' => (int) $data['max'],
		);
		$copy  = DSB_SM_Settings::get( 'copy' );
		$label = dsb_sm_fill( (string) ( $copy['preorder_cart'] ?? 'Pre-order · verwachte levertijd {lead_time}' ), array( 'lead_time' => DSB_SM_Preorders::lead_label( $lead ) ) );
		return array(
			'preorder'  => true,
			'lead_time' => $lead,
			'label'     => $label,
		);
	}

	public static function cart_item_schema(): array {
		return array(
			'preorder'  => array(
				'type'     => 'boolean',
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
			'lead_time' => array(
				'type'       => array( 'object', 'null' ),
				'context'    => array( 'view', 'edit' ),
				'readonly'   => true,
				'properties' => array(
					'min' => array( 'type' => 'integer' ),
					'max' => array( 'type' => 'integer' ),
				),
			),
			'label'     => array(
				'type'     => array( 'string', 'null' ),
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
		);
	}

	public static function cart_data(): array {
		$state = DSB_SM_Preorders::cart_state();
		$text  = DSB_SM_Preorders::mixed_text( $state['mixed'] );
		return array(
			'has_preorder' => $state['has_preorder'],
			'mixed'        => $state['mixed'],
			'notice'       => '' !== $text ? $text : null,
		);
	}

	public static function cart_schema(): array {
		return array(
			'has_preorder' => array(
				'type'     => 'boolean',
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
			'mixed'        => array(
				'type'     => 'boolean',
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
			'notice'       => array(
				'type'     => array( 'string', 'null' ),
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
		);
	}
}

// WooCommerce fires this while loading; our plugin file loads earlier (alphabetical), and
// the fallback covers the case where it has already fired.
add_action( 'woocommerce_blocks_loaded', array( 'DSB_SM_Store_API', 'register' ) );
add_action(
	'dsb_sm_loaded',
	static function () {
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			DSB_SM_Store_API::register();
		}
	}
);
