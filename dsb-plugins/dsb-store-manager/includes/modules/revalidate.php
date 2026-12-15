<?php
/**
 * Revalidation webhook: tells the storefront that something it shows has
 * changed, so it fetches fresh data without a new deployment.
 *
 * Every dsb_sm_storefront_changed( $tags ) call is queued and sent once, at
 * the end of the request, as one non-blocking POST:
 *
 *   POST <storefront>/api/revalidate
 *   x-dsb-secret: <secret>
 *   {"tags":["dsb-config"]}
 *
 * The storefront URL is a plain option; the secret is stored without
 * autoload, never echoed back after it was saved, and never in a REST answer.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Revalidate {

	public const OPT_URL    = 'dsb_sm_storefront_url';
	public const OPT_SECRET = 'dsb_sm_revalidate_secret';
	public const OPT_LAST   = 'dsb_sm_revalidate_last';

	/** @var string[] */
	private static array $queue = array();
	private static bool $hooked = false;

	public static function init(): void {
		add_action( 'dsb_sm_storefront_changed', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_dsb_sm_revalidate_generate', array( self::class, 'handle_generate' ) );
		add_action( 'admin_post_dsb_sm_revalidate_test', array( self::class, 'handle_test' ) );
		DSB_SM_Admin::register_saver( 'connection', array( self::class, 'save_connection' ) );
	}

	public static function storefront_url(): string {
		return rtrim( (string) get_option( self::OPT_URL, '' ), '/' );
	}

	public static function has_secret(): bool {
		return '' !== (string) get_option( self::OPT_SECRET, '' );
	}

	public static function is_configured(): bool {
		return '' !== self::storefront_url() && self::has_secret();
	}

	public static function endpoint(): string {
		$base = self::storefront_url();
		return '' !== $base ? $base . '/api/revalidate' : '';
	}

	/** @param string[] $tags */
	public static function enqueue( $tags ): void {
		$tags = array_filter( array_map( 'sanitize_key', (array) $tags ) );
		if ( ! $tags ) {
			return;
		}
		self::$queue = array_values( array_unique( array_merge( self::$queue, $tags ) ) );
		if ( ! self::$hooked ) {
			self::$hooked = true;
			add_action( 'shutdown', array( self::class, 'flush_queue' ) );
		}
	}

	public static function flush_queue(): void {
		if ( ! self::$queue ) {
			return;
		}
		$tags        = self::$queue;
		self::$queue = array();
		self::send( $tags, false );
	}

	/**
	 * @param string[] $tags
	 * @return array|WP_Error|null Null when the connection is not configured.
	 */
	public static function send( array $tags, bool $blocking ) {
		if ( ! self::is_configured() ) {
			return null;
		}
		$result = wp_remote_post(
			self::endpoint(),
			array(
				'blocking'    => $blocking,
				'timeout'     => $blocking ? 8 : 3,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type' => 'application/json',
					'x-dsb-secret' => (string) get_option( self::OPT_SECRET, '' ),
				),
				'body'        => wp_json_encode( array( 'tags' => array_values( $tags ) ) ),
			)
		);
		update_option(
			self::OPT_LAST,
			array(
				'time' => time(),
				'tags' => array_values( $tags ),
			),
			false
		);
		return $result;
	}

	/* ------------------------------------------------------------------ */
	/* Settings: the "Koppeling" form and its two buttons                    */
	/* ------------------------------------------------------------------ */

	/** Saver for the Koppeling form: URL and (optionally) an own secret. */
	public static function save_connection( array $input ) {
		$url = trim( (string) ( $input['storefront_url'] ?? '' ) );
		if ( '' !== $url ) {
			$url = esc_url_raw( $url, array( 'https', 'http' ) );
			// wp_http_validate_url() refuses local addresses; a storefront
			// running on this machine (development) is allowed by exact host.
			$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			$local = in_array( $host, array( '127.0.0.1', 'localhost' ), true );
			if ( '' === $url || ( ! $local && ! wp_http_validate_url( $url ) ) ) {
				return new WP_Error( 'dsb_url', __( 'Het webshopadres is geen geldige link. Gebruik bijvoorbeeld https://dripstorebro.com.', 'dsb-store-manager' ) );
			}
		}
		update_option( self::OPT_URL, untrailingslashit( $url ), true );

		$own = trim( (string) ( $input['secret'] ?? '' ) );
		if ( '' !== $own ) {
			if ( strlen( $own ) < 24 || preg_match( '/\s/', $own ) ) {
				return new WP_Error( 'dsb_secret', __( 'De sleutel moet minstens 24 tekens lang zijn en mag geen spaties bevatten.', 'dsb-store-manager' ) );
			}
			update_option( self::OPT_SECRET, $own, false );
			DSB_SM_Log::add( 'settings', __( 'Sleutel voor de webshopkoppeling vervangen', 'dsb-store-manager' ) );
		}
		DSB_SM_Log::add( 'settings', __( 'Webshopkoppeling bijgewerkt', 'dsb-store-manager' ), array( 'url' => untrailingslashit( $url ) ) );
		return array();
	}

	public static function handle_generate(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_revalidate_generate' );

		$secret = wp_generate_password( 48, false, false );
		update_option( self::OPT_SECRET, $secret, false );
		DSB_SM_Log::add( 'settings', __( 'Nieuwe sleutel voor de webshopkoppeling gemaakt', 'dsb-store-manager' ) );

		// Shown exactly once, on the next screen, so it can be copied to the
		// storefront's DSB_REVALIDATE_SECRET. Never shown again after that.
		set_transient( 'dsb_sm_secret_once_' . get_current_user_id(), $secret, 120 );
		wp_safe_redirect( DSB_SM_Admin::url( 'dsb-sm-settings', array( 'tab' => 'koppeling' ) ) );
		exit;
	}

	/** Returns the one-time secret for this user and forgets it. */
	public static function take_secret_once(): string {
		$key    = 'dsb_sm_secret_once_' . get_current_user_id();
		$secret = (string) get_transient( $key );
		delete_transient( $key );
		return $secret;
	}

	public static function handle_test(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_revalidate_test' );

		$back = DSB_SM_Admin::url( 'dsb-sm-settings', array( 'tab' => 'koppeling' ) );
		if ( ! self::is_configured() ) {
			DSB_SM_Admin::notice( __( 'Vul eerst het webshopadres in en maak een sleutel.', 'dsb-store-manager' ), 'warning' );
			wp_safe_redirect( $back );
			exit;
		}

		$result = self::send( array( 'dsb-config' ), true );
		if ( is_wp_error( $result ) ) {
			/* translators: %s: error message */
			DSB_SM_Admin::notice( sprintf( __( 'De webshop is niet bereikbaar: %s', 'dsb-store-manager' ), $result->get_error_message() ), 'error' );
		} else {
			$code = (int) wp_remote_retrieve_response_code( $result );
			switch ( $code ) {
				case 200:
					DSB_SM_Admin::notice( __( 'De koppeling werkt (HTTP 200). Wijzigingen staan voortaan binnen enkele seconden op de webshop.', 'dsb-store-manager' ), 'success' );
					break;
				case 401:
				case 403:
					/* translators: %d: HTTP status */
					DSB_SM_Admin::notice( sprintf( __( 'De webshop weigert de sleutel (HTTP %d). Zet dezelfde sleutel in DSB_REVALIDATE_SECRET bij de webshop.', 'dsb-store-manager' ), $code ), 'error' );
					break;
				case 503:
					DSB_SM_Admin::notice( __( 'De webshop heeft nog geen sleutel ingesteld (HTTP 503). Zet de sleutel in DSB_REVALIDATE_SECRET bij de webshop.', 'dsb-store-manager' ), 'warning' );
					break;
				default:
					/* translators: %d: HTTP status */
					DSB_SM_Admin::notice( sprintf( __( 'De webshop antwoordde met HTTP %d. Controleer het webshopadres.', 'dsb-store-manager' ), $code ), 'error' );
			}
		}
		wp_safe_redirect( $back );
		exit;
	}
}

DSB_SM_Revalidate::init();
