<?php
/**
 * Registry of share channels.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Channels;

use Ankit\WCSSC\Contracts\Channel;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Adding a channel is one add() call: the admin checkbox and the front-end button
 * are generated from the registry. Third parties use the wcssc_register_channels action.
 */
final class ChannelRegistry {

	/**
	 * Channels keyed by id, in display order.
	 *
	 * @var array<string, Channel>
	 */
	private $channels = array();

	/**
	 * Whether defaults were loaded.
	 *
	 * @var bool
	 */
	private $loaded = false;

	/**
	 * Adds or replaces a channel.
	 *
	 * @param Channel $channel Channel.
	 */
	public function add( Channel $channel ): void {
		$this->channels[ $channel->id() ] = $channel;
	}

	/**
	 * Removes a channel.
	 *
	 * @param string $id Channel id.
	 */
	public function remove( string $id ): void {
		unset( $this->channels[ $id ] );
	}

	/**
	 * A channel by id.
	 *
	 * @param string $id Channel id.
	 */
	public function get( string $id ): ?Channel {
		$this->load();

		return $this->channels[ $id ] ?? null;
	}

	/**
	 * All channels.
	 *
	 * @return Channel[]
	 */
	public function all(): array {
		$this->load();

		return array_values( $this->channels );
	}

	/**
	 * Channels enabled in the settings and available to the current visitor.
	 *
	 * @param SettingsRepository $settings  Settings.
	 * @param bool               $logged_in Whether the visitor is logged in.
	 * @return Channel[]
	 */
	public function enabled( SettingsRepository $settings, bool $logged_in ): array {
		return array_values(
			array_filter(
				$this->all(),
				static function ( Channel $channel ) use ( $settings, $logged_in ) {
					if ( $channel->requires_login() && ! $logged_in ) {
						return false;
					}

					return $settings->flag( $channel->option_name(), $channel->enabled_by_default() );
				}
			)
		);
	}

	/**
	 * Registers the built-in channels, then lets others add theirs.
	 * Option names of the 2.x channels are unchanged.
	 */
	private function load(): void {
		if ( $this->loaded ) {
			return;
		}

		$this->loaded = true;
		$defaults     = array(
			new UrlChannel( 'facebook', __( 'Facebook', 'wcssc' ), 'wcssc_sm_fb', 'https://www.facebook.com/sharer/sharer.php?u={url}', true ),
			new UrlChannel( 'x', __( 'X (Twitter)', 'wcssc' ), 'wcssc_sm_tw', 'https://x.com/intent/post?url={url}&text={text}', true ),
			new UrlChannel( 'whatsapp', __( 'WhatsApp', 'wcssc' ), 'wcssc_sm_wp', 'https://wa.me/?text={text}%20{url}', true ),
			new UrlChannel( 'telegram', __( 'Telegram', 'wcssc' ), 'wcssc_sm_telegram', 'https://t.me/share/url?url={url}&text={text}', false ),
			new UrlChannel( 'linkedin', __( 'LinkedIn', 'wcssc' ), 'wcssc_sm_linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url={url}', false ),
			new ActionChannel( 'email', __( 'Email', 'wcssc' ), 'wcssc_sm_mail', true ),
			new ActionChannel( 'copy', __( 'Copy link', 'wcssc' ), 'wcssc_sm_clipboard', true ),
			new ActionChannel( 'native', __( 'More options (device share sheet)', 'wcssc' ), 'wcssc_sm_native', true ),
			new ActionChannel( 'save', __( 'Save cart (logged-in customers)', 'wcssc' ), 'wcssc_sm_save', true, true ),
		);

		foreach ( $defaults as $channel ) {
			$this->add( $channel );
		}

		/**
		 * Register additional share channels.
		 *
		 * @since 3.0.0
		 *
		 * @param ChannelRegistry $registry Registry.
		 */
		do_action( 'wcssc_register_channels', $this );
	}
}
