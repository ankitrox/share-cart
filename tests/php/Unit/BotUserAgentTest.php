<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Frontend\SharedCartPage;
use PHPUnit\Framework\TestCase;

class BotUserAgentTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	/**
	 * User agents that are not counted as views.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function bots(): array {
		return array(
			'Googlebot'      => array( 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' ),
			'Slack'          => array( 'Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)' ),
			'WhatsApp'       => array( 'WhatsApp/2.23.20.0' ),
			'ChatGPT'        => array( 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot' ),
			'Claude'         => array( 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-User/1.0; +Claude-User@anthropic.com)' ),
			'Perplexity'     => array( 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user)' ),
			'Meta AI'        => array( 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)' ),
			'MistralAI-User' => array( 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; MistralAI-User/1.0; +https://docs.mistral.ai/robots)' ),
		);
	}

	/**
	 * @dataProvider bots
	 *
	 * @param string $agent User agent.
	 */
	public function test_bots_and_assistants_are_recognised( string $agent ): void {
		$this->assertTrue( SharedCartPage::is_bot( $agent ) );
	}

	public function test_browsers_are_people(): void {
		$this->assertFalse( SharedCartPage::is_bot( 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15' ) );
		$this->assertFalse( SharedCartPage::is_bot( 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148' ) );
	}

	public function test_the_pattern_is_filterable(): void {
		add_filter(
			'wcssc_bot_user_agents',
			static function ( $pattern ) {
				return $pattern . '|my~monitor';
			}
		);

		$this->assertTrue( SharedCartPage::is_bot( 'My~Monitor/2.0' ), 'Delimiters in the pattern are escaped.' );
	}
}
