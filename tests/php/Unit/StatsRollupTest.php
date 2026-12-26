<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Maintenance\StatsRollup;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemoryEventStore;
use PHPUnit\Framework\TestCase;

class StatsRollupTest extends TestCase {

	/**
	 * @var InMemoryEventStore
	 */
	private $events;

	protected function setUp(): void {
		$GLOBALS['wcssc_test_options'] = array( 'timezone_string' => 'America/Los_Angeles' );
		$GLOBALS['wcssc_test_actions'] = array();
		$this->events                  = new InMemoryEventStore( new \DateTimeZone( 'America/Los_Angeles' ) );
	}

	private function rollup( string $now_utc ): StatsRollup {
		$clock = new FixedClock( ( new \DateTimeImmutable( $now_utc, new \DateTimeZone( 'UTC' ) ) )->getTimestamp() );
		return new StatsRollup( $this->events, new StoreDays(), $clock );
	}

	public function test_rolls_up_to_store_yesterday_not_utc_yesterday(): void {
		// 07:30 UTC on Dec 26 is 23:30 on Dec 25 in Los Angeles: today is Dec 25.
		$this->events->oldest = new \DateTimeImmutable( '2026-12-22 10:00:00', new \DateTimeZone( 'UTC' ) );

		$done = $this->rollup( '2026-12-26 07:30:00' )->run();

		$this->assertSame( 3, $done );
		$this->assertSame( array( '2026-12-22', '2026-12-23', '2026-12-24' ), $this->events->rolled_up );
		$this->assertSame( '2026-12-25', $this->events->rolled );
		$this->assertSame( array(), $GLOBALS['wcssc_test_actions'] );
	}

	public function test_starts_from_the_store_day_of_the_oldest_event(): void {
		// 03:00 UTC on Dec 22 is still Dec 21 in Los Angeles.
		$this->events->oldest = new \DateTimeImmutable( '2026-12-22 03:00:00', new \DateTimeZone( 'UTC' ) );

		$this->rollup( '2026-12-23 20:00:00' )->run();

		$this->assertSame( array( '2026-12-21', '2026-12-22' ), $this->events->rolled_up );
	}

	public function test_resumes_from_rolled_until(): void {
		$this->events->rolled = '2026-12-24';

		$this->rollup( '2026-12-26 20:00:00' )->run();

		$this->assertSame( array( '2026-12-24', '2026-12-25' ), $this->events->rolled_up );
		$this->assertSame( '2026-12-26', $this->events->rolled );
	}

	public function test_stops_at_max_days_and_requeues(): void {
		$this->events->rolled = '2026-10-01';

		$done = $this->rollup( '2026-12-26 20:00:00' )->run();

		$this->assertSame( StatsRollup::MAX_DAYS, $done );
		$this->assertSame( '2026-11-01', $this->events->rolled );
		$this->assertSame( array( array( StatsRollup::HOOK, array(), 'wcssc' ) ), $GLOBALS['wcssc_test_actions'] );
	}

	public function test_without_events_marks_today(): void {
		$this->assertSame( 0, $this->rollup( '2026-12-26 20:00:00' )->run() );
		$this->assertSame( '2026-12-26', $this->events->rolled );
	}
}
