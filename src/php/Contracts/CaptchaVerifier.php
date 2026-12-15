<?php
/**
 * Captcha verifier contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Verifies a captcha response on the server.
 */
interface CaptchaVerifier {

	/**
	 * Provider id: none, recaptcha_v2, turnstile.
	 */
	public function provider(): string;

	/**
	 * Whether visitors must solve a captcha.
	 */
	public function is_enabled(): bool;

	/**
	 * Public site key for the widget.
	 */
	public function site_key(): string;

	/**
	 * Whether responses are verified with the provider (a secret key is configured).
	 */
	public function verifies_on_server(): bool;

	/**
	 * Verifies a widget response.
	 *
	 * @param string $response Token from the widget.
	 * @param string $ip       Visitor IP.
	 */
	public function verify( string $response, string $ip ): bool;
}
