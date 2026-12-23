<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Prompts\PromptRegistry;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use PHPUnit\Framework\TestCase;

class PromptRegistryTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	public function test_add_ons_add_and_remove_prompts_with_the_filter(): void {
		$registry = new PromptRegistry();
		$registry->add( new Prompt( 'core', 'notice', 'notice' ) );
		$registry->add( new Prompt( 'removed', 'notice', 'notice' ) );

		add_filter(
			'wcssc_prompts',
			static function ( array $prompts ): array {
				unset( $prompts['removed'] );
				$prompts['from-array'] = array(
					'id'        => 'from-array',
					'placement' => 'overview',
					'view'      => 'card',
					'dismiss'   => 60,
				);
				$prompts['broken']     = array( 'id' => 'Bad Id' );
				$prompts['junk']       = 'nope';
				return $prompts;
			}
		);

		$this->assertSame( array( 'core', 'from-array' ), array_keys( $registry->all() ) );
		$this->assertSame( 'overview', $registry->get( 'from-array' )->placement() );
		$this->assertNull( $registry->get( 'removed' ) );
	}

	public function test_policies_come_from_the_prompt(): void {
		$registry = new PromptRegistry();
		$registry->add( new Prompt( 'card', 'overview', 'card', array(), array(), DismissPolicy::for_days( 60, 3 ) ) );
		$registry->add( new Prompt( 'line', 'channels', 'line' ) );

		$this->assertSame( 60 * DismissPolicy::DAY, $registry->for_prompt( 'card' )->ttl() );
		$this->assertSame( 3, $registry->for_prompt( 'card' )->forever_after() );
		$this->assertSame( PromptRegistry::DEFAULT_DAYS * DismissPolicy::DAY, $registry->for_prompt( 'line' )->ttl() );
		$this->assertSame( PromptRegistry::DEFAULT_DAYS * DismissPolicy::DAY, $registry->for_prompt( 'unknown' )->ttl() );
	}
}
