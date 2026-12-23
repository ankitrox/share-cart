<?php
namespace Ankit\WCSSC\Tests\Doubles;

use Ankit\WCSSC\Contracts\Clock;

/**
 * Clock for unit tests: set or move $time.
 */
class FixedClock implements Clock {

	/**
	 * Current time.
	 *
	 * @var int
	 */
	public $time;

	public function __construct( int $time = 1000000 ) {
		$this->time = $time;
	}

	public function now(): int {
		return $this->time;
	}
}
