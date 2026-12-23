<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\Prompts\PromptView;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use PHPUnit\Framework\TestCase;

class PromptViewTest extends TestCase {

	private function view(): PromptView {
		return new PromptView(
			static function ( string $id, string $action, int $days ): string {
				return "dismiss:$id:$action:$days";
			}
		);
	}

	public function test_prepares_text_and_close_button(): void {
		$prompt = new Prompt(
			'teaser',
			'email-settings',
			'card',
			array(
				'title'       => 'Send designed emails',
				'text'        => 'With <strong>photos</strong><script>x</script>',
				'chip'        => 'PRO',
				'confirm'     => true,
				'close_label' => 'Hide for 90 days',
				'after'       => '.wp-heading-inline',
			),
			array(),
			DismissPolicy::for_days( 90 )
		);

		$vars = $this->view()->prepare( $prompt );

		$this->assertSame( 'teaser', $vars['id'] );
		$this->assertSame( 'With <strong>photos</strong>x', $vars['text'] );
		$this->assertSame( 'PRO', $vars['chip'] );
		$this->assertTrue( $vars['confirm'] );
		$this->assertSame( '.wp-heading-inline', $vars['after'] );
		$this->assertSame(
			array(
				'url'   => 'dismiss:teaser:close:0',
				'label' => 'Hide for 90 days',
			),
			$vars['close']
		);
	}

	public function test_prompts_without_a_policy_have_no_close_button(): void {
		$vars = $this->view()->prepare( new Prompt( 'line', 'share-channels', 'line' ) );

		$this->assertNull( $vars['close'] );
		$this->assertSame( '', $vars['title'] );
		$this->assertFalse( $vars['confirm'] );
	}

	public function test_prepares_actions(): void {
		$prompt = new Prompt(
			'notice',
			'notice',
			'notice',
			array(
				'actions' => array(
					array(
						'label' => 'See what Pro adds',
						'url'   => 'https://sharecart.ankitgade.in/pricing.html',
						'style' => 'primary',
					),
					array(
						'label' => 'Settings',
						'url'   => 'https://shop.test/wp-admin/x',
					),
					array(
						'label'  => 'Remind me in 30 days',
						'action' => 'snooze',
						'days'   => 30,
						'style'  => 'secondary',
					),
					array(
						'label'  => 'Don’t show again',
						'action' => 'forever',
						'style'  => 'muted',
					),
					array( 'label' => 'No url' ),
					array( 'url' => 'https://x.test' ),
					array(
						'label'  => 'Bad snooze',
						'action' => 'snooze',
					),
					'junk',
				),
			),
			array(),
			DismissPolicy::for_days( 30 )
		);

		$actions = $this->view()->prepare( $prompt )['actions'];

		$this->assertCount( 4, $actions );
		$this->assertSame( 'primary', $actions[0]['style'] );
		$this->assertTrue( $actions[0]['external'] );
		$this->assertSame( 'link', $actions[1]['style'], 'Unknown styles fall back to link.' );
		$this->assertFalse( $actions[1]['external'] );
		$this->assertSame( 'dismiss:notice:snooze:30', $actions[2]['url'] );
		$this->assertSame(
			array(
				'data-wcssc-prompt-action' => 'snooze',
				'data-wcssc-prompt-days'   => '30',
			),
			$actions[2]['attributes']
		);
		$this->assertSame( array( 'data-wcssc-prompt-action' => 'forever' ), $actions[3]['attributes'] );
	}

	public function test_computes_closure_text_when_shown(): void {
		$prompt = new Prompt(
			'card',
			'overview',
			'card',
			array(
				'title' => static function (): string {
					return 'Shared carts brought you 18 orders';
				},
				'text'  => 'date',
			)
		);

		$vars = $this->view()->prepare( $prompt );

		$this->assertSame( 'Shared carts brought you 18 orders', $vars['title'] );
		$this->assertSame( 'date', $vars['text'], 'Only closures run, not function names.' );
	}
}
