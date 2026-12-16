<?php
/**
 * Captcha verified through the provider's siteverify API.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Captcha;

use Ankit\WCSSC\Contracts\CaptchaVerifier;

defined( 'ABSPATH' ) || exit;

/**
 * Google reCAPTCHA v2 and Cloudflare Turnstile share the same siteverify protocol.
 *
 * Without a secret key (every 2.x install) the widget is still shown, as in 2.x,
 * but the response can only be checked for presence. The admin is told to add
 * the secret key.
 */
final class RemoteVerifier implements CaptchaVerifier {

	const ENDPOINTS = array(
		'recaptcha_v2' => 'https://www.google.com/recaptcha/api/siteverify',
		'turnstile'    => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
	);

	/**
	 * Provider id.
	 *
	 * @var string
	 */
	private $provider;

	/**
	 * Site key.
	 *
	 * @var string
	 */
	private $site_key;

	/**
	 * Secret key.
	 *
	 * @var string
	 */
	private $secret;

	/**
	 * Constructor.
	 *
	 * @param string $provider Provider id.
	 * @param string $site_key Site key.
	 * @param string $secret   Secret key.
	 */
	public function __construct( string $provider, string $site_key, string $secret ) {
		$this->provider = $provider;
		$this->site_key = $site_key;
		$this->secret   = $secret;
	}

	/**
	 * {@inheritDoc}
	 */
	public function provider(): string {
		return $this->provider;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_enabled(): bool {
		return '' !== $this->site_key && isset( self::ENDPOINTS[ $this->provider ] );
	}

	/**
	 * {@inheritDoc}
	 */
	public function site_key(): string {
		return $this->site_key;
	}

	/**
	 * {@inheritDoc}
	 */
	public function verifies_on_server(): bool {
		return $this->is_enabled() && '' !== $this->secret;
	}

	/**
	 * {@inheritDoc}
	 */
	public function verify( string $response, string $ip ): bool {
		if ( ! $this->is_enabled() ) {
			return true;
		}

		if ( '' === $response ) {
			return false;
		}

		if ( ! $this->verifies_on_server() ) {
			return true;
		}

		$result = wp_remote_post(
			self::ENDPOINTS[ $this->provider ],
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $this->secret,
					'response' => $response,
					'remoteip' => $ip,
				),
			)
		);

		if ( is_wp_error( $result ) ) {
			return false;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $result ), true );

		return is_array( $data ) && ! empty( $data['success'] );
	}
}
