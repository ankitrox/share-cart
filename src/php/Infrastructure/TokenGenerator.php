<?php
/**
 * Generates cart tokens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

defined( 'ABSPATH' ) || exit;

/**
 * Random, unguessable URL tokens. 2.x used the cart hash, which is the same for
 * every visitor with identical cart contents.
 */
class TokenGenerator {

	/**
	 * A new token.
	 */
	public function generate(): string {
		return strtolower( wp_generate_password( 20, false, false ) );
	}
}
