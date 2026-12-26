<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Analytics\StoreDays;
use PHPUnit\Framework\TestCase;

class StoreDaysTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_options'] = array();
	}

	private function zone( string $name ): StoreDays {
		$GLOBALS['wcssc_test_options']['timezone_string'] = $name;
		return new StoreDays();
	}

	private function offset( float $hours ): StoreDays {
		$GLOBALS['wcssc_test_options']['timezone_string'] = '';
		$GLOBALS['wcssc_test_options']['gmt_offset']      = $hours;
		return new StoreDays();
	}

	private static function utc( string $time ): \DateTimeImmutable {
		return new \DateTimeImmutable( $time, new \DateTimeZone( 'UTC' ) );
	}

	/**
	 * @param array{0: \DateTimeImmutable, 1: \DateTimeImmutable} $bounds
	 */
	private static function fmt( array $bounds ): array {
		return array( $bounds[0]->format( 'Y-m-d H:i' ), $bounds[1]->format( 'Y-m-d H:i' ) );
	}

	/**
	 * @dataProvider bounds_cases
	 */
	public function test_bounds_are_local_midnights_in_utc( string $zone, string $day, string $start, string $end ): void {
		$bounds = $this->zone( $zone )->bounds( $day );

		$this->assertSame( array( $start, $end ), self::fmt( $bounds ) );
		$this->assertSame( 'UTC', $bounds[0]->getTimezone()->getName() );
	}

	public function bounds_cases(): array {
		return array(
			'UTC'                  => array( 'UTC', '2026-12-25', '2026-12-25 00:00', '2026-12-26 00:00' ),
			'+5:30'                => array( 'Asia/Kolkata', '2026-12-25', '2026-12-24 18:30', '2026-12-25 18:30' ),
			'+5:45'                => array( 'Asia/Kathmandu', '2026-12-25', '2026-12-24 18:15', '2026-12-25 18:15' ),
			'LA winter'            => array( 'America/Los_Angeles', '2026-12-25', '2026-12-25 08:00', '2026-12-26 08:00' ),
			'LA spring forward'    => array( 'America/Los_Angeles', '2026-03-08', '2026-03-08 08:00', '2026-03-09 07:00' ),
			'London spring (23 h)' => array( 'Europe/London', '2026-03-29', '2026-03-29 00:00', '2026-03-29 23:00' ),
			'London autumn (25 h)' => array( 'Europe/London', '2026-10-25', '2026-10-24 23:00', '2026-10-26 00:00' ),
		);
	}

	public function test_manual_offset(): void {
		$days = $this->offset( -8 );

		$this->assertSame( '-08:00', $days->id() );
		$this->assertSame( array( '2026-12-25 08:00', '2026-12-26 08:00' ), self::fmt( $days->bounds( '2026-12-25' ) ) );
		$this->assertSame( '+05:30', $this->offset( 5.5 )->id() );
	}

	public function test_id_of_a_named_zone(): void {
		$this->assertSame( 'Asia/Kolkata', $this->zone( 'Asia/Kolkata' )->id() );
		$this->assertSame( 'Asia/Kolkata', $this->zone( 'Asia/Kolkata' )->zone()->getName() );
	}

	public function test_today_turns_at_local_midnight(): void {
		$days     = $this->zone( 'Asia/Kolkata' );
		$midnight = self::utc( '2026-12-25 18:30:00' )->getTimestamp();

		$this->assertSame( '2026-12-25', $days->today( $midnight - 1 ) );
		$this->assertSame( '2026-12-26', $days->today( $midnight ) );
	}

	public function test_today_west_of_utc_is_the_local_date(): void {
		// 07:30 UTC on Dec 26 is still Dec 25 in Los Angeles.
		$this->assertSame( '2026-12-25', $this->zone( 'America/Los_Angeles' )->today( self::utc( '2026-12-26 07:30:00' )->getTimestamp() ) );
	}

	public function test_day_of_an_instant(): void {
		$days = $this->zone( 'Asia/Kolkata' );

		$this->assertSame( '2026-12-25', $days->day_of( self::utc( '2026-12-25 18:29:59' ) ) );
		$this->assertSame( '2026-12-26', $days->day_of( self::utc( '2026-12-25 18:30:00' ) ) );
		$this->assertSame( '2026-12-26', $days->day_of( new \DateTimeImmutable( '2026-12-26 00:00:00', new \DateTimeZone( 'Asia/Kolkata' ) ) ) );
	}

	public function test_range_bounds(): void {
		$this->assertSame(
			array( '2026-12-18 18:30', '2026-12-25 18:30' ),
			self::fmt( $this->zone( 'Asia/Kolkata' )->range_bounds( '2026-12-19', '2026-12-25' ) )
		);
	}

	public function test_add_days(): void {
		$days = $this->zone( 'Pacific/Kiritimati' );

		$this->assertSame( '2027-01-01', $days->add_days( '2026-12-31', 1 ) );
		$this->assertSame( '2028-02-29', $days->add_days( '2028-02-28', 1 ) );
		$this->assertSame( '2026-02-28', $days->add_days( '2026-03-01', -1 ) );
		$this->assertSame( '2026-12-19', $days->add_days( '2026-12-25', -6 ) );
		$this->assertSame( '2026-12-25', $days->add_days( '2026-12-25', 0 ) );
	}

	public function test_is_valid_day(): void {
		$days = new StoreDays();

		$this->assertTrue( $days->is_valid_day( '2028-02-29' ) );
		$this->assertFalse( $days->is_valid_day( '2026-02-30' ) );
		$this->assertFalse( $days->is_valid_day( '2026-2-3' ) );
		$this->assertFalse( $days->is_valid_day( '' ) );
		$this->assertFalse( $days->is_valid_day( '2026-12-25 00:00' ) );
	}

	public function test_a_fixed_offset_is_one_segment(): void {
		$pieces = $this->zone( 'Asia/Kolkata' )->segments( self::utc( '2026-01-01 00:00' ), self::utc( '2027-01-01 00:00' ) );

		$this->assertCount( 1, $pieces );
		$this->assertSame( 19800, $pieces[0]['offset'] );
		$this->assertSame( '2026-01-01 00:00', $pieces[0]['start']->format( 'Y-m-d H:i' ) );
		$this->assertSame( '2027-01-01 00:00', $pieces[0]['end']->format( 'Y-m-d H:i' ) );
	}

	public function test_dst_splits_into_segments(): void {
		$pieces = $this->zone( 'Europe/London' )->segments( self::utc( '2026-03-28 00:00' ), self::utc( '2026-03-31 00:00' ) );

		$this->assertCount( 2, $pieces );
		$this->assertSame( array( 0, 3600 ), array( $pieces[0]['offset'], $pieces[1]['offset'] ) );
		$this->assertSame( '2026-03-29 01:00', $pieces[0]['end']->format( 'Y-m-d H:i' ) );
		$this->assertSame( '2026-03-29 01:00', $pieces[1]['start']->format( 'Y-m-d H:i' ) );
		$this->assertSame( '2026-03-31 00:00', $pieces[1]['end']->format( 'Y-m-d H:i' ) );
	}

	public function test_a_year_with_dst_has_three_segments(): void {
		$pieces = $this->zone( 'America/Los_Angeles' )->segments( self::utc( '2026-01-01 08:00' ), self::utc( '2027-01-01 08:00' ) );

		$this->assertSame( array( -28800, -25200, -28800 ), array_column( $pieces, 'offset' ) );
	}

	public function test_empty_range_has_no_segments(): void {
		$this->assertSame( array(), ( new StoreDays() )->segments( self::utc( '2026-01-02' ), self::utc( '2026-01-01' ) ) );
	}
}
