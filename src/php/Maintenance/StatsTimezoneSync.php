<?php
/**
 * Keeps daily totals in the store's time zone.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Maintenance;

use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Daily totals are counted in store days. This service remembers which time zone
 * they were counted in and, when the setting changes (or after the update from a
 * version that counted UTC days), recounts them:
 *
 * 1. It moves the rolled-until marker back to the oldest raw event, so reports read
 *    those days from the raw events, in the new time zone, straight away.
 * 2. It queues the rollup job, which rebuilds the daily totals in batches.
 * 3. It fires wcssc_stats_timezone_changed, for add-ons with data of their own.
 *
 * Raw events are kept for the retention period only: days older than the oldest raw
 * event keep the time zone they were counted in.
 */
final class StatsTimezoneSync implements Hookable {

	const OPTION = 'wcssc_stats_timezone';
	const LOCK   = 'wcssc_stats_tz_lock';

	/**
	 * Time zone of daily totals built before 3.2.0, which used UTC days.
	 */
	const LEGACY_ZONE = 'UTC';

	/**
	 * Store.
	 *
	 * @var EventStore
	 */
	private $events;

	/**
	 * Store calendar.
	 *
	 * @var StoreDays
	 */
	private $days;

	/**
	 * Constructor.
	 *
	 * @param EventStore $events Store.
	 * @param StoreDays  $days   Store calendar.
	 */
	public function __construct( EventStore $events, StoreDays $days ) {
		$this->events = $events;
		$this->days   = $days;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'maybe_sync' ), 20 );
		add_action( 'update_option_timezone_string', array( $this, 'maybe_sync' ), 10, 0 );
		add_action( 'update_option_gmt_offset', array( $this, 'maybe_sync' ), 10, 0 );
	}

	/**
	 * Compares the stored time zone with the setting; cheap when they match.
	 */
	public function maybe_sync(): void {
		$current = $this->days->id();
		$stored  = get_option( self::OPTION, false );

		if ( false !== $stored && self::same( (string) $stored, $current ) ) {
			return;
		}

		if ( false === $stored ) {
			if ( null === $this->events->oldest() ) {
				// New site, or no activity yet: nothing to recount.
				add_option( self::OPTION, $current, '', true );
				return;
			}

			$stored = self::LEGACY_ZONE;

			if ( self::same( $stored, $current ) ) {
				add_option( self::OPTION, $current, '', true );
				return;
			}
		}

		if ( get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, MINUTE_IN_SECONDS );

		$oldest = $this->events->oldest();
		if ( $oldest ) {
			// Recount from the oldest event's day in either zone: when it was an
			// earlier day in the old zone, that day's daily totals hold the same
			// events again and must be recounted (to nothing) too.
			$day = min( $this->days->day_of( $oldest ), self::day_in( $oldest, (string) $stored ) );
			$this->events->mark_rolled_until( new \DateTimeImmutable( $day . ' 00:00:00', $this->days->zone() ) );
		}

		update_option( self::OPTION, $current, true );

		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( StatsRollup::HOOK, array(), 'wcssc' );
		}

		/**
		 * Fires once the daily totals are queued for a recount in a new time zone,
		 * so add-ons can rebuild data of their own that is grouped by store day.
		 *
		 * @since 3.2.0
		 *
		 * @param string $current New time zone (wp_timezone_string()).
		 * @param string $previous Time zone the totals were counted in.
		 */
		do_action( 'wcssc_stats_timezone_changed', $current, (string) $stored );

		delete_transient( self::LOCK );
	}

	/**
	 * Calendar day of an instant in a time zone given by name or offset; UTC when
	 * the name isn't a valid zone.
	 *
	 * @param \DateTimeImmutable $instant Instant.
	 * @param string             $zone    Zone name (wp_timezone_string() format).
	 */
	private static function day_in( \DateTimeImmutable $instant, string $zone ): string {
		try {
			$tz = new \DateTimeZone( '' !== $zone ? $zone : 'UTC' );
		} catch ( \Exception $e ) {
			$tz = new \DateTimeZone( 'UTC' );
		}

		return $instant->setTimezone( $tz )->format( 'Y-m-d' );
	}

	/**
	 * Whether two time zone names count days the same way. A manual offset of zero
	 * (+00:00) is UTC.
	 *
	 * @param string $a Name.
	 * @param string $b Name.
	 */
	private static function same( string $a, string $b ): bool {
		$utc = array( 'UTC', '+00:00', '-00:00' );

		return $a === $b || ( in_array( $a, $utc, true ) && in_array( $b, $utc, true ) );
	}
}
