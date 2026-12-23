<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use PHPUnit\Framework\TestCase;

class DismissPolicyTest extends TestCase {

	public function test_hides_for_a_number_of_days(): void {
		$policy = DismissPolicy::for_days( 30 );

		$this->assertSame( 30 * DismissPolicy::DAY, $policy->ttl() );
		$this->assertSame( 1000 + 30 * DismissPolicy::DAY, $policy->expires_at( 1000, 1 ) );
		$this->assertSame( 1000 + 30 * DismissPolicy::DAY, $policy->expires_at( 1000, 9 ) );
	}

	public function test_forever_never_expires(): void {
		$this->assertSame( 0, DismissPolicy::forever()->expires_at( 1000, 1 ) );
	}

	public function test_becomes_permanent_after_enough_closes(): void {
		$policy = DismissPolicy::for_days( 60, 3 );

		$this->assertSame( 1000 + 60 * DismissPolicy::DAY, $policy->expires_at( 1000, 2 ) );
		$this->assertSame( 0, $policy->expires_at( 1000, 3 ) );
		$this->assertSame( 0, $policy->expires_at( 1000, 4 ) );
	}

	public function test_days_are_at_least_one(): void {
		$this->assertSame( DismissPolicy::DAY, DismissPolicy::for_days( 0 )->ttl() );
		$this->assertSame( 0, DismissPolicy::for_days( 5, -2 )->forever_after() );
	}
}
