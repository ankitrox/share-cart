<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Preview\CartPreview;
use Ankit\WCSSC\Application\Preview\CartPreviewLine;
use Ankit\WCSSC\Application\StructuredData\CartSchemaBuilder;
use Ankit\WCSSC\Application\StructuredData\CartSchemaContext;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\ProductSummary;
use Ankit\WCSSC\Domain\SharedCart;
use PHPUnit\Framework\TestCase;

class CartSchemaBuilderTest extends TestCase {

	const URL = 'https://shop.test/saved-cart/abc/';

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	private function cart( string $status = SharedCart::STATUS_SHARED ): SharedCart {
		return new SharedCart( 9, 'abc', $status, 5, 'Party', 'For the party', array( new CartItem( 1, 1 ) ) );
	}

	private function context( array $overrides = array() ): CartSchemaContext {
		return CartSchemaContext::from_array(
			$overrides + array(
				'url'              => self::URL,
				'load_url'         => self::URL . '?wcssc_load=1',
				'site_url'         => 'https://shop.test/',
				'site_name'        => 'Shop',
				'title'            => 'Cart',
				'page_title'       => 'Cart: Shoe and Shirt',
				'page_description' => 'Shoe and Shirt, picked for you at Shop.',
				'language'         => 'en-US',
				'currency'         => 'usd',
				'price_decimals'   => 2,
				'tax_included'     => true,
				'action_name'      => 'Add these products to my cart',
			)
		);
	}

	/**
	 * A preview line.
	 *
	 * @param CartItem                  $item    Cart line.
	 * @param array<string, mixed>|null $product Product data, null for a deleted product.
	 */
	private function line( CartItem $item, ?array $product ): CartPreviewLine {
		return new CartPreviewLine( $item, null === $product ? null : ProductSummary::from_array( $product + array( 'id' => $item->purchasable_id() ) ) );
	}

