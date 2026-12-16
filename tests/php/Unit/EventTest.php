<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Domain\Event;
use Ankit\WCSSC\Domain\EventType;
use PHPUnit\Framework\TestCase;

class EventTest extends TestCase {

	public function test_create_applies_attribution(): void {
		$event = Event::create( EventType::VIEW, 12, array( 'channel' => 'copy' ), new Attribution( 'whatsapp', 'newsletter', 'email', 'Spring Sale' ) );

		$this->assertSame( 'view', $event->type() );
		$this->assertSame( 12, $event->cart_id() );
		$this->assertSame( 'whatsapp', $event->channel() );
		$this->assertSame( 'newsletter', $event->utm( 'source' ) );
		$this->assertSame( 'spring sale', $event->utm( 'campaign' ) );
		$this->assertNull( $event->id() );
		$this->assertNull( $event->order_id() );
		$this->assertNull( $event->amount() );
	}

	public function test_empty_attribution_keeps_the_given_channel(): void {
		$event = Event::create( EventType::EMAIL, 3, array( 'channel' => 'email' ), new Attribution() );

		$this->assertSame( 'email', $event->channel() );
	}

	public function test_row_round_trip(): void {
		$when  = new \DateTimeImmutable( '2026-03-01 10:20:30', new \DateTimeZone( 'UTC' ) );
		$event = Event::create(
			EventType::ORDER,
			5,
			array(
				'order_id' => 99,
				'amount'   => '120.505',
				'currency' => 'eur',
				'user_id'  => 7,
				'meta'     => array( 'rep' => 'ann' ),
			),
			null,
			$when
		);

		$row = $event->to_row();
		$this->assertSame( 'order', $row['event_type'] );
		$this->assertSame( 'EUR', $row['currency'] );
		$this->assertSame( '2026-03-01 10:20:30', $row['created_at'] );
		$this->assertArrayNotHasKey( 'type', $row );

		$row['id'] = '15';
		$back      = Event::from_row( $row );

		$this->assertSame( 15, $back->id() );
		$this->assertSame( 99, $back->order_id() );
		$this->assertSame( 120.505, $back->amount() );
		$this->assertSame( array( 'rep' => 'ann' ), $back->meta() );
		$this->assertEquals( $when, $back->created_at() );
	}

	public function test_invalid_type_is_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		Event::create( 'Not valid!', 1 );
	}

	public function test_with_returns_a_copy(): void {
		$event = Event::create( EventType::LOAD, 1 );
		$copy  = $event->with( 'user_id', 4 );

		$this->assertSame( 0, $event->user_id() );
		$this->assertSame( 4, $copy->user_id() );
	}
}
