<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Infrastructure\PostType;
use PHPUnit\Framework\TestCase;

class PostTypeTest extends TestCase {

	public function test_users_query_ignores_carts(): void {
		$args = PostType::without_cart_post_type( array( 'has_published_posts' => array( 'post', 'wcssc-cart', 'page' ) ) );

		$this->assertSame( array( 'post', 'page' ), $args['has_published_posts'] );
	}

	public function test_users_query_never_loses_its_condition(): void {
		$args = PostType::without_cart_post_type( array( 'has_published_posts' => array( 'wcssc-cart' ) ) );

		$this->assertNotEmpty( $args['has_published_posts'] );
		$this->assertNotContains( 'wcssc-cart', $args['has_published_posts'] );
	}

	public function test_users_query_without_condition_is_unchanged(): void {
		$this->assertSame( array( 'number' => 10 ), PostType::without_cart_post_type( array( 'number' => 10 ) ) );
		$this->assertSame( array( 'has_published_posts' => true ), PostType::without_cart_post_type( array( 'has_published_posts' => true ) ) );
	}
}
