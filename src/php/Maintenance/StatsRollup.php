<?php
/**
 * Builds daily activity totals.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Maintenance;

use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Hourly Action Scheduler job: copies finished days (up to yesterday) from the
 * events table into the daily totals table. Reports read finished days from the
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
	 * Constructor.
	 *
	 * @param EventStore $events Store.
	 */
	public function __construct( EventStore $events ) {
		$this->events = $events;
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
		$today = new \DateTimeImmutable( 'today', new \DateTimeZone( 'UTC' ) );
		$day   = $this->events->rolled_until();

		if ( ! $day ) {
			$oldest = $this->events->oldest();
			$day    = $oldest ? $oldest->setTime( 0, 0 ) : $today;
		}

		$done = 0;
		while ( $day < $today && $done < self::MAX_DAYS ) {
			$this->events->rollup( $day );
			$day = $day->modify( '+1 day' );
			++$done;
		}

		$this->events->mark_rolled_until( $day );

		if ( $day < $today && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array(), 'wcssc' );
		}

		return $done;
	}
}
