<?php
/**
 * Hookable contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * A service that attaches itself to WordPress hooks.
 */
interface Hookable {

	/**
	 * Adds the service's actions and filters.
	 */
	public function register(): void;
}
