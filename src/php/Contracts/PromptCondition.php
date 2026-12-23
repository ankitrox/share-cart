<?php
/**
 * Prompt condition contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * A rule a prompt needs to show, such as "at least 5 orders in 30 days".
 */
interface PromptCondition {

	/**
	 * Whether the rule holds.
	 *
	 * @param PromptContext $context Current screen, user and store activity.
	 */
	public function passes( PromptContext $context ): bool;
}