	/**
	 * Nodes of a document by @type.
	 *
	 * @param array<string, mixed> $document Document.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	private function by_type( array $document ): array {
		$types = array();
		foreach ( $document['@graph'] as $node ) {
			$types[ $node['@type'] ][] = $node;
		}
		return $types;
	}

	private function sample(): CartPreview {
		return new CartPreview(
			array(
				$this->line(
					new CartItem( 10, 2 ),
					array(
						'name'            => 'Shoe',
						'sku'             => 'SH-1',
						'price'           => 25.5,
						'permalink'       => 'https://shop.test/product/shoe/',
						'image_url'       => 'https://shop.test/shoe-300.jpg',
						'large_image_url' => 'https://shop.test/shoe-1024.jpg',
						'description'     => 'A comfortable shoe.',
						'gtin'            => '4006381333931',
						'brand'           => 'Acme',
						'category'        => 'Footwear',
					)
				),
				$this->line(
					new CartItem( 20, 1, 21, array( 'attribute_pa_size' => 'large' ) ),
					array(
						'name'             => 'Shirt',
						'price'            => 10,
						'permalink'        => 'https://shop.test/product/shirt/?attribute_pa_size=large',
						'attributes'       => array( 'Size' => 'Large' ),
						'parent_id'        => 20,
						'parent_name'      => 'Shirt',
						'parent_permalink' => 'https://shop.test/product/shirt/',
						'on_backorder'     => true,
					)
				),
				$this->line( new CartItem( 99, 4 ), null ),
			)
		);
	}

	public function test_builds_the_page_cart_and_products(): void {
		$document = ( new CartSchemaBuilder() )->build( $this->cart(), $this->sample(), $this->context() );
		$types    = $this->by_type( $document );

		$this->assertSame( 'https://schema.org', $document['@context'] );
		$this->assertSame( 'https://shop.test/#website', $types['WebSite'][0]['@id'] );

		$page = $types['WebPage'][0];
		$this->assertSame( self::URL . '#webpage', $page['@id'] );
		$this->assertSame( 'Cart: Shoe and Shirt', $page['name'] );
		$this->assertSame( 'en-US', $page['inLanguage'] );
		$this->assertSame( array( '@id' => self::URL . '#cart' ), $page['mainEntity'] );
		$this->assertSame( 'https://shop.test/shoe-1024.jpg', $page['primaryImageOfPage']['url'] );

		$cart = $types['ProductCollection'][0];
		$this->assertSame( self::URL . '#cart', $cart['@id'] );
		$this->assertSame( 'Cart', $cart['name'] );
		$this->assertSame( 3, $cart['collectionSize'], 'Deleted products do not count.' );
		$this->assertCount( 2, $cart['includesObject'], 'Deleted products are left out.' );
		$this->assertSame( 2, $cart['includesObject'][0]['amountOfThisGood'] );
		$this->assertSame( array( '@id' => 'https://shop.test/product/shoe/#product' ), $cart['includesObject'][0]['typeOfGood'] );
		$this->assertSame( '61.00', $cart['offers']['price'] );
		$this->assertSame( 'USD', $cart['offers']['priceCurrency'] );
		$this->assertSame( 'https://schema.org/InStock', $cart['offers']['availability'], 'Backordered products can be ordered.' );
		$this->assertTrue( $cart['offers']['priceSpecification']['valueAddedTaxIncluded'] );
		$this->assertSame( 'AddAction', $cart['potentialAction']['@type'] );
		$this->assertSame( self::URL . '?wcssc_load=1', $cart['potentialAction']['target']['urlTemplate'] );

		$this->assertCount( 2, $types['Product'] );
		list( $shoe, $shirt ) = $types['Product'];

		$this->assertSame( 'Shoe', $shoe['name'] );
		$this->assertSame( 'https://shop.test/product/shoe/', $shoe['url'] );
		$this->assertSame( 'https://shop.test/shoe-1024.jpg', $shoe['image'] );
		$this->assertSame( 'SH-1', $shoe['sku'] );
		$this->assertSame( '4006381333931', $shoe['gtin'] );
		$this->assertSame(
			array(
				'@type' => 'Brand',
				'name'  => 'Acme',
			),
			$shoe['brand']
		);
		$this->assertSame( 'Footwear', $shoe['category'] );
		$this->assertSame( '25.50', $shoe['offers']['price'] );
		$this->assertSame( 'https://schema.org/InStock', $shoe['offers']['availability'] );
		$this->assertArrayNotHasKey( 'isVariantOf', $shoe );

		$this->assertSame( 'Shirt – Large', $shirt['name'] );
		$this->assertSame( 'https://schema.org/BackOrder', $shirt['offers']['availability'] );
		$this->assertSame( 'https://shop.test/product/shirt/#product', $shirt['isVariantOf']['@id'] );
		$this->assertSame(
			array(
				array(
					'@type' => 'PropertyValue',
					'name'  => 'Size',
					'value' => 'Large',
				),
			),
			$shirt['additionalProperty']
		);
	}

	public function test_nothing_for_a_cart_without_existing_products(): void {
		$preview = new CartPreview( array( $this->line( new CartItem( 99, 1 ), null ) ) );

		$this->assertSame( array(), ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() ) );
		$this->assertSame( array(), ( new CartSchemaBuilder() )->build( $this->cart(), new CartPreview( array() ), $this->context() ) );
	}

	public function test_products_without_a_public_page_have_no_url(): void {
		$preview  = new CartPreview(
			array(
				$this->line(
					new CartItem( 5, 1 ),
					array(
						'name'      => 'Secret',
						'permalink' => 'https://shop.test/?p=5',
						'visible'   => false,
					)
				),
			)
		);
		$document = ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() );
		$product  = $this->by_type( $document )['Product'][0];

		$this->assertArrayNotHasKey( 'url', $product );
		$this->assertSame( self::URL . '#product-5', $product['@id'] );
		$this->assertStringNotContainsString( '?p=5', (string) json_encode( $document ) );
	}

	public function test_cart_availability_follows_its_products(): void {
		$builder = new CartSchemaBuilder();
		$in      = array( 'price' => 1 );
		$out     = array(
			'price'    => 1,
			'in_stock' => false,
		);

		$some = new CartPreview( array( $this->line( new CartItem( 1, 1 ), $in ), $this->line( new CartItem( 2, 1 ), $out ) ) );
		$none = new CartPreview( array( $this->line( new CartItem( 2, 1 ), $out ) ) );

		$this->assertSame( 'https://schema.org/LimitedAvailability', $this->by_type( $builder->build( $this->cart(), $some, $this->context() ) )['ProductCollection'][0]['offers']['availability'] );
		$this->assertSame( 'https://schema.org/OutOfStock', $this->by_type( $builder->build( $this->cart(), $none, $this->context() ) )['ProductCollection'][0]['offers']['availability'] );
		$this->assertSame( 'https://schema.org/OutOfStock', $this->by_type( $builder->build( $this->cart(), $none, $this->context() ) )['Product'][0]['offers']['availability'] );
	}

	public function test_no_offers_without_prices_or_currency(): void {
		$preview = new CartPreview( array( $this->line( new CartItem( 5, 1 ), array( 'name' => 'Free text' ) ) ) );
		$types   = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() ) );

		$this->assertArrayNotHasKey( 'offers', $types['Product'][0] );
		$this->assertArrayNotHasKey( 'offers', $types['ProductCollection'][0] );

		$priced = new CartPreview( array( $this->line( new CartItem( 5, 1 ), array( 'price' => 3 ) ) ) );
		$types  = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $priced, $this->context( array( 'currency' => '' ) ) ) );

		$this->assertArrayNotHasKey( 'offers', $types['Product'][0] );
	}

	public function test_tax_mode_is_left_out_when_taxes_are_off(): void {
		$preview = new CartPreview( array( $this->line( new CartItem( 5, 1 ), array( 'price' => 3 ) ) ) );
		$types   = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context( array( 'tax_included' => null ) ) ) );

		$this->assertArrayNotHasKey( 'priceSpecification', $types['Product'][0]['offers'] );
	}

	public function test_products_sold_individually_count_once(): void {
		$preview = new CartPreview(
			array(
				$this->line(
					new CartItem( 5, 3 ),
					array(
						'price'             => 10,
						'sold_individually' => true,
					)
				),
			)
		);
		$cart    = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() ) )['ProductCollection'][0];

		$this->assertSame( 1, $cart['includesObject'][0]['amountOfThisGood'] );
		$this->assertSame( '10.00', $cart['offers']['price'] );
	}

	public function test_saved_cart_description_describes_the_cart(): void {
		$cart = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart( SharedCart::STATUS_SAVED ), $this->sample(), $this->context( array( 'cart_description' => 'Gifts for Sam' ) ) ) )['ProductCollection'][0];

		$this->assertSame( 'Gifts for Sam', $cart['description'] );
	}

	public function test_lines_of_the_same_product_share_one_node(): void {
		$preview = new CartPreview(
			array(
				$this->line( new CartItem( 5, 1, 0, array(), array( 'engraving' => 'A' ) ), array( 'permalink' => 'https://shop.test/p/' ) ),
				$this->line( new CartItem( 5, 2, 0, array(), array( 'engraving' => 'B' ) ), array( 'permalink' => 'https://shop.test/p/' ) ),
			)
		);
		$types   = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() ) );

		$this->assertCount( 1, $types['Product'] );
		$this->assertCount( 2, $types['ProductCollection'][0]['includesObject'] );
		$this->assertSame( 3, $types['ProductCollection'][0]['collectionSize'] );
	}

	public function test_text_is_plain(): void {
		$preview = new CartPreview(
			array(
				$this->line(
					new CartItem( 5, 1 ),
					array(
						'name'       => 'Salt &amp; Pepper &#8211; <b>Set</b>',
						'category'   => 'Kitchen &amp; Dining',
						'brand'      => 'Smith &amp; Sons',
						'attributes' => array( 'Size &amp; Fit' => 'Large &amp; Long' ),
					)
				),
			)
		);
		$product = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() ) )['Product'][0];

		$this->assertSame( 'Salt & Pepper – Set – Large & Long', $product['name'] );
		$this->assertSame( 'Kitchen & Dining', $product['category'] );
		$this->assertSame( 'Smith & Sons', $product['brand']['name'] );
		$this->assertSame( 'Size & Fit', $product['additionalProperty'][0]['name'] );
	}

	public function test_product_names_cannot_close_the_script_element(): void {
		$preview = new CartPreview( array( $this->line( new CartItem( 5, 1 ), array( 'name' => '&lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;' ) ) ) );
		$json    = (string) wp_json_encode( ( new CartSchemaBuilder() )->build( $this->cart(), $preview, $this->context() ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		$this->assertStringNotContainsString( '</script>', $json );
		$this->assertStringContainsString( "\x5Cu003C/script\x5Cu003E", $json );
	}

	public function test_filters_change_products_and_the_document(): void {
		add_filter(
			'wcssc_structured_data_product',
			static function ( $node, $line ) {
				return 10 === $line->item()->product_id() ? array() : $node + array( 'color' => 'Blue' );
			},
			10,
			2
		);

		$types = $this->by_type( ( new CartSchemaBuilder() )->build( $this->cart(), $this->sample(), $this->context() ) );

		$this->assertCount( 1, $types['Product'], 'An empty node leaves the product out.' );
		$this->assertSame( 'Blue', $types['Product'][0]['color'] );
		$this->assertCount( 1, $types['ProductCollection'][0]['includesObject'] );

		add_filter(
			'wcssc_structured_data',
			static function () {
				return array();
			}
		);

		$this->assertSame( array(), ( new CartSchemaBuilder() )->build( $this->cart(), $this->sample(), $this->context() ) );
	}
}
