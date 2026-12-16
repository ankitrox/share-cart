<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;
use PHPUnit\Framework\TestCase;

class SharedCartTest extends TestCase {

	public function test_fingerprint_ignores_line_order(): void {
		$a = new CartItem( 1, 1 );
		$b = new CartItem( 2, 3, 7, array( 'attribute_color' => 'red' ) );

		$this->assertSame( SharedCart::fingerprint( array( $a, $b ) ), SharedCart::fingerprint( array( $b, $a ) ) );
	}

	public function test_fingerprint_changes_with_quantity(): void {
		$this->assertNotSame(
			SharedCart::fingerprint( array( new CartItem( 1, 1 ) ) ),
			SharedCart::fingerprint( array( new CartItem( 1, 2 ) ) )
		);
	}

	public function test_named_constructors_set_the_2x_statuses(): void {
		$items  = array( new CartItem( 1, 2 ), new CartItem( 3, 1 ) );
		$shared = SharedCart::new_shared( $items, 9, 'Shared', 'tok' );
		$saved  = SharedCart::new_saved( $items, 9, 'Mine', 'Notes', 'tok2' );

		$this->assertSame( 'formed', $shared->status() );
		$this->assertFalse( $shared->is_saved() );
		$this->assertSame( 'publish', $saved->status() );
		$this->assertTrue( $saved->is_saved() );
		$this->assertSame( 3, $saved->item_count() );
		$this->assertNull( $saved->id() );
	}

	public function test_with_identity_returns_a_copy(): void {
		$cart   = SharedCart::new_shared( array( new CartItem( 1, 1 ) ), 1, 'T', 'a' );
		$stored = $cart->with_identity( 42, 'b' );

		$this->assertNull( $cart->id() );
		$this->assertSame( 42, $stored->id() );
		$this->assertSame( 'b', $stored->token() );
	}

	public function test_rejects_unknown_status(): void {
		$this->expectException( \InvalidArgumentException::class );
		new SharedCart( null, 't', 'draft', 1, '', '', array() );
	}

	public function test_attributes_are_immutable_and_removable(): void {
		$cart = SharedCart::new_shared( array( new CartItem( 1, 1 ) ), 1, 'T', 'a' );
		$with = $cart->with_attribute( 'addon.expires_at', '2026-12-31' );

		$this->assertNull( $cart->attribute( 'addon.expires_at' ) );
		$this->assertSame( '2026-12-31', $with->attribute( 'addon.expires_at' ) );
		$this->assertSame( 'none', $with->attribute( 'addon.missing', 'none' ) );
		$this->assertSame( array(), $with->with_attribute( 'addon.expires_at', null )->attributes() );
		$this->assertSame( array( 'addon.expires_at' => '2026-12-31' ), $with->with_identity( 5, 'b' )->attributes() );
	}

	public function test_attributes_reject_objects(): void {
		$this->expectException( \InvalidArgumentException::class );
		SharedCart::new_shared( array(), 1, 'T', 'a' )->with_attribute( 'addon.x', new \stdClass() );
	}
}
