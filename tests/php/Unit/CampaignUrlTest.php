<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Application\Prompts\CampaignUrl;
use PHPUnit\Framework\TestCase;

class CampaignUrlTest extends TestCase {

	protected function tearDown(): void {
		$GLOBALS['wcssc_test_filters'] = array();
	}

	public function test_adds_utm_tags(): void {
		$this->assertSame(
			'https://sharecart.ankitgade.in/pricing.html?utm_source=wp-admin&utm_medium=overview-card&utm_campaign=free-plugin',
			( new CampaignUrl() )->url( '/pricing.html', 'overview-card' )
		);
	}

	public function test_keeps_query_and_fragment(): void {
		$this->assertSame(
			'https://example.test/features/qr/?x=1&utm_source=wp-admin&utm_medium=channels&utm_campaign=free-plugin&utm_content=learn-more#top',
			( new CampaignUrl( 'https://example.test/' ) )->url( 'features/qr/?x=1#top', 'channels', 'learn-more' )
		);
	}

	public function test_is_filterable(): void {
		add_filter(
			'wcssc_campaign_url',
			static function ( string $url, string $path ): string {
				return 'https://partner.test' . $path;
			}
		);

		$this->assertSame( 'https://partner.test/pricing.html', ( new CampaignUrl() )->url( 'pricing', 'x' ) );
	}

	public function test_page_paths_get_html_because_the_site_has_no_clean_urls(): void {
		$urls = new CampaignUrl( 'https://example.test' );

		$this->assertStringStartsWith( 'https://example.test/pricing.html?', $urls->url( '/pricing', 'm' ) );
		$this->assertStringStartsWith( 'https://example.test/pricing.html?', $urls->url( '/pricing.html', 'm' ) );
		$this->assertStringStartsWith( 'https://example.test/?', $urls->url( '/', 'm' ) );
		$this->assertStringStartsWith( 'https://example.test/features/qr/?', $urls->url( '/features/qr/', 'm' ) );
		$this->assertStringStartsWith( 'https://example.test/legal/terms.html?a=1&', $urls->url( '/legal/terms?a=1', 'm' ) );
		$this->assertStringEndsWith( '#faq', $urls->url( '/pricing#faq', 'm' ) );
		$this->assertStringContainsString( '/pricing.html?', $urls->url( '/pricing#faq', 'm' ) );
	}
}
