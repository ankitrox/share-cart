<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\Prompts\Dismissal;
use PHPUnit\Framework\TestCase;

class DismissalTest extends TestCase {

	public function test_is_active_until_it_expires(): void {
		$dismissal = new Dismissal( 'promo', 100, 200 );

		$this->assertTrue( $dismissal->is_active( 199 ) );
		$this->assertFalse( $dismissal->is_active( 200 ) );
		$this->assertFalse( $dismissal->is_permanent() );
	}

	public function test_permanent_dismissal_is_always_active_and_never_stale(): void {
		$dismissal = new Dismissal( 'promo', 100, 0 );

		$this->assertTrue( $dismissal->is_permanent() );
		$this->assertTrue( $dismissal->is_active( PHP_INT_MAX ) );
		$this->assertFalse( $dismissal->is_stale( PHP_INT_MAX ) );
	}

	public function test_is_stale_a_year_after_expiry(): void {
		$dismissal = new Dismissal( 'promo', 100, 200 );

		$this->assertFalse( $dismissal->is_stale( 200 + Dismissal::RETENTION - 1 ) );
		$this->assertTrue( $dismissal->is_stale( 200 + Dismissal::RETENTION ) );
	}

	public function test_round_trips_through_its_stored_form(): void {
		$dismissal = new Dismissal( 'email-teaser', 100, 200, 2 );
		$copy      = Dismissal::from_array( 'email-teaser', $dismissal->to_array() );

		$this->assertNotNull( $copy );
		$this->assertSame( array( 'at' => 100, 'until' => 200, 'count' => 2 ), $copy->to_array() );
	}

	public function test_rejects_malformed_stored_values(): void {
		$this->assertNull( Dismissal::from_array( 'promo', 'nope' ) );
		$this->assertNull( Dismissal::from_array( 'promo', array( 'at' => 1 ) ) );
		$this->assertNull( Dismissal::from_array( 'promo', array( 'at' => 'x', 'until' => 2 ) ) );
		$this->assertNull( Dismissal::from_array( 'Bad Id', array( 'at' => 1, 'until' => 2 ) ) );
	}

	public function test_missing_count_defaults_to_one(): void {
		$this->assertSame( 1, Dismissal::from_array( 'promo', array( 'at' => 1, 'until' => 2 ) )->count() );
	}

	public function test_validates_ids(): void {
		$this->assertTrue( Dismissal::is_valid_id( 'overview_results-card' ) );
		$this->assertFalse( Dismissal::is_valid_id( '' ) );
		$this->assertFalse( Dismissal::is_valid_id( 'Upper' ) );
		$this->assertFalse( Dismissal::is_valid_id( 'a/b' ) );
		$this->assertFalse( Dismissal::is_valid_id( str_repeat( 'a', Dismissal::MAX_ID_LENGTH + 1 ) ) );

		$this->expectException( \InvalidArgumentException::class );
		new Dismissal( 'no spaces', 1, 2 );
	}

	public function test_closed_again_counts_the_close(): void {
		$next = ( new Dismissal( 'promo', 100, 200 ) )->closed_again( 300, 400 );

		$this->assertSame( array( 'at' => 300, 'until' => 400, 'count' => 2 ), $next->to_array() );
	}
}
