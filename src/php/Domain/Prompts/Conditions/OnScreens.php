<?php
/**
 * Only on some screens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\AdminScreens;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * The current admin screen is one of a list (WP_Screen ids, e.g. "plugins").
 * The Share Cart page's id from before 3.1.3 (woocommerce_page_wcssc) still matches
 * it (see AdminScreens).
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
		$this->screens = AdminScreens::normalize_all( $screens );
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		return in_array( AdminScreens::normalize( $context->screen() ), $this->screens, true );
	}
}
