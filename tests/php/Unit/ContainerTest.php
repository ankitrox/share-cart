<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Container;
use PHPUnit\Framework\TestCase;

class ContainerTest extends TestCase {

	public function test_builds_services_once(): void {
		$container = new Container();
		$calls     = 0;
		$container->set(
			'service',
			static function () use ( &$calls ) {
				++$calls;
				return new \stdClass();
			}
		);

		$this->assertSame( $container->get( 'service' ), $container->get( 'service' ) );
		$this->assertSame( 1, $calls );
	}

	public function test_factories_receive_the_container(): void {
		$container = new Container();
		$container->set( 'a', static fn() => 'A' );
		$container->set( 'b', static fn( Container $c ) => $c->get( 'a' ) . 'B' );

		$this->assertSame( 'AB', $container->get( 'b' ) );
	}

	public function test_unknown_service_throws(): void {
		$this->expectException( \InvalidArgumentException::class );
		( new Container() )->get( 'missing' );
	}
}
