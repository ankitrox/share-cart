<?php
namespace Ankit\WCSSC\Tests\Unit;

use Ankit\WCSSC\Channels\ActionChannel;
use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use PHPUnit\Framework\TestCase;

class ChannelRegistryTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wcssc_test_options'] = array();
		$GLOBALS['wcssc_test_filters'] = array();
	}

	private function ids( array $channels ): array {
		return array_map(
			static function ( $channel ) {
				return $channel->id();
			},
			$channels
		);
	}

	public function test_2x_option_names_are_kept(): void {
		$registry = new ChannelRegistry();

		$this->assertSame( 'wcssc_sm_fb', $registry->get( 'facebook' )->option_name() );
		$this->assertSame( 'wcssc_sm_tw', $registry->get( 'x' )->option_name() );
		$this->assertSame( 'wcssc_sm_wp', $registry->get( 'whatsapp' )->option_name() );
		$this->assertSame( 'wcssc_sm_mail', $registry->get( 'email' )->option_name() );
		$this->assertSame( 'wcssc_sm_clipboard', $registry->get( 'copy' )->option_name() );
		$this->assertSame( 'wcssc_sm_save', $registry->get( 'save' )->option_name() );
	}

	public function test_saved_options_win_over_defaults(): void {
		$GLOBALS['wcssc_test_options'] = array(
			'wcssc_sm_fb'       => 'no',
			'wcssc_sm_telegram' => 'yes',
		);

		$ids = $this->ids( ( new ChannelRegistry() )->enabled( new SettingsRepository(), true ) );

		$this->assertNotContains( 'facebook', $ids );
		$this->assertContains( 'telegram', $ids );
		$this->assertContains( 'x', $ids, 'Unsaved options use the channel default.' );
	}

	public function test_login_only_channels_are_hidden_from_guests(): void {
		$settings = new SettingsRepository();
		$registry = new ChannelRegistry();

		$this->assertContains( 'save', $this->ids( $registry->enabled( $settings, true ) ) );
		$this->assertNotContains( 'save', $this->ids( $registry->enabled( $settings, false ) ) );
	}

	public function test_third_parties_can_register_channels(): void {
		add_action(
			'wcssc_register_channels',
			static function ( ChannelRegistry $registry ) {
				$registry->add( new ActionChannel( 'sms', 'SMS', 'my_sms_option', true ) );
			}
		);

		$this->assertNotNull( ( new ChannelRegistry() )->get( 'sms' ) );
	}
}
