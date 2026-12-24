<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\Feedback\ReviewPrompt;
use PHPUnit\Framework\TestCase;

class ReviewPromptTest extends TestCase {

	public function test_prompt_is_a_dismissible_notice_that_is_not_promotional(): void {
		$prompt = ( new ReviewPrompt() )->prompt();

		$this->assertSame( ReviewPrompt::ID, $prompt->id() );
		$this->assertSame( 'notice', $prompt->placement() );
		$this->assertTrue( $prompt->is_dismissible() );
		$this->assertFalse( $prompt->is_promotional(), 'It does not promote Pro, so it shows to Pro users too.' );
		$this->assertGreaterThan( 30, $prompt->priority(), 'Before the milestone notices.' );
	}

	public function test_review_link_goes_to_wordpress_org(): void {
		$urls = array_column( ( new ReviewPrompt() )->prompt()->data()['actions'], 'url' );

		$this->assertSame( array( ReviewPrompt::REVIEW_URL ), $urls );
		$this->assertStringStartsWith( 'https://wordpress.org/support/plugin/woo-save-and-share-cart/reviews/', ReviewPrompt::REVIEW_URL );
	}

	public function test_add_prompt_keeps_others(): void {
		$prompts = ( new ReviewPrompt() )->add_prompt( array( 'other' => 'x' ) );

		$this->assertSame( array( 'other', ReviewPrompt::ID ), array_keys( $prompts ) );
	}

	public function test_row_meta_only_for_this_plugin(): void {
		$review = new ReviewPrompt();

		$this->assertCount( 1, $review->row_meta( array(), plugin_basename( WCSSC_BASE_FILE ) ) );
		$this->assertStringContainsString( 'Rate the plugin', $review->row_meta( array(), plugin_basename( WCSSC_BASE_FILE ) )[0] );
		$this->assertSame( array(), $review->row_meta( array(), 'other/other.php' ) );
	}
}
