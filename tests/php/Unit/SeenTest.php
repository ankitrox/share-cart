<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Domain\Identifier;
use Ankit\WCSSC\Domain\Prompts\Conditions\HasSeen;
use Ankit\WCSSC\Domain\Prompts\Conditions\Not;
use Ankit\WCSSC\Domain\Prompts\PromptContext;
use Ankit\WCSSC\Domain\Seen\SeenItems;
use Ankit\WCSSC\Infrastructure\UserMetaSeenStore;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemorySeenStore;
use PHPUnit\Framework\TestCase;

class SeenTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_user_meta'] = array();
	}

	public function test_identifier_rule(): void {
		$this->assertTrue( Identifier::is_valid( 'pro-tab' ) );
		$this->assertTrue( Identifier::is_valid( str_repeat( 'a', Identifier::MAX_LENGTH ) ) );
		$this->assertFalse( Identifier::is_valid( str_repeat( 'a', Identifier::MAX_LENGTH + 1 ) ) );
		$this->assertFalse( Identifier::is_valid( 'Pro Tab' ) );
		$this->assertFalse( Identifier::is_valid( '' ) );
	}

	public function test_items_keep_the_first_time_and_drop_the_oldest(): void {
		$items = SeenItems::from_array( null )->with( 'a', 10 )->with( 'a', 99 );
		$this->assertSame( 10, $items->seen_at( 'a' ) );
		$this->assertSame( 0, $items->seen_at( 'b' ) );
		$this->assertFalse( $items->without( 'a' )->has( 'a' ) );

		for ( $i = 1; $i <= SeenItems::LIMIT + 1; $i++ ) {
			$items = $items->with( 'k' . $i, 100 + $i );
		}
		$this->assertCount( SeenItems::LIMIT, $items->to_array() );
		$this->assertFalse( $items->has( 'a' ), 'The oldest key is dropped first.' );
		$this->assertTrue( $items->has( 'k' . ( SeenItems::LIMIT + 1 ) ) );
	}

	public function test_items_ignore_malformed_values(): void {
		$items = SeenItems::from_array(
			array(
				'ok'     => 5,
				'Bad Id' => 5,
				'zero'   => 0,
				'text'   => 'x',
			)
		);

		$this->assertSame( array( 'ok' => 5 ), $items->to_array() );
		$this->assertSame( array(), SeenItems::from_array( 'nope' )->to_array() );
	}

	public function test_tracker_is_per_user(): void {
		$store   = new InMemorySeenStore();
		$tracker = new SeenTracker( $store, new FixedClock( 500 ) );

		$this->assertFalse( $tracker->has_seen( 1, 'pro-tab' ) );
		$this->assertTrue( $tracker->mark_seen( 1, 'pro-tab' ), 'First time.' );
		$this->assertFalse( $tracker->mark_seen( 1, 'pro-tab' ), 'Already seen.' );
		$this->assertTrue( $tracker->has_seen( 1, 'pro-tab' ) );
		$this->assertSame( 500, $tracker->seen_at( 1, 'pro-tab' ) );

		$this->assertFalse( $tracker->has_seen( 2, 'pro-tab' ), 'Another user has not seen it.' );

		$tracker->forget( 1, 'pro-tab' );
		$this->assertFalse( $tracker->has_seen( 1, 'pro-tab' ) );
	}

	public function test_tracker_ignores_guests_and_invalid_keys(): void {
		$store   = new InMemorySeenStore();
		$tracker = new SeenTracker( $store, new FixedClock() );

		$this->assertFalse( $tracker->mark_seen( 0, 'pro-tab' ) );
		$this->assertFalse( $tracker->mark_seen( 1, 'Not Valid' ) );
		$this->assertFalse( $tracker->has_seen( 0, 'pro-tab' ) );
		$this->assertSame( array(), $store->data );
	}

	public function test_user_meta_store(): void {
		$store = new UserMetaSeenStore();
		$store->save( 7, SeenItems::from_array( array( 'pro-tab' => 5 ) ) );

		$this->assertSame( array( 'pro-tab' => 5 ), $GLOBALS['wcssc_test_user_meta'][7][ UserMetaSeenStore::META_KEY ] );
		$this->assertTrue( $store->get( 7 )->has( 'pro-tab' ) );
		$this->assertFalse( $store->get( 8 )->has( 'pro-tab' ) );

		$store->save( 7, SeenItems::from_array( array() ) );
		$this->assertArrayNotHasKey( UserMetaSeenStore::META_KEY, $GLOBALS['wcssc_test_user_meta'][7] );

		$store->save( 0, SeenItems::from_array( array( 'x' => 1 ) ) );
		$this->assertArrayNotHasKey( 0, $GLOBALS['wcssc_test_user_meta'] );
	}

	public function test_has_seen_and_not_conditions(): void {
		$context = static function ( array $seen ): PromptContext {
			return new PromptContext(
				'plugins',
				1,
				0,
				0,
				static function (): int {
					return 0;
				},
				static function (): bool {
					return true;
				},
				static function ( string $key ) use ( $seen ): bool {
					return in_array( $key, $seen, true );
				}
			);
		};

		$until_seen = new Not( new HasSeen( 'pro-tab' ) );

		$this->assertTrue( $until_seen->passes( $context( array() ) ) );
		$this->assertFalse( $until_seen->passes( $context( array( 'pro-tab' ) ) ) );
		$this->assertTrue( ( new HasSeen( 'pro-tab' ) )->passes( $context( array( 'pro-tab' ) ) ) );

		$without_tracker = new PromptContext(
			'plugins',
			1,
			0,
			0,
			static function (): int {
				return 0;
			},
			static function (): bool {
				return true;
			}
		);
		$this->assertFalse( $without_tracker->has_seen( 'pro-tab' ), 'Nothing counts as seen without a tracker.' );
	}
}
