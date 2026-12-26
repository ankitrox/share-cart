<?php
/**
 * Stores events in the plugin's own tables.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure\Database;

use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Domain\Event;

defined( 'ABSPATH' ) || exit;

/**
 * The only class that runs SQL on the events and daily totals tables.
 *
 * Days are store days (Settings > General time zone). created_at is UTC, so every
 * query compares it with UTC instants from StoreDays, and groups raw events by store
 * day with a constant offset per DST segment (no MySQL time zone tables needed).
 *
 * Column lists in the aggregate queries come from the GROUP_FIELDS whitelist, never
 * from input, so they are interpolated, as are the integer offsets; every other
 * value goes through prepare().
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- argument arrays are built next to the clauses.
 */
final class TableEventStore implements EventStore {

	const ROLLED_OPTION = 'wcssc_stats_rolled_until';

	/**
	 * Store calendar.
	 *
	 * @var StoreDays
	 */
	private $days;

	/**
	 * Constructor.
	 *
	 * @param StoreDays|null $days Store calendar; null for the site's.
	 */
	public function __construct( ?StoreDays $days = null ) {
		$this->days = $days ? $days : new StoreDays();
	}

	/**
	 * {@inheritDoc}
	 */
	public function record( Event $event ): Event {
		global $wpdb;

		$row     = $event->to_row();
		$formats = array();

		foreach ( $row as $column => $value ) {
			if ( in_array( $column, array( 'cart_id', 'user_id', 'order_id' ), true ) ) {
				$formats[] = '%d';
			} elseif ( 'amount' === $column ) {
				$formats[] = '%f';
			} else {
				$formats[] = '%s';
			}
		}

		if ( ! $wpdb->insert( Schema::events_table(), $row, $formats ) ) {
			return $event;
		}

		return $event->with_id( (int) $wpdb->insert_id );
	}

