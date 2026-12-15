<?php
/**
 * Settings: config/defaults.json merged with what the owner saved.
 *
 * Each top-level key of defaults.json is an "area" stored as one option,
 * `dsb_sm_<area>`, never autoloaded. Reading always merges the stored value
 * over the defaults, so a field added in a later plugin version shows up with
 * its default instead of breaking older saved settings. Lists (cards, menu
 * items, collections) are stored whole: what the owner saved is what is shown.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Settings {

	public const PREFIX = 'dsb_sm_';

	private static ?array $defaults = null;
	private static array $cache     = array();

	/** The shared defaults, read once per request. */
	public static function defaults(): array {
		if ( null === self::$defaults ) {
			$raw            = file_get_contents( DSB_SM_DIR . 'config/defaults.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$data           = json_decode( (string) $raw, true );
			self::$defaults = is_array( $data ) ? $data : array();
		}
		return self::$defaults;
	}

	/** @return string[] Every settings area, e.g. commerce, hero, navigation. */
	public static function areas(): array {
		return array_values( array_diff( array_keys( self::defaults() ), array( 'schema' ) ) );
	}

	public static function default( string $area ) {
		return self::defaults()[ $area ] ?? null;
	}

	/** The merged value of one area. */
	public static function get( string $area ) {
		if ( array_key_exists( $area, self::$cache ) ) {
			return self::$cache[ $area ];
		}
		$default = self::default( $area );
		if ( null === $default ) {
			return null;
		}
		$stored = get_option( self::PREFIX . $area, null );
		$value  = is_array( $stored ) && is_array( $default ) ? self::merge( $default, $stored ) : $default;

		self::$cache[ $area ] = $value;
		return $value;
	}

	/** Every area, merged. */
	public static function all(): array {
		$out = array( 'schema' => (int) ( self::defaults()['schema'] ?? 1 ) );
		foreach ( self::areas() as $area ) {
			$out[ $area ] = self::get( $area );
		}
		return $out;
	}

	/** Stores one area. Callers sanitize first (see DSB_SM_Admin::register_saver). */
	public static function update( string $area, $value ): void {
		if ( null === self::default( $area ) ) {
			return;
		}
		update_option( self::PREFIX . $area, $value, false );
		update_option( self::PREFIX . 'updated_at', time(), false );
		unset( self::$cache[ $area ] );
	}

	/** Back to the defaults for one area. */
	public static function reset( string $area ): void {
		delete_option( self::PREFIX . $area );
		unset( self::$cache[ $area ] );
	}

	public static function flush_cache(): void {
		self::$cache = array();
	}

	/**
	 * Type-guarded merge: keys come from the default; a stored value is used
	 * only when its type matches. Lists are replaced whole.
	 */
	public static function merge( array $base, array $over ): array {
		if ( array_is_list( $base ) ) {
			return array_is_list( $over ) ? $over : $base;
		}
		foreach ( $base as $key => $default ) {
			if ( ! array_key_exists( $key, $over ) ) {
				continue;
			}
			$value = $over[ $key ];
			if ( is_array( $default ) ) {
				if ( is_array( $value ) ) {
					$base[ $key ] = array_is_list( $default ) ? ( array_is_list( $value ) ? $value : $default ) : self::merge( $default, $value );
				}
			} elseif ( is_bool( $default ) ) {
				$base[ $key ] = (bool) $value;
			} elseif ( is_int( $default ) ) {
				$base[ $key ] = is_numeric( $value ) ? (int) $value : $default;
			} elseif ( is_float( $default ) ) {
				$base[ $key ] = is_numeric( $value ) ? (float) $value : $default;
			} elseif ( is_scalar( $value ) ) {
				$base[ $key ] = (string) $value;
			}
		}
		return $base;
	}
}
