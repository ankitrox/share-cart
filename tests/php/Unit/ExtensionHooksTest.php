<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\LoadCartService;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\TokenGenerator;
use Ankit\WCSSC\Infrastructure\WooCartGateway;
use Ankit\WCSSC\Maintenance\ExpiredCartsCleaner;
use PHPUnit\Framework\TestCase;

/**
 * Extension points added in API revisions 1 and 2: restricted carts,
 * wcssc_reuse_shared_cart, wcssc_load_cart_mode, wcssc_cart_expires and
 * wcssc_cart_display_title.
 */
class ExtensionHooksTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		$GLOBALS['wcssc_test_options'] = array();
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		$GLOBALS['wcssc_test_options'] = array();
	}

	private function cart( int $id, array $attributes = array() ): SharedCart {
		return new SharedCart( $id, 'tok-' . $id, SharedCart::STATUS_SHARED, 5, 'T', '', array( new CartItem( 1, 1 ) ), null, array(), $attributes );
	}

	private function share_service( CartRepository $carts, ?WooCartGateway $woo = null ): ShareCartService {
		return new ShareCartService( $carts, $woo ? $woo : $this->createMock( WooCartGateway::class ), new SettingsRepository(), $this->createMock( TokenGenerator::class ) );
	}

	public function test_carts_are_not_restricted_by_default(): void {
		$this->assertFalse( $this->cart( 1 )->is_restricted() );
		$this->assertTrue( $this->cart( 1, array( SharedCart::ATTRIBUTE_RESTRICTED => true ) )->is_restricted() );
	}

	public function test_open_carts_are_accessible(): void {
		$share = $this->share_service( $this->createMock( CartRepository::class ) );

		$this->assertTrue( $share->check_access( $this->cart( 1 ), 'view' ) );
	}

	public function test_restricted_carts_are_denied_without_a_grant(): void {
		$share  = $this->share_service( $this->createMock( CartRepository::class ) );
		$access = $share->check_access( $this->cart( 1, array( SharedCart::ATTRIBUTE_RESTRICTED => true ) ), 'view' );

		$this->assertInstanceOf( \WP_Error::class, $access );
		$this->assertSame( 'wcssc_cart_restricted', $access->get_error_code() );
	}

	public function test_an_access_callback_can_grant_a_restricted_cart(): void {
		add_filter(
			'wcssc_cart_access',
			static function ( $access ) {
				return is_wp_error( $access ) && 'wcssc_cart_restricted' === $access->get_error_code() ? true : $access;
			}
		);
		$share = $this->share_service( $this->createMock( CartRepository::class ) );

		$this->assertTrue( $share->check_access( $this->cart( 1, array( SharedCart::ATTRIBUTE_RESTRICTED => true ) ), 'load' ) );
	}

	public function test_restricted_carts_are_not_reused_for_a_new_share(): void {
		$existing = $this->cart( 3, array( SharedCart::ATTRIBUTE_RESTRICTED => true ) );
		$new      = $this->cart( 4 );

		$carts = $this->createMock( CartRepository::class );
		$carts->method( 'find_shared_by_fingerprint' )->willReturn( $existing );
		$carts->expects( $this->once() )->method( 'save' )->willReturn( $new );

		$woo = $this->createMock( WooCartGateway::class );
		$woo->method( 'current_items' )->willReturn( $existing->items() );

		$this->assertSame( $new, $this->share_service( $carts, $woo )->share_current_cart( 5 ) );
	}

	public function test_reuse_can_be_turned_off_by_a_filter(): void {
		add_filter( 'wcssc_reuse_shared_cart', '__return_false' );

		$existing = $this->cart( 3 );
		$new      = $this->cart( 4 );

		$carts = $this->createMock( CartRepository::class );
		$carts->method( 'find_shared_by_fingerprint' )->willReturn( $existing );
		$carts->expects( $this->once() )->method( 'save' )->willReturn( $new );

		$woo = $this->createMock( WooCartGateway::class );
		$woo->method( 'current_items' )->willReturn( $existing->items() );

		$this->assertSame( $new, $this->share_service( $carts, $woo )->share_current_cart( 5 ) );
	}

	public function test_open_carts_are_still_reused(): void {
		$existing = $this->cart( 3 );

		$carts = $this->createMock( CartRepository::class );
		$carts->method( 'find_shared_by_fingerprint' )->willReturn( $existing );
		$carts->expects( $this->never() )->method( 'save' );

		$woo = $this->createMock( WooCartGateway::class );
		$woo->method( 'current_items' )->willReturn( $existing->items() );

		$this->assertSame( $existing, $this->share_service( $carts, $woo )->share_current_cart( 5 ) );
	}

	public function test_load_mode_filter_forces_replace(): void {
		$GLOBALS['wcssc_test_options']['wcssc_load_mode'] = 'merge';
		add_filter(
			'wcssc_load_cart_mode',
			static function () {
				return 'replace';
			}
		);

		$woo = $this->createMock( WooCartGateway::class );
		$woo->expects( $this->once() )->method( 'empty_cart' );
		$woo->method( 'add' )->willReturn( true );

		$loader = new LoadCartService( $this->createMock( CartRepository::class ), $woo, new SettingsRepository() );
		$loader->load( $this->cart( 1 ) );
	}

	public function test_load_mode_keeps_merge_without_filter(): void {
		$GLOBALS['wcssc_test_options']['wcssc_load_mode'] = 'merge';

		$woo = $this->createMock( WooCartGateway::class );
		$woo->expects( $this->never() )->method( 'empty_cart' );
		$woo->method( 'add' )->willReturn( true );

		$loader = new LoadCartService( $this->createMock( CartRepository::class ), $woo, new SettingsRepository() );
		$loader->load( $this->cart( 1 ) );
	}

	public function test_display_title_defaults_and_filter(): void {
		$GLOBALS['wcssc_test_options']['wcssc_shared_cart_page_title'] = 'Checkout this bundle';
		$share = $this->share_service( $this->createMock( CartRepository::class ) );
		$cart  = new SharedCart( 1, 'tok', SharedCart::STATUS_SHARED, 5, 'VIP offer', '', array( new CartItem( 1, 1 ) ), null, array(), array( 'example.named' => true ) );

		$this->assertSame( 'Checkout this bundle', $share->display_title( $cart ) );

		add_filter(
			'wcssc_cart_display_title',
			static function ( $title, SharedCart $cart ) {
				return $cart->attribute( 'example.named' ) ? $cart->title() : $title;
			}
		);
		$this->assertSame( 'VIP offer', $share->display_title( $cart ) );
	}

	public function test_display_title_ignores_empty_filter_results(): void {
		$GLOBALS['wcssc_test_options']['wcssc_shared_cart_page_title'] = 'Checkout this bundle';
		add_filter(
			'wcssc_cart_display_title',
			static function () {
				return '  ';
			}
		);

		$this->assertSame( 'Checkout this bundle', $this->share_service( $this->createMock( CartRepository::class ) )->display_title( $this->cart( 1 ) ) );
	}

	public function test_expiry_skips_carts_an_extension_keeps(): void {
		$GLOBALS['wcssc_test_options']['wcssc_link_expiry_days'] = 30;
		add_filter(
			'wcssc_cart_expires',
			static function ( $expires, SharedCart $cart ) {
				return 2 === $cart->id() ? false : $expires;
			}
		);

		$carts = $this->createMock( CartRepository::class );
		$carts->method( 'find_expired_shared_ids' )->with( $this->anything(), ExpiredCartsCleaner::BATCH, 0 )->willReturn( array( 1, 2, 3 ) );
		$carts->method( 'find' )->willReturnCallback(
			function ( $id ) {
				return $this->cart( $id );
			}
		);
		$deleted = array();
		$carts->method( 'delete' )->willReturnCallback(
			static function ( $id ) use ( &$deleted ) {
				$deleted[] = $id;
				return true;
			}
		);

		$cleaner = new ExpiredCartsCleaner( $carts, new SettingsRepository() );

		$this->assertSame( 2, $cleaner->run() );
		$this->assertSame( array( 1, 3 ), $deleted );
	}

	public function test_expiry_passes_the_offset_to_the_repository(): void {
		$GLOBALS['wcssc_test_options']['wcssc_link_expiry_days'] = 30;

		$carts = $this->createMock( CartRepository::class );
		$carts->expects( $this->once() )->method( 'find_expired_shared_ids' )->with( $this->anything(), ExpiredCartsCleaner::BATCH, 7 )->willReturn( array() );

		( new ExpiredCartsCleaner( $carts, new SettingsRepository() ) )->run( 7 );
	}
}
