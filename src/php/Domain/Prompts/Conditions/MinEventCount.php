<?php
/**
 * Enough activity.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * At least $min events of a type in the last $days days, e.g. 5 orders in 30 days.
 */
final class MinEventCount implements PromptCondition {

	/**
	 * Event type.
	 *
	 * @var string
	 */
	private $type;

	/**
	 * Minimum.
	 *
	 * @var int
	 */
	private $min;

	/**
	 * Days.
	 *
	 * @var int
	 */
	private $days;

	/**
	 * Constructor.
	 *
	 * @param string $type Event type (Domain\EventType).
	 * @param int    $min  Minimum, at least 1.
	 * @param int    $days Days, at least 1.
	 */
	public function __construct( string $type, int $min, int $days = 30 ) {
		$this->type = $type;
		$this->min  = max( 1, $min );
		$this->days = max( 1, $days );
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		return $context->event_count( $this->type, $this->days ) >= $this->min;
	}
}
