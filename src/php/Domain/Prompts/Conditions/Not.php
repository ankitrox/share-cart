<?php
/**
 * The opposite of a rule.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * Passes when the wrapped condition fails, e.g. new Not( new HasSeen( 'pro-tab' ) ).
 */
final class Not implements PromptCondition {

	/**
	 * Condition.
	 *
	 * @var PromptCondition
	 */
	private $condition;

	/**
	 * Constructor.
	 *
	 * @param PromptCondition $condition Condition.
	 */
	public function __construct( PromptCondition $condition ) {
		$this->condition = $condition;
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		return ! $this->condition->passes( $context );
	}
}
