<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\ProductSummary;
use PHPUnit\Framework\TestCase;

class ProductSummaryTest extends TestCase {

	public function test_reads_every_field(): void {
		$summary = ProductSummary::from_array(
			array(
				'id'          => 12,
				'name'        => 'Running Shoe',
				'sku'         => 'RS-1',
				'image_url'   => 'https://example.com/shoe.jpg',
				'price'       => '49.90',
				'permalink'   => 'https://example.com/shoe/',
				'edit_url'    => 'https://example.com/wp-admin/post.php?post=12&action=edit',
				'attributes'  => array( 'Size' => 'Large' ),
				'in_stock'    => false,
				'purchasable' => true,
			)
		);

		$this->assertSame( 12, $summary->id() );
		$this->assertSame( 'Running Shoe', $summary->name() );
		$this->assertSame( 'RS-1', $summary->sku() );
		$this->assertSame( 'https://example.com/shoe.jpg', $summary->image_url() );
		$this->assertSame( 49.9, $summary->price() );
		$this->assertSame( 'https://example.com/shoe/', $summary->permalink() );
		$this->assertStringContainsString( 'post=12', $summary->edit_url() );
		$this->assertSame( array( 'Size' => 'Large' ), $summary->attributes() );
		$this->assertFalse( $summary->in_stock() );
		$this->assertTrue( $summary->purchasable() );
	}

	public function test_reads_the_optional_fields(): void {
		$summary = ProductSummary::from_array(
			array(
				'id'                => 21,
				'parent_id'         => 20,
				'parent_name'       => 'Shirt',
				'parent_permalink'  => 'https://example.com/shirt/',
				'large_image_url'   => 'https://example.com/shirt-1024.jpg',
				'description'       => 'Soft cotton.',
				'gtin'              => '4006381333931',
				'brand'             => 'Acme',
				'category'          => 'Tops',
				'on_backorder'      => true,
				'visible'           => false,
				'sold_individually' => true,
			)
		);

		$this->assertSame( 20, $summary->parent_id() );
		$this->assertSame( 'Shirt', $summary->parent_name() );
		$this->assertSame( 'https://example.com/shirt/', $summary->parent_permalink() );
		$this->assertSame( 'https://example.com/shirt-1024.jpg', $summary->large_image_url() );
		$this->assertSame( 'Soft cotton.', $summary->description() );
		$this->assertSame( '4006381333931', $summary->gtin() );
		$this->assertSame( 'Acme', $summary->brand() );
		$this->assertSame( 'Tops', $summary->category() );
		$this->assertTrue( $summary->on_backorder() );
		$this->assertFalse( $summary->visible() );
		$this->assertTrue( $summary->sold_individually() );
	}

	public function test_defaults(): void {
		$summary = ProductSummary::from_array( array( 'id' => 7 ) );

		$this->assertSame( '#7', $summary->name(), 'A nameless product falls back to its id.' );
		$this->assertNull( $summary->price() );
		$this->assertSame( array(), $summary->attributes() );
		$this->assertTrue( $summary->in_stock() );
		$this->assertTrue( $summary->purchasable() );
		$this->assertSame( 0, $summary->parent_id() );
		$this->assertSame( '', $summary->large_image_url() );
		$this->assertFalse( $summary->on_backorder() );
		$this->assertTrue( $summary->visible(), 'Products are public unless told otherwise.' );
		$this->assertFalse( $summary->sold_individually() );
	}

	public function test_a_non_numeric_price_means_no_price(): void {
		$this->assertNull(
			ProductSummary::from_array(
				array(
					'id'    => 1,
					'price' => '',
				)
			)->price()
		);
		$this->assertSame(
			0.0,
			ProductSummary::from_array(
				array(
					'id'    => 1,
					'price' => 0,
				)
			)->price(),
			'Free products keep a price of 0.'
		);
	}

	public function test_drops_empty_and_non_scalar_attributes(): void {
		$summary = ProductSummary::from_array(
			array(
				'id'         => 1,
				'attributes' => array(
					'Size'  => 'L',
					'Color' => '',
					'Bad'   => array( 'x' ),
					'Count' => 3,
				),
			)
		);

		$this->assertSame(
			array(
				'Size'  => 'L',
				'Count' => '3',
			),
			$summary->attributes()
		);
	}

	public function test_requires_an_id(): void {
		$this->expectException( \InvalidArgumentException::class );
		ProductSummary::from_array( array( 'name' => 'No id' ) );
	}
}
