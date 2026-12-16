<?php
/**
 * Fixed-window rate limiter.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

defined( 'ABSPATH' ) || exit;

/**
 * Counts attempts per action and client in a transient.
 */
final class RateLimiter {

	/**
	 * Records an attempt and says whether it is allowed.
	 *
	 * @param string $action  Action name.
	 * @param string $client  Client key (IP, user id...).
	 * @param int    $max     Attempts allowed per window.
	 * @param int    $window  Window in seconds.
	 */
	public function attempt( string $action, string $client, int $max, int $window ): bool {
		/**
		 * Filters whether rate limiting applies. Return false to disable it.
		 *
		 * @since 3.0.0
		 */
		if ( ! apply_filters( 'wcssc_rate_limit_enabled', true, $action, $client ) ) {
			return true;
		}

		$key   = 'wcssc_rl_' . md5( $action . '|' . $client );
		$count = (int) get_transient( $key );

		if ( $count >= $max ) {
			return false;
		}

		set_transient( $key, $count + 1, $window );

		return true;
	}

	/**
	 * Key for the current visitor: their IP address.
	 */
	public static function client_key(): string {
		if ( class_exists( '\WC_Geolocation' ) ) {
			return (string) \WC_Geolocation::get_ip_address();
		}

		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}
}
