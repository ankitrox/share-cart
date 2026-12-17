<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Admin\OpenGraphImageField;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use PHPUnit\Framework\TestCase;

class OpenGraphImageFieldTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_options']     = array();
		$GLOBALS['wcssc_test_filters']     = array();
		$GLOBALS['wcssc_test_attachments'] = array(
			10 => array(
				'width'  => 1200,
				'height' => 630,
			),
			11 => array(
				'width'  => 3000,
				'height' => 2000,
			),
			12 => array(
				'width'  => 800,
				'height' => 600,
			),
			13 => array(
				'width'  => 1200,
				'height' => 629,
			),
		);
		\WC_Admin_Settings::$errors        = array();
	}

	public function test_accepts_images_of_at_least_1200_by_630(): void {
		$field = new OpenGraphImageField();

		$this->assertNull( $field->validate( 10 ) );
		$this->assertNull( $field->validate( 11 ) );
		$this->assertSame( '11', $field->sanitize( '11' ) );
		$this->assertSame( array(), \WC_Admin_Settings::$errors );
	}

	public function test_rejects_smaller_images_with_their_size(): void {
		$field = new OpenGraphImageField();

		$this->assertStringContainsString( '800 × 600', (string) $field->validate( 12 ) );
		$this->assertStringContainsString( '1200 × 630', (string) $field->validate( 12 ) );
		$this->assertNotNull( $field->validate( 13 ) );
	}

	public function test_rejects_attachments_that_are_not_images(): void {
		$this->assertNotNull( ( new OpenGraphImageField() )->validate( 99 ) );
	}

	public function test_saving_a_small_image_keeps_the_previous_one_and_shows_an_error(): void {
		$GLOBALS['wcssc_test_options']['wcssc_og_image_id'] = '11';

		$this->assertSame( '11', ( new OpenGraphImageField() )->sanitize( '12' ) );
		$this->assertCount( 1, \WC_Admin_Settings::$errors );
		$this->assertStringContainsString( '800 × 600', \WC_Admin_Settings::$errors[0] );
	}

	public function test_saving_a_small_image_without_previous_one_saves_none(): void {
		$this->assertSame( '', ( new OpenGraphImageField() )->sanitize( '12' ) );
	}

	public function test_empty_value_removes_the_image(): void {
		$GLOBALS['wcssc_test_options']['wcssc_og_image_id'] = '11';

		$this->assertSame( '', ( new OpenGraphImageField() )->sanitize( '' ) );
		$this->assertSame( array(), \WC_Admin_Settings::$errors );
	}

	public function test_settings_repository_reads_the_image_id(): void {
		$settings = new SettingsRepository();
		$this->assertSame( 0, $settings->open_graph_image_id() );

		$GLOBALS['wcssc_test_options']['wcssc_og_image_id'] = '42';
		$this->assertSame( 42, $settings->open_graph_image_id() );

		$GLOBALS['wcssc_test_options']['wcssc_og_image_id'] = '';
		$this->assertSame( 0, $settings->open_graph_image_id() );
	}
}
