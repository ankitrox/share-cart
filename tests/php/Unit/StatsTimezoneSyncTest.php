<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Maintenance\StatsRollup;
use Ankit\WCSSC\Maintenance\StatsTimezoneSync;
use Ankit\WCSSC\Tests\Doubles\InMemoryEventStore;
use PHPUnit\Framework\TestCase;

class StatsTimezoneSyncTest extends TestCase {

	/**
	 * @var InMemoryEventStore
	 */
	private $events;

	/**
	 * Calls of wcssc_stats_timezone_changed.
	 *
	 * @var array<int, array{0: string, 1: string}>
	 */
	private $fired = array();

	protected function setUp(): void {
		$GLOBALS['wcssc_test_options']    = array( 'timezone_string' => 'Asia/Kolkata' );
		$GLOBALS['wcssc_test_transients'] = array();
		$GLOBALS['wcssc_test_actions']    = array();
		$GLOBALS['wcssc_test_filters']['wcssc_stats_timezone_changed'] = array(
			function ( $current, $previous ) {
				$this->fired[] = array( $current, $previous );
			},
		);
		$this->fired  = array();
		$this->events = new InMemoryEventStore( new \DateTimeZone( 'Asia/Kolkata' ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wcssc_test_filters']['wcssc_stats_timezone_changed'] );
	}

	private function sync(): void {
		( new StatsTimezoneSync( $this->events, new StoreDays() ) )->maybe_sync();
	}

	private function with_events(): void {
		// 20:00 UTC on Dec 1 is 01:30 on Dec 2 in Kolkata.
		$this->events->oldest = new \DateTimeImmutable( '2026-12-01 20:00:00', new \DateTimeZone( 'UTC' ) );
		$this->events->rolled = '2026-12-25';
	}

	public function test_a_site_without_activity_stores_its_zone(): void {
		$this->sync();

		$this->assertSame( 'Asia/Kolkata', $GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] );
		$this->assertSame( array(), $this->fired );
		$this->assertSame( array(), $GLOBALS['wcssc_test_actions'] );
	}

	public function test_the_same_zone_changes_nothing(): void {
		$this->with_events();
		$GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] = 'Asia/Kolkata';

		$this->sync();

		$this->assertSame( '2026-12-25', $this->events->rolled );
		$this->assertSame( array(), $this->fired );
	}

	public function test_data_from_before_the_update_is_recounted_from_utc(): void {
		$this->with_events();

		$this->sync();

		// The oldest event is on Dec 1 in UTC (the old zone) and Dec 2 in Kolkata:
		// the recount starts at the earlier day, so Dec 1 is recounted (to nothing).
		$this->assertSame( '2026-12-01', $this->events->rolled );
		$this->assertSame( 'Asia/Kolkata', $GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] );
		$this->assertSame( array( array( 'Asia/Kolkata', 'UTC' ) ), $this->fired );
		$this->assertSame( array( array( StatsRollup::HOOK, array(), 'wcssc' ) ), $GLOBALS['wcssc_test_actions'] );
		$this->assertArrayNotHasKey( StatsTimezoneSync::LOCK, $GLOBALS['wcssc_test_transients'] );
	}

	public function test_data_from_before_the_update_on_a_utc_site_needs_no_recount(): void {
		$GLOBALS['wcssc_test_options']['timezone_string'] = 'UTC';
		$this->with_events();

		$this->sync();

		$this->assertSame( 'UTC', $GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] );
		$this->assertSame( '2026-12-25', $this->events->rolled );
		$this->assertSame( array(), $this->fired );
	}

	public function test_a_manual_zero_offset_counts_as_utc(): void {
		$GLOBALS['wcssc_test_options']['timezone_string'] = '';
		$GLOBALS['wcssc_test_options']['gmt_offset']      = 0;
		$this->with_events();

		$this->sync();

		$this->assertSame( '+00:00', $GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] );
		$this->assertSame( '2026-12-25', $this->events->rolled );
		$this->assertSame( array(), $this->fired );
	}

	public function test_a_changed_zone_moves_the_marker_and_fires_once(): void {
		$this->with_events();
		$GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] = 'America/Los_Angeles';

		$this->sync();
		$this->sync();

		$this->assertSame( '2026-12-01', $this->events->rolled );
		$this->assertSame( array( array( 'Asia/Kolkata', 'America/Los_Angeles' ) ), $this->fired );
	}

	public function test_moving_west_starts_at_the_new_earlier_day(): void {
		$GLOBALS['wcssc_test_options']['timezone_string']           = 'America/Los_Angeles';
		$GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] = 'UTC';
		$this->events->oldest                                         = new \DateTimeImmutable( '2026-12-16 03:00:00', new \DateTimeZone( 'UTC' ) );

		$this->sync();

		$this->assertSame( '2026-12-15', $this->events->rolled );
	}

	public function test_moving_east_also_recounts_the_old_day(): void {
		$GLOBALS['wcssc_test_options']['timezone_string']           = 'UTC';
		$GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] = 'America/Los_Angeles';
		$this->events->oldest                                         = new \DateTimeImmutable( '2026-12-16 03:00:00', new \DateTimeZone( 'UTC' ) );

		$this->sync();

		// Dec 15 in Los Angeles held that event; it is recounted in UTC (to nothing).
		$this->assertSame( '2026-12-15', $this->events->rolled );
	}

	public function test_a_change_without_events_keeps_the_marker(): void {
		$this->events->rolled = '2026-12-25';
		$GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] = 'America/Los_Angeles';

		$this->sync();

		$this->assertSame( '2026-12-25', $this->events->rolled );
		$this->assertSame( 'Asia/Kolkata', $GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] );
	}

	public function test_the_lock_prevents_a_second_recount(): void {
		$this->with_events();
		$GLOBALS['wcssc_test_options'][ StatsTimezoneSync::OPTION ] = 'America/Los_Angeles';
		$GLOBALS['wcssc_test_transients'][ StatsTimezoneSync::LOCK ] = 1;

		$this->sync();

		$this->assertSame( '2026-12-25', $this->events->rolled );
		$this->assertSame( array(), $this->fired );
	}

	public function test_registers_on_init_and_on_setting_changes(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		( new StatsTimezoneSync( $this->events, new StoreDays() ) )->register();

		$this->assertArrayHasKey( 'init', $GLOBALS['wcssc_test_filters'] );
		$this->assertArrayHasKey( 'update_option_timezone_string', $GLOBALS['wcssc_test_filters'] );
		$this->assertArrayHasKey( 'update_option_gmt_offset', $GLOBALS['wcssc_test_filters'] );
	}
}
