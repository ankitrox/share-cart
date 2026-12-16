<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\Attribution;
use PHPUnit\Framework\TestCase;

class AttributionTest extends TestCase {

	public function test_from_query_cleans_values(): void {
		$attribution = Attribution::from_query(
			array(
				'via'          => 'WhatsApp<script>',
				'utm_source'   => 'Newsletter',
				'utm_campaign' => array( 'not', 'scalar' ),
				'other'        => 'ignored',
			)
		);

		$this->assertSame( 'whatsappscript', $attribution->channel() );
		$this->assertSame( 'newsletter', $attribution->utm( 'source' ) );
		$this->assertSame( '', $attribution->utm( 'campaign' ) );
		$this->assertFalse( $attribution->is_empty() );
	}

	public function test_query_round_trip_drops_empty_values(): void {
		$attribution = new Attribution( 'x', '', 'social' );

		$this->assertSame(
			array(
				'via'        => 'x',
				'utm_medium' => 'social',
			),
			$attribution->to_query()
		);
		$this->assertEquals( $attribution, Attribution::from_array( $attribution->to_array() ) );
	}

	public function test_empty(): void {
		$this->assertTrue( ( new Attribution() )->is_empty() );
		$this->assertTrue( Attribution::from_array( null )->is_empty() );
	}

	public function test_values_are_truncated(): void {
		$attribution = new Attribution( str_repeat( 'a', 50 ), str_repeat( 'b', 150 ) );

		$this->assertSame( 32, strlen( $attribution->channel() ) );
		$this->assertSame( 100, strlen( $attribution->utm( 'source' ) ) );
	}
}
