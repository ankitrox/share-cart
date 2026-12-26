<?php
/**
 * Store days.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * The store's calendar: a "day" runs from local midnight to the next local midnight
 * in the time zone of Settings > General. Activity is stored with UTC times; this
 * class turns store days into the exact UTC times that SQL compares against.
 *
 * It is a thin wrapper around WordPress's own date functions. Only add_days() and
 * segments() are written here, because WordPress has nothing equivalent.
 */
class StoreDays {

	/**
	 * The store's time zone.
	 */
	public function zone(): \DateTimeZone {
		return wp_timezone();
	}

	/**
	 * Stable name of the time zone, stored to notice when it changes: a zone name
	 * such as America/Los_Angeles, or an offset such as +05:30 for a manual offset.
	 */
	public function id(): string {
		return wp_timezone_string();
	}

	/**
	 * Store date at a Unix time.
	 *
	 * @param int $now Unix time, usually Clock::now().
	 * @return string Y-m-d.
	 */
	public function today( int $now ): string {
		return (string) wp_date( 'Y-m-d', $now );
	}

	/**
	 * Store date of an instant.
	 *
	 * @param \DateTimeImmutable $instant Instant, in any time zone.
	 * @return string Y-m-d.
	 */
	public function day_of( \DateTimeImmutable $instant ): string {
		$utc = $instant->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );

		return (string) get_date_from_gmt( $utc, 'Y-m-d' );
	}

	/**
	 * Start and end (exclusive) of a store day, as UTC instants. DST days are 23 or
	 * 25 hours long.
	 *
	 * @param string $day Store day, Y-m-d.
	 * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable}
	 */
	public function bounds( string $day ): array {
		return array( $this->midnight( $day ), $this->midnight( $this->add_days( $day, 1 ) ) );
	}

	/**
	 * Start of the first day and end (exclusive) of the last day, as UTC instants.
	 *
	 * @param string $from First store day.
	 * @param string $to   Last store day (inclusive).
	 * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable}
	 */
	public function range_bounds( string $from, string $to ): array {
		return array( $this->midnight( $from ), $this->midnight( $this->add_days( $to, 1 ) ) );
	}

	/**
	 * Adds days to a date.
	 *
	 * @param string $day Y-m-d.
	 * @param int    $n   Days, negative to go back.
	 * @return string Y-m-d.
	 */
	public function add_days( string $day, int $n ): string {
		$date = new \DateTimeImmutable( $day . ' 00:00:00', new \DateTimeZone( 'UTC' ) );

		return $date->modify( ( $n >= 0 ? '+' : '' ) . $n . ' days' )->format( 'Y-m-d' );
	}

	/**
	 * Whether a string is a real date in the Y-m-d format.
	 *
	 * @param string $day Value.
	 */
	public function is_valid_day( string $day ): bool {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts ) ) {
			return false;
		}

		return (bool) wp_checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1], $day );
	}

	/**
	 * Splits [start, end) where the store's UTC offset changes (DST), so that each
	 * piece has one constant offset. SQL then groups a piece by store day with
	 * DATE(DATE_ADD(created_at, INTERVAL offset SECOND)), without MySQL time zone tables.
	 *
	 * @param \DateTimeImmutable $start Start.
	 * @param \DateTimeImmutable $end   End (exclusive).
	 * @return array<int, array{start: \DateTimeImmutable, end: \DateTimeImmutable, offset: int}>
	 */
	public function segments( \DateTimeImmutable $start, \DateTimeImmutable $end ): array {
		$utc   = new \DateTimeZone( 'UTC' );
		$start = $start->setTimezone( $utc );
		$end   = $end->setTimezone( $utc );

		if ( $end <= $start ) {
			return array();
		}

		$zone        = $this->zone();
		$transitions = $zone->getTransitions( $start->getTimestamp(), $end->getTimestamp() );
		$offset      = $zone->getOffset( $start );
		$pieces      = array();
		$from        = $start;

		// The first entry describes the state at $start; later ones are changes.
		foreach ( array_slice( is_array( $transitions ) ? $transitions : array(), 1 ) as $transition ) {
			$at = ( new \DateTimeImmutable( '@' . (int) $transition['ts'] ) )->setTimezone( $utc );

			if ( $at <= $from || $at >= $end || (int) $transition['offset'] === $offset ) {
				continue;
			}

			$pieces[] = array(
				'start'  => $from,
				'end'    => $at,
				'offset' => $offset,
			);
			$from     = $at;
			$offset   = (int) $transition['offset'];
		}

		$pieces[] = array(
			'start'  => $from,
			'end'    => $end,
			'offset' => $offset,
		);

		return $pieces;
	}

	/**
	 * Local midnight of a store day, as a UTC instant.
	 *
	 * @param string $day Y-m-d.
	 */
	private function midnight( string $day ): \DateTimeImmutable {
		return new \DateTimeImmutable( (string) get_gmt_from_date( $day . ' 00:00:00' ), new \DateTimeZone( 'UTC' ) );
	}
}
