<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Prompts\Dismissals;
use Ankit\WCSSC\Application\Prompts\PromotionsGate;
use Ankit\WCSSC\Application\Prompts\PromptRegistry;
use Ankit\WCSSC\Application\Prompts\PromptSelector;
use Ankit\WCSSC\Domain\Prompts\Conditions\OnScreens;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Domain\Prompts\PromptContext;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemoryDismissalStore;
use PHPUnit\Framework\TestCase;

class PromptSelectorTest extends TestCase {

	const DAY = DismissPolicy::DAY;

	/**
	 * Registry.
	 *
	 * @var PromptRegistry
	 */
	private $registry;

	/**
	 * Dismissals.
	 *
	 * @var Dismissals
	 */
	private $dismissals;

	/**
	 * Clock.
	 *
	 * @var FixedClock
	 */
	private $clock;

	/**
	 * Selector.
	 *
	 * @var PromptSelector
	 */
	private $selector;

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();

		$this->clock      = new FixedClock( 1000 * self::DAY );
		$this->registry   = new PromptRegistry();
		$this->dismissals = new Dismissals( new InMemoryDismissalStore(), $this->clock );
		$this->selector   = new PromptSelector(
			$this->registry,
			$this->dismissals,
			new PromotionsGate(
				static function (): string {
					return 'manage_woocommerce';
				}
			)
		);
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	private function context( array $caps = array( 'manage_woocommerce' ), string $screen = 'plugins' ): PromptContext {
		return new PromptContext(
			$screen,
			1,
			$this->clock->now(),
			0,
			static function (): int {
				return 0;
			},
			static function ( string $cap ) use ( $caps ): bool {
				return in_array( $cap, $caps, true );
			}
		);
	}

	private function add( string $id, int $priority = 10, bool $promotional = false, array $conditions = array(), string $placement = 'notice' ): void {
		$this->registry->add( new Prompt( $id, $placement, 'notice', array(), $conditions, DismissPolicy::for_days( 30 ), $priority, $promotional ) );
	}

	private function ids( array $prompts ): array {
		return array_map(
			static function ( Prompt $prompt ): string {
				return $prompt->id();
			},
			$prompts
		);
	}

	public function test_highest_priority_first_then_registration_order(): void {
		$this->add( 'a', 10 );
		$this->add( 'b', 20 );
		$this->add( 'c', 10 );
		$this->add( 'd', 20 );

		$this->assertSame( array( 'b', 'd', 'a', 'c' ), $this->ids( $this->selector->select( 'notice', $this->context(), 10 ) ) );
		$this->assertSame( array( 'b' ), $this->ids( $this->selector->select( 'notice', $this->context() ) ) );
	}

	public function test_only_the_requested_placement(): void {
		$this->add( 'a' );
		$this->add( 'card', 10, false, array(), 'overview' );

		$this->assertSame( array( 'card' ), $this->ids( $this->selector->select( 'overview', $this->context() ) ) );
	}

	public function test_skips_dismissed_prompts_until_they_expire(): void {
		$this->add( 'a', 20 );
		$this->add( 'b', 10 );
		$this->dismissals->snooze( 1, 'a', 3 );

		$this->assertSame( array( 'b' ), $this->ids( $this->selector->select( 'notice', $this->context() ) ) );

		$this->clock->time += 3 * self::DAY;
		$this->assertSame( array( 'a' ), $this->ids( $this->selector->select( 'notice', $this->context() ) ) );
	}

	public function test_skips_prompts_whose_conditions_fail(): void {
		$this->add( 'a', 20, false, array( new OnScreens( array( 'dashboard' ) ) ) );
		$this->add( 'b', 10 );

		$this->assertSame( array( 'b' ), $this->ids( $this->selector->select( 'notice', $this->context() ) ) );
	}

	public function test_promotions_need_the_capability(): void {
		$this->add( 'promo', 10, true );
		$this->add( 'warning', 5 );

		$this->assertSame( array( 'warning' ), $this->ids( $this->selector->select( 'notice', $this->context( array() ), 5 ) ) );
	}

	public function test_promotions_can_be_turned_off(): void {
		$this->add( 'promo', 10, true );
		$this->add( 'warning', 5 );
		add_filter( 'wcssc_show_promotions', '__return_false' );

		$this->assertSame( array( 'warning' ), $this->ids( $this->selector->select( 'notice', $this->context(), 5 ) ) );
	}

	public function test_cooldown_after_any_close_only_holds_back_promotions(): void {
		$this->add( 'promo', 10, true );
		$this->add( 'warning', 5 );
		$this->dismissals->dismiss( 1, 'other-teaser', DismissPolicy::for_days( 1 ) );

		$this->assertSame( array( 'warning' ), $this->ids( $this->selector->select( 'notice', $this->context(), 5 ) ) );

		$this->clock->time += PromptSelector::COOLDOWN_DAYS * self::DAY;
		$this->assertSame( array( 'promo', 'warning' ), $this->ids( $this->selector->select( 'notice', $this->context(), 5 ) ) );
	}
}
