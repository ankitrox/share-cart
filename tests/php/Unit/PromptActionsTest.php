<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Prompts\Dismissals;
use Ankit\WCSSC\Application\Prompts\PromptActions;
use Ankit\WCSSC\Application\Prompts\PromptRegistry;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemoryDismissalStore;
use PHPUnit\Framework\TestCase;

class PromptActionsTest extends TestCase {

	const NOW = 1000000;

	/**
	 * Dismissals.
	 *
	 * @var Dismissals
	 */
	private $dismissals;

	/**
	 * Actions.
	 *
	 * @var PromptActions
	 */
	private $actions;

	protected function setUp(): void {
		$this->dismissals = new Dismissals( new InMemoryDismissalStore(), new FixedClock( self::NOW ) );
		$registry = new PromptRegistry();
		$registry->add( new Prompt( 'teaser', 'email-settings', 'card', array(), array(), DismissPolicy::for_days( 90 ) ) );
		$this->actions = new PromptActions( $this->dismissals, $registry );
	}

	public function test_close_uses_the_prompts_policy(): void {
		$this->assertSame( self::NOW + 90 * DismissPolicy::DAY, $this->actions->run( 1, 'teaser', 'close' )->expires_at() );
		$this->assertSame( self::NOW + 30 * DismissPolicy::DAY, $this->actions->run( 1, 'other', 'close' )->expires_at() );
	}

	public function test_snooze_and_forever(): void {
		$this->assertSame( self::NOW + 7 * DismissPolicy::DAY, $this->actions->run( 1, 'notice', 'snooze', 7 )->expires_at() );
		$this->assertTrue( $this->actions->run( 1, 'notice', 'forever' )->is_permanent() );
	}

	public function test_undo_shows_the_prompt_again(): void {
		$this->actions->run( 1, 'notice', 'snooze', 7 );

		$this->assertNull( $this->actions->run( 1, 'notice', 'undo' ) );
		$this->assertFalse( $this->dismissals->is_hidden( 1, 'notice' ) );
	}

	public function test_validates_requests(): void {
		$this->assertTrue( $this->actions->is_valid( 'notice', 'snooze', 30 ) );
		$this->assertFalse( $this->actions->is_valid( 'notice', 'snooze', 0 ) );
		$this->assertFalse( $this->actions->is_valid( 'notice', 'snooze', PromptActions::MAX_SNOOZE_DAYS + 1 ) );
		$this->assertFalse( $this->actions->is_valid( 'notice', 'delete' ) );
		$this->assertFalse( $this->actions->is_valid( 'Bad Id', 'close' ) );

		$this->assertNull( $this->actions->run( 1, 'notice', 'delete' ) );
		$this->assertNull( $this->actions->run( 0, 'notice', 'close' ) );
		$this->assertFalse( $this->dismissals->is_hidden( 1, 'notice' ) );
	}
}
