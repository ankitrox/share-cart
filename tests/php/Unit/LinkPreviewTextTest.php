<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\LinkPreviewText;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use PHPUnit\Framework\TestCase;

class LinkPreviewTextTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_options'] = array( 'wcssc_shared_cart_page_title' => 'Cart' );
		$GLOBALS['wcssc_test_filters'] = array();
	}

	private function cart( array $quantities = array( 1, 1 ), string $status = SharedCart::STATUS_SHARED, string $title = '' ): SharedCart {
		$items = array();
		foreach ( $quantities as $index => $quantity ) {
			$items[] = new CartItem( $index + 1, $quantity );
		}

		return new SharedCart( 1, 'token', $status, 0, $title, '', $items );
	}

	private function preview(): LinkPreviewText {
		return new LinkPreviewText( new SettingsRepository() );
	}

	public function test_product_list(): void {
		$this->assertSame( '', LinkPreviewText::product_list( array() ) );
		$this->assertSame( 'A', LinkPreviewText::product_list( array( 'A' ) ) );
		$this->assertSame( 'A and B', LinkPreviewText::product_list( array( 'A', 'B' ) ) );
		$this->assertSame( 'A, B and C', LinkPreviewText::product_list( array( 'A', 'B', 'C' ) ) );
		$this->assertSame( 'A, B, C and 2 more', LinkPreviewText::product_list( array( 'A', 'B', 'C', 'D', 'E' ) ) );
		$this->assertSame( 'A and B', LinkPreviewText::product_list( array( ' A ', '', 'B' ) ) );
	}

	public function test_automatic_title_lists_products(): void {
		$title = $this->preview()->title( $this->cart(), array( 'High Heel Shoe', 'Test Product 1' ), 'Ankit Gade' );

		$this->assertSame( 'Cart: High Heel Shoe and Test Product 1', $title );
	}

	public function test_automatic_title_without_products_is_the_cart_title(): void {
		$this->assertSame( 'Cart', $this->preview()->title( $this->cart(), array(), 'Shop' ) );
	}

	public function test_saved_carts_use_their_own_name(): void {
		$cart = $this->cart( array( 1 ), SharedCart::STATUS_SAVED, 'Birthday list' );

		$this->assertSame( 'Birthday list: Shoe', $this->preview()->title( $cart, array( 'Shoe' ), 'Shop' ) );
	}

	public function test_automatic_description_is_long_enough_for_previews(): void {
		$description = $this->preview()->description( $this->cart( array( 1, 2 ) ), array( 'High Heel Shoe', 'Test Product 1' ), 'Ankit Gade' );

		$this->assertSame( 'High Heel Shoe and Test Product 1, picked for you at Ankit Gade. Open the link to add all 3 items to your cart in one click.', $description );
		$this->assertGreaterThanOrEqual( 80, mb_strlen( $description ) );
		$this->assertLessThanOrEqual( 160, mb_strlen( $description ) );
	}

	public function test_automatic_description_for_one_item(): void {
		$description = $this->preview()->description( $this->cart( array( 1 ) ), array( 'Shoe' ), 'Shop' );

		$this->assertSame( 'Shoe, picked for you at Shop. Open the link to add it to your cart in one click.', $description );
	}

	public function test_description_setting_wins_and_fills_placeholders(): void {
		$GLOBALS['wcssc_test_options']['wcssc_og_description'] = "Your {count} picks from {site}:\n{products}. <b>Tap</b> to shop.";

		$description = $this->preview()->description( $this->cart( array( 2 ) ), array( 'Shoe' ), 'Shop' );

		$this->assertSame( 'Your 2 picks from Shop: Shoe. Tap to shop.', $description );
	}

	public function test_title_setting_wins(): void {
		$GLOBALS['wcssc_test_options']['wcssc_og_title'] = '{count} items from {site}';

		$this->assertSame( '2 items from Shop', $this->preview()->title( $this->cart(), array( 'A', 'B' ), 'Shop' ) );
	}

	public function test_blank_settings_fall_back_to_automatic_text(): void {
		$GLOBALS['wcssc_test_options']['wcssc_og_title']       = '   ';
		$GLOBALS['wcssc_test_options']['wcssc_og_description'] = '';

		$this->assertSame( 'Cart: A', $this->preview()->title( $this->cart( array( 1 ) ), array( 'A' ), 'Shop' ) );
		$this->assertStringStartsWith( 'A, picked for you at Shop.', $this->preview()->description( $this->cart( array( 1 ) ), array( 'A' ), 'Shop' ) );
	}

	public function test_long_text_is_shortened_at_a_word(): void {
		$names = array( str_repeat( 'Long product name ', 6 ), 'Second', 'Third' );

		$title       = $this->preview()->title( $this->cart( array( 1, 1, 1 ) ), $names, 'Shop' );
		$description = $this->preview()->description( $this->cart( array( 1, 1, 1 ) ), array( str_repeat( 'Wide ', 40 ) ), 'Shop' );

		$this->assertLessThanOrEqual( 70, mb_strlen( $title ) );
		$this->assertStringEndsWith( '…', $title );
		$this->assertStringNotContainsString( ' …', $title );
		$this->assertLessThanOrEqual( 160, mb_strlen( $description ) );
		$this->assertStringEndsWith( 'Wide…', $description );
	}

	public function test_filters_can_change_the_text(): void {
		add_filter(
			'wcssc_link_preview_description',
			static function () {
				return 'Filtered';
			}
		);

		$this->assertSame( 'Filtered', $this->preview()->description( $this->cart(), array( 'A' ), 'Shop' ) );
	}
}
