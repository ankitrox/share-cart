<?php
/**
 * Whether promotional prompts may show.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Prompts;

use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * Promotional prompts show only to store managers, and never when the
 * WCSSC_DISABLE_PROMOTIONS constant is true or wcssc_show_promotions returns
 * false. Other prompts are not affected.
 */
final class PromotionsGate {

	/**
	 * Returns the capability needed to see promotions.
	 *
	 * @var callable
	 */
	private $capability;

	/**
	 * Constructor.
	 *
	 * @param callable $capability () => string, the capability needed to see promotions.
	 */
	public function __construct( callable $capability ) {
		$this->capability = $capability;
	}

	/**
	 * Whether promotions are turned on for the site.
	 */
	public function promotions_enabled(): bool {
		if ( defined( 'WCSSC_DISABLE_PROMOTIONS' ) && WCSSC_DISABLE_PROMOTIONS ) {
			return false;
		}

		/**
		 * Filters whether promotional prompts show. Return false to hide them all;
		 * notices that are not promotional still show.
		 *
		 * @since 3.1.2
		 *
		 * @param bool $show Whether promotional prompts show.
		 */
		return (bool) apply_filters( 'wcssc_show_promotions', true );
	}

	/**
	 * Whether a prompt may show in a context.
	 *
	 * @param Prompt        $prompt  Prompt.
	 * @param PromptContext $context Context.
	 */
	public function allows( Prompt $prompt, PromptContext $context ): bool {
		if ( ! $prompt->is_promotional() ) {
			return true;
		}

		return $this->promotions_enabled() && $context->can( (string) call_user_func( $this->capability ) );
	}
}
