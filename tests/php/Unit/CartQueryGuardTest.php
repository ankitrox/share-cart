<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Frontend\CartQueryGuard;
use PHPUnit\Framework\TestCase;

class CartQueryGuardTest extends TestCase {

	public function test_allows_a_lookup_by_token(): void {
		$this->assertFalse(
			CartQueryGuard::is_blocked(
				array(
					'wcssc-cart' => 'abc123',
					'post_type'  => 'wcssc-cart',
					'name'       => 'abc123',
				)
			)
		);
	}

	public function test_blocks_listing_and_lookups_by_id(): void {
		$this->assertTrue( CartQueryGuard::is_blocked( array( 'post_type' => 'wcssc-cart' ) ) );
		$this->assertTrue( CartQueryGuard::is_blocked( array( 'post_type' => 'wcssc-cart', 'p' => '584' ) ) );
		$this->assertTrue( CartQueryGuard::is_blocked( array( 'post_type' => 'wcssc-cart', 'feed' => 'rss2' ) ) );
		$this->assertTrue( CartQueryGuard::is_blocked( array( 'post_type' => array( 'post', 'wcssc-cart' ) ) ) );
		$this->assertTrue( CartQueryGuard::is_blocked( array( 'post_type' => 'wcssc-cart', 'name' => ' ' ) ) );
		$this->assertTrue( CartQueryGuard::is_blocked( array( 'post_type' => 'wcssc-cart', 'name' => array( 'a' ) ) ) );
	}

	public function test_ignores_other_queries(): void {
		$this->assertFalse( CartQueryGuard::is_blocked( array() ) );
		$this->assertFalse( CartQueryGuard::is_blocked( array( 'p' => '584' ) ) );
		$this->assertFalse( CartQueryGuard::is_blocked( array( 'post_type' => 'product' ) ) );
	}
}
