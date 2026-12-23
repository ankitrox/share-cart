<?php
/**
 * Every rule holds.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * Passes when every condition passes (and when there are none). Stops at the
 * first that fails, so put cheap conditions first.
 */
final class AllOf implements PromptCondition {

	/**
	 * Conditions.
	 *
	 * @var PromptCondition[]
	 */
	private $conditions;

	/**
	 * Constructor.
	 *
	 * @param PromptCondition ...$conditions Conditions.
	 */
	public function __construct( PromptCondition ...$conditions ) {
		$this->conditions = $conditions;
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		foreach ( $this->conditions as $condition ) {
			if ( ! $condition->passes( $context ) ) {
				return false;
			}
		}

		return true;
	}
}
