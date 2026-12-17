<?php
/**
 * Public, read-only REST API for the storefront (namespace dsb/v1).
 *
 *   GET /wp-json/dsb/v1/storefront   all public settings, images resolved
 *   GET /wp-json/dsb/v1/reviews      published reviews with publication consent
 *
 * There are no write routes. Nothing here returns cost prices, margins,
 * minimum prices, customer data, the log, or the revalidation URL/secret: the
 * storefront payload is built only from the public settings areas.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Rest {

	public const NS        = 'dsb/v1';
	public const TRANSIENT = 'dsb_sm_storefront';

	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		// Images change outside our forms too: alt text, deleted attachments.
		add_action( 'delete_attachment', array( self::class, 'flush' ) );
		add_action( 'edit_attachment', array( self::class, 'flush' ) );
	}

	public static function flush(): void {
		delete_transient( self::TRANSIENT );
	}

	public static function routes(): void {
		register_rest_route(
			self::NS,
			'/storefront',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'storefront' ),
				'permission_callback' => '__return_true',
				'args'                => array(),
			)
		);

		register_rest_route(
			self::NS,
			'/reviews',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'reviews' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'type'    => array(
						'type'              => 'string',
						'enum'              => array( 'store', 'product', 'all' ),
						'default'           => 'all',
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => 'rest_validate_request_arg',
					),
					'product' => array(
						'type'              => 'integer',
						'minimum'           => 0,
						'default'           => 0,
						'sanitize_callback' => 'absint',
						'validate_callback' => 'rest_validate_request_arg',
					),
					'limit'   => array(
						'type'              => 'integer',
						'minimum'           => 1,
						'maximum'           => 100,
						'default'           => 24,
						'sanitize_callback' => 'absint',
						'validate_callback' => 'rest_validate_request_arg',
					),
				),
			)
		);
	}

	/** The public settings object: defaults.json shape, images and links resolved. */
	public static function payload(): array {
		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		DSB_SM_Settings::flush_cache();
		$data = dsb_sm_resolve_tree( DSB_SM_Settings::all() );

		$data['updated_at']     = (int) get_option( DSB_SM_Settings::PREFIX . 'updated_at', 0 );
		$data['plugin_version'] = DSB_SM_VERSION;

		// The manual product order lives outside the settings areas (its keys are
		// dynamic, one per context), so it is added here as plain id lists.
		if ( class_exists( 'DSB_SM_Ordering' ) ) {
			$data['ordering'] = DSB_SM_Ordering::map();
		}

		set_transient( self::TRANSIENT, $data, HOUR_IN_SECONDS );
		return $data;
	}

	public static function storefront(): WP_REST_Response {
		$response = new WP_REST_Response( self::payload(), 200 );
		$response->header( 'Cache-Control', 'public, max-age=60' );
		self::short_server_cache();
		return $response;
	}

	public static function reviews( WP_REST_Request $request ): WP_REST_Response {
		$items = class_exists( 'DSB_SM_Reviews' )
			? DSB_SM_Reviews::public_reviews(
				(string) $request->get_param( 'type' ),
				(int) $request->get_param( 'product' ),
				(int) $request->get_param( 'limit' )
			)
			: array();

		$response = new WP_REST_Response( $items, 200 );
		$response->header( 'Cache-Control', 'public, max-age=60' );
		self::short_server_cache();
		return $response;
	}

	/** A page cache in front (LiteSpeed) keeps these a minute, not its REST default. */
	private static function short_server_cache(): void {
		do_action( 'litespeed_control_set_ttl', 60 );
	}
}

DSB_SM_Rest::init();