	/**
	 * {@inheritDoc}
	 */
	public function latest( array $where = array(), int $limit = 20, int $offset = 0 ): array {
		global $wpdb;

		list( $sql, $args ) = $this->where( $where );

		$args[] = max( 1, $limit );
		$args[] = max( 0, $offset );
		$rows   = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . Schema::events_table() . " WHERE {$sql} ORDER BY id DESC LIMIT %d OFFSET %d", $args ),
			ARRAY_A
		);

		return array_map( array( Event::class, 'from_row' ), (array) $rows );
	}

	/**
	 * {@inheritDoc}
	 */
	public function totals( \DateTimeImmutable $from, \DateTimeImmutable $to, array $group_by = array( 'event_type' ), array $where = array() ): array {
		$group_by = array_values( array_unique( array_intersect( $group_by, self::GROUP_FIELDS ) ) );
		$first    = $this->store_day( $from );
		$last     = $this->store_day( $to );

		if ( $last < $first ) {
			return array();
		}

		$after = $this->days->add_days( $last, 1 );
		$split = $first;
		$rows  = array();

		// UTM fields are not in the daily table: read raw events for the whole range.
		if ( ! array_intersect( $group_by, self::RAW_ONLY_FIELDS ) ) {
			$rolled = $this->rolled_day();

			if ( null !== $rolled && $rolled > $first ) {
				$split = $rolled < $after ? $rolled : $after;
				$rows  = array_merge( $rows, $this->daily_totals( $first, $split, $group_by, $where ) );
			}
		}

		if ( $split < $after ) {
			list( $start, $end ) = $this->days->range_bounds( $split, $last );
			$rows                = array_merge( $rows, $this->raw_totals( $start, $end, $group_by, $where ) );
		}

		return $this->merge( $rows, $group_by );
	}

	/**
	 * {@inheritDoc}
	 */
	public function rollup( \DateTimeImmutable $day ): int {
		global $wpdb;

		$date                = $this->store_day( $day );
		list( $start, $end ) = $this->days->bounds( $date );
		$daily               = Schema::daily_table();

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$daily} WHERE day = %s", $date ) );
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$daily} (day, cart_id, event_type, channel, currency, events, uniques, amount)
				SELECT %s, cart_id, event_type, channel, currency, COUNT(*), COUNT(DISTINCT NULLIF(visitor_hash, '')), COALESCE(SUM(amount), 0)
				FROM " . Schema::events_table() . '
				WHERE created_at >= %s AND created_at < %s
				GROUP BY cart_id, event_type, channel, currency',
				$date,
				$start->format( 'Y-m-d H:i:s' ),
				$end->format( 'Y-m-d H:i:s' )
			)
		);

		return (int) $wpdb->rows_affected;
	}

	/**
	 * {@inheritDoc}
	 */
	public function rolled_until(): ?\DateTimeImmutable {
		$day = $this->rolled_day();

		return null === $day ? null : new \DateTimeImmutable( $day . ' 00:00:00', $this->days->zone() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function mark_rolled_until( \DateTimeImmutable $day ): void {
		update_option( self::ROLLED_OPTION, $this->store_day( $day ), false );
	}

	/**
	 * {@inheritDoc}
	 */
	public function oldest(): ?\DateTimeImmutable {
		global $wpdb;

		$value = $wpdb->get_var( 'SELECT MIN(created_at) FROM ' . Schema::events_table() );

		return $value ? new \DateTimeImmutable( (string) $value, new \DateTimeZone( 'UTC' ) ) : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function prune( \DateTimeImmutable $before, int $limit ): int {
		global $wpdb;

		$rolled = $this->rolled_day();

		if ( null === $rolled ) {
			return 0;
		}

		// Never delete events of a store day that is not in the daily table yet.
		list( $rolled_start ) = $this->days->bounds( $rolled );
		$cutoff               = $before < $rolled_start ? $before : $rolled_start;

		return (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . Schema::events_table() . ' WHERE created_at < %s ORDER BY id LIMIT %d',
				$cutoff->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
				max( 1, $limit )
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function anonymize_user( int $user_id ): int {
		global $wpdb;

		if ( $user_id <= 0 ) {
			return 0;
		}

		return (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::events_table() . ' SET user_id = 0 WHERE user_id = %d', $user_id ) );
	}

	/**
	 * Totals from the daily table for the store days [start, end).
	 *
	 * @param string               $start    First store day.
	 * @param string               $end      Store day after the last one.
	 * @param string[]             $group_by Fields.
	 * @param array<string, mixed> $where    Filters.
	 * @return array<int, array<string, mixed>>
	 */
	private function daily_totals( string $start, string $end, array $group_by, array $where ): array {
		global $wpdb;

		list( $sql, $args ) = $this->where( $where );

		$columns = $group_by ? implode( ', ', $group_by ) . ', ' : '';
		$group   = $group_by ? ' GROUP BY ' . implode( ', ', $group_by ) : '';
		$args[]  = $start;
		$args[]  = $end;

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$columns}SUM(events) AS events, SUM(uniques) AS uniques, SUM(amount) AS amount FROM " . Schema::daily_table() . " WHERE {$sql} AND day >= %s AND day < %s{$group}",
				$args
			),
			ARRAY_A
		);
	}

	/**
	 * Totals from the raw events for the instants [start, end), with days as store
	 * days. One query per segment of constant UTC offset (usually one, at most a few
	 * over a year with DST). Uniques of a store day split by a DST change are counted
	 * per segment, which is within what uniques already estimate.
	 *
	 * @param \DateTimeImmutable   $start    Start (UTC instant).
	 * @param \DateTimeImmutable   $end      End (exclusive).
	 * @param string[]             $group_by Fields.
	 * @param array<string, mixed> $where    Filters.
	 * @return array<int, array<string, mixed>>
	 */
	private function raw_totals( \DateTimeImmutable $start, \DateTimeImmutable $end, array $group_by, array $where ): array {
		global $wpdb;

		$rows = array();

		foreach ( $this->days->segments( $start, $end ) as $segment ) {
			list( $sql, $args ) = $this->where( $where );

			$day    = 'DATE(DATE_ADD(created_at, INTERVAL ' . (int) $segment['offset'] . ' SECOND))';
			$select = array();
			$group  = array();

			foreach ( $group_by as $field ) {
				$select[] = 'day' === $field ? $day . ' AS day' : $field;
				$group[]  = 'day' === $field ? $day : $field;
			}

			$columns = $select ? implode( ', ', $select ) . ', ' : '';
			$group   = $group ? ' GROUP BY ' . implode( ', ', $group ) : '';
			$args[]  = $segment['start']->format( 'Y-m-d H:i:s' );
			$args[]  = $segment['end']->format( 'Y-m-d H:i:s' );

			$rows = array_merge(
				$rows,
				(array) $wpdb->get_results(
					$wpdb->prepare(
						"SELECT {$columns}COUNT(*) AS events, COUNT(DISTINCT cart_id, {$day}, NULLIF(visitor_hash, '')) AS uniques, COALESCE(SUM(amount), 0) AS amount FROM " . Schema::events_table() . " WHERE {$sql} AND created_at >= %s AND created_at < %s{$group}",
						$args
					),
					ARRAY_A
				)
			);
		}

		return $rows;
	}

	/**
	 * Adds up rows that share the same group values.
	 *
	 * @param array<int, array<string, mixed>> $rows     Rows.
	 * @param string[]                         $group_by Fields.
	 * @return array<int, array<string, mixed>>
	 */
	private function merge( array $rows, array $group_by ): array {
		$merged = array();

		foreach ( $rows as $row ) {
			$key = '';
			foreach ( $group_by as $field ) {
				$key .= (string) ( $row[ $field ] ?? '' ) . '|';
			}

			if ( ! isset( $merged[ $key ] ) ) {
				$merged[ $key ] = array(
					'events'  => 0,
					'uniques' => 0,
					'amount'  => 0.0,
				);
				foreach ( $group_by as $field ) {
					$merged[ $key ][ $field ] = 'cart_id' === $field ? (int) $row[ $field ] : (string) $row[ $field ];
				}
			}

			$merged[ $key ]['events']  += (int) $row['events'];
			$merged[ $key ]['uniques'] += (int) $row['uniques'];
			$merged[ $key ]['amount']  += (float) $row['amount'];
		}

		$out = array();
		foreach ( $merged as $row ) {
			if ( $row['events'] > 0 ) {
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * WHERE clause for the common filters.
	 *
	 * @param array<string, mixed> $where Filters: cart_id, user_id, types.
	 * @return array{0: string, 1: array<int, mixed>}
	 */
	private function where( array $where ): array {
		$sql  = array( '1=1' );
		$args = array();

		if ( isset( $where['cart_id'] ) ) {
			$sql[]  = 'cart_id = %d';
			$args[] = (int) $where['cart_id'];
		}

		if ( isset( $where['user_id'] ) ) {
			$sql[]  = 'user_id = %d';
			$args[] = (int) $where['user_id'];
		}

		if ( ! empty( $where['types'] ) && is_array( $where['types'] ) ) {
			$types = array_values( array_map( 'strval', $where['types'] ) );
			$sql[] = 'event_type IN (' . implode( ', ', array_fill( 0, count( $types ), '%s' ) ) . ')';
			$args  = array_merge( $args, $types );
		}

		return array( implode( ' AND ', $sql ), $args );
	}

	/**
	 * Store day of a date argument: its calendar date. StatsService passes dates at
	 * store midnight; older callers that pass UTC midnight get the same date.
	 *
	 * @param \DateTimeImmutable $date Date.
	 * @return string Y-m-d.
	 */
	private function store_day( \DateTimeImmutable $date ): string {
		return $date->format( 'Y-m-d' );
	}

	/**
	 * The rolled-until store day from the option, or null.
	 */
	private function rolled_day(): ?string {
		$value = (string) get_option( self::ROLLED_OPTION, '' );

		return $this->days->is_valid_day( $value ) ? $value : null;
	}
}
