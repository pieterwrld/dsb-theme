<?php
/**
 * Updates: put a new version of the theme and/or this plugin live straight
 * from the repository, without SSH and without uploading ZIPs. Used by a
 * trusted client (Claude) through a proxy that holds the deploy key.
 *
 * Safety, in order:
 *  - Off until an administrator makes a deploy key under Updates. Only a
 *    hash of the key is stored and the key is shown once. Revoking it turns
 *    deploying off at once.
 *  - Only the head of an allowed branch of the fixed repository can go live,
 *    and only when it is exactly the commit the client names. A commit that
 *    exists only in a fork can therefore never be deployed.
 *  - The archive comes over HTTPS from GitHub; its comment and top folder
 *    must name the same commit.
 *  - Only the theme and plugin folders are extracted, every path is checked,
 *    and every PHP file must parse before anything live changes.
 *  - Folders are swapped by rename; the previous version is kept as a
 *    release. The home page, /merken/, a product page, the storefront REST
 *    route and admin-ajax are then loaded; a server error puts every swapped
 *    folder back automatically.
 *  - One deploy at a time. Every deploy and rollback is logged; caches are
 *    purged after a change.
 *
 * Preview: any page with ?dsb-preview=1 and a valid X-DSB-Deploy-Token
 * header is rendered with dsb-theme, uncached, while another theme is
 * active. Visitors without the key never see it.
 *
 * REST (namespace dsb/v1), every route behind header X-DSB-Deploy-Token:
 *   GET  /deploy           status: versions, live commits, kept releases
 *   POST /deploy           {"sha": "<40 hex>", "targets": ["plugin","theme"], "branch": "…", "force": false}
 *   POST /deploy/rollback  {"targets": ["theme"], "release": "…"}  a kept release back (default: the newest)
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Deploy {

	public const REPO           = 'pieterwrld/dsb-theme';
	public const DEFAULT_BRANCH = 'claude/determined-gauss-w4imee';
	public const HEADER         = 'X-DSB-Deploy-Token';
	public const PAGE           = 'dsb-sm-updates';

	public const OPT_KEY      = 'dsb_sm_deploy_key';
	public const OPT_BRANCHES = 'dsb_sm_deploy_branches';
	public const OPT_STATE    = 'dsb_sm_deploy_state';
	public const OPT_LOCK     = 'dsb_sm_deploy_lock';
	public const OPT_PREV     = 'dsb_sm_previous_theme';

	private const KEEP       = 3;
	private const MAX_ZIP    = 80 * MB_IN_BYTES;
	private const MAX_FILES  = 4000;
	private const MAX_BYTES  = 200 * MB_IN_BYTES;
	private const MAX_FAILS  = 20;
	private const MARKER     = '.dsb-release.json';
	private const LOCK_STALE = 15 * MINUTE_IN_SECONDS;

	public static function init(): void {
		self::maybe_preview();
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		// themes.php switches to a default theme when the active one looks
		// incomplete. During the microseconds of a swap it would, so skip
		// that check while a deploy holds the lock.
		add_filter( 'validate_current_theme', static fn( $validate ) => null === self::lock_age() ? $validate : false );

		add_action( 'admin_post_dsb_sm_deploy_key_create', array( self::class, 'handle_key_create' ) );
		add_action( 'admin_post_dsb_sm_deploy_key_revoke', array( self::class, 'handle_key_revoke' ) );
		add_action( 'admin_post_dsb_sm_deploy_rollback', array( self::class, 'handle_rollback' ) );
		DSB_SM_Admin::register_saver( 'deploy', array( self::class, 'save_settings' ) );
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Targets, paths, state                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * What can be deployed, in swap order: the plugin first, so its filters
	 * are in place while the theme folder is swapped.
	 */
	public static function targets(): array {
		$plugin_folder = dirname( plugin_basename( DSB_SM_FILE ) );
		return array(
			'plugin' => array(
				'label'  => __( 'Plugin', 'dsb-store-manager' ),
				'source' => 'dsb-plugins/dsb-store-manager/',
				'skip'   => array( 'tests/' ),
				'live'   => WP_PLUGIN_DIR . '/' . ( '.' !== $plugin_folder ? $plugin_folder : 'dsb-store-manager' ),
				'main'   => 'dsb-store-manager.php',
				'name'   => array( 'Plugin Name', 'DSB Store Manager' ),
			),
			'theme'  => array(
				'label'  => __( 'Thema', 'dsb-store-manager' ),
				'source' => 'wp-theme/dsb-theme/',
				'skip'   => array(),
				'live'   => get_theme_root( 'dsb-theme' ) . '/dsb-theme',
				'main'   => 'style.css',
				'name'   => array( 'Theme Name', 'DripStoreBro' ),
			),
		);
	}

	private static function base_dir(): string {
		return WP_CONTENT_DIR . '/dsb-deploy';
	}

	/** Creates the work folders, closed to the web. */
	private static function prepare_dirs(): bool {
		$base = self::base_dir();
		foreach ( array( $base, $base . '/releases', $base . '/releases/failed', $base . '/staging' ) as $dir ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
		}
		if ( ! file_exists( $base . '/.htaccess' ) ) {
			file_put_contents( $base . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $base . '/index.php' ) ) {
			file_put_contents( $base . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return is_writable( $base . '/releases' ) && is_writable( $base . '/staging' );
	}

	public static function branches(): array {
		$raw = (string) get_option( self::OPT_BRANCHES, self::DEFAULT_BRANCH );
		return array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ) ) );
	}

	private static function state(): array {
		return (array) get_option( self::OPT_STATE, array() );
	}

	private static function save_state( array $state ): void {
		update_option( self::OPT_STATE, $state, false );
	}

	public static function has_key(): bool {
		$key = (array) get_option( self::OPT_KEY, array() );
		return ! empty( $key['hash'] );
	}

	/** The release marker in a folder: which commit it holds, or []. */
	private static function marker( string $dir ): array {
		$file = $dir . '/' . self::MARKER;
		if ( ! is_file( $file ) ) {
			return array();
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return is_array( $data ) ? $data : array();
	}

	private static function header_value( string $file, string $header ): string {
		if ( ! is_file( $file ) ) {
			return '';
		}
		$data = get_file_data( $file, array( 'v' => $header ) );
		return (string) $data['v'];
	}

	/**
	 * Kept releases of a target, newest first.
	 *
	 * @return array<int, array{name: string, path: string, time: int, sha: string}>
	 */
	public static function releases( string $target ): array {
		$out = array();
		foreach ( glob( self::base_dir() . '/releases/' . $target . '-*' ) ?: array() as $path ) {
			if ( ! preg_match( '/^' . preg_quote( $target, '/' ) . '-(\d{14})-([a-z0-9]+)$/', basename( $path ), $m ) ) {
				continue;
			}
			$marker = self::marker( $path );
			$time   = DateTimeImmutable::createFromFormat( 'YmdHis', $m[1], new DateTimeZone( 'UTC' ) );
			$out[]  = array(
				'name' => basename( $path ),
				'path' => $path,
				'time' => $time ? $time->getTimestamp() : 0,
				'sha'  => (string) ( $marker['sha'] ?? '' ),
			);
		}
		usort( $out, static fn( $a, $b ) => strcmp( $b['name'], $a['name'] ) );
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* REST                                                                 */
	/* ------------------------------------------------------------------ */

	public static function routes(): void {
		$targets = array_keys( self::targets() );
		register_rest_route(
			'dsb/v1',
			'/deploy',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'rest_status' ),
					'permission_callback' => array( self::class, 'permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'rest_deploy' ),
					'permission_callback' => array( self::class, 'permission' ),
					'args'                => array(
						'sha'     => array(
							'type'     => 'string',
							'required' => true,
							'pattern'  => '^[0-9a-fA-F]{40}$',
						),
						'targets' => array(
							'type'    => 'array',
							'items'   => array(
								'type' => 'string',
								'enum' => $targets,
							),
							'default' => $targets,
						),
						'branch'  => array(
							'type'    => 'string',
							'default' => '',
						),
						'force'   => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				),
			)
		);
		register_rest_route(
			'dsb/v1',
			'/deploy/theme',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'rest_theme' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => array(
					'theme' => array(
						'type'     => 'string',
						'required' => true,
						'pattern'  => '^[a-z0-9_-]{1,64}$',
					),
				),
			)
		);
		register_rest_route(
			'dsb/v1',
			'/deploy/rollback',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'rest_rollback' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => array(
					'targets' => array(
						'type'     => 'array',
						'items'    => array(
							'type' => 'string',
							'enum' => $targets,
						),
						'required' => true,
					),
					'release' => array(
						'type'    => 'string',
						'default' => '',
						'pattern' => '^$|^[a-z]+-[0-9]{14}-[a-z0-9]+$',
					),
				),
			)
		);
		register_rest_route(
			'dsb/v1',
			'/deploy/sections',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'rest_sections' ),
				'permission_callback' => array( self::class, 'permission' ),
				'args'                => array(
					'set'   => array(
						'type'    => 'object',
						'default' => array(),
					),
					'order' => array(
						'type'    => 'array',
						'items'   => array( 'type' => 'string' ),
						'default' => array(),
					),
				),
			)
		);
	}

	/** Key check for every deploy route. Failures are counted per address. */
	public static function permission( WP_REST_Request $request ) {
		self::no_cache();
		$key = (array) get_option( self::OPT_KEY, array() );
		if ( empty( $key['hash'] ) ) {
			return new WP_Error( 'dsb_deploy_off', 'Deploy staat uit. Maak eerst een deploy-sleutel in DSB Store Manager → Updates.', array( 'status' => 403 ) );
		}
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$fails = 'dsb_sm_deploy_fail_' . md5( $ip );
		$count = (int) get_transient( $fails );
		if ( $count >= self::MAX_FAILS ) {
			return new WP_Error( 'dsb_deploy_throttled', 'Te veel mislukte pogingen. Probeer het over een kwartier opnieuw.', array( 'status' => 429 ) );
		}
		$token = (string) $request->get_header( self::HEADER );
		if ( '' === $token || ! hash_equals( (string) $key['hash'], hash( 'sha256', $token ) ) ) {
			set_transient( $fails, $count + 1, 15 * MINUTE_IN_SECONDS );
			return new WP_Error( 'dsb_deploy_auth', 'Ongeldige deploy-sleutel.', array( 'status' => 401 ) );
		}
		return true;
	}

	private static function no_cache(): void {
		if ( ! headers_sent() ) {
			nocache_headers();
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'dsb deploy' );
	}

	private static function respond( array $data, int $status = 200 ): WP_REST_Response {
		$response = new WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	public static function rest_status(): WP_REST_Response {
		return self::respond( self::status() );
	}

	/**
	 * Turn homepage sections on/off and (optionally) reorder them — the same
	 * thing the Secties tab does, but over the authenticated deploy channel so
	 * the layout can be adjusted from the build tooling. Scoped to known
	 * section ids only: it cannot touch prices, content or any other setting.
	 */
	public static function rest_sections( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'DSB_SM_Homepage_Page' ) ) {
			return self::respond( array( 'ok' => false, 'message' => 'Homepage-module niet geladen.' ), 500 );
		}
		$known = array_keys( DSB_SM_Homepage_Page::sections() );
		$set   = (array) $request->get_param( 'set' );
		$order = array_values( array_filter( array_map( 'strval', (array) $request->get_param( 'order' ) ), static fn( $id ) => in_array( $id, $known, true ) ) );

		$home     = (array) DSB_SM_Settings::get( 'homepage' );
		$sections = array();
		$seen     = array();
		foreach ( (array) ( $home['sections'] ?? array() ) as $s ) {
			$id = (string) ( $s['id'] ?? '' );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				continue;
			}
			$seen[ $id ]  = true;
			$sections[ $id ] = array(
				'id'      => $id,
				'enabled' => ! empty( $s['enabled'] ),
			);
		}
		/* Any known section missing from the stored list is added (disabled). */
		foreach ( $known as $id ) {
			if ( ! isset( $sections[ $id ] ) ) {
				$sections[ $id ] = array( 'id' => $id, 'enabled' => false );
			}
		}
		/* Apply the on/off changes. */
		foreach ( $set as $id => $on ) {
			$id = (string) $id;
			if ( isset( $sections[ $id ] ) ) {
				$sections[ $id ]['enabled'] = (bool) filter_var( $on, FILTER_VALIDATE_BOOLEAN );
			}
		}
		/* Reorder: listed ids first in the given order, the rest after. */
		if ( $order ) {
			$ordered = array();
			foreach ( $order as $id ) {
				if ( isset( $sections[ $id ] ) ) {
					$ordered[ $id ] = $sections[ $id ];
				}
			}
			foreach ( $sections as $id => $s ) {
				if ( ! isset( $ordered[ $id ] ) ) {
					$ordered[ $id ] = $s;
				}
			}
			$sections = $ordered;
		}

		$home['sections'] = array_values( $sections );
		DSB_SM_Settings::update( 'homepage', $home );
		if ( function_exists( 'dsb_sm_storefront_changed' ) ) {
			dsb_sm_storefront_changed( array( 'homepage' ) );
		}
		if ( class_exists( 'DSB_SM_Log' ) ) {
			DSB_SM_Log::add( 'deploy', 'Homepage-secties bijgewerkt via deploy-kanaal.' );
		}

		$enabled = array();
		foreach ( $home['sections'] as $s ) {
			if ( ! empty( $s['enabled'] ) ) {
				$enabled[] = $s['id'];
			}
		}
		return self::respond(
			array(
				'ok'       => true,
				'enabled'  => $enabled,
				'order'    => array_map( static fn( $s ) => $s['id'], $home['sections'] ),
				'message'  => 'Homepage-secties bijgewerkt.',
			)
		);
	}

	/**
	 * What the storefront has to work with at checkout: the active plugins
	 * (name and version), every payment gateway WooCommerce knows with whether
	 * it is switched on, and how the cart and checkout pages are built. Names
	 * and switches only — never a gateway's settings, which hold its keys.
	 */
	private static function shop_facts(): array {
		$plugins = array();
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all = get_plugins();
		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			$plugins[] = array(
				'file'    => (string) $file,
				'name'    => (string) ( $all[ $file ]['Name'] ?? $file ),
				'version' => (string) ( $all[ $file ]['Version'] ?? '' ),
			);
		}
		// Installed but switched off: names only, so a module the owner means
		// ("the payment plugin") can be found without guessing.
		$inactive = array();
		foreach ( $all as $file => $data ) {
			if ( ! is_plugin_active( $file ) ) {
				$inactive[] = array(
					'file'    => (string) $file,
					'name'    => (string) ( $data['Name'] ?? $file ),
					'version' => (string) ( $data['Version'] ?? '' ),
				);
			}
		}
		$gateways = array();
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $g ) {
				$file = '';
				try {
					$file = (string) ( new ReflectionClass( $g ) )->getFileName();
				} catch ( Throwable $e ) {
					$file = '';
				}
				$gateways[] = array(
					'id'           => (string) $id,
					'title'        => wp_strip_all_tags( (string) $g->get_title() ),
					'method_title' => wp_strip_all_tags( (string) $g->get_method_title() ),
					'enabled'      => 'yes' === $g->enabled,
					'available'    => 'yes' === $g->enabled && $g->is_available(),
					'source'       => '' !== $file ? str_replace( wp_normalize_path( WP_CONTENT_DIR ), 'wp-content', wp_normalize_path( $file ) ) : '',
				);
			}
		}
		$pages = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $which ) {
			$id   = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $which ) : 0;
			$post = $id > 0 ? get_post( $id ) : null;
			$body = $post ? (string) $post->post_content : '';

			$pages[ $which ] = array(
				'id'        => $id,
				'path'      => $post ? (string) wp_parse_url( (string) get_permalink( $post ), PHP_URL_PATH ) : '',
				'shortcode' => false !== strpos( $body, '[woocommerce_' . $which ) || ( 'myaccount' === $which && false !== strpos( $body, '[woocommerce_my_account' ) ),
				'block'     => false !== strpos( $body, '<!-- wp:woocommerce/' ),
				'elementor' => $post && 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ),
			);
		}
		return array(
			'plugins'  => $plugins,
			'inactive' => $inactive,
			'gateways' => $gateways,
			'pages'    => $pages,
			'currency' => function_exists( 'get_woocommerce_currency' ) ? array(
				'code'     => get_woocommerce_currency(),
				'decimal'  => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
			) : null,
		);
	}

	public static function status(): array {
		$state = self::state();
		$out   = array(
			'repo'         => self::REPO,
			'branches'     => self::branches(),
			'busy_for'     => self::lock_age(),
			'php'          => PHP_VERSION,
			'wordpress'    => get_bloginfo( 'version' ),
			'woocommerce'  => defined( 'WC_VERSION' ) ? WC_VERSION : null,
			'active_theme' => get_stylesheet(),
			'switch'       => array(
				'previous_theme'       => (string) get_option( self::OPT_PREV, '' ),
				'image_sizes_recorded' => false !== get_option( 'dsb_wc_image_sizes' ),
				'old_theme_plugins'    => function_exists( 'dsb_sm_old_theme_plugins' ) ? dsb_sm_old_theme_plugins() : array(),
				'paused_plugins'       => get_option( 'dsb_sm_paused_plugins', null ),
			),
			'shop'         => self::shop_facts(),
			'zip'          => class_exists( 'ZipArchive' ),
			'file_mods'    => self::file_mods_allowed(),
			'targets'      => array(),
			'last'         => $state['last'] ?? null,
		);
		foreach ( self::targets() as $id => $t ) {
			$marker                = self::marker( $t['live'] );
			$out['targets'][ $id ] = array(
				'installed'   => is_dir( $t['live'] ),
				'version'     => self::header_value( $t['live'] . '/' . $t['main'], 'Version' ),
				'sha'         => (string) ( $marker['sha'] ?? '' ),
				'branch'      => (string) ( $marker['branch'] ?? '' ),
				'deployed_at' => ! empty( $marker['time'] ) ? gmdate( 'c', (int) $marker['time'] ) : null,
				'releases'    => array_map(
					static fn( $r ) => array(
						'name' => $r['name'],
						'sha'  => $r['sha'],
						'time' => $r['time'] ? gmdate( 'c', $r['time'] ) : null,
					),
					self::releases( $id )
				),
			);
		}
		return $out;
	}

	public static function rest_deploy( WP_REST_Request $request ) {
		$sha     = strtolower( (string) $request->get_param( 'sha' ) );
		$targets = self::ordered_targets( (array) $request->get_param( 'targets' ) );
		$branch  = trim( (string) $request->get_param( 'branch' ) );
		$branch  = '' !== $branch ? $branch : ( self::branches()[0] ?? '' );

		if ( ! $targets ) {
			return new WP_Error( 'dsb_deploy_targets', 'Kies wat er live moet: theme en/of plugin.', array( 'status' => 400 ) );
		}
		if ( ! in_array( $branch, self::branches(), true ) ) {
			return new WP_Error( 'dsb_deploy_branch', sprintf( 'Branch "%s" is niet toegestaan. Toegestaan: %s.', $branch, implode( ', ', self::branches() ) ), array( 'status' => 403 ) );
		}
		if ( ! self::lock() ) {
			return new WP_Error( 'dsb_deploy_busy', 'Er loopt al een deploy. Probeer het zo opnieuw.', array( 'status' => 409 ) );
		}
		try {
			$result = self::deploy( $sha, $branch, $targets, (bool) $request->get_param( 'force' ) );
		} finally {
			self::unlock();
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$reset = array_filter( array_map( 'sanitize_key', (array) $request->get_param( 'reset_areas' ) ) );
		if ( $result['ok'] && $reset ) {
			$result['reset_areas'] = self::reset_areas( $reset );
		}
		return self::respond( $result, $result['ok'] ? 200 : 502 );
	}

	private static function reset_areas( array $areas ): array {
		$valid  = DSB_SM_Settings::areas();
		$done   = array();
		foreach ( $areas as $area ) {
			if ( in_array( $area, $valid, true ) ) {
				DSB_SM_Settings::reset( $area );
				$done[] = $area;
			}
		}
		if ( $done ) {
			DSB_SM_Settings::flush_cache();
			if ( function_exists( 'dsb_sm_storefront_changed' ) ) {
				dsb_sm_storefront_changed( array( 'dsb-config' ) );
			}
		}
		return $done;
	}

	public static function rest_rollback( WP_REST_Request $request ) {
		$targets = self::ordered_targets( (array) $request->get_param( 'targets' ) );
		if ( ! $targets ) {
			return new WP_Error( 'dsb_deploy_targets', 'Kies wat er terug moet: theme en/of plugin.', array( 'status' => 400 ) );
		}
		$named = (string) $request->get_param( 'release' );
		if ( '' !== $named && 1 !== count( $targets ) ) {
			return new WP_Error( 'dsb_deploy_release', 'Een versienaam kan alleen bij één onderdeel.', array( 'status' => 400 ) );
		}
		$choice = array();
		foreach ( $targets as $target ) {
			$releases = self::releases( $target );
			if ( ! $releases ) {
				return new WP_Error( 'dsb_deploy_no_release', sprintf( 'Er is geen eerdere versie van %s bewaard.', $target ), array( 'status' => 404 ) );
			}
			$choice[ $target ] = '' !== $named ? $named : $releases[0]['name'];
		}
		if ( ! self::lock() ) {
			return new WP_Error( 'dsb_deploy_busy', 'Er loopt al een deploy. Probeer het zo opnieuw.', array( 'status' => 409 ) );
		}
		try {
			$result = self::rollback( $choice, 'api' );
		} finally {
			self::unlock();
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return self::respond( $result, $result['ok'] ? 200 : 502 );
	}

	/**
	 * Switches the active theme: to dsb-theme, or back to the theme that was
	 * active before it. The switch is checked like a deploy (home, brands, a
	 * product, the cart, the storefront API); when a check fails, the theme
	 * that was active is switched on again at once. The previous theme's own
	 * plugins are paused and resumed with it (modules/theme-switch.php).
	 */
	public static function rest_theme( WP_REST_Request $request ) {
		$to   = (string) $request->get_param( 'theme' );
		$from = (string) get_option( 'stylesheet' );
		$back = (string) get_option( self::OPT_PREV, '' );
		if ( 'dsb-theme' !== $to && $to !== $back ) {
			return new WP_Error( 'dsb_deploy_theme', sprintf( 'Zo kan alleen het DSB-thema aan, of het thema van vóór de omschakeling (%s).', '' !== $back ? $back : 'nog niet bekend' ), array( 'status' => 403 ) );
		}
		if ( $to === $from ) {
			return self::respond(
				array(
					'ok'        => true,
					'unchanged' => true,
					'theme'     => $to,
					'message'   => 'Dit thema staat al aan.',
				)
			);
		}
		$theme = wp_get_theme( $to );
		if ( ! $theme->exists() || $theme->errors() ) {
			return new WP_Error( 'dsb_deploy_theme_missing', sprintf( 'Thema "%s" is niet (volledig) geïnstalleerd.', $to ), array( 'status' => 404 ) );
		}
		if ( ! self::lock() ) {
			return new WP_Error( 'dsb_deploy_busy', 'Er loopt al een deploy. Probeer het zo opnieuw.', array( 'status' => 409 ) );
		}
		try {
			$result = self::switch_to( $to, $from );
		} finally {
			self::unlock();
		}
		return self::respond( $result, $result['ok'] ? 200 : 502 );
	}

	private static function switch_to( string $to, string $from ): array {
		$name = static fn( string $slug ): string => (string) wp_get_theme( $slug )->get( 'Name' );
		if ( 'dsb-theme' === $to ) {
			update_option( self::OPT_PREV, $from, false );
		}
		switch_theme( $to );
		self::flush_caches();
		try {
			$checks = self::health_check();
		} catch ( Throwable $e ) {
			$checks = array(
				'verified' => false,
				'failed'   => array( 'check: ' . $e->getMessage() ),
				'results'  => array(),
			);
		}
		if ( $checks['verified'] && ! $checks['failed'] ) {
			$message = sprintf( 'Thema omgeschakeld: %1$s staat aan (was %2$s).', $name( $to ), $name( $from ) );
			self::record( 'theme', true, '', '', array( 'theme' ), $message, $checks );
			return array(
				'ok'       => true,
				'theme'    => $to,
				'previous' => $from,
				'message'  => $message,
				'checks'   => $checks,
				'paused'   => get_option( 'dsb_sm_paused_plugins', null ),
			);
		}
		switch_theme( $from );
		self::flush_caches();
		$after   = self::health_check();
		$why     = $checks['failed'] ? implode( ', ', $checks['failed'] ) : 'de controle bereikte de site niet';
		$message = sprintf( 'Omschakelen naar %1$s mislukt (%2$s): %3$s staat weer aan.', $name( $to ), $why, $name( $from ) );
		self::record( 'theme', false, '', '', array( 'theme' ), $message, $checks );
		return array(
			'ok'          => false,
			'rolled_back' => true,
			'theme'       => $from,
			'message'     => $message,
			'checks'      => $checks,
			'after'       => $after,
		);
	}

	/** Valid target ids, in swap order. */
	private static function ordered_targets( array $wanted ): array {
		$wanted = array_map( 'strval', $wanted );
		return array_values( array_filter( array_keys( self::targets() ), static fn( $t ) => in_array( $t, $wanted, true ) ) );
	}

	/**
	 * Renders this request with dsb-theme for the key holder, so a new theme
	 * can be checked on the real shop before it is switched on. Runs while
	 * plugins load, before WordPress picks the theme.
	 */
	private static function maybe_preview(): void {
		if ( empty( $_GET['dsb-preview'] ) || empty( $_SERVER['HTTP_X_DSB_DEPLOY_TOKEN'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$key   = (array) get_option( self::OPT_KEY, array() );
		$token = (string) wp_unslash( $_SERVER['HTTP_X_DSB_DEPLOY_TOKEN'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only hashed.
		if ( empty( $key['hash'] ) || ! hash_equals( (string) $key['hash'], hash( 'sha256', $token ) ) ) {
			return;
		}
		if ( ! is_file( get_theme_root( 'dsb-theme' ) . '/dsb-theme/style.css' ) ) {
			return;
		}
		$theme = static fn() => 'dsb-theme';
		add_filter( 'stylesheet', $theme, 99 );
		add_filter( 'template', $theme, 99 );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		add_action( 'init', static fn() => do_action( 'litespeed_control_set_nocache', 'dsb preview' ), 1 );
		add_action( 'send_headers', 'nocache_headers' );
		add_action( 'send_headers', static fn() => header( 'X-Robots-Tag: noindex' ) );
		// The switch pauses the previous theme's own plugins
		// (modules/theme-switch.php): the preview leaves them out as well.
		add_action(
			'plugin_loaded',
			static function ( $file ): void {
				if ( function_exists( 'dsb_sm_mute_old_theme_plugin' ) ) {
					dsb_sm_mute_old_theme_plugin( (string) $file );
				}
			}
		);
		// A fatal error in the preview shows its message to the key holder
		// (only), so it can be fixed before the theme goes live.
		add_filter(
			'wp_php_error_message',
			static function ( $message, $error ) {
				if ( is_array( $error ) && isset( $error['message'] ) ) {
					$message .= '<pre id="dsb-preview-error">' . esc_html( sprintf( '%s (%s:%d)', $error['message'], $error['file'] ?? '', $error['line'] ?? 0 ) ) . '</pre>';
				}
				return $message;
			},
			10,
			2
		);
	}

	/* ------------------------------------------------------------------ */
	/* Lock                                                                 */
	/* ------------------------------------------------------------------ */

	private static function lock(): bool {
		if ( add_option( self::OPT_LOCK, time(), '', false ) ) {
			return true;
		}
		$since = (int) get_option( self::OPT_LOCK, 0 );
		if ( $since && time() - $since > self::LOCK_STALE ) {
			delete_option( self::OPT_LOCK );
			return add_option( self::OPT_LOCK, time(), '', false );
		}
		return false;
	}

	private static function unlock(): void {
		delete_option( self::OPT_LOCK );
	}

	/** Seconds the current deploy has been running, or null when none is. */
	public static function lock_age(): ?int {
		$since = get_option( self::OPT_LOCK, false );
		return false === $since ? null : max( 0, time() - (int) $since );
	}

	private static function file_mods_allowed(): bool {
		return wp_is_file_mod_allowed( 'dsb_deploy' ) && ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
	}

	/* ------------------------------------------------------------------ */
	/* Deploy                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * @param string[] $targets In swap order.
	 * @return array|WP_Error Array with 'ok' => bool; WP_Error when nothing live changed.
	 */
	public static function deploy( string $sha, string $branch, array $targets, bool $force = false ) {
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		ignore_user_abort( true );
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$all = self::targets();
		if ( ! self::file_mods_allowed() ) {
			return new WP_Error( 'dsb_deploy_mods', 'Bestanden wijzigen is uitgezet op deze site (DISALLOW_FILE_MODS).', array( 'status' => 403 ) );
		}
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'dsb_deploy_zip', 'PHP mist ZipArchive op deze server; upload de ZIP in wp-admin.', array( 'status' => 500 ) );
		}
		if ( 'direct' !== get_filesystem_method( array(), WP_CONTENT_DIR ) ) {
			return new WP_Error( 'dsb_deploy_fs', 'WordPress kan hier niet zelf bestanden schrijven; upload de ZIP in wp-admin.', array( 'status' => 500 ) );
		}
		if ( ! self::prepare_dirs() ) {
			return new WP_Error( 'dsb_deploy_dirs', 'De map wp-content/dsb-deploy kan niet worden gemaakt of beschreven.', array( 'status' => 500 ) );
		}

		if ( ! $force ) {
			$same = array_filter( $targets, static fn( $t ) => ( self::marker( $all[ $t ]['live'] )['sha'] ?? '' ) === $sha );
			if ( count( $same ) === count( $targets ) ) {
				return array(
					'ok'        => true,
					'unchanged' => true,
					'sha'       => $sha,
					'message'   => 'Deze versie staat al live.',
				);
			}
		}

		$head = self::branch_head( $branch );
		if ( is_wp_error( $head ) ) {
			return $head;
		}
		if ( $head !== $sha ) {
			return new WP_Error( 'dsb_deploy_not_head', sprintf( 'Branch %1$s staat op %2$s, niet op %3$s. Alleen de nieuwste versie van de branch kan live.', $branch, substr( $head, 0, 7 ), substr( $sha, 0, 7 ) ), array( 'status' => 409 ) );
		}

		$zip_file = self::download( $sha );
		if ( is_wp_error( $zip_file ) ) {
			return $zip_file;
		}

		$staged = array();
		$failed = null;
		foreach ( $targets as $target ) {
			$dir = self::stage( $zip_file, $sha, $branch, $target );
			if ( is_wp_error( $dir ) ) {
				$failed = $dir;
				break;
			}
			$staged[ $target ] = $dir;
		}
		wp_delete_file( $zip_file );
		if ( $failed ) {
			array_map( array( self::class, 'remove_dir' ), $staged );
			return $failed;
		}

		// Swap. From here on the site runs the new files.
		$swapped = array();
		$stamp   = gmdate( 'YmdHis' );
		foreach ( $staged as $target => $dir ) {
			$live   = $all[ $target ]['live'];
			$backup = '';
			if ( file_exists( $live ) || is_link( $live ) ) {
				$old    = (string) ( self::marker( $live )['sha'] ?? '' );
				$backup = self::base_dir() . '/releases/' . $target . '-' . $stamp . '-' . ( '' !== $old ? substr( $old, 0, 8 ) : 'upload' );
				if ( ! @rename( $live, $backup ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
					$failed = sprintf( 'De huidige map van %s kon niet opzij worden gezet.', $target );
					break;
				}
			}
			if ( ! @rename( $dir, $live ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				if ( '' !== $backup ) {
					@rename( $backup, $live ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
				$failed = sprintf( 'De nieuwe map van %s kon niet op zijn plek worden gezet.', $target );
				break;
			}
			$swapped[ $target ] = $backup;
			self::invalidate_opcache( $live );
		}

		if ( null !== $failed ) {
			self::undo( $swapped, $sha );
			array_map( array( self::class, 'remove_dir' ), array_diff_key( $staged, $swapped ) );
			self::record( 'deploy', false, $sha, $branch, array_keys( $staged ), $failed, array() );
			return new WP_Error( 'dsb_deploy_swap', $failed . ' Er is niets veranderd.', array( 'status' => 500 ) );
		}

		try {
			$checks = self::health_check();
		} catch ( \Throwable $e ) {
			self::undo( $swapped, $sha );
			$message = 'De controle na het wisselen liep vast (' . $e->getMessage() . '). De vorige versie staat weer live.';
			self::record( 'deploy', false, $sha, $branch, array_keys( $swapped ), $message, array() );
			return new WP_Error( 'dsb_deploy_check', $message, array( 'status' => 500 ) );
		}
		if ( $checks['failed'] ) {
			self::undo( $swapped, $sha );
			$after   = self::health_check();
			$message = sprintf( 'Controle mislukt (%s). De vorige versie staat weer live.', implode( ', ', $checks['failed'] ) );
			self::record( 'deploy', false, $sha, $branch, array_keys( $swapped ), $message, $checks );
			return array(
				'ok'          => false,
				'rolled_back' => true,
				'sha'         => $sha,
				'message'     => $message,
				'checks'      => $checks,
				'after'       => $after,
			);
		}

		self::flush_caches();
		foreach ( array_keys( $swapped ) as $target ) {
			self::prune( $target );
		}
		$message = sprintf(
			'%1$s bijgewerkt naar %2$s.%3$s',
			implode( ' en ', array_map( static fn( $t ) => $all[ $t ]['label'], array_keys( $swapped ) ) ),
			substr( $sha, 0, 7 ),
			$checks['verified'] ? '' : ' De automatische controle kon de site niet bereiken; controleer de site zelf.'
		);
		self::record( 'deploy', true, $sha, $branch, array_keys( $swapped ), $message, $checks );
		return array(
			'ok'       => true,
			'sha'      => $sha,
			'branch'   => $branch,
			'targets'  => array_keys( $swapped ),
			'message'  => $message,
			'checks'   => $checks,
			'releases' => array_map( 'basename', array_filter( $swapped ) ),
		);
	}

	/** The commit an allowed branch points at, read from the repository's own ref list. */
	private static function branch_head( string $branch ) {
		$response = wp_remote_get(
			'https://github.com/' . self::REPO . '.git/info/refs?service=git-upload-pack',
			array(
				'timeout'     => 20,
				'redirection' => 0,
				'user-agent'  => 'git/2.45.0 (dsb-store-manager)',
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'dsb_deploy_github', 'GitHub is niet bereikbaar: ' . $response->get_error_message(), array( 'status' => 502 ) );
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'dsb_deploy_github', sprintf( 'GitHub gaf HTTP %d bij het lezen van de branches.', (int) wp_remote_retrieve_response_code( $response ) ), array( 'status' => 502 ) );
		}
		$body = (string) wp_remote_retrieve_body( $response );
		$pos  = 0;
		$len  = strlen( $body );
		while ( $pos + 4 <= $len ) {
			$size = hexdec( substr( $body, $pos, 4 ) );
			if ( 0 === $size ) {
				$pos += 4;
				continue;
			}
			if ( $size < 4 || $pos + $size > $len ) {
				break;
			}
			$line = rtrim( substr( $body, $pos + 4, $size - 4 ), "\n" );
			$pos += $size;
			$line = explode( "\0", $line )[0];
			if ( preg_match( '/^([0-9a-f]{40}) refs\/heads\/(.+)$/', $line, $m ) && $m[2] === $branch ) {
				return $m[1];
			}
		}
		return new WP_Error( 'dsb_deploy_branch_missing', sprintf( 'Branch %s bestaat niet in %s.', $branch, self::REPO ), array( 'status' => 404 ) );
	}

	/** Downloads the archive of one commit to a temporary file. */
	private static function download( string $sha ) {
		$file = wp_tempnam( 'dsb-deploy-' . substr( $sha, 0, 8 ) . '.zip' );
		if ( ! $file ) {
			return new WP_Error( 'dsb_deploy_tmp', 'Geen tijdelijke map beschikbaar voor de download.', array( 'status' => 500 ) );
		}
		$response = wp_remote_get(
			'https://codeload.github.com/' . self::REPO . '/zip/' . $sha,
			array(
				'timeout'             => 300,
				'redirection'         => 2,
				'stream'              => true,
				'filename'            => $file,
				'limit_response_size' => self::MAX_ZIP,
				'user-agent'          => 'dsb-store-manager/' . DSB_SM_VERSION,
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			wp_delete_file( $file );
			$why = is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . (int) wp_remote_retrieve_response_code( $response );
			return new WP_Error( 'dsb_deploy_download', 'Downloaden van GitHub mislukt: ' . $why, array( 'status' => 502 ) );
		}
		return $file;
	}

	/**
	 * Extracts one target from the archive into a fresh staging folder and
	 * checks it. Returns the folder, or WP_Error (and leaves nothing behind).
	 */
	private static function stage( string $zip_file, string $sha, string $branch, string $target ) {
		$t   = self::targets()[ $target ];
		$zip = new ZipArchive();
		if ( true !== $zip->open( $zip_file ) ) {
			return new WP_Error( 'dsb_deploy_zip_open', 'Het archief van GitHub is geen geldige ZIP.', array( 'status' => 502 ) );
		}
		$top     = basename( self::REPO ) . '-' . $sha . '/';
		$comment = (string) $zip->getArchiveComment();
		if ( ( '' !== $comment && $comment !== $sha ) || false === $zip->locateName( $top ) ) {
			$zip->close();
			return new WP_Error( 'dsb_deploy_zip_commit', 'Het archief hoort niet bij de gevraagde commit.', array( 'status' => 502 ) );
		}

		$prefix = $top . $t['source'];
		$dir    = self::base_dir() . '/staging/' . $target . '-' . substr( $sha, 0, 8 ) . '-' . strtolower( wp_generate_password( 6, false, false ) );
		if ( ! wp_mkdir_p( $dir ) ) {
			$zip->close();
			return new WP_Error( 'dsb_deploy_stage', 'De werkmap kon niet worden gemaakt.', array( 'status' => 500 ) );
		}

		$files = 0;
		$bytes = 0;
		$error = '';
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$stat = $zip->statIndex( $i );
			$name = is_array( $stat ) ? (string) $stat['name'] : '';
			if ( 0 !== strpos( $name, $prefix ) || str_ends_with( $name, '/' ) ) {
				continue;
			}
			$rel = substr( $name, strlen( $prefix ) );
			if ( '' === $rel || preg_match( '#(^|/)\.\.?(/|$)|\\\\|\x00|^/|:#', $rel ) ) {
				$error = 'Onveilig pad in het archief: ' . $rel;
				break;
			}
			foreach ( $t['skip'] as $skip ) {
				if ( 0 === strpos( $rel, $skip ) ) {
					continue 2;
				}
			}
			if ( '.DS_Store' === basename( $rel ) || self::MARKER === basename( $rel ) ) {
				continue;
			}
			$opsys = 0;
			$attr  = 0;
			if ( $zip->getExternalAttributesIndex( $i, $opsys, $attr ) && ZipArchive::OPSYS_UNIX === $opsys && 0120000 === ( ( $attr >> 16 ) & 0170000 ) ) {
				continue; // Symlinks are never extracted.
			}
			$files++;
			$bytes += (int) $stat['size'];
			if ( $files > self::MAX_FILES || $bytes > self::MAX_BYTES ) {
				$error = 'Het archief is groter dan verwacht.';
				break;
			}
			$dest = $dir . '/' . $rel;
			if ( ! wp_mkdir_p( dirname( $dest ) ) ) {
				$error = 'Kon map niet maken: ' . dirname( $rel );
				break;
			}
			$data = $zip->getFromIndex( $i );
			if ( false === $data || false === file_put_contents( $dest, $data ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				$error = 'Kon bestand niet schrijven: ' . $rel;
				break;
			}
			if ( defined( 'FS_CHMOD_FILE' ) ) {
				@chmod( $dest, FS_CHMOD_FILE ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
		$zip->close();

		if ( '' === $error && 0 === $files ) {
			$error = sprintf( 'Het archief bevat geen %s.', $t['source'] );
		}
		if ( '' === $error ) {
			$error = self::validate_stage( $dir, $t );
		}
		if ( '' !== $error ) {
			self::remove_dir( $dir );
			return new WP_Error( 'dsb_deploy_invalid', $t['label'] . ': ' . rtrim( $error, '. ' ) . '. Er is niets veranderd.', array( 'status' => 422 ) );
		}

		file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions
			$dir . '/' . self::MARKER,
			wp_json_encode(
				array(
					'sha'    => $sha,
					'branch' => $branch,
					'repo'   => self::REPO,
					'time'   => time(),
				)
			)
		);
		return $dir;
	}

	/** Name, requirements and a parse check of every PHP file. '' when fine. */
	private static function validate_stage( string $dir, array $t ): string {
		$main = $dir . '/' . $t['main'];
		if ( ! is_file( $main ) || $t['name'][1] !== self::header_value( $main, $t['name'][0] ) ) {
			return sprintf( '%s ontbreekt of is niet "%s".', $t['main'], $t['name'][1] );
		}
		$php = self::header_value( $main, 'Requires PHP' );
		if ( '' !== $php && version_compare( PHP_VERSION, $php, '<' ) ) {
			return sprintf( 'vraagt PHP %1$s, de server heeft %2$s.', $php, PHP_VERSION );
		}
		$wp = self::header_value( $main, 'Requires at least' );
		if ( '' !== $wp && version_compare( get_bloginfo( 'version' ), $wp, '<' ) ) {
			return sprintf( 'vraagt WordPress %1$s, de site heeft %2$s.', $wp, get_bloginfo( 'version' ) );
		}
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() || 'php' !== strtolower( $file->getExtension() ) ) {
				continue;
			}
			try {
				token_get_all( (string) file_get_contents( $file->getPathname() ), TOKEN_PARSE ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			} catch ( \ParseError $e ) {
				return sprintf( 'PHP-fout in %1$s regel %2$d: %3$s', substr( $file->getPathname(), strlen( $dir ) + 1 ), $e->getLine(), $e->getMessage() );
			}
		}
		return '';
	}

	/**
	 * Puts every swapped target back: the new folder goes to releases/failed,
	 * the backup returns. Reverse order of the swap.
	 *
	 * @param array<string, string> $swapped target => backup folder ('' = there was none)
	 */
	private static function undo( array $swapped, string $sha ): void {
		$all = self::targets();
		foreach ( array_reverse( $swapped, true ) as $target => $backup ) {
			$live = $all[ $target ]['live'];
			@rename( $live, self::base_dir() . '/releases/failed/' . $target . '-' . gmdate( 'YmdHis' ) . '-' . substr( $sha, 0, 8 ) . '-' . strtolower( wp_generate_password( 6, false, false ) ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( '' !== $backup ) {
				@rename( $backup, $live ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			self::invalidate_opcache( $live );
		}
		self::prune_failed();
	}

	/**
	 * Puts kept releases back live; the current folders become releases.
	 *
	 * @param array<string, string> $choice target => release name
	 * @return array|WP_Error
	 */
	public static function rollback( array $choice, string $via ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$all     = self::targets();
		$stamp   = gmdate( 'YmdHis' );
		$swapped = array();
		$failed  = '';
		if ( ! self::file_mods_allowed() || ! self::prepare_dirs() ) {
			return new WP_Error( 'dsb_deploy_mods', 'Bestanden wijzigen kan hier niet.', array( 'status' => 403 ) );
		}
		foreach ( self::ordered_targets( array_keys( $choice ) ) as $target ) {
			$release = null;
			foreach ( self::releases( $target ) as $r ) {
				if ( $r['name'] === $choice[ $target ] ) {
					$release = $r;
				}
			}
			if ( ! $release ) {
				$failed = sprintf( 'Versie %s bestaat niet (meer).', $choice[ $target ] );
				break;
			}
			$live    = $all[ $target ]['live'];
			$current = (string) ( self::marker( $live )['sha'] ?? '' );
			$aside   = self::base_dir() . '/releases/' . $target . '-' . $stamp . '-' . ( '' !== $current ? substr( $current, 0, 8 ) : 'upload' );
			if ( ( file_exists( $live ) || is_link( $live ) ) && ! @rename( $live, $aside ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$failed = sprintf( 'De huidige map van %s kon niet opzij worden gezet.', $target );
				break;
			}
			if ( ! @rename( $release['path'], $live ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				@rename( $aside, $live ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$failed = sprintf( 'Versie %s kon niet terug worden gezet.', $release['name'] );
				break;
			}
			$swapped[ $target ] = array(
				'aside'   => $aside,
				'release' => $release,
			);
			self::invalidate_opcache( $live );
		}
		if ( '' !== $failed ) {
			foreach ( array_reverse( $swapped, true ) as $target => $s ) {
				$live = $all[ $target ]['live'];
				@rename( $live, $s['release']['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				@rename( $s['aside'], $live ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				self::invalidate_opcache( $live );
			}
			return new WP_Error( 'dsb_deploy_rollback', $failed . ' Er is niets veranderd.', array( 'status' => 500 ) );
		}

		try {
			$checks = self::health_check();
			self::flush_caches();
		} catch ( \Throwable $e ) {
			$checks = array(
				'verified' => false,
				'failed'   => array( 'controle: ' . $e->getMessage() ),
				'results'  => array(),
			);
		}
		$sha     = (string) ( reset( $swapped )['release']['sha'] ?? '' );
		$message = sprintf(
			'Vorige versie teruggezet: %s.%s',
			implode( ', ', array_map( static fn( $t, $s ) => $all[ $t ]['label'] . ' ' . ( '' !== $s['release']['sha'] ? substr( $s['release']['sha'], 0, 7 ) : '(upload)' ), array_keys( $swapped ), $swapped ) ),
			$checks['failed'] ? ' Let op: de controle meldt fouten (' . implode( ', ', $checks['failed'] ) . ').' : ''
		);
		self::record( 'rollback', ! $checks['failed'], $sha, '', array_keys( $swapped ), $message, $checks, $via );
		return array(
			'ok'      => ! $checks['failed'],
			'message' => $message,
			'targets' => array_keys( $swapped ),
			'checks'  => $checks,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Checks, caches, cleanup                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Loads key pages through the site's own address. A server error or a
	 * broken page fails; an unreachable site only makes the result unverified.
	 *
	 * @return array{verified: bool, failed: string[], results: array}
	 */
	public static function health_check(): array {
		$theme   = 'dsb-theme' === get_stylesheet();
		$pages   = array(
			'home'       => array( home_url( '/' ), 'html' ),
			'merken'     => array( home_url( '/merken/' ), 'html' ),
			'product'    => array( self::sample_product_url(), 'html' ),
			'cart'       => array( function_exists( 'wc_get_cart_url' ) ? (string) wc_get_cart_url() : '', 'html' ),
			'storefront' => array( rest_url( 'dsb/v1/storefront' ), 'json' ),
			'admin-ajax' => array( admin_url( 'admin-ajax.php' ), 'status' ),
		);
		$results = array();
		$failed  = array();
		$reached = 0;
		foreach ( $pages as $name => list( $url, $kind ) ) {
			if ( '' === $url ) {
				continue;
			}
			$response = wp_remote_get(
				add_query_arg( 'dsb-check', strtolower( wp_generate_password( 10, false, false ) ), $url ),
				array(
					'timeout'     => 25,
					'redirection' => 3,
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
					'headers'     => array( 'Cache-Control' => 'no-cache' ),
				)
			);
			if ( is_wp_error( $response ) ) {
				$results[ $name ] = array(
					'status' => 0,
					'ok'     => null,
					'error'  => $response->get_error_message(),
				);
				continue;
			}
			$reached++;
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = (string) wp_remote_retrieve_body( $response );
			switch ( $kind ) {
				case 'html':
					$ok = $code < 500 && false !== stripos( $body, '</html>' ) && ( ! $theme || self::shows_theme( $body ) );
					break;
				case 'json':
					$ok = 200 === $code && is_array( json_decode( $body, true ) );
					break;
				default:
					$ok = $code > 0 && $code < 500;
			}
			$results[ $name ] = array(
				'status' => $code,
				'ok'     => $ok,
			);
			if ( ! $ok ) {
				$failed[] = $name . ' (HTTP ' . $code . ')';
			}
		}
		return array(
			'verified' => $reached > 0 && count( $results ) === $reached,
			'failed'   => $failed,
			'results'  => $results,
		);
	}

	/** The page was rendered by this theme: its files or its body class are in the HTML. */
	private static function shows_theme( string $body ): bool {
		return false !== strpos( $body, '/themes/dsb-theme/' ) || 1 === preg_match( '/<body[^>]*\sclass="[^"]*\bdsb-theme\b/i', $body );
	}

	private static function sample_product_url(): string {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}
		$ids = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 1,
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'ids',
			)
		);
		return $ids ? (string) get_permalink( (int) $ids[0] ) : '';
	}

	private static function invalidate_opcache( string $dir ): void {
		if ( ! is_dir( $dir ) || ! function_exists( 'opcache_invalidate' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( $file->isFile() && 'php' === strtolower( $file->getExtension() ) ) {
				wp_opcache_invalidate( $file->getPathname(), true );
			}
		}
	}

	private static function flush_caches(): void {
		update_option( 'dsb_theme_cache_v', (int) get_option( 'dsb_theme_cache_v', 1 ) + 1, true );
		// A deploy can change pre-order eligibility logic, so invalidate the
		// per-product pre-order Store API cache (otherwise stale results linger
		// up to an hour).
		if ( class_exists( 'DSB_SM_Preorders' ) ) {
			DSB_SM_Preorders::bump_version();
		}
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'dsb_sm_storefront_changed' ) ) {
			dsb_sm_storefront_changed( array( 'dsb-config' ) );
		}
	}

	/** Keeps the newest releases of a target, removes the rest. */
	private static function prune( string $target ): void {
		foreach ( array_slice( self::releases( $target ), self::KEEP ) as $release ) {
			self::remove_dir( $release['path'] );
		}
	}

	private static function prune_failed(): void {
		$failed = glob( self::base_dir() . '/releases/failed/*' ) ?: array();
		rsort( $failed );
		foreach ( array_slice( $failed, 2 ) as $dir ) {
			self::remove_dir( $dir );
		}
	}

	/**
	 * Deletes a folder inside wp-content/dsb-deploy. A link is removed as a
	 * link: its target is never touched.
	 */
	private static function remove_dir( string $dir ): void {
		$base = realpath( self::base_dir() );
		if ( is_link( $dir ) ) {
			$parent = realpath( dirname( $dir ) );
			if ( $base && $parent && 0 === strpos( $parent . '/', $base . '/' ) ) {
				@unlink( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			return;
		}
		$real = realpath( $dir );
		if ( ! $base || ! $real || ! is_dir( $real ) || 0 !== strpos( $real . '/', $base . '/' ) || $real === $base ) {
			return;
		}
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $real, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $iterator as $file ) {
			if ( $file->isLink() || ! $file->isDir() ) {
				@unlink( $file->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			} else {
				@rmdir( $file->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
		@rmdir( $real ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/** Remembers the last action and writes the log. */
	private static function record( string $action, bool $ok, string $sha, string $branch, array $targets, string $message, array $checks, string $via = 'api' ): void {
		$state         = self::state();
		$state['last'] = array(
			'action'  => $action,
			'ok'      => $ok,
			'sha'     => $sha,
			'branch'  => $branch,
			'targets' => $targets,
			'time'    => time(),
			'message' => $message,
			'via'     => $via,
		);
		self::save_state( $state );
		DSB_SM_Log::add(
			'deploy',
			( 'api' === $via ? 'Via deploy-sleutel: ' : '' ) . $message,
			array(
				'action'  => $action,
				'ok'      => $ok,
				'sha'     => $sha,
				'branch'  => $branch,
				'targets' => $targets,
				'checks'  => $checks['results'] ?? array(),
				'ip'      => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Admin: the Updates page                                              */
	/* ------------------------------------------------------------------ */

	private static function can_manage(): bool {
		return current_user_can( 'update_plugins' ) && current_user_can( 'manage_options' );
	}

	private static function guard( string $nonce ): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Alleen een beheerder kan updates beheren.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( $nonce );
	}

	public static function handle_key_create(): void {
		self::guard( 'dsb_sm_deploy_key_create' );
		$key = wp_generate_password( 48, false, false );
		update_option(
			self::OPT_KEY,
			array(
				'hash'    => hash( 'sha256', $key ),
				'created' => time(),
				'user'    => get_current_user_id(),
			),
			false
		);
		DSB_SM_Log::add( 'deploy', __( 'Deploy-sleutel gemaakt', 'dsb-store-manager' ) );
		// Shown once, on the next screen. Never stored readable.
		set_transient( 'dsb_sm_deploy_key_once_' . get_current_user_id(), $key, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
		exit;
	}

	public static function handle_key_revoke(): void {
		self::guard( 'dsb_sm_deploy_key_revoke' );
		delete_option( self::OPT_KEY );
		DSB_SM_Log::add( 'deploy', __( 'Deploy-sleutel ingetrokken: deployen staat uit', 'dsb-store-manager' ) );
		DSB_SM_Admin::notice( __( 'De deploy-sleutel is ingetrokken. Niemand kan nu nog op afstand updates zetten.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
		exit;
	}

	public static function handle_rollback(): void {
		self::guard( 'dsb_sm_deploy_rollback' );
		$target  = isset( $_POST['target'] ) ? sanitize_key( wp_unslash( $_POST['target'] ) ) : '';
		$release = isset( $_POST['release'] ) ? sanitize_file_name( wp_unslash( $_POST['release'] ) ) : '';
		if ( ! isset( self::targets()[ $target ] ) || '' === $release ) {
			DSB_SM_Admin::notice( __( 'Onbekende versie.', 'dsb-store-manager' ), 'error' );
		} elseif ( ! self::lock() ) {
			DSB_SM_Admin::notice( __( 'Er loopt al een update. Probeer het zo opnieuw.', 'dsb-store-manager' ), 'warning' );
		} else {
			try {
				$result = self::rollback( array( $target => $release ), 'admin' );
			} finally {
				self::unlock();
			}
			if ( is_wp_error( $result ) ) {
				DSB_SM_Admin::notice( $result->get_error_message(), 'error' );
			} else {
				DSB_SM_Admin::notice( $result['message'], $result['ok'] ? 'success' : 'warning' );
			}
		}
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
		exit;
	}

	public static function save_settings( array $input ) {
		if ( ! self::can_manage() ) {
			return new WP_Error( 'dsb_cap', __( 'Alleen een beheerder kan dit wijzigen.', 'dsb-store-manager' ) );
		}
		$branches = array();
		foreach ( explode( ',', (string) ( $input['branches'] ?? '' ) ) as $branch ) {
			$branch = trim( $branch );
			if ( '' === $branch ) {
				continue;
			}
			if ( ! preg_match( '#^[A-Za-z0-9._/-]{1,120}$#', $branch ) || str_contains( $branch, '..' ) || str_starts_with( $branch, '/' ) ) {
				/* translators: %s: branch name */
				return new WP_Error( 'dsb_branch', sprintf( __( '"%s" is geen geldige branchnaam.', 'dsb-store-manager' ), $branch ) );
			}
			$branches[] = $branch;
		}
		if ( ! $branches ) {
			return new WP_Error( 'dsb_branch', __( 'Geef minstens één branch op.', 'dsb-store-manager' ) );
		}
		update_option( self::OPT_BRANCHES, implode( ', ', array_unique( $branches ) ), false );
		DSB_SM_Log::add( 'deploy', __( 'Toegestane branches voor updates gewijzigd', 'dsb-store-manager' ), array( 'branches' => $branches ) );
		return array();
	}

	public static function render(): void {
		DSB_SM_Admin::header(
			__( 'Updates', 'dsb-store-manager' ),
			__( 'Zet een nieuwe versie van het thema en deze plugin live, rechtstreeks uit de repository. Elke update wordt eerst gecontroleerd; gaat er iets mis, dan staat de vorige versie automatisch weer live.', 'dsb-store-manager' )
		);
		if ( ! self::can_manage() ) {
			DSB_SM_UI::empty_state( __( 'Alleen voor beheerders', 'dsb-store-manager' ), __( 'Updates en de deploy-sleutel kan alleen een beheerder van de site instellen.', 'dsb-store-manager' ) );
			return;
		}

		$once = (string) get_transient( 'dsb_sm_deploy_key_once_' . get_current_user_id() );
		delete_transient( 'dsb_sm_deploy_key_once_' . get_current_user_id() );
		if ( '' !== $once ) {
			DSB_SM_UI::card_open( __( 'Je deploy-sleutel', 'dsb-store-manager' ), __( 'Kopieer hem nu: hij wordt hierna nooit meer getoond. Plak hem alleen in het beveiligde formulier dat Claude je laat zien, nooit in een chat of e-mail.', 'dsb-store-manager' ), array( 'class' => 'dsb-card--accent' ) );
			echo '<div class="dsb-secret"><input class="dsb-input" type="text" id="dsb-deploy-key-once" value="' . esc_attr( $once ) . '" readonly spellcheck="false" style="max-width:560px;font-family:monospace"><button type="button" class="dsb-btn dsb-btn--primary dsb-btn--small" data-dsb-copy="dsb-deploy-key-once">' . esc_html__( 'Kopiëren', 'dsb-store-manager' ) . '</button></div>';
			echo '<p class="dsb-help" style="margin-top:10px">' . esc_html( sprintf( /* translators: %s: header name */ __( 'Technisch: de sleutel gaat mee in de header %s naar dripstorebro.com.', 'dsb-store-manager' ), self::HEADER ) ) . '</p>';
			DSB_SM_UI::card_close();
		}

		$key = (array) get_option( self::OPT_KEY, array() );
		DSB_SM_UI::card_open( __( 'Deploy-sleutel', 'dsb-store-manager' ), __( 'Met deze sleutel kan Claude een nieuwe versie live zetten. Intrekken zet het meteen uit.', 'dsb-store-manager' ) );
		echo '<dl class="dsb-kv">';
		echo '<dt>' . esc_html__( 'Status', 'dsb-store-manager' ) . '</dt><dd>' . ( self::has_key() ? DSB_SM_UI::badge( __( 'Aan', 'dsb-store-manager' ), 'ok' ) : DSB_SM_UI::badge( __( 'Uit', 'dsb-store-manager' ), 'warn' ) ) . '</dd>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
		if ( self::has_key() ) {
			$user = ! empty( $key['user'] ) ? get_userdata( (int) $key['user'] ) : null;
			echo '<dt>' . esc_html__( 'Gemaakt', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( wp_date( 'j F Y, H:i', (int) ( $key['created'] ?? 0 ) ) . ( $user ? ' · ' . $user->display_name : '' ) ) . '</dd>';
		}
		echo '<dt>' . esc_html__( 'Repository', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( self::REPO ) . '</dd>';
		echo '</dl>';
		echo '<div class="dsb-row-actions" style="justify-content:flex-start;margin-top:16px">';
		self::post_button( 'dsb_sm_deploy_key_create', self::has_key() ? __( 'Nieuwe sleutel maken', 'dsb-store-manager' ) : __( 'Sleutel maken', 'dsb-store-manager' ), self::has_key() ? 'dsb-btn--small' : 'dsb-btn--small dsb-btn--primary', array(), self::has_key() ? __( 'Een nieuwe sleutel maken? De oude werkt meteen niet meer.', 'dsb-store-manager' ) : '' );
		if ( self::has_key() ) {
			self::post_button( 'dsb_sm_deploy_key_revoke', __( 'Sleutel intrekken', 'dsb-store-manager' ), 'dsb-btn--small dsb-btn--danger', array(), __( 'Deployen uitzetten? Updates moeten dan weer via een ZIP in wp-admin.', 'dsb-store-manager' ) );
		}
		echo '</div>';
		if ( ! self::file_mods_allowed() || ! class_exists( 'ZipArchive' ) ) {
			echo '<p class="dsb-callout dsb-callout--warn" style="margin-top:12px">' . esc_html__( 'Let op: deze server staat het zelf vervangen van bestanden niet toe (of mist ZipArchive). Updates gaan dan alleen via een ZIP in wp-admin.', 'dsb-store-manager' ) . '</p>';
		}
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Wat er nu live staat', 'dsb-store-manager' ) );
		echo '<dl class="dsb-kv">';
		foreach ( self::targets() as $id => $t ) {
			$marker = self::marker( $t['live'] );
			$ver    = self::header_value( $t['live'] . '/' . $t['main'], 'Version' );
			if ( ! empty( $marker['sha'] ) ) {
				$what = sprintf( /* translators: 1: version, 2: commit, 3: date */ __( 'versie %1$s · commit %2$s · %3$s', 'dsb-store-manager' ), $ver, substr( (string) $marker['sha'], 0, 7 ), wp_date( 'j M Y, H:i', (int) ( $marker['time'] ?? 0 ) ) );
			} elseif ( is_dir( $t['live'] ) ) {
				$what = sprintf( /* translators: %s: version */ __( 'versie %s · geüpload in wp-admin', 'dsb-store-manager' ), $ver );
			} else {
				$what = __( 'niet geïnstalleerd', 'dsb-store-manager' );
			}
			echo '<dt>' . esc_html( $t['label'] ) . '</dt><dd>' . esc_html( $what );
			if ( ! empty( $marker['sha'] ) ) {
				echo ' <a href="' . esc_url( 'https://github.com/' . self::REPO . '/commit/' . $marker['sha'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'bekijken', 'dsb-store-manager' ) . '</a>';
			}
			echo '</dd>';
		}
		echo '</dl>';
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Vorige versies', 'dsb-store-manager' ), sprintf( /* translators: %d: number */ __( 'Van elk onderdeel worden de laatste %d versies bewaard. Terugzetten duurt een paar seconden en wordt daarna gecontroleerd.', 'dsb-store-manager' ), self::KEEP ) );
		$any = false;
		echo '<ul class="dsb-log">';
		foreach ( self::targets() as $id => $t ) {
			foreach ( self::releases( $id ) as $r ) {
				$any = true;
				echo '<li><span><strong>' . esc_html( $t['label'] ) . '</strong> · ' . esc_html( '' !== $r['sha'] ? 'commit ' . substr( $r['sha'], 0, 7 ) : __( 'geüploade versie', 'dsb-store-manager' ) ) . ' <span class="dsb-log__who">' . esc_html( sprintf( /* translators: %s: date */ __( 'opzij gezet %s', 'dsb-store-manager' ), wp_date( 'j M Y, H:i', $r['time'] ) ) ) . '</span></span>';
				self::post_button(
					'dsb_sm_deploy_rollback',
					__( 'Terugzetten', 'dsb-store-manager' ),
					'dsb-btn--small',
					array(
						'target'  => $id,
						'release' => $r['name'],
					),
					sprintf( /* translators: %s: target label */ __( 'Deze versie van het %s terugzetten?', 'dsb-store-manager' ), strtolower( $t['label'] ) )
				);
				echo '</li>';
			}
		}
		echo '</ul>';
		if ( ! $any ) {
			DSB_SM_UI::help( __( 'Nog geen eerdere versies. Na de eerste update staat de huidige versie hier.', 'dsb-store-manager' ) );
		}
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_open( 'deploy', self::PAGE );
		DSB_SM_UI::card_open( __( 'Instellingen', 'dsb-store-manager' ) );
		DSB_SM_UI::text(
			'dsb[branches]',
			implode( ', ', self::branches() ),
			__( 'Toegestane branch', 'dsb-store-manager' ),
			array(
				'maxlength' => 400,
				'help'      => __( 'Alleen de nieuwste versie van deze branch kan live. Meerdere? Scheid ze met een komma.', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();

		DSB_SM_UI::card_open( __( 'Geschiedenis', 'dsb-store-manager' ) );
		$rows = DSB_SM_Log::recent( 12, 'deploy' );
		if ( $rows ) {
			echo '<ul class="dsb-log">';
			foreach ( $rows as $row ) {
				echo '<li><span>' . esc_html( $row->message ) . '</span><span class="dsb-log__who">' . esc_html( DSB_SM_Log::describe_actor( $row ) ) . '</span></li>';
			}
			echo '</ul>';
		} else {
			DSB_SM_UI::help( __( 'Nog niets gebeurd.', 'dsb-store-manager' ) );
		}
		DSB_SM_UI::card_close();
	}

	/** A one-button form posting to admin-post.php. */
	private static function post_button( string $action, string $label, string $class, array $fields = array(), string $confirm = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		foreach ( $fields as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		wp_nonce_field( $action );
		echo '<button type="submit" class="dsb-btn ' . esc_attr( $class ) . '"' . ( '' !== $confirm ? ' data-dsb-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . esc_html( $label ) . '</button>';
		echo '</form>';
	}
}

DSB_SM_Deploy::init();
