<?php
/**
 * Builds daily activity totals.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Maintenance;

use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Contracts\Clock;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Hourly Action Scheduler job: copies finished store days (up to yesterday, in
 * the store's time zone) from the events table into the daily totals table. Reports read finished days from the
 * daily table and today from the raw events, so totals are always complete.
 */
final class StatsRollup implements Hookable {

	const HOOK     = 'wcssc_rollup_stats';
	const MAX_DAYS = 31;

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
	 * Clock.
	 *
	 * @var Clock
	 */
	private $clock;

	/**
	 * Constructor.
	 *
	 * @param EventStore $events Store.
	 * @param StoreDays  $days   Store calendar.
	 * @param Clock      $clock  Clock.
	 */
	public function __construct( EventStore $events, StoreDays $days, Clock $clock ) {
		$this->events = $events;
		$this->days   = $days;
		$this->clock  = $clock;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'handle' ) );
		add_action( 'action_scheduler_init', array( $this, 'schedule' ) );
	}

	/**
	 * Schedules the hourly job.
	 */
	public function schedule(): void {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( self::HOOK, array(), 'wcssc' ) ) {
			as_schedule_recurring_action( time() + 5 * MINUTE_IN_SECONDS, HOUR_IN_SECONDS, self::HOOK, array(), 'wcssc' );
		}
	}

	/**
	 * Action Scheduler callback.
	 */
	public function handle(): void {
		$this->run();
	}

	/**
	 * Rolls up the days that are not in the daily table yet.
	 *
	 * @return int Number of days rolled up.
	 */
	public function run(): int {
		$today  = $this->days->today( $this->clock->now() );
		$rolled = $this->events->rolled_until();

		if ( $rolled ) {
			$day = $rolled->format( 'Y-m-d' );
		} else {
			$oldest = $this->events->oldest();
			$day    = $oldest ? $this->days->day_of( $oldest ) : $today;
		}

		$done = 0;
		while ( $day < $today && $done < self::MAX_DAYS ) {
			$this->events->rollup( $this->date( $day ) );
			$day = $this->days->add_days( $day, 1 );
			++$done;
		}

		$this->events->mark_rolled_until( $this->date( $day ) );

		if ( $day < $today && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array(), 'wcssc' );
		}

		return $done;
	}

	/**
	 * Date argument for the store: the store day at local midnight.
	 *
	 * @param string $day Y-m-d.
	 */
	private function date( string $day ): \DateTimeImmutable {
		return new \DateTimeImmutable( $day . ' 00:00:00', $this->days->zone() );
	}
}
