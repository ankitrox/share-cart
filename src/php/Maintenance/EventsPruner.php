<?php
/**
 * Deletes old raw events.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Maintenance;

use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Daily Action Scheduler job: deletes raw events older than the retention period
 * (365 days by default, filter wcssc_events_retention_days). Their daily totals stay.
 */
final class EventsPruner implements Hookable {

	const HOOK  = 'wcssc_prune_events';
	const BATCH = 1000;

	/**
	 * Store.
	 *
	 * @var EventStore
	 */
	private $events;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param EventStore         $events   Store.
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( EventStore $events, SettingsRepository $settings ) {
		$this->events   = $events;
		$this->settings = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'handle' ) );
		add_action( 'action_scheduler_init', array( $this, 'schedule' ) );
	}

	/**
	 * Schedules the daily job.
	 */
	public function schedule(): void {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( self::HOOK, array(), 'wcssc' ) ) {
			as_schedule_recurring_action( time() + 2 * HOUR_IN_SECONDS, DAY_IN_SECONDS, self::HOOK, array(), 'wcssc' );
		}
	}

	/**
	 * Action Scheduler callback.
	 */
	public function handle(): void {
		$this->run();
	}

	/**
	 * Deletes one batch; schedules another run if more remain.
	 *
	 * @return int Number of deleted events.
	 */
	public function run(): int {
		$before  = new \DateTimeImmutable( '-' . $this->settings->events_retention_days() . ' days', new \DateTimeZone( 'UTC' ) );
		$deleted = $this->events->prune( $before, self::BATCH );

		if ( self::BATCH === $deleted && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array(), 'wcssc' );
		}

		return $deleted;
	}
}
