<?php
/**
 * Change log: who changed what, when. Prices, campaigns, pre-orders, bulk
 * actions and settings all write here. Entries are never edited.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Log {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'dsb_log';
	}

	/**
	 * @param string $type      Short key: settings, preorder, campaign, price, review, bulk.
	 * @param string $message   Human sentence in Dutch, shown in the admin.
	 * @param array  $context   Extra data, stored as JSON (never shown publicly).
	 * @param int    $object_id Product, campaign or review ID when there is one.
	 */
	public static function add( string $type, string $message, array $context = array(), int $object_id = 0 ): void {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			self::table(),
			array(
				'created_at' => current_time( 'mysql', true ),
				'user_id'    => get_current_user_id(),
				'type'       => substr( sanitize_key( $type ), 0, 40 ),
				'object_id'  => $object_id,
				'message'    => mb_substr( wp_strip_all_tags( $message ), 0, 500 ),
				'context'    => wp_json_encode( $context ),
			),
			array( '%s', '%d', '%s', '%d', '%s', '%s' )
		);
	}

	/**
	 * @return array<int, object> Newest first.
	 */
	public static function recent( int $limit = 20, string $type = '', int $object_id = 0 ): array {
		global $wpdb;
		$table = self::table();
		$where = array( '1=1' );
		$args  = array();
		if ( '' !== $type ) {
			$where[] = 'type = %s';
			$args[]  = $type;
		}
		if ( $object_id ) {
			$where[] = 'object_id = %d';
			$args[]  = $object_id;
		}
		$args[] = max( 1, min( 500, $limit ) );
		$sql    = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d';
		return (array) $wpdb->get_results( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery
	}

	/** "Pieter · 3 min geleden" for a log row. */
	public static function describe_actor( object $row ): string {
		$user = $row->user_id ? get_userdata( (int) $row->user_id ) : null;
		$who  = $user ? $user->display_name : __( 'Systeem', 'dsb-store-manager' );
		$when = human_time_diff( strtotime( $row->created_at . ' UTC' ), time() );
		/* translators: 1: user name, 2: relative time */
		return sprintf( __( '%1$s · %2$s geleden', 'dsb-store-manager' ), $who, $when );
	}
}
