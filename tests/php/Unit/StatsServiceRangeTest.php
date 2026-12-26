<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Application\Analytics\StoreDays;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemoryEventStore;
use PHPUnit\Framework\TestCase;

class StatsServiceRangeTest extends TestCase {

	private function service( string $zone, string $now_utc, ?InMemoryEventStore $events = null ): StatsService {
		$GLOBALS['wcssc_test_options'] = array( 'timezone_string' => $zone );
		$clock                         = new FixedClock( ( new \DateTimeImmutable( $now_utc, new \DateTimeZone( 'UTC' ) ) )->getTimestamp() );

		return new StatsService( $events ? $events : new InMemoryEventStore(), new StoreDays(), $clock );
	}

	public function test_range_ends_at_store_today_east_of_utc(): void {
		// 18:45 UTC on Dec 25 is 00:15 on Dec 26 in Kolkata.
		list( $from, $to ) = $this->service( 'Asia/Kolkata', '2026-12-25 18:45:00' )->range( 7 );

		$this->assertSame( '2026-12-20 00:00 Asia/Kolkata', $from->format( 'Y-m-d H:i e' ) );
		$this->assertSame( '2026-12-26 00:00 Asia/Kolkata', $to->format( 'Y-m-d H:i e' ) );
	}

	public function test_range_ends_at_store_today_west_of_utc(): void {
		// 07:30 UTC on Dec 26 is 23:30 on Dec 25 in Los Angeles.
		list( $from, $to ) = $this->service( 'America/Los_Angeles', '2026-12-26 07:30:00' )->range( 7 );

		$this->assertSame( '2026-12-19', $from->format( 'Y-m-d' ) );
		$this->assertSame( '2026-12-25', $to->format( 'Y-m-d' ) );
	}

	public function test_a_one_day_range_is_today(): void {
		list( $from, $to ) = $this->service( 'UTC', '2026-12-26 12:00:00' )->range( 1 );

		$this->assertSame( $from->format( 'Y-m-d' ), $to->format( 'Y-m-d' ) );
	}

	public function test_today_and_timezone(): void {
		$stats = $this->service( 'Asia/Kolkata', '2026-12-25 18:45:00' );

		$this->assertSame( '2026-12-26', $stats->today() );
		$this->assertSame( 'Asia/Kolkata', $stats->timezone()->getName() );
		$this->assertInstanceOf( StoreDays::class, $stats->store_days() );
	}

	public function test_oldest_day(): void {
		$events = new InMemoryEventStore();
		$stats  = $this->service( 'Asia/Kolkata', '2026-12-25 18:45:00', $events );

		$this->assertNull( $stats->oldest_day() );

		$events->oldest = new \DateTimeImmutable( '2026-12-01 20:00:00', new \DateTimeZone( 'UTC' ) );
		$this->assertSame( '2026-12-02', $stats->oldest_day() );
	}
}
