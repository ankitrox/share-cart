<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Prompts\Dismissals;
use Ankit\WCSSC\Domain\Prompts\Dismissal;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemoryDismissalStore;
use PHPUnit\Framework\TestCase;

class DismissalsTest extends TestCase {

	const DAY = DismissPolicy::DAY;

	/**
	 * Store.
	 *
	 * @var InMemoryDismissalStore
	 */
	private $store;

	/**
	 * Clock.
	 *
	 * @var FixedClock
	 */
	private $clock;

	/**
	 * Service.
	 *
	 * @var Dismissals
	 */
	private $dismissals;

	protected function setUp(): void {
		$this->store = new InMemoryDismissalStore();
		$this->clock = new FixedClock();

		$this->dismissals = new Dismissals( $this->store, $this->clock );
	}

	public function test_a_dismissed_prompt_is_hidden_until_it_expires(): void {
		$this->dismissals->dismiss( 1, 'promo', DismissPolicy::for_days( 30 ) );

		$this->assertTrue( $this->dismissals->is_hidden( 1, 'promo' ) );
		$this->assertFalse( $this->dismissals->is_hidden( 2, 'promo' ) );
		$this->assertFalse( $this->dismissals->is_hidden( 1, 'other' ) );

		$this->clock->time += 30 * self::DAY;
		$this->assertFalse( $this->dismissals->is_hidden( 1, 'promo' ) );
	}

	public function test_counts_closes_and_turns_permanent(): void {
		$policy = DismissPolicy::for_days( 60, 3 );

		$this->dismissals->dismiss( 1, 'card', $policy );
		$this->clock->time += 61 * self::DAY;
		$this->dismissals->dismiss( 1, 'card', $policy );
		$this->clock->time += 61 * self::DAY;
		$third = $this->dismissals->dismiss( 1, 'card', $policy );

		$this->assertSame( 3, $third->count() );
		$this->assertTrue( $third->is_permanent() );

		$this->clock->time += 5000 * self::DAY;
		$this->assertTrue( $this->dismissals->is_hidden( 1, 'card' ) );
	}

	public function test_snooze_and_forever(): void {
		$snoozed = $this->dismissals->snooze( 1, 'notice', 30 );
		$this->assertSame( $this->clock->time + 30 * self::DAY, $snoozed->expires_at() );

		$this->assertTrue( $this->dismissals->forever( 1, 'notice' )->is_permanent() );
		$this->assertSame( 2, $this->dismissals->find( 1, 'notice' )->count() );
	}

	public function test_undo_shows_the_prompt_again(): void {
		$this->dismissals->snooze( 1, 'notice', 30 );
		$this->dismissals->undo( 1, 'notice' );

		$this->assertNull( $this->dismissals->find( 1, 'notice' ) );
		$this->assertFalse( $this->dismissals->is_hidden( 1, 'notice' ) );
	}

	public function test_undo_keeps_earlier_closes_counted(): void {
		$policy = DismissPolicy::for_days( 60, 3 );
		$this->dismissals->dismiss( 1, 'card', $policy );
		$this->clock->time += 61 * self::DAY;
		$this->dismissals->dismiss( 1, 'card', $policy );
		$this->dismissals->undo( 1, 'card' );

		$this->assertFalse( $this->dismissals->is_hidden( 1, 'card' ) );
		$this->assertSame( 1, $this->dismissals->find( 1, 'card' )->count() );

		// The next close is the second one again, not the third.
		$this->assertFalse( $this->dismissals->dismiss( 1, 'card', $policy )->is_permanent() );
	}

	public function test_forget_removes_the_entry(): void {
		$this->dismissals->forever( 1, 'notice' );
		$this->dismissals->forget( 1, 'notice' );

		$this->assertFalse( $this->dismissals->is_hidden( 1, 'notice' ) );
		$this->assertSame( array(), $this->store->all( 1 ) );
	}

	public function test_ignores_guests_and_invalid_ids(): void {
		$this->assertNull( $this->dismissals->dismiss( 0, 'promo', DismissPolicy::forever() ) );
		$this->assertNull( $this->dismissals->forever( 1, 'Not valid' ) );
		$this->assertSame( 0, $this->store->writes );
	}

	public function test_drops_stale_entries_on_write(): void {
		$this->dismissals->snooze( 1, 'old', 1 );
		$this->dismissals->forever( 1, 'kept' );
		$this->clock->time += self::DAY + Dismissal::RETENTION;
		$this->dismissals->snooze( 1, 'new', 1 );

		$this->assertSame( array( 'kept', 'new' ), array_keys( $this->store->all( 1 ) ) );
	}

	public function test_keeps_only_the_most_recent_entries(): void {
		for ( $i = 0; $i <= Dismissals::MAX_ENTRIES; $i++ ) {
			$this->store->data[1][ 'p' . $i ] = new Dismissal( 'p' . $i, $i, 0 );
		}

		$this->dismissals->forever( 1, 'latest' );
		$kept = $this->store->all( 1 );

		$this->assertCount( Dismissals::MAX_ENTRIES, $kept );
		$this->assertArrayHasKey( 'latest', $kept );
		$this->assertArrayNotHasKey( 'p0', $kept );
		$this->assertArrayNotHasKey( 'p1', $kept );
	}

	public function test_last_dismissed_at(): void {
		$this->assertSame( 0, $this->dismissals->last_dismissed_at( 1 ) );

		$this->dismissals->snooze( 1, 'a', 5 );
		$this->clock->time += 100;
		$this->dismissals->snooze( 1, 'b', 5 );

		$this->assertSame( $this->clock->time, $this->dismissals->last_dismissed_at( 1 ) );
	}
}
