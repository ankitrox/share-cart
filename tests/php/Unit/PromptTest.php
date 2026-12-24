<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Domain\AdminScreens;
use Ankit\WCSSC\Domain\Prompts\Conditions\AllOf;
use Ankit\WCSSC\Domain\Prompts\Conditions\AnyOf;
use Ankit\WCSSC\Domain\Prompts\Conditions\InstalledForDays;
use Ankit\WCSSC\Domain\Prompts\Conditions\MinEventCount;
use Ankit\WCSSC\Domain\Prompts\Conditions\OnScreens;
use Ankit\WCSSC\Domain\Prompts\Conditions\UserCan;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Domain\Prompts\PromptContext;
use PHPUnit\Framework\TestCase;

class PromptTest extends TestCase {

	const NOW = 100 * DismissPolicy::DAY;

	/**
	 * Calls to the event counter.
	 *
	 * @var array<int, array{0: string, 1: int}>
	 */
	private $counted = array();

	private function context( array $events = array(), array $caps = array(), string $screen = 'plugins', int $installed_at = 0 ): PromptContext {
		return new PromptContext(
			$screen,
			1,
			self::NOW,
			$installed_at,
			function ( string $type, int $days ) use ( $events ): int {
				$this->counted[] = array( $type, $days );
				return $events[ $type ] ?? 0;
			},
			static function ( string $cap ) use ( $caps ): bool {
				return in_array( $cap, $caps, true );
			}
		);
	}

	public function test_builds_from_an_array(): void {
		$prompt = Prompt::from_array(
			array(
				'id'          => 'email-teaser',
				'placement'   => 'email-settings',
				'view'        => 'card',
				'data'        => array( 'title' => 'Hi' ),
				'dismiss'     => 90,
				'priority'    => 5,
				'promotional' => true,
			)
		);

		$this->assertSame( 'email-teaser', $prompt->id() );
		$this->assertSame( 'email-settings', $prompt->placement() );
		$this->assertSame( array( 'title' => 'Hi' ), $prompt->data() );
		$this->assertSame( 90 * DismissPolicy::DAY, $prompt->dismiss_policy()->ttl() );
		$this->assertSame( 5, $prompt->priority() );
		$this->assertTrue( $prompt->is_promotional() );
	}

	public function test_dismiss_options(): void {
		$base = array(
			'id'        => 'p',
			'placement' => 'notice',
			'view'      => 'notice',
		);

		$this->assertSame( 0, Prompt::from_array( $base + array( 'dismiss' => 'forever' ) )->dismiss_policy()->ttl() );
		$this->assertFalse( Prompt::from_array( $base + array( 'dismiss' => false ) )->is_dismissible() );
		$this->assertFalse( Prompt::from_array( $base )->is_dismissible() );
		$this->assertFalse( Prompt::from_array( $base )->is_promotional() );
	}

	/**
	 * @dataProvider invalid_prompts
	 */
	public function test_rejects_invalid_prompts( array $args ): void {
		$this->expectException( \InvalidArgumentException::class );
		Prompt::from_array( $args );
	}

	public function invalid_prompts(): array {
		$ok = array(
			'id'        => 'p',
			'placement' => 'notice',
			'view'      => 'notice',
		);

		return array(
			'bad id'        => array( array( 'id' => 'Bad Id' ) + $ok ),
			'no placement'  => array( array( 'placement' => '' ) + $ok ),
			'unknown view'  => array( array( 'view' => 'modal' ) + $ok ),
			'bad condition' => array( array( 'conditions' => array( 'nope' ) ) + $ok ),
		);
	}

	public function test_all_conditions_must_pass_and_stops_at_the_first_failure(): void {
		$prompt = new Prompt(
			'p',
			'notice',
			'notice',
			array(),
			array( new OnScreens( array( 'dashboard' ) ), new MinEventCount( 'order', 1 ) )
		);

		$this->assertFalse( $prompt->passes( $this->context( array( 'order' => 5 ) ) ) );
		$this->assertSame( array(), $this->counted, 'Activity is not counted once a cheaper condition fails.' );
		$this->assertTrue( $prompt->passes( $this->context( array( 'order' => 5 ), array(), 'dashboard' ) ) );
	}

	public function test_min_event_count(): void {
		$condition = new MinEventCount( 'share', 50, 365 );

		$this->assertFalse( $condition->passes( $this->context( array( 'share' => 49 ) ) ) );
		$this->assertTrue( $condition->passes( $this->context( array( 'share' => 50 ) ) ) );
		$this->assertSame( array( 'share', 365 ), $this->counted[0] );
	}

	public function test_context_counts_each_question_once(): void {
		$context = $this->context( array( 'order' => 3 ) );
		$context->event_count( 'order', 30 );
		$context->event_count( 'order', 30 );
		$context->event_count( 'order', 7 );

		$this->assertCount( 2, $this->counted );
	}

	public function test_installed_for_days(): void {
		$condition = new InstalledForDays( 30 );

		$this->assertFalse( $condition->passes( $this->context() ), 'Unknown install time never passes.' );
		$this->assertFalse( $condition->passes( $this->context( array(), array(), 'plugins', self::NOW - 29 * DismissPolicy::DAY ) ) );
		$this->assertTrue( $condition->passes( $this->context( array(), array(), 'plugins', self::NOW - 30 * DismissPolicy::DAY ) ) );
	}

	public function test_user_can_and_screens(): void {
		$this->assertTrue( ( new UserCan( 'manage_woocommerce' ) )->passes( $this->context( array(), array( 'manage_woocommerce' ) ) ) );
		$this->assertFalse( ( new UserCan( 'manage_woocommerce' ) )->passes( $this->context() ) );
		$this->assertTrue( ( new OnScreens( array( 'plugins', 'dashboard' ) ) )->passes( $this->context() ) );
	}

	public function test_share_cart_page_matches_its_legacy_screen_id(): void {
		$page = $this->context( array(), array(), AdminScreens::PAGE );

		$this->assertTrue( ( new OnScreens( array( AdminScreens::PAGE ) ) )->passes( $page ) );
		$this->assertTrue( ( new OnScreens( array( AdminScreens::LEGACY_PAGE ) ) )->passes( $page ) );
		$this->assertFalse( ( new OnScreens( array( AdminScreens::LEGACY_PAGE ) ) )->passes( $this->context() ) );
	}

	public function test_admin_screens_normalize(): void {
		$this->assertSame( AdminScreens::PAGE, AdminScreens::normalize( 'woocommerce_page_wcssc' ) );
		$this->assertSame( 'plugins', AdminScreens::normalize( 'plugins' ) );
		$this->assertSame(
			array( 'toplevel_page_wcssc', 'edit-wcssc-cart' ),
			AdminScreens::normalize_all( array( 'woocommerce_page_wcssc', 'edit-wcssc-cart', 'toplevel_page_wcssc', array() ) )
		);
	}

	public function test_all_of_and_any_of(): void {
		$yes = new OnScreens( array( 'plugins' ) );
		$no  = new OnScreens( array( 'other' ) );
		$ctx = $this->context();

		$this->assertTrue( ( new AllOf() )->passes( $ctx ) );
		$this->assertTrue( ( new AllOf( $yes, $yes ) )->passes( $ctx ) );
		$this->assertFalse( ( new AllOf( $yes, $no ) )->passes( $ctx ) );
		$this->assertFalse( ( new AnyOf() )->passes( $ctx ) );
		$this->assertTrue( ( new AnyOf( $no, $yes ) )->passes( $ctx ) );
		$this->assertFalse( ( new AnyOf( $no, $no ) )->passes( $ctx ) );
	}
}
