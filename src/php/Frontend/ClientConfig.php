<?php
/**
 * Configuration passed to the front-end scripts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Application\EmailFields;
use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\Channel;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * One payload for every entry point (classic mounts, Cart/Checkout blocks).
 */
final class ClientConfig {

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Channels.
	 *
	 * @var ChannelRegistry
	 */
	private $channels;

	/**
	 * Captcha.
	 *
	 * @var CaptchaVerifier
	 */
	private $captcha;

	/**
	 * Extra Email form fields.
	 *
	 * @var EmailFields|null
	 */
	private $email_fields;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepository $settings Settings.
	 * @param ChannelRegistry    $channels Channels.
	 * @param CaptchaVerifier    $captcha  Captcha.
	 * @param EmailFields|null   $email_fields Extra Email form fields.
	 */
	public function __construct( SettingsRepository $settings, ChannelRegistry $channels, CaptchaVerifier $captcha, ?EmailFields $email_fields = null ) {
		$this->settings     = $settings;
		$this->channels     = $channels;
		$this->captcha      = $captcha;
		$this->email_fields = $email_fields;
	}

	/**
	 * The payload.
	 *
	 * The REST nonce is only sent to logged-in users. Guests do not need it, and a
	 * nonce baked into a cached page would expire and make every request fail.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$logged_in = is_user_logged_in();

		$config = array(
			'version'     => WCSSC_VERSION,
			'restUrl'     => esc_url_raw( rest_url( 'wcssc/v2/' ) ),
			'nonce'       => $logged_in ? wp_create_nonce( 'wp_rest' ) : '',
			'isLoggedIn'  => $logged_in,
			'buttonText'  => $this->settings->button_text(),
			/* translators: %s: site name. */
			'shareText'   => sprintf( __( 'Check out my cart on %s', 'wcssc' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'channels'    => array_map(
				static function ( Channel $channel ) {
					return $channel->to_client_config();
				},
				$this->channels->enabled( $this->settings, $logged_in )
			),
			'captcha'     => array(
				'provider' => $this->captcha->is_enabled() ? $this->captcha->provider() : 'none',
				'siteKey'  => $this->captcha->site_key(),
			),
			'labels'      => array(
				'cartName' => $this->settings->save_cart_name_label(),
			),
			'urls'        => array(
				'savedCarts' => $logged_in ? wc_get_account_endpoint_url( 'saved-carts' ) : '',
			),
			'emailFields' => $this->email_fields ? $this->email_fields->to_client_config() : array(),
		);

		/**
		 * Filters the front-end configuration.
		 *
		 * @since 3.0.0
		 *
		 * @param array $config Configuration.
		 */
		return apply_filters( 'wcssc_client_config', $config );
	}
}
