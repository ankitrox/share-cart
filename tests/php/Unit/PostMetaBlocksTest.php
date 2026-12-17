<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Frontend\PostMetaBlocks;
use PHPUnit\Framework\TestCase;

class PostMetaBlocksTest extends TestCase {

	const HIDDEN = array( 'core/post-author-name', 'core/post-date', 'core/post-terms' );

	private static function block( string $name, array $inner = array(), string $html = '' ): array {
		return array(
			'blockName'   => $name,
			'innerBlocks' => $inner,
			'innerHTML'   => $html,
		);
	}

	private static function text( string $html ): array {
		return self::block( 'core/paragraph', array(), $html );
	}

	public function test_hides_the_twenty_twenty_four_meta_line(): void {
		$line = self::block(
			'core/group',
			array(
				self::block( 'core/post-date' ),
				self::text( '<p class="has-contrast-2-color">—</p>' ),
				self::text( '<p class="has-small-font-size">by</p>' ),
				self::block( 'core/post-author-name' ),
				self::block( 'core/post-terms' ),
			)
		);

		$this->assertTrue( PostMetaBlocks::is_meta_only( $line, self::HIDDEN ) );
		$this->assertTrue( PostMetaBlocks::is_meta_only( self::block( 'core/group', array( $line ) ), self::HIDDEN ), 'The wrapper group goes too.' );
	}

	public function test_hides_the_twenty_twenty_five_written_by_line(): void {
		$line = self::block(
			'core/group',
			array(
				self::text( '<p>Written by </p>' ),
				self::block( 'core/post-author-name' ),
				self::text( '<p>in</p>' ),
				self::block( 'core/post-terms' ),
			)
		);

		$this->assertTrue( PostMetaBlocks::is_meta_only( $line, self::HIDDEN ) );
	}

	public function test_hides_the_twenty_twenty_three_meta_columns(): void {
		$columns = self::block(
			'core/group',
			array(
				self::block( 'core/separator' ),
				self::block(
					'core/columns',
					array(
						self::block( 'core/column', array( self::block( 'core/group', array( self::text( '<p>Posted</p>' ), self::block( 'core/post-date' ) ) ) ) ),
						self::block( 'core/column', array( self::block( 'core/group', array( self::text( '<p>by</p>' ), self::block( 'core/post-author-name' ) ) ) ) ),
					)
				),
			)
		);

		$this->assertTrue( PostMetaBlocks::is_meta_only( $columns, self::HIDDEN ) );
	}

	public function test_keeps_groups_with_real_content(): void {
		$this->assertFalse( PostMetaBlocks::is_meta_only( self::block( 'core/group', array( self::block( 'core/post-title' ), self::block( 'core/post-date' ) ) ), self::HIDDEN ) );
		$this->assertFalse( PostMetaBlocks::is_meta_only( self::block( 'core/group', array( self::text( '<p>Prices may change before you check out.</p>' ), self::block( 'core/post-date' ) ) ), self::HIDDEN ) );
		$this->assertFalse( PostMetaBlocks::is_meta_only( self::block( 'core/group', array( self::text( '<p><a href="/shop">Shop</a></p>' ), self::block( 'core/post-date' ) ) ), self::HIDDEN ) );
	}

	public function test_keeps_groups_without_meta(): void {
		$this->assertFalse( PostMetaBlocks::is_meta_only( self::block( 'core/group', array( self::text( '<p>by</p>' ) ) ), self::HIDDEN ) );
		$this->assertFalse( PostMetaBlocks::is_meta_only( self::block( 'core/group' ), self::HIDDEN ) );
		$this->assertFalse( PostMetaBlocks::is_meta_only( self::block( 'core/post-title' ), self::HIDDEN ) );
	}
}
