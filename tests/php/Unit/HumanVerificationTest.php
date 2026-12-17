<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\HumanVerification;
use PHPUnit\Framework\TestCase;

class HumanVerificationTest extends TestCase {

	public function test_issued_tokens_verify(): void {
		$human = new HumanVerification();

		$this->assertTrue( $human->verify( $human->issue() ) );
	}

	public function test_tokens_expire(): void {
		$human = new HumanVerification();
		$token = $human->issue( 1000 );

		$this->assertTrue( $human->verify( $token, 1000 + HumanVerification::TTL ) );
		$this->assertFalse( $human->verify( $token, 1001 + HumanVerification::TTL ) );
	}

	public function test_tampered_tokens_fail(): void {
		$human                            = new HumanVerification();
		list( $time, $nonce, $signature ) = explode( '.', $human->issue() );

		$this->assertFalse( $human->verify( ( $time + 1 ) . '.' . $nonce . '.' . $signature ) );
		$this->assertFalse( $human->verify( 'garbage' ) );
		$this->assertFalse( $human->verify( '' ) );
	}
}
