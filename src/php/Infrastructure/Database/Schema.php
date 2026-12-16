<?php
/**
 * Custom tables.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Definitions of the plugin's own tables. Carts stay posts; only activity data,
 * which is written often and read in aggregate, lives here.
 *
 * Table changes bump VERSION and are applied with dbDelta() by Upgrader, on the
 * next request after an update (activation hooks do not run on auto-updates).
 */
final class Schema {

	const VERSION = 1;
	const OPTION  = 'wcssc_schema_version';

	const EVENTS = 'wcssc_events';
	const DAILY  = 'wcssc_stats_daily';

	/**
	 * Prefixed name of the events table.
	 */
	public static function events_table(): string {
		global $wpdb;
		return $wpdb->prefix . self::EVENTS;
	}

	/**
	 * Prefixed name of the daily totals table.
	 */
	public static function daily_table(): string {
		global $wpdb;
		return $wpdb->prefix . self::DAILY;
	}

	/**
	 * Creates or updates the tables when the stored version is older.
	 */
	public static function maybe_install(): void {
		if ( (int) get_option( self::OPTION, 0 ) < self::VERSION ) {
			self::install();
		}
	}

	/**
	 * Creates or updates the tables.
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( self::sql( $wpdb->get_charset_collate() ) );
		update_option( self::OPTION, self::VERSION, true );
	}

	/**
	 * Drops the tables (uninstall).
	 */
	public static function drop(): void {
		global $wpdb;

		foreach ( array( self::events_table(), self::daily_table() ) as $table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SchemaChange
		}

		delete_option( self::OPTION );
	}

	/**
	 * Statements for dbDelta(), which is picky: one column per line, two spaces after
	 * PRIMARY KEY, and KEY instead of INDEX.
	 *
	 * @param string $collate Charset and collation clause.
	 * @return string[]
	 */
	public static function sql( string $collate ): array {
		$events = self::events_table();
		$daily  = self::daily_table();

		return array(
			"CREATE TABLE {$events} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  cart_id bigint(20) unsigned NOT NULL DEFAULT 0,
  event_type varchar(32) NOT NULL,
  channel varchar(32) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  visitor_hash char(16) NOT NULL DEFAULT '',
  order_id bigint(20) unsigned NULL,
  amount decimal(19,4) NULL,
  currency char(3) NOT NULL DEFAULT '',
  utm_source varchar(100) NOT NULL DEFAULT '',
  utm_medium varchar(100) NOT NULL DEFAULT '',
  utm_campaign varchar(100) NOT NULL DEFAULT '',
  meta longtext NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY cart_type_created (cart_id,event_type,created_at),
  KEY type_created (event_type,created_at),
  KEY order_id (order_id),
  KEY user_id (user_id)
) {$collate};",
			"CREATE TABLE {$daily} (
  day date NOT NULL,
  cart_id bigint(20) unsigned NOT NULL DEFAULT 0,
  event_type varchar(32) NOT NULL,
  channel varchar(32) NOT NULL DEFAULT '',
  currency char(3) NOT NULL DEFAULT '',
  events int(10) unsigned NOT NULL DEFAULT 0,
  uniques int(10) unsigned NOT NULL DEFAULT 0,
  amount decimal(19,4) NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,cart_id,event_type,channel,currency),
  KEY type_day (event_type,day)
) {$collate};",
		);
	}
}
