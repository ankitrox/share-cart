<?php
/**
 * How long a closed prompt stays hidden.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts;

defined( 'ABSPATH' ) || exit;

/**
 * Hides a prompt for a number of days after it is closed, or for good. A prompt
 * may also be hidden for good once it has been closed a number of times.
 */
final class DismissPolicy {

	const DAY = 86400;

	/**
	 * Seconds a close hides the prompt; 0 hides it for good.
	 *
	 * @var int
	 */
	private $ttl;

	/**
	 * Closes after which the prompt is hidden for good; 0 for never.
	 *
	 * @var int
	 */
	private $forever_after;

	/**
	 * Constructor.
	 *
	 * @param int $ttl           Seconds; 0 hides for good.
	 * @param int $forever_after Closes after which the prompt is hidden for good; 0 for never.
	 */
	private function __construct( int $ttl, int $forever_after ) {
		$this->ttl           = max( 0, $ttl );
		$this->forever_after = max( 0, $forever_after );
	}

	/**
	 * Hides the prompt for a number of days.
	 *
	 * @param int $days          Days, at least 1.
	 * @param int $forever_after Closes after which the prompt is hidden for good; 0 for never.
	 */
	public static function for_days( int $days, int $forever_after = 0 ): self {
		return new self( max( 1, $days ) * self::DAY, $forever_after );
	}

	/**
	 * Hides the prompt for good.
	 */
	public static function forever(): self {
		return new self( 0, 0 );
	}

	/**
	 * Seconds a close hides the prompt; 0 hides it for good.
	 */
	public function ttl(): int {
		return $this->ttl;
	}

	/**
	 * Closes after which the prompt is hidden for good; 0 for never.
	 */
	public function forever_after(): int {
		return $this->forever_after;
	}

	/**
	 * When a close hides the prompt until.
	 *
	 * @param int $now   Time of the close.
	 * @param int $count Number of closes, this one included.
	 * @return int Timestamp, or 0 for good.
	 */
	public function expires_at( int $now, int $count ): int {
		if ( 0 === $this->ttl || ( $this->forever_after > 0 && $count >= $this->forever_after ) ) {
			return 0;
		}

		return $now + $this->ttl;
	}
}
