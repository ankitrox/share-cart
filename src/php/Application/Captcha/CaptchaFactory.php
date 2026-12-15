<?php
/**
 * Builds the configured captcha verifier.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Captcha;

use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Strategy factory for captcha providers.
 */
final class CaptchaFactory {

	/**
	 * Builds the verifier from the settings.
	 *
	 * @param SettingsRepository $settings Settings.
	 */
	public static function from_settings( SettingsRepository $settings ): CaptchaVerifier {
		$provider = $settings->captcha_provider();

		$verifier = 'none' === $provider
			? new NullVerifier()
			: new RemoteVerifier( $provider, $settings->captcha_site_key(), $settings->captcha_secret() );

		/**
		 * Filters the captcha verifier, e.g. to plug in another provider.
		 *
		 * @since 3.0.0
		 *
		 * @param CaptchaVerifier $verifier Verifier.
		 */
		$filtered = apply_filters( 'wcssc_captcha_verifier', $verifier );

		return $filtered instanceof CaptchaVerifier ? $filtered : $verifier;
	}
}
