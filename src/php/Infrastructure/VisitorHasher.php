<?php
/**
 * Anonymous visitor ids.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

defined( 'ABSPATH' ) || exit;

/**
 * Counts unique visitors without storing who they are: the IP address and browser
 * are hashed with a random key that is replaced every day and never stored with
 * the events. Yesterday's hashes cannot be linked to today's, or back to an IP.
 */
class VisitorHasher {

	const OPTION = 'wcssc_visitor_salt';

	/**
	 * Hash of the current visitor, or an empty string without an IP address.
	 */
	public function current(): string {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		if ( '' === $ip ) {
			return '';
		}

		return substr( hash_hmac( 'sha256', $ip . '|' . $agent, $this->salt() ), 0, 16 );
	}

	/**
	 * Today's key.
	 */
	private function salt(): string {
		$today  = gmdate( 'Y-m-d' );
		$stored = get_option( self::OPTION );

		if ( is_array( $stored ) && ( $stored['day'] ?? '' ) === $today && ! empty( $stored['salt'] ) ) {
			return (string) $stored['salt'];
		}

		$salt = wp_generate_password( 64, true, true );
		update_option(
			self::OPTION,
			array(
				'day'  => $today,
				'salt' => $salt,
			),
			true
		);

		return $salt;
	}
}
