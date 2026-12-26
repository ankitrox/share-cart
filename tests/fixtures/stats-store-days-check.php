<?php
/**
 * Checks the store-day SQL of TableEventStore against a real database.
 *
 * Usage: wp eval-file tests/fixtures/stats-store-days-check.php
 *
 * Runs inside a transaction that is rolled back at the end, so the site's activity
 * data and options are left as they were. Prints PASS or FAIL per check and exits
 * with status 1 when any check fails.
 *
 * @package Ankit\WCSSC
 */

use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Infrastructure\Database\Schema;
use Ankit\WCSSC\Infrastructure\Database\TableEventStore;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput -- test script; table names come from Schema.

global $wpdb;

$wcssc_failed = 0;

/**
 * Prints the result of a check.
 *
 * @param string $name     Check.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
$wcssc_check = static function ( string $name, $expected, $actual ) use ( &$wcssc_failed ): void {
	if ( $expected === $actual ) {
		echo "PASS  {$name}\n";
		return;
	}
	++$wcssc_failed;
	echo "FAIL  {$name}\n      expected: " . wp_json_encode( $expected ) . "\n      actual:   " . wp_json_encode( $actual ) . "\n";
};

/**
 * Sets the store's time zone for this run only (no option write, no hooks).
 *
 * @param string $zone Zone name.
 */
$wcssc_zone = static function ( string $zone ): void {
	remove_all_filters( 'pre_option_timezone_string' );
	add_filter(
		'pre_option_timezone_string',
		static function () use ( $zone ) {
			return $zone;
		}
	);
};

/**
 * Inserts a raw event.
 *
 * @param string $utc   created_at (UTC).
 * @param array  $extra Other columns.
 */
$wcssc_event = static function ( string $utc, array $extra = array() ) use ( $wpdb ): void {
	static $n = 0;
	++$n;
	$wpdb->insert(
		Schema::events_table(),
		array_merge(
			array(
				'cart_id'      => 1,
				'event_type'   => 'view',
				'channel'      => '',
				'visitor_hash' => substr( md5( (string) $n ), 0, 16 ),
				'currency'     => '',
				'created_at'   => $utc,
			),
			$extra
		)
	);
};

/**
 * Totals as day => events.
 *
 * @param TableEventStore $store Store.
 * @param string          $from  First day.
 * @param string          $to    Last day.
 * @param string          $field Group field.
 * @return array<string, int>
 */
$wcssc_by = static function ( TableEventStore $store, string $from, string $to, string $field = 'day' ): array {
	$out = array();
	foreach ( $store->totals( new DateTimeImmutable( $from ), new DateTimeImmutable( $to ), array( $field ) ) as $row ) {
		$out[ (string) $row[ $field ] ] = (int) $row['events'];
	}
	ksort( $out );
	return $out;
};

$wpdb->query( 'START TRANSACTION' );

