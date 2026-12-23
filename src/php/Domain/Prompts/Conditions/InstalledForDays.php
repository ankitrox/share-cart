<?php
/**
 * Installed long enough.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * The plugin was installed (or upgraded to a version that records it) at least
 * $days days ago. Never passes while the install time is unknown.
 */
final class InstalledForDays implements PromptCondition {

	/**
	 * Days.
	 *
	 * @var int
	 */
	private $days;

	/**
	 * Constructor.
	 *
	 * @param int $days Days.
	 */
	public function __construct( int $days ) {
		$this->days = max( 0, $days );
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		$installed = $context->installed_at();

		return $installed > 0 && $context->now() - $installed >= $this->days * DismissPolicy::DAY;
	}
}
