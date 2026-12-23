<?php
/**
 * System clock.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Contracts\Clock;

defined( 'ABSPATH' ) || exit;

/**
 * The server's time.
 */
final class SystemClock implements Clock {

	/**
	 * {@inheritDoc}
	 */
	public function now(): int {
		return time();
	}
}
