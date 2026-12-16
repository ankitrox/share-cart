<?php
/**
 * Stores events in the plugin's own tables.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure\Database;

use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Domain\Event;

defined( 'ABSPATH' ) || exit;

/**
 * The only class that runs SQL on the events and daily totals tables.
 *
 * Column lists in the aggregate queries come from the GROUP_FIELDS whitelist, never
 * from input, so they are interpolated; every value goes through prepare().
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- argument arrays are built next to the clauses.
 */
final class TableEventStore implements EventStore {

	const ROLLED_OPTION = 'wcssc_stats_rolled_until';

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
		$start    = $this->day( $from );
		$end      = $this->day( $to )->modify( '+1 day' );

		if ( $end <= $start ) {
			return array();
		}

		$rolled = $this->rolled_until();
		$split  = $start;
		$rows   = array();

		if ( $rolled && $rolled > $start ) {
			$split = $rolled < $end ? $rolled : $end;
			$rows  = array_merge( $rows, $this->daily_totals( $start, $split, $group_by, $where ) );
		}

		if ( $split < $end ) {
			$rows = array_merge( $rows, $this->raw_totals( $split, $end, $group_by, $where ) );
		}

		return $this->merge( $rows, $group_by );
	}

	/**
	 * {@inheritDoc}
	 */
	public function rollup( \DateTimeImmutable $day ): int {
		global $wpdb;

		$start = $this->day( $day );
		$end   = $start->modify( '+1 day' );
		$daily = Schema::daily_table();

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$daily} WHERE day = %s", $start->format( 'Y-m-d' ) ) );
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$daily} (day, cart_id, event_type, channel, currency, events, uniques, amount)
				SELECT %s, cart_id, event_type, channel, currency, COUNT(*), COUNT(DISTINCT NULLIF(visitor_hash, '')), COALESCE(SUM(amount), 0)
				FROM " . Schema::events_table() . '
				WHERE created_at >= %s AND created_at < %s
				GROUP BY cart_id, event_type, channel, currency',
				$start->format( 'Y-m-d' ),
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
		$value = (string) get_option( self::ROLLED_OPTION, '' );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return null;
		}

		return new \DateTimeImmutable( $value . ' 00:00:00', new \DateTimeZone( 'UTC' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function mark_rolled_until( \DateTimeImmutable $day ): void {
		update_option( self::ROLLED_OPTION, $this->day( $day )->format( 'Y-m-d' ), false );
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

		$rolled = $this->rolled_until();

		if ( ! $rolled ) {
			return 0;
		}

		$cutoff = $before < $rolled ? $before : $rolled;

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
	 * Totals from the daily table for [start, end).
	 *
	 * @param \DateTimeImmutable   $start    Start.
	 * @param \DateTimeImmutable   $end      End (exclusive).
	 * @param string[]             $group_by Fields.
	 * @param array<string, mixed> $where    Filters.
	 * @return array<int, array<string, mixed>>
	 */
	private function daily_totals( \DateTimeImmutable $start, \DateTimeImmutable $end, array $group_by, array $where ): array {
		global $wpdb;

		list( $sql, $args ) = $this->where( $where );

		$columns = $group_by ? implode( ', ', $group_by ) . ', ' : '';
		$group   = $group_by ? ' GROUP BY ' . implode( ', ', $group_by ) : '';
		$args[]  = $start->format( 'Y-m-d' );
		$args[]  = $end->format( 'Y-m-d' );

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$columns}SUM(events) AS events, SUM(uniques) AS uniques, SUM(amount) AS amount FROM " . Schema::daily_table() . " WHERE {$sql} AND day >= %s AND day < %s{$group}",
				$args
			),
			ARRAY_A
		);
	}

	/**
	 * Totals from the raw events for [start, end).
	 *
	 * @param \DateTimeImmutable   $start    Start.
	 * @param \DateTimeImmutable   $end      End (exclusive).
	 * @param string[]             $group_by Fields.
	 * @param array<string, mixed> $where    Filters.
	 * @return array<int, array<string, mixed>>
	 */
	private function raw_totals( \DateTimeImmutable $start, \DateTimeImmutable $end, array $group_by, array $where ): array {
		global $wpdb;

		list( $sql, $args ) = $this->where( $where );

		$select = array_map(
			static function ( string $field ): string {
				return 'day' === $field ? 'DATE(created_at) AS day' : $field;
			},
			$group_by
		);
		$group  = array_map(
			static function ( string $field ): string {
				return 'day' === $field ? 'DATE(created_at)' : $field;
			},
			$group_by
		);

		$columns = $select ? implode( ', ', $select ) . ', ' : '';
		$group   = $group ? ' GROUP BY ' . implode( ', ', $group ) : '';
		$args[]  = $start->format( 'Y-m-d H:i:s' );
		$args[]  = $end->format( 'Y-m-d H:i:s' );

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$columns}COUNT(*) AS events, COUNT(DISTINCT cart_id, DATE(created_at), NULLIF(visitor_hash, '')) AS uniques, COALESCE(SUM(amount), 0) AS amount FROM " . Schema::events_table() . " WHERE {$sql} AND created_at >= %s AND created_at < %s{$group}",
				$args
			),
			ARRAY_A
		);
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
	 * Midnight UTC of a date.
	 *
	 * @param \DateTimeImmutable $date Date.
	 */
	private function day( \DateTimeImmutable $date ): \DateTimeImmutable {
		return $date->setTimezone( new \DateTimeZone( 'UTC' ) )->setTime( 0, 0 );
	}
}
