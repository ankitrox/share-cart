<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\Prompts\Dismissal;
use Ankit\WCSSC\Infrastructure\UserMetaDismissalStore;
use PHPUnit\Framework\TestCase;

class UserMetaDismissalStoreTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_user_meta'] = array();
	}

	public function test_saves_and_reads_back(): void {
		$store = new UserMetaDismissalStore();
		$store->save_all( 7, array( new Dismissal( 'a', 1, 2 ), new Dismissal( 'b', 3, 0, 4 ) ) );

		$this->assertSame(
			array(
				'a' => array( 'at' => 1, 'until' => 2, 'count' => 1 ),
				'b' => array( 'at' => 3, 'until' => 0, 'count' => 4 ),
			),
			$GLOBALS['wcssc_test_user_meta'][7][ UserMetaDismissalStore::META_KEY ]
		);
		$this->assertSame( array( 'a', 'b' ), array_keys( $store->all( 7 ) ) );
		$this->assertSame( array(), $store->all( 8 ) );
	}

	public function test_skips_malformed_entries(): void {
		$GLOBALS['wcssc_test_user_meta'][7][ UserMetaDismissalStore::META_KEY ] = array(
			'ok'      => array( 'at' => 1, 'until' => 2 ),
			'Bad Id'  => array( 'at' => 1, 'until' => 2 ),
			'broken'  => 'x',
		);

		$this->assertSame( array( 'ok' ), array_keys( ( new UserMetaDismissalStore() )->all( 7 ) ) );
	}

	public function test_an_empty_list_deletes_the_meta(): void {
		$store = new UserMetaDismissalStore();
		$store->save_all( 7, array( new Dismissal( 'a', 1, 2 ) ) );
		$store->save_all( 7, array() );

		$this->assertArrayNotHasKey( UserMetaDismissalStore::META_KEY, $GLOBALS['wcssc_test_user_meta'][7] );
	}

	public function test_ignores_guests(): void {
		$store = new UserMetaDismissalStore();
		$store->save_all( 0, array( new Dismissal( 'a', 1, 2 ) ) );

		$this->assertSame( array(), $GLOBALS['wcssc_test_user_meta'] );
		$this->assertSame( array(), $store->all( 0 ) );
	}
}
