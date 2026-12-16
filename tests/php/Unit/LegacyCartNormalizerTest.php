<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Infrastructure\LegacyCartNormalizer;
use PHPUnit\Framework\TestCase;

class LegacyCartNormalizerTest extends TestCase {

	/**
	 * Meta value written by 2.x (WooCommerce cart_contents keyed by cart item key).
	 */
	private function legacy_meta(): array {
		return array(
			'5737034557ef5b8c02c0e46513b98f90' => array(
				'key'               => '5737034557ef5b8c02c0e46513b98f90',
				'product_id'        => 539,
				'variation_id'      => 0,
				'variation'         => array(),
				'quantity'          => 2,
				'data'              => new \stdClass(),
				'data_hash'         => 'b5c1d5ca8bae6d4896cf1807cdf763f0',
				'line_tax_data'     => array(
					'subtotal' => array(),
					'total'    => array(),
				),
				'line_subtotal'     => 300,
				'line_subtotal_tax' => 0,
				'line_total'        => 300,
				'line_tax'          => 0,
			),
			'broken'                           => array( 'quantity' => 1 ),
			'not-an-array'                     => 'x',
		);
	}

	public function test_converts_2x_meta_and_skips_broken_lines(): void {
		$items = ( new LegacyCartNormalizer() )->normalize( $this->legacy_meta() );

		$this->assertCount( 1, $items );
		$this->assertSame( 539, $items[0]->product_id() );
		$this->assertSame( 2, $items[0]->quantity() );
		$this->assertSame( array(), $items[0]->cart_item_data() );
	}

	public function test_denormalized_data_reads_back_identically(): void {
		$normalizer = new LegacyCartNormalizer();
		$items      = $normalizer->normalize( $this->legacy_meta() );
		$stored     = $normalizer->denormalize( $items );

		$this->assertSame( array( 0 ), array_keys( $stored ) );
		$this->assertEquals( $items, $normalizer->normalize( $stored ) );
		$this->assertArrayNotHasKey( 'data', $stored[0], 'Product objects are never stored again.' );
	}

	public function test_schema_detection(): void {
		$normalizer = new LegacyCartNormalizer();

		$this->assertTrue( $normalizer->is_legacy( 0 ) );
		$this->assertFalse( $normalizer->is_legacy( LegacyCartNormalizer::SCHEMA_VERSION ) );
	}

	public function test_non_array_meta_is_empty(): void {
		$this->assertSame( array(), ( new LegacyCartNormalizer() )->normalize( '' ) );
	}
}