try {
	$wpdb->query( 'DELETE FROM ' . Schema::events_table() );
	$wpdb->query( 'DELETE FROM ' . Schema::daily_table() );
	delete_option( TableEventStore::ROLLED_OPTION );

	// 1. +5:30: events one minute either side of local midnight.
	$wcssc_zone( 'Asia/Kolkata' );
	$store = new TableEventStore( new StoreDays() );
	$wcssc_event( '2026-01-10 18:29:00', array( 'utm_medium' => 'social' ) ); // Jan 10, 23:59 IST.
	$wcssc_event( '2026-01-10 18:31:00', array( 'utm_medium' => 'email' ) );  // Jan 11, 00:01 IST.
	$wcssc_event( '2026-01-11 10:00:00', array( 'utm_medium' => 'social' ) ); // Jan 11, 15:30 IST.

	$raw = $wcssc_by( $store, '2026-01-10', '2026-01-11' );
	$wcssc_check(
		'+5:30 raw events land on the right store day',
		array(
			'2026-01-10' => 1,
			'2026-01-11' => 2,
		),
		$raw
	);

	$store->rollup( new DateTimeImmutable( '2026-01-10' ) );
	$store->rollup( new DateTimeImmutable( '2026-01-11' ) );
	$store->mark_rolled_until( new DateTimeImmutable( '2026-01-12' ) );
	$wcssc_check( '+5:30 rollup matches the raw recount', $raw, $wcssc_by( $store, '2026-01-10', '2026-01-11' ) );

	$daily = $wpdb->get_results( 'SELECT day, SUM(events) AS events FROM ' . Schema::daily_table() . ' GROUP BY day ORDER BY day', ARRAY_A );
	$wcssc_check(
		'+5:30 daily table rows are store days',
		array(
			'2026-01-10' => 1,
			'2026-01-11' => 2,
		),
		array_map( 'intval', array_column( $daily, 'events', 'day' ) )
	);

	// 2. UTM group-by reads raw events even for rolled-up days.
	$wcssc_check(
		'UTM medium split',
		array(
			'email'  => 1,
			'social' => 2,
		),
		$wcssc_by( $store, '2026-01-10', '2026-01-11', 'utm_medium' )
	);

	// 3. Prune never deletes events of days not rolled up yet.
	$store->mark_rolled_until( new DateTimeImmutable( '2026-01-11' ) ); // Starts 2026-01-10 18:30 UTC.
	$store->prune( new DateTimeImmutable( '2026-02-01', new DateTimeZone( 'UTC' ) ), 100 );
	$left = $wpdb->get_col( 'SELECT created_at FROM ' . Schema::events_table() . ' ORDER BY created_at' );
	$wcssc_check( 'prune keeps events of days not rolled up', array( '2026-01-10 18:31:00', '2026-01-11 10:00:00' ), $left );

	// 4. Los Angeles across the spring DST change (2026-03-08).
	$wpdb->query( 'DELETE FROM ' . Schema::events_table() );
	$wpdb->query( 'DELETE FROM ' . Schema::daily_table() );
	delete_option( TableEventStore::ROLLED_OPTION );
	$wcssc_zone( 'America/Los_Angeles' );
	$store = new TableEventStore( new StoreDays() );
	$wcssc_event( '2026-03-08 07:59:00' ); // Mar 7, 23:59 PST.
	$wcssc_event( '2026-03-08 08:01:00' ); // Mar 8, 00:01 PST.
	$wcssc_event( '2026-03-09 06:59:00' ); // Mar 8, 23:59 PDT.
	$wcssc_event( '2026-03-09 07:01:00' ); // Mar 9, 00:01 PDT.

	$raw = $wcssc_by( $store, '2026-03-07', '2026-03-09' );
	$wcssc_check(
		'DST range groups days correctly',
		array(
			'2026-03-07' => 1,
			'2026-03-08' => 2,
			'2026-03-09' => 1,
		),
		$raw
	);

	foreach ( array( '2026-03-07', '2026-03-08', '2026-03-09' ) as $day ) {
		$store->rollup( new DateTimeImmutable( $day ) );
	}
	$store->mark_rolled_until( new DateTimeImmutable( '2026-03-10' ) );
	$wcssc_check( 'DST rollup matches the raw recount', $raw, $wcssc_by( $store, '2026-03-07', '2026-03-09' ) );

	// 5. Half rolled up: daily part plus raw part.
	$store->mark_rolled_until( new DateTimeImmutable( '2026-03-08' ) );
	$wcssc_check( 'daily and raw parts add up', $raw, $wcssc_by( $store, '2026-03-07', '2026-03-09' ) );
} finally {
	$wpdb->query( 'ROLLBACK' );
	remove_all_filters( 'pre_option_timezone_string' );
	wp_cache_delete( TableEventStore::ROLLED_OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
}

echo $wcssc_failed ? "\n{$wcssc_failed} check(s) failed.\n" : "\nAll checks passed.\n";

if ( $wcssc_failed ) {
	exit( 1 );
}
