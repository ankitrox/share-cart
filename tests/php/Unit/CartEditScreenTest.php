<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\CartBoxes;
use Ankit\WCSSC\Admin\CartEditScreen;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;
use PHPUnit\Framework\TestCase;

class CartEditScreenTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['wcssc_test_filters']    = array();
		$GLOBALS['wcssc_test_caps']       = array();
		$GLOBALS['wcssc_test_meta_boxes'] = array();
	}

	/**
	 * Screen whose repository returns one cart.
	 *
	 * @param CartBoxes       $boxes Boxes.
	 * @param SharedCart|null $cart  Cart.
	 */
	private function screen( CartBoxes $boxes, ?SharedCart $cart ): CartEditScreen {
		$carts = $this->createMock( CartRepository::class );
		$carts->method( 'find' )->willReturn( $cart );

		return new CartEditScreen( $boxes, $carts );
	}

	public function test_carts_do_not_use_the_block_editor(): void {
		$screen = $this->screen( new CartBoxes(), null );

		$this->assertFalse( $screen->use_block_editor( true, 'wcssc-cart' ) );
		$this->assertTrue( $screen->use_block_editor( true, 'post' ), 'Other post types are left alone.' );
		$this->assertFalse( $screen->use_block_editor( false, 'page' ) );
	}

	public function test_hides_the_core_boxes_that_could_break_a_cart(): void {
		$this->screen( new CartBoxes(), null )->add_boxes( (object) array( 'ID' => 1 ) );

		$this->assertSame( 'removed:side', $GLOBALS['wcssc_test_meta_boxes']['submitdiv'], 'The status select could turn a shared link into a draft.' );
		$this->assertSame( 'removed:normal', $GLOBALS['wcssc_test_meta_boxes']['slugdiv'], 'A new slug would break shared links.' );
		$this->assertSame( 'removed:normal', $GLOBALS['wcssc_test_meta_boxes']['authordiv'] );
	}

	public function test_extensions_can_keep_a_core_box(): void {
		add_filter(
			'wcssc_cart_edit_hidden_core_boxes',
			static function ( array $hidden ) {
				unset( $hidden['authordiv'] );
				return $hidden;
			}
		);

		$this->screen( new CartBoxes(), null )->add_boxes( (object) array( 'ID' => 1 ) );

		$this->assertArrayNotHasKey( 'authordiv', $GLOBALS['wcssc_test_meta_boxes'] );
	}

	public function test_adds_registered_boxes_the_user_can_see_and_passes_the_cart(): void {
		$cart     = SharedCart::new_shared( array( new CartItem( 1, 1 ) ), 2, 'Cart', 'tok' );
		$received = array();
		$boxes    = new CartBoxes();
		$boxes->add(
			'wcssc-cart-products',
			array(
				'title'    => 'Products',
				'priority' => 'high',
				'render'   => static function ( $c, $p ) use ( &$received ) {
					$received = array( $c, $p );
				},
			)
		);
		$boxes->add(
			'wcssc-cart-activity',
			array(
				'title'      => 'Activity',
				'render'     => static function () {},
				'capability' => 'manage_woocommerce',
			)
		);

		$post = (object) array( 'ID' => 7 );
		$this->screen( $boxes, $cart )->add_boxes( $post );

		$added = $GLOBALS['wcssc_test_meta_boxes'];
		$this->assertArrayHasKey( 'wcssc-cart-products', $added );
		$this->assertArrayNotHasKey( 'wcssc-cart-activity', $added, 'Boxes with a capability need it.' );
		$this->assertSame( 'wcssc-cart', $added['wcssc-cart-products']['screen'] );
		$this->assertSame( 'normal', $added['wcssc-cart-products']['context'] );
		$this->assertSame( 'high', $added['wcssc-cart-products']['priority'] );

		call_user_func( $added['wcssc-cart-products']['callback'], $post );
		$this->assertSame( array( $cart, $post ), $received );
	}

	public function test_capability_unlocks_a_box(): void {
		$GLOBALS['wcssc_test_caps'] = array( 'manage_woocommerce' );
		$boxes                      = new CartBoxes();
		$boxes->add(
			'wcssc-cart-activity',
			array(
				'title'      => 'Activity',
				'render'     => static function () {},
				'capability' => 'manage_woocommerce',
			)
		);

		$this->screen( $boxes, null )->add_boxes( (object) array( 'ID' => 7 ) );

		$this->assertArrayHasKey( 'wcssc-cart-activity', $GLOBALS['wcssc_test_meta_boxes'] );
	}

	public function test_cart_specific_updated_messages(): void {
		$messages = $this->screen( new CartBoxes(), null )->updated_messages( array( 'post' => array( 1 => 'Post updated.' ) ) );

		$this->assertSame( 'Post updated.', $messages['post'][1], 'Other post types keep their messages.' );
		$this->assertSame( 'Cart updated.', $messages['wcssc-cart'][1] );
		$this->assertSame( 'Cart saved.', $messages['wcssc-cart'][6] );
	}
}
