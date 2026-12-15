<?php
/**
 * No captcha.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Captcha;

use Ankit\WCSSC\Contracts\CaptchaVerifier;

defined( 'ABSPATH' ) || exit;

/**
 * Used when the merchant has not configured a captcha.
 */
final class NullVerifier implements CaptchaVerifier {

	/**
	 * {@inheritDoc}
	 */
	public function provider(): string {
		return 'none';
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_enabled(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function site_key(): string {
		return '';
	}

	/**
	 * {@inheritDoc}
	 */
	public function verifies_on_server(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function verify( string $response, string $ip ): bool {
		return true;
	}
}
