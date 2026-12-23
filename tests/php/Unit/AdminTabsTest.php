<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\AdminTabs;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use Ankit\WCSSC\Tests\Doubles\InMemorySeenStore;
use PHPUnit\Framework\TestCase;

class AdminTabsTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		$GLOBALS['wcssc_test_caps']    = array( 'manage_woocommerce' );
		$GLOBALS['wcssc_test_user_id'] = 1;
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		$GLOBALS['wcssc_test_caps']    = array();
		$GLOBALS['wcssc_test_user_id'] = 0;
	}

	private function tabs( SeenTracker $seen ): AdminTabs {
		$tabs = new AdminTabs( $seen );
		$tabs->add( 'overview', array( 'label' => 'Overview', 'render' => '__return_false' ) );
		$tabs->add(
			'pro',
			array(
				'label'          => 'Pro',
				'render'         => '__return_false',
				'new_until_seen' => 'pro-tab',
			)
		);

		return $tabs;
	}

	private function nav( AdminTabs $tabs, string $active ): string {
		ob_start();
		$tabs->render_nav( $active );

		return (string) ob_get_clean();
	}

	public function test_new_dot_until_each_user_opens_the_tab(): void {
		$seen = new SeenTracker( new InMemorySeenStore(), new FixedClock() );
		$tabs = $this->tabs( $seen );

		$this->assertSame( 1, substr_count( $this->nav( $tabs, 'overview' ), 'wcssc-new-badge' ), 'Only the Pro tab has the dot.' );

		// User 1 opens the Pro tab: marked before the tab bar, so no dot on that page.
		$tabs->mark_visited( 'pro' );
		$this->assertStringNotContainsString( 'wcssc-new-badge', $this->nav( $tabs, 'pro' ) );
		$this->assertStringNotContainsString( 'wcssc-new-badge', $this->nav( $tabs, 'overview' ) );

		// User 2 has not opened it yet.
		$GLOBALS['wcssc_test_user_id'] = 2;
		$this->assertStringContainsString( 'wcssc-new-badge', $this->nav( $tabs, 'overview' ) );
	}

	public function test_opening_another_tab_keeps_the_dot(): void {
		$tabs = $this->tabs( new SeenTracker( new InMemorySeenStore(), new FixedClock() ) );
		$tabs->mark_visited( 'overview' );

		$this->assertStringContainsString( 'wcssc-new-badge', $this->nav( $tabs, 'overview' ) );
	}

	public function test_without_a_tracker_no_tab_is_new(): void {
		$tabs = new AdminTabs();
		$tabs->add(
			'pro',
			array(
				'label'          => 'Pro',
				'render'         => '__return_false',
				'new_until_seen' => 'pro-tab',
			)
		);
		$tabs->mark_visited( 'pro' );

		$this->assertStringNotContainsString( 'wcssc-new-badge', $this->nav( $tabs, 'overview' ) );
	}
}
