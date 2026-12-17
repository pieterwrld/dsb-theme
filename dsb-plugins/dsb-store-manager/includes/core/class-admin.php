<?php
/**
 * The admin shell: one top-level menu with ten fixed pages, shared assets,
 * notices, and a single save handler for every settings form.
 *
 * Modules provide the page bodies (register_page) and sanitize their own forms
 * (register_saver). Saving is a classic POST to admin-post.php with a nonce
 * per form and a capability check, then a redirect back with a notice.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Admin {

	public const CAP = 'manage_woocommerce';

	/** @var array<string, callable> */
	private static array $pages = array();

	/** @var array<string, callable> */
	private static array $savers = array();

	/** The menu, in order. Slugs are fixed; modules fill them in. */
	public static function menu_pages(): array {
		return array(
			'dsb-sm'             => __( 'Dashboard', 'dsb-store-manager' ),
			'dsb-sm-homepage'    => __( 'Homepage', 'dsb-store-manager' ),
			'dsb-sm-navigation'  => __( 'Navigatie', 'dsb-store-manager' ),
			'dsb-sm-collections' => __( 'Collecties', 'dsb-store-manager' ),
			'dsb-sm-ordering'    => __( 'Volgorde', 'dsb-store-manager' ),
			'dsb-sm-preorders'   => __( 'Pre-orders', 'dsb-store-manager' ),
			'dsb-sm-sales'       => __( 'Sale Manager', 'dsb-store-manager' ),
			'dsb-sm-reviews'     => __( 'Reviews', 'dsb-store-manager' ),
			'dsb-sm-media'       => __( 'Media & afbeeldingen', 'dsb-store-manager' ),
			'dsb-sm-settings'    => __( 'Winkelinstellingen', 'dsb-store-manager' ),
			'dsb-sm-updates'     => __( 'Updates', 'dsb-store-manager' ),
		);
	}

	public static function register_page( string $slug, callable $render ): void {
		self::$pages[ $slug ] = $render;
	}

	/**
	 * @param callable $sanitize fn( array $input, string $form ): array|WP_Error
	 *                           Returns [ area => value, … ] to store.
	 */
	public static function register_saver( string $form, callable $sanitize ): void {
		self::$savers[ $form ] = $sanitize;
	}

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_post_dsb_sm_save', array( self::class, 'handle_save' ) );
		add_filter( 'admin_body_class', array( self::class, 'body_class' ) );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'DSB Store Manager', 'dsb-store-manager' ),
			__( 'DSB Store Manager', 'dsb-store-manager' ),
			self::CAP,
			'dsb-sm',
			array( self::class, 'render' ),
			'dashicons-store',
			56
		);
		foreach ( self::menu_pages() as $slug => $title ) {
			add_submenu_page(
				'dsb-sm',
				$title . ' · DSB Store Manager',
				$title,
				self::CAP,
				$slug,
				array( self::class, 'render' )
			);
		}
	}

	public static function current_page(): string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return array_key_exists( $page, self::menu_pages() ) ? $page : '';
	}

	public static function current_tab( string $fallback ): string {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '' !== $tab ? $tab : $fallback;
	}

	public static function url( string $page, array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	public static function body_class( string $classes ): string {
		return self::current_page() ? $classes . ' dsb-sm-screen' : $classes;
	}

	public static function assets(): void {
		if ( ! self::current_page() ) {
			return;
		}
		wp_enqueue_media();
		// Version by file mtime so a deployed CSS/JS change always busts the
		// browser and LiteSpeed cache; the static plugin version never moves.
		$css_ver = (string) ( @filemtime( DSB_SM_DIR . 'assets/admin.css' ) ?: DSB_SM_VERSION ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$js_ver  = (string) ( @filemtime( DSB_SM_DIR . 'assets/admin.js' ) ?: DSB_SM_VERSION ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_enqueue_style( 'dsb-sm-admin', DSB_SM_URL . 'assets/admin.css', array(), $css_ver );
		wp_enqueue_script( 'dsb-sm-admin', DSB_SM_URL . 'assets/admin.js', array(), $js_ver, true );

		// WooCommerce's product search field (select2 with AJAX), used by product pickers.
		if ( wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}

		wp_localize_script(
			'dsb-sm-admin',
			'DSB_SM',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'rest'  => esc_url_raw( rest_url( 'dsb/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'choose'      => __( 'Afbeelding kiezen', 'dsb-store-manager' ),
					'use'         => __( 'Deze afbeelding gebruiken', 'dsb-store-manager' ),
					'unsaved'     => __( 'Je hebt wijzigingen die nog niet zijn opgeslagen.', 'dsb-store-manager' ),
					'remove'      => __( 'Weet je zeker dat je dit wilt verwijderen?', 'dsb-store-manager' ),
					'moved'       => __( 'Volgorde aangepast. Vergeet niet op te slaan.', 'dsb-store-manager' ),
					'default_img' => __( 'Standaardafbeelding', 'dsb-store-manager' ),
					'auto_img'    => __( 'Automatisch (productfoto)', 'dsb-store-manager' ),
					'copied'      => __( 'Gekopieerd', 'dsb-store-manager' ),
				),
			)
		);
	}

	public static function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang tot deze pagina.', 'dsb-store-manager' ), 403 );
		}
		$page = self::current_page() ? self::current_page() : 'dsb-sm';

		echo '<div class="wrap dsb">';
		if ( isset( self::$pages[ $page ] ) ) {
			call_user_func( self::$pages[ $page ] );
		} else {
			self::header( self::menu_pages()[ $page ], __( 'Dit onderdeel is nog niet beschikbaar.', 'dsb-store-manager' ) );
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------------ */
	/* Page chrome                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * @param array $actions [ [ 'label' => …, 'url' => …, 'primary' => bool ], … ]
	 */
	public static function header( string $title, string $intro = '', array $actions = array() ): void {
		echo '<header class="dsb-head"><div class="dsb-head__text">';
		echo '<p class="dsb-head__kicker">DSB Store Manager</p>';
		echo '<h1 class="dsb-head__title">' . esc_html( $title ) . '</h1>';
		if ( '' !== $intro ) {
			echo '<p class="dsb-head__intro">' . esc_html( $intro ) . '</p>';
		}
		echo '</div>';
		if ( $actions ) {
			echo '<div class="dsb-head__actions">';
			foreach ( $actions as $action ) {
				printf(
					'<a class="dsb-btn %1$s" href="%2$s">%3$s</a>',
					! empty( $action['primary'] ) ? 'dsb-btn--primary' : 'dsb-btn--ghost',
					esc_url( $action['url'] ),
					esc_html( $action['label'] )
				);
			}
			echo '</div>';
		}
		echo '</header>';
		self::print_notices();
	}

	/** @param array<string, string> $tabs slug => label */
	public static function tabs( string $page, array $tabs, string $current ): void {
		echo '<nav class="dsb-tabs" aria-label="' . esc_attr__( 'Onderdelen', 'dsb-store-manager' ) . '">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a class="dsb-tabs__tab%1$s" href="%2$s"%4$s>%3$s</a>',
				$slug === $current ? ' is-active' : '',
				esc_url( self::url( $page, array( 'tab' => $slug ) ) ),
				esc_html( $label ),
				$slug === $current ? ' aria-current="page"' : ''
			);
		}
		echo '</nav>';
	}

	/** Opens a settings form that posts to the shared save handler. */
	public static function form_open( string $form, string $return_page, string $return_tab = '' ): void {
		echo '<form class="dsb-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_save">';
		echo '<input type="hidden" name="dsb_form" value="' . esc_attr( $form ) . '">';
		echo '<input type="hidden" name="_dsb_return" value="' . esc_attr( $return_page ) . '">';
		echo '<input type="hidden" name="_dsb_tab" value="' . esc_attr( $return_tab ) . '">';
		wp_nonce_field( 'dsb_sm_save_' . $form );
	}

	/** Closes a settings form with the sticky save bar. */
	public static function form_close( string $label = '' ): void {
		$label = '' !== $label ? $label : __( 'Wijzigingen opslaan', 'dsb-store-manager' );
		echo '<div class="dsb-savebar" data-dsb-savebar><span class="dsb-savebar__state" data-dsb-dirty-label>'
			. esc_html__( 'Alles is opgeslagen', 'dsb-store-manager' )
			. '</span><button type="submit" class="dsb-btn dsb-btn--primary">' . esc_html( $label ) . '</button></div>';
		echo '</form>';
	}

	/* ------------------------------------------------------------------ */
	/* Saving                                                               */
	/* ------------------------------------------------------------------ */

	public static function handle_save(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang om dit op te slaan.', 'dsb-store-manager' ), 403 );
		}
		$form = isset( $_POST['dsb_form'] ) ? sanitize_key( wp_unslash( $_POST['dsb_form'] ) ) : '';
		check_admin_referer( 'dsb_sm_save_' . $form );

		$return = isset( $_POST['_dsb_return'] ) ? sanitize_key( wp_unslash( $_POST['_dsb_return'] ) ) : 'dsb-sm';
		$tab    = isset( $_POST['_dsb_tab'] ) ? sanitize_key( wp_unslash( $_POST['_dsb_tab'] ) ) : '';
		$back   = self::url( array_key_exists( $return, self::menu_pages() ) ? $return : 'dsb-sm', $tab ? array( 'tab' => $tab ) : array() );

		if ( ! isset( self::$savers[ $form ] ) ) {
			self::notice( __( 'Dit formulier is onbekend. Er is niets opgeslagen.', 'dsb-store-manager' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}

		$input  = isset( $_POST['dsb'] ) && is_array( $_POST['dsb'] ) ? wp_unslash( $_POST['dsb'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the registered saver.
		$result = call_user_func( self::$savers[ $form ], $input, $form );

		if ( is_wp_error( $result ) ) {
			self::notice( implode( ' ', $result->get_error_messages() ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}

		$labels = self::area_labels();
		foreach ( (array) $result as $area => $value ) {
			$before = DSB_SM_Settings::get( $area );
			DSB_SM_Settings::update( $area, $value );
			DSB_SM_Log::add(
				'settings',
				/* translators: %s: settings area */
				sprintf( __( '%s bijgewerkt', 'dsb-store-manager' ), $labels[ $area ] ?? $area ),
				array( 'area' => $area )
			);
			do_action( 'dsb_sm_settings_saved', $area, $value, $before );
		}
		dsb_sm_storefront_changed( array( 'dsb-config' ) );

		self::notice( __( 'Opgeslagen. De webshop laat de wijziging zien zodra hij is bijgewerkt.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( $back );
		exit;
	}

	/** Dutch names for settings areas, used in the log and notices. */
	public static function area_labels(): array {
		return array(
			'commerce'     => __( 'Verzending & levering', 'dsb-store-manager' ),
			'contact'      => __( 'Contactgegevens', 'dsb-store-manager' ),
			'pages'        => __( 'Beleidspagina’s', 'dsb-store-manager' ),
			'copy'         => __( 'Teksten', 'dsb-store-manager' ),
			'announcement' => __( 'Aankondigingsbalk', 'dsb-store-manager' ),
			'hero'         => __( 'Hero', 'dsb-store-manager' ),
			'lifestyle'    => __( 'Lifestyle-sectie', 'dsb-store-manager' ),
			'homepage'     => __( 'Homepage', 'dsb-store-manager' ),
			'faq'          => __( 'Veelgestelde vragen', 'dsb-store-manager' ),
			'product'      => __( 'Productpagina', 'dsb-store-manager' ),
			'navigation'   => __( 'Navigatie', 'dsb-store-manager' ),
			'collections'  => __( 'Collecties', 'dsb-store-manager' ),
			'size_sets'    => __( 'Maatsets', 'dsb-store-manager' ),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Notices (per user, shown once after a redirect)                      */
	/* ------------------------------------------------------------------ */

	public static function notice( string $message, string $type = 'success' ): void {
		$key   = 'dsb_sm_notices_' . get_current_user_id();
		$queue = (array) get_transient( $key );
		$queue[] = array(
			'type'    => in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info',
			'message' => $message,
		);
		set_transient( $key, array_filter( $queue ), 120 );
	}

	private static function print_notices(): void {
		$key   = 'dsb_sm_notices_' . get_current_user_id();
		$queue = (array) get_transient( $key );
		delete_transient( $key );
		foreach ( array_filter( $queue ) as $notice ) {
			printf(
				'<div class="dsb-notice dsb-notice--%1$s" role="%3$s"><p>%2$s</p></div>',
				esc_attr( $notice['type'] ),
				esc_html( $notice['message'] ),
				'error' === $notice['type'] ? 'alert' : 'status'
			);
		}
	}
}
