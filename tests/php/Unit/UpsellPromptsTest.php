<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\Prompts\PromptContextFactory;
use Ankit\WCSSC\Admin\Prompts\PromptView;
use Ankit\WCSSC\Admin\Promotions\UpsellPrompts;
use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Application\Prompts\CampaignUrl;
use Ankit\WCSSC\Application\Prompts\PromotionsGate;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Tests\Doubles\FixedClock;
use PHPUnit\Framework\TestCase;

class UpsellPromptsTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		$GLOBALS['wcssc_test_caps']    = array( 'manage_woocommerce' );
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
		$GLOBALS['wcssc_test_caps']    = array();
	}

	private function upsell(): UpsellPrompts {
		$stats = ( new \ReflectionClass( StatsService::class ) )->newInstanceWithoutConstructor();

		return new UpsellPrompts(
			new CampaignUrl(),
			new PromotionsGate(
				static function (): string {
					return 'manage_woocommerce';
				}
			),
			new PromptContextFactory( $stats, new FixedClock() ),
			new PromptView(
				static function (): string {
					return '#';
				}
			)
		);
	}

	public function test_every_prompt_is_promotional_and_placed(): void {
		$placements = array();
		foreach ( $this->upsell()->prompts() as $prompt ) {
			$this->assertInstanceOf( Prompt::class, $prompt );
			$this->assertTrue( $prompt->is_promotional(), $prompt->id() . ' must be promotional.' );
			$placements[ $prompt->id() ] = $prompt->placement();
		}

		$this->assertSame(
			array(
				'milestone-first-order' => 'notice',
				'milestone-50-shares'   => 'notice',
				'milestone-30-days'     => 'notice',
				'overview-results'      => 'overview',
				'email-templates'       => 'email-settings',
				'qr-code'               => 'share-channels',
				'cart-builder'          => 'carts-list',
			),
			$placements
		);
	}

	public function test_links_go_to_the_site_with_utm_tags(): void {
		foreach ( $this->upsell()->prompts() as $prompt ) {
			foreach ( $prompt->data()['actions'] ?? array() as $action ) {
				if ( isset( $action['url'] ) ) {
					$this->assertStringStartsWith( CampaignUrl::SITE . '/', $action['url'] );
					$this->assertStringContainsString( 'utm_medium=' . $prompt->id(), $action['url'] );
				}
			}
		}
	}

	public function test_tab_goes_before_settings_and_yields_to_an_existing_one(): void {
		$upsell = $this->upsell();
		$tabs   = array(
			'overview' => array( 'label' => 'Overview' ),
			'carts'    => array( 'label' => 'Carts' ),
			'settings' => array( 'label' => 'Settings' ),
		);

		$this->assertSame( array( 'overview', 'carts', 'pro', 'settings' ), array_keys( $upsell->add_tab( $tabs ) ) );
		$this->assertSame( 'pro-tab', $upsell->add_tab( $tabs )['pro']['new_until_seen'], 'New for each user until they open it.' );

		$tabs['pro'] = array( 'label' => 'Real Pro' );
		$this->assertSame( 'Real Pro', $upsell->add_tab( $tabs )['pro']['label'] );
	}

	public function test_plugins_screen_links(): void {
		$upsell = $this->upsell();
		$links  = $upsell->action_links( array( '<a>Settings</a>', '<a>Deactivate</a>' ) );

		$this->assertCount( 3, $links );
		$this->assertStringContainsString( 'Get Pro', array_values( $links )[1] );
		$this->assertStringContainsString( 'utm_medium=plugins-action', array_values( $links )[1] );

		$this->assertCount( 1, $upsell->row_meta( array(), plugin_basename( WCSSC_BASE_FILE ) ) );
		$this->assertSame( array(), $upsell->row_meta( array(), 'other/other.php' ) );
	}

	public function test_nothing_when_promotions_are_off_or_user_cannot_manage(): void {
		$upsell = $this->upsell();

		$GLOBALS['wcssc_test_caps'] = array();
		$this->assertCount( 1, $upsell->action_links( array( 'settings' ) ) );

		$GLOBALS['wcssc_test_caps'] = array( 'manage_woocommerce' );
		add_filter( 'wcssc_show_promotions', '__return_false' );
		$this->assertCount( 1, $upsell->action_links( array( 'settings' ) ) );
		$this->assertSame( array(), $upsell->row_meta( array(), plugin_basename( WCSSC_BASE_FILE ) ) );
		$this->assertSame( array( 'settings' ), array_keys( $upsell->add_tab( array( 'settings' => array( 'label' => 'Settings' ) ) ) ) );
	}
}
