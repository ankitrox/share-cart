<?php
/**
 * Only on some screens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * The current admin screen is one of a list (WP_Screen ids, e.g. "plugins").
 */
final class OnScreens implements PromptCondition {

	/**
	 * Screen ids.
	 *
	 * @var string[]
	 */
	private $screens;

	/**
	 * Constructor.
	 *
	 * @param string[] $screens Screen ids.
	 */
	public function __construct( array $screens ) {
		$this->screens = array_values( array_map( 'strval', $screens ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		return in_array( $context->screen(), $this->screens, true );
	}
}
