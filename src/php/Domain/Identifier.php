<?php
/**
 * Keys of prompts, slots and seen items.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The one rule for keys stored per user or used in URLs: lower-case letters,
 * digits, dashes and underscores, at most MAX_LENGTH characters.
 */
final class Identifier {

	const MAX_LENGTH = 64;

	/**
	 * Pattern for routes, without delimiters.
	 */
	const PATTERN = '[a-z0-9_-]{1,64}';

	/**
	 * Whether a string is a valid key.
	 *
	 * @param string $key Candidate.
	 */
	public static function is_valid( string $key ): bool {
		return 1 === preg_match( '/^' . self::PATTERN . '$/', $key );
	}
}
