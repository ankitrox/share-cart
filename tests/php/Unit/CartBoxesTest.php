<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\CartBoxes;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;
use PHPUnit\Framework\TestCase;

class CartBoxesTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['wcssc_test_filters'] = array();
	}

	private function render(): callable {
		return static function () {};
	}

	public function test_normalizes_core_boxes(): void {
		$boxes = new CartBoxes();
		$boxes->add(
			'wcssc-cart-products',
			array(
				'title'  => 'Products',
				'render' => $this->render(),
			)
		);
		$boxes->add(
			'wcssc-cart-summary',
			array(
				'title'      => 'Cart',
				'render'     => $this->render(),
				'context'    => 'side',
				'priority'   => 'high',
				'capability' => 'manage_woocommerce',
			)
		);

		$all = $boxes->all( null );

		$this->assertSame( array( 'wcssc-cart-products', 'wcssc-cart-summary' ), array_keys( $all ) );
		$this->assertSame( 'normal', $all['wcssc-cart-products']['context'] );
		$this->assertSame( 'default', $all['wcssc-cart-products']['priority'] );
		$this->assertSame( '', $all['wcssc-cart-products']['capability'] );
		$this->assertSame( 'side', $all['wcssc-cart-summary']['context'] );
		$this->assertSame( 'high', $all['wcssc-cart-summary']['priority'] );
		$this->assertSame( 'manage_woocommerce', $all['wcssc-cart-summary']['capability'] );
	}

	public function test_drops_invalid_boxes_and_values(): void {
		$boxes = new CartBoxes();
		$boxes->add( 'no-title', array( 'render' => $this->render() ) );
		$boxes->add( 'no-render', array( 'title' => 'X' ) );
		$boxes->add(
			'bad-render',
			array(
				'title'  => 'X',
				'render' => 'not_a_function_anywhere',
			)
		);
		$boxes->add(
			'Odd Context!',
			array(
				'title'    => 'Odd',
				'render'   => $this->render(),
				'context'  => 'footer',
				'priority' => 'urgent',
			)
		);

		$all = $boxes->all( null );

		$this->assertSame( array( 'oddcontext' ), array_keys( $all ), 'Ids are sanitized and broken boxes are skipped.' );
		$this->assertSame( 'normal', $all['oddcontext']['context'] );
		$this->assertSame( 'default', $all['oddcontext']['priority'] );
	}

	public function test_extensions_can_add_replace_and_remove_boxes(): void {
		$boxes = new CartBoxes();
		$boxes->add(
			'wcssc-cart-products',
			array(
				'title'  => 'Products',
				'render' => $this->render(),
			)
		);
		$boxes->add(
			'wcssc-cart-activity',
			array(
				'title'  => 'Activity',
				'render' => $this->render(),
			)
		);

		$seen = array();
		add_filter(
			'wcssc_cart_edit_boxes',
			static function ( array $list, $cart, $post ) use ( &$seen ) {
				$seen = array( $cart, $post );

				$list['wcssc-cart-products']['title'] = 'Edit products';
				unset( $list['wcssc-cart-activity'] );
				$list['myaddon-campaign'] = array(
					'title'   => 'Campaign',
					'render'  => static function () {},
					'context' => 'side',
				);
				return $list;
			}
		);

		$cart = SharedCart::new_saved( array( new CartItem( 1, 1 ) ), 1, 'Summer', '', 'tok' );
		$post = (object) array( 'ID' => 5 );
		$all  = $boxes->all( $cart, $post );

		$this->assertSame( array( 'wcssc-cart-products', 'myaddon-campaign' ), array_keys( $all ) );
		$this->assertSame( 'Edit products', $all['wcssc-cart-products']['title'] );
		$this->assertSame( 'side', $all['myaddon-campaign']['context'] );
		$this->assertSame( array( $cart, $post ), $seen, 'The filter receives the cart and the post.' );
	}
}
