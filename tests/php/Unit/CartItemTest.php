<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\CartItem;
use PHPUnit\Framework\TestCase;

class CartItemTest extends TestCase {

	public function test_reads_a_2x_woocommerce_cart_item(): void {
		$legacy = array(
			'key'           => 'abc',
			'product_id'    => 12,
			'variation_id'  => 34,
			'variation'     => array( 'attribute_pa_size' => 'large' ),
			'quantity'      => 3,
			'data'          => new \stdClass(),
			'data_hash'     => 'hash',
			'line_total'    => 30,
			'line_tax_data' => array(),
			'gift_message'  => 'Happy birthday',
			'addon_object'  => new \stdClass(),
		);

		$item = CartItem::from_array( $legacy );

		$this->assertSame( 12, $item->product_id() );
		$this->assertSame( 34, $item->variation_id() );
		$this->assertSame( 34, $item->purchasable_id() );
		$this->assertSame( 3, $item->quantity() );
		$this->assertSame( array( 'attribute_pa_size' => 'large' ), $item->variation() );
		$this->assertSame( array( 'gift_message' => 'Happy birthday' ), $item->cart_item_data(), 'Runtime keys and objects are dropped, plugin data is kept.' );
	}

	public function test_round_trips_through_the_stored_format(): void {
		$item = new CartItem( 5, 2, 0, array(), array( 'note' => 'x' ) );

		$this->assertEquals( $item, CartItem::from_array( $item->to_array() ) );
	}

	public function test_rejects_missing_product(): void {
		$this->expectException( \InvalidArgumentException::class );
		CartItem::from_array( array( 'quantity' => 1 ) );
	}

	public function test_rejects_zero_quantity(): void {
		$this->expectException( \InvalidArgumentException::class );
		new CartItem( 1, 0 );
	}
}
