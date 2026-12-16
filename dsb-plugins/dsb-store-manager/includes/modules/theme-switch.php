<?php
/**
 * Getting the shop ready for the storefront theme (dsb-theme).
 *
 * WooCommerce regenerates every product image when a theme switch changes its
 * image sizes, and resizes on the fly until it has finished, so the first pages
 * after the switch are slow. While another theme is active, this records that
 * theme's sizes once. dsb-theme then reports exactly those sizes
 * (inc/setup.php), so the existing images stay in use. The deploy script
 * records the same option over SSH (wp-theme/deploy/server.sh). Nothing here
 * writes products, prices or images.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function (): void {
		$active = (string) get_option( 'stylesheet' );
		// Only under the theme that is really active: not while another
		// theme is previewed, and not once dsb-theme is active.
		if ( 'dsb-theme' === $active || get_stylesheet() !== $active ) {
			return;
		}
		if ( ! function_exists( 'wc_get_image_size' ) || false !== get_option( 'dsb_wc_image_sizes' ) ) {
			return;
		}
		$sizes = array();
		foreach ( array( 'thumbnail', 'single', 'gallery_thumbnail' ) as $size ) {
			$sizes[ $size ] = wc_get_image_size( $size );
		}
		add_option( 'dsb_wc_image_sizes', $sizes, '', false );
	}
);

/**
 * Plugins that work only with the previous theme, by folder. Ecomus Addons
 * builds its widgets and its product layout on the Ecomus theme's own classes
 * (Ecomus\Helper): with any other theme active, every page that holds one of
 * its widgets ends in a fatal error (the cart page does). They are paused
 * while dsb-theme is active and turned on again when the shop switches back
 * to the theme they belong to. Pausing keeps their settings and data.
 */
const DSB_SM_OLD_THEME_PLUGINS = array( 'ecomus-addons' );

/** The active plugin files of those plugins. */
function dsb_sm_old_theme_plugins(): array {
	$files = array();
	foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
		if ( is_string( $file ) && in_array( strtok( $file, '/' ), DSB_SM_OLD_THEME_PLUGINS, true ) ) {
			$files[] = $file;
		}
	}
	return $files;
}

add_action(
	'switch_theme',
	static function ( $new_name, $new_theme = null, $old_theme = null ): void {
		$new = $new_theme instanceof WP_Theme ? $new_theme->get_stylesheet() : (string) get_option( 'stylesheet' );
		$old = $old_theme instanceof WP_Theme ? $old_theme->get_stylesheet() : '';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( 'dsb-theme' === $new ) {
			$files = dsb_sm_old_theme_plugins();
			if ( ! $files ) {
				return;
			}
			// Silently: their own deactivation routines do not run.
			deactivate_plugins( $files, true );
			update_option(
				'dsb_sm_paused_plugins',
				array(
					'theme'   => $old,
					'plugins' => $files,
				),
				false
			);
			$theme = $old_theme instanceof WP_Theme ? (string) $old_theme->get( 'Name' ) : 'het vorige thema';
			DSB_SM_Log::add( 'theme', sprintf( 'Overgeschakeld naar het DSB-thema. Gepauzeerd omdat ze alleen met %1$s werken: %2$s. Ze gaan weer aan bij terugschakelen naar %1$s.', $theme, dsb_sm_plugin_names( $files ) ) );
			return;
		}
		$paused = (array) get_option( 'dsb_sm_paused_plugins', array() );
		if ( empty( $paused['plugins'] ) || ( ! empty( $paused['theme'] ) && $paused['theme'] !== $new ) ) {
			return;
		}
		$files = array();
		foreach ( (array) $paused['plugins'] as $file ) {
			if ( is_string( $file ) && 0 === validate_file( $file ) && is_file( WP_PLUGIN_DIR . '/' . $file ) ) {
				$files[] = $file;
			}
		}
		$result = $files ? activate_plugins( $files, '', false, true ) : true;
		$name   = $new_theme instanceof WP_Theme ? (string) $new_theme->get( 'Name' ) : $new;
		delete_option( 'dsb_sm_paused_plugins' );
		DSB_SM_Log::add(
			'theme',
			is_wp_error( $result )
				? sprintf( 'Teruggeschakeld naar %1$s. Weer aanzetten lukte niet (%2$s): zet %3$s aan onder Plugins.', $name, $result->get_error_message(), dsb_sm_plugin_names( $files ) )
				: sprintf( 'Teruggeschakeld naar %1$s. Weer aangezet: %2$s.', $name, dsb_sm_plugin_names( $files ) )
		);
	},
	10,
	3
);

/** The names of plugins, by file, as the Plugins screen shows them. */
function dsb_sm_plugin_names( array $files ): string {
	$all = function_exists( 'get_plugins' ) ? get_plugins() : array();
	return implode( ', ', array_map( static fn( $file ) => (string) ( $all[ $file ]['Name'] ?? $file ), $files ) );
}

// Turned on again by hand while dsb-theme is active: say what that breaks.
add_action(
	'admin_notices',
	static function (): void {
		if ( 'dsb-theme' !== get_option( 'stylesheet' ) || ! current_user_can( 'activate_plugins' ) || ! dsb_sm_old_theme_plugins() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Ecomus Addons hoort bij het vorige thema. Met het DSB-thema geeft deze plugin een foutmelding op pagina’s met zijn blokken, zoals de winkelwagen. Zet hem uit onder Plugins; bij terugschakelen naar Ecomus kan hij weer aan.', 'dsb-store-manager' )
		);
	}
);

/**
 * Leaves a loaded plugin of the previous theme out of the current request:
 * every callback it registered is removed again, so it does nothing. The
 * preview of dsb-theme (modules/deploy.php) uses it to show the shop as it
 * is after the switch, with those plugins paused.
 */
function dsb_sm_mute_old_theme_plugin( string $file ): void {
	$dir = strtok( plugin_basename( $file ), '/' );
	if ( ! in_array( $dir, DSB_SM_OLD_THEME_PLUGINS, true ) ) {
		return;
	}
	$root = wp_normalize_path( WP_PLUGIN_DIR . '/' . $dir . '/' );
	foreach ( $GLOBALS['wp_filter'] as $hook => $wp_hook ) {
		foreach ( $wp_hook->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$source = dsb_sm_callback_file( $callback['function'] );
				if ( '' !== $source && 0 === strpos( wp_normalize_path( $source ), $root ) ) {
					remove_filter( $hook, $callback['function'], $priority );
				}
			}
		}
	}
}

/** The file a hook callback is defined in; '' when it cannot be told. */
function dsb_sm_callback_file( $callback ): string {
	try {
		if ( $callback instanceof Closure ) {
			return (string) ( new ReflectionFunction( $callback ) )->getFileName();
		}
		if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
			list( $class, $method ) = explode( '::', $callback, 2 );
			return (string) ( new ReflectionMethod( $class, $method ) )->getFileName();
		}
		if ( is_string( $callback ) ) {
			return function_exists( $callback ) ? (string) ( new ReflectionFunction( $callback ) )->getFileName() : '';
		}
		if ( is_array( $callback ) && 2 === count( $callback ) ) {
			return (string) ( new ReflectionMethod( $callback[0], (string) $callback[1] ) )->getFileName();
		}
		if ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) {
			return (string) ( new ReflectionMethod( $callback, '__invoke' ) )->getFileName();
		}
	} catch ( ReflectionException $e ) {
		return '';
	}
	return '';
}
