<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\GuestShares;
use PHPUnit\Framework\TestCase;

class GuestSharesTest extends TestCase {

	public function test_finds_a_remembered_cart(): void {
		$shares = GuestShares::from_array( null )->with( 'abc', 12 );

		$this->assertSame( 12, $shares->find( 'abc' ) );
		$this->assertSame( 0, $shares->find( 'other' ) );
	}

	public function test_ignores_malformed_session_values(): void {
		$shares = GuestShares::from_array(
			array(
				'ok'   => 5,
				''     => 6,
				'zero' => 0,
				'text' => 'x',
				'list' => array( 1 ),
			)
		);

		$this->assertSame( array( 'ok' => 5 ), $shares->to_array() );
		$this->assertSame( array(), GuestShares::from_array( 'not an array' )->to_array() );
	}

	public function test_keeps_numeric_fingerprints(): void {
		$shares = GuestShares::from_array( array( '123' => 4 ) );

		$this->assertSame( 4, $shares->find( '123' ) );
	}

	public function test_drops_the_oldest_beyond_the_limit(): void {
		$shares = GuestShares::from_array( null );

		for ( $i = 1; $i <= GuestShares::LIMIT + 2; $i++ ) {
			$shares = $shares->with( 'fp' . $i, $i );
		}

		$this->assertCount( GuestShares::LIMIT, $shares->to_array() );
		$this->assertSame( 0, $shares->find( 'fp1' ) );
		$this->assertSame( 0, $shares->find( 'fp2' ) );
		$this->assertSame( GuestShares::LIMIT + 2, $shares->find( 'fp' . ( GuestShares::LIMIT + 2 ) ) );
	}

	public function test_sharing_again_refreshes_an_entry(): void {
		$shares = GuestShares::from_array( null )->with( 'a', 1 )->with( 'b', 2 )->with( 'a', 3 );

		$this->assertSame( array( 'b' => 2, 'a' => 3 ), $shares->to_array() );
	}
}
