<?php
/**
 * Clock contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * The current time, so services that depend on it can be unit tested.
 */
interface Clock {

	/**
	 * Current Unix timestamp.
	 */
	public function now(): int;
}
