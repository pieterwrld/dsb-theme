<?php
/**
 * Tables and upgrades. Installing is repeatable: dbDelta only adds what is
 * missing, settings are never overwritten, and deactivating removes nothing
 * but this plugin's own scheduled actions.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Installer {

	private const CORE_VERSION = '1';

	/** @var array<string, array{0:string,1:callable}> */
	private static array $schema = array();

	/**
	 * Modules add their tables here at file load.
	 *
	 * @param callable $sql fn( string $prefix, string $charset_collate ): string
	 */
	public static function register_schema( string $key, string $version, callable $sql ): void {
		self::$schema[ $key ] = array( $version, $sql );
	}

	public static function activate(): void {
		self::install();
		do_action( 'dsb_sm_activated' );
	}

	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			// Only our own group; the next activation schedules again.
			as_unschedule_all_actions( '', array(), 'dsb-store-manager' );
		}
		do_action( 'dsb_sm_deactivated' );
	}

	public static function maybe_upgrade(): void {
		if ( get_option( 'dsb_sm_db_version' ) !== self::schema_version() ) {
			self::install();
		}
	}

	private static function schema_version(): string {
		$parts = array( 'core:' . self::CORE_VERSION );
		foreach ( self::$schema as $key => $def ) {
			$parts[] = $key . ':' . $def[0];
		}
		sort( $parts );
		return md5( implode( '|', $parts ) );
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$log     = $wpdb->prefix . 'dsb_log';

		dbDelta(
			"CREATE TABLE {$log} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  type varchar(40) NOT NULL,
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  message varchar(500) NOT NULL,
  context longtext NULL,
  PRIMARY KEY  (id),
  KEY type_created (type,created_at),
  KEY object_id (object_id)
) {$charset};"
		);

		foreach ( self::$schema as $def ) {
			$sql = (string) call_user_func( $def[1], $wpdb->prefix, $charset );
			if ( '' !== trim( $sql ) ) {
				dbDelta( $sql );
			}
		}

		update_option( 'dsb_sm_db_version', self::schema_version(), false );
	}
}
