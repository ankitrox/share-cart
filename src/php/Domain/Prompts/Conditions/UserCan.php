<?php
/**
 * Only for users with a capability.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * The current user has a capability.
 */
final class UserCan implements PromptCondition {

	/**
	 * Capability.
	 *
	 * @var string
	 */
	private $capability;

	/**
	 * Constructor.
	 *
	 * @param string $capability Capability.
	 */
	public function __construct( string $capability ) {
		$this->capability = $capability;
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		return $context->can( $this->capability );
	}
}
