<?php
/**
 * Dismiss policies contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\Prompts\DismissPolicy;

defined( 'ABSPATH' ) || exit;

/**
 * How long closing each prompt hides it. The server decides, not the request.
 */
interface DismissPolicies {

	/**
	 * Policy of a prompt's close button.
	 *
	 * @param string $id Prompt id.
	 */
	public function for_prompt( string $id ): DismissPolicy;
}
