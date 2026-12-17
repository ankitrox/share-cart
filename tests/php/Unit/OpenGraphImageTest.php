<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\OpenGraphImage;
use PHPUnit\Framework\TestCase;

class OpenGraphImageTest extends TestCase {

	public function test_minimum_is_1200_by_630(): void {
		$this->assertSame( 1200, OpenGraphImage::MIN_WIDTH );
		$this->assertSame( 630, OpenGraphImage::MIN_HEIGHT );
	}

	public function test_accepts_the_minimum_and_larger(): void {
		$this->assertTrue( OpenGraphImage::is_large_enough( 1200, 630 ) );
		$this->assertTrue( OpenGraphImage::is_large_enough( 4000, 3000 ) );
	}

	public function test_rejects_smaller_in_either_direction(): void {
		$this->assertFalse( OpenGraphImage::is_large_enough( 1199, 630 ) );
		$this->assertFalse( OpenGraphImage::is_large_enough( 1200, 629 ) );
		$this->assertFalse( OpenGraphImage::is_large_enough( 0, 0 ) );
	}
}
