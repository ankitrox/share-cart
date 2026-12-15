<?php
/**
 * Short-lived proof that a visitor solved the captcha.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

defined( 'ABSPATH' ) || exit;

/**
 * Captcha responses can be verified only once, but one share dialog may send
 * several requests. After the first verification the server issues this signed
 * token, which later requests from the same dialog present instead.
 */
class HumanVerification {

	const TTL = 1800;

	/**
	 * Issues a token.
	 *
	 * @param int|null $now Current time, for tests.
	 */
	public function issue( ?int $now = null ): string {
		$time  = null === $now ? time() : $now;
		$nonce = bin2hex( random_bytes( 8 ) );

		return $time . '.' . $nonce . '.' . $this->sign( $time . '.' . $nonce );
	}

	/**
	 * Checks a token.
	 *
	 * @param string   $token Token.
	 * @param int|null $now   Current time, for tests.
	 */
	public function verify( string $token, ?int $now = null ): bool {
		$parts = explode( '.', $token );

		if ( 3 !== count( $parts ) ) {
			return false;
		}

		list( $time, $nonce, $signature ) = $parts;
		$now                              = null === $now ? time() : $now;

		if ( ! ctype_digit( $time ) || (int) $time > $now || $now - (int) $time > self::TTL ) {
			return false;
		}

		return hash_equals( $this->sign( $time . '.' . $nonce ), $signature );
	}

	/**
	 * HMAC signature.
	 *
	 * @param string $payload Payload.
	 */
	private function sign( string $payload ): string {
		return hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) . 'wcssc-human' );
	}
}
