<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Preview\CartPreview;
use Ankit\WCSSC\Application\Preview\CartPreviewBuilder;
use Ankit\WCSSC\Contracts\ProductCatalog;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\ProductSummary;
use Ankit\WCSSC\Domain\SharedCart;
use PHPUnit\Framework\TestCase;

class CartPreviewBuilderTest extends TestCase {

	/**
	 * Catalog with fixed products; ids that are not listed are deleted.
	 *
	 * @param array<int, array<string, mixed>> $products Product data by purchasable id.
	 */
	private function builder( array $products ): CartPreviewBuilder {
		$catalog = new class( $products ) implements ProductCatalog {
			/** @var array<int, array<string, mixed>> */
			public $products;
			/** @var int[] */
			public $asked = array();

			public function __construct( array $products ) {
				$this->products = $products;
			}

			public function describe( CartItem $item ): ?ProductSummary {
				$this->asked[] = $item->purchasable_id();
				$id            = $item->purchasable_id();
				return isset( $this->products[ $id ] ) ? ProductSummary::from_array( array( 'id' => $id ) + $this->products[ $id ] ) : null;
			}
		};

		return new CartPreviewBuilder( $catalog );
	}

	public function test_pairs_lines_with_products_and_totals_them(): void {
		$preview = $this->builder(
			array(
				10 => array(
					'name'  => 'Shoe',
					'price' => 25.5,
				),
				21 => array(
					'name'  => 'Shirt, large',
					'price' => 10,
				),
			)
		)->build( array( new CartItem( 10, 2 ), new CartItem( 20, 3, 21 ) ) );

		$this->assertInstanceOf( CartPreview::class, $preview );
		$this->assertFalse( $preview->is_empty() );
		$this->assertCount( 2, $preview->lines() );
		$this->assertSame( 5, $preview->item_count() );
		$this->assertSame( 51.0, $preview->lines()[0]->total() );
		$this->assertSame( 'Shirt, large', $preview->lines()[1]->product()->name(), 'Variations are looked up by variation id.' );
		$this->assertSame( 81.0, $preview->subtotal() );
		$this->assertSame( 0, $preview->unavailable_count() );
	}

	public function test_deleted_products_stay_listed_but_leave_the_subtotal(): void {
		$preview = $this->builder( array( 1 => array( 'price' => 5 ) ) )
			->build( array( new CartItem( 1, 1 ), new CartItem( 99, 4 ) ) );

		$deleted = $preview->lines()[1];

		$this->assertFalse( $deleted->exists() );
		$this->assertNull( $deleted->product() );
		$this->assertNull( $deleted->total() );
		$this->assertFalse( $deleted->is_available() );
		$this->assertSame( 99, $deleted->item()->product_id() );
		$this->assertSame( 5, $preview->item_count(), 'Quantities still count.' );
		$this->assertSame( 5.0, $preview->subtotal() );
		$this->assertSame( 1, $preview->unavailable_count() );
	}

	public function test_out_of_stock_and_unpurchasable_lines_are_unavailable(): void {
		$preview = $this->builder(
			array(
				1 => array(
					'price'    => 3,
					'in_stock' => false,
				),
				2 => array(
					'price'       => 4,
					'purchasable' => false,
				),
				3 => array(),
			)
		)->build( array( new CartItem( 1, 1 ), new CartItem( 2, 1 ), new CartItem( 3, 2 ) ) );

		$this->assertSame( 2, $preview->unavailable_count() );
		$this->assertTrue( $preview->lines()[2]->is_available() );
		$this->assertNull( $preview->lines()[2]->total(), 'No price, no total.' );
		$this->assertSame( 7.0, $preview->subtotal(), 'The subtotal is informative: it includes every priced line.' );
	}

	public function test_products_sold_individually_count_once(): void {
		$preview = $this->builder(
			array(
				1 => array(
					'price'             => 5,
					'sold_individually' => true,
				),
			)
		)->build( array( new CartItem( 1, 3 ) ) );

		$this->assertSame( 1, $preview->lines()[0]->quantity(), 'WooCommerce adds one, as the cart page shows.' );
		$this->assertSame( 5.0, $preview->lines()[0]->total() );
		$this->assertSame( 1, $preview->item_count() );
	}

	public function test_previews_a_stored_cart(): void {
		$cart    = SharedCart::new_saved( array( new CartItem( 1, 2 ) ), 3, 'Campaign', '', 'tok' );
		$preview = $this->builder( array( 1 => array( 'price' => 2 ) ) )->for_cart( $cart );

		$this->assertSame( 4.0, $preview->subtotal() );
	}

	public function test_empty_and_invalid_input(): void {
		$preview = $this->builder( array() )->build( array( 'not an item', null ) );

		$this->assertTrue( $preview->is_empty() );
		$this->assertSame( 0, $preview->item_count() );
		$this->assertSame( 0.0, $preview->subtotal() );
	}
}
