<?php
/**
 * Prompts as admin notices.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Prompts;

use Ankit\WCSSC\Application\Prompts\PromptSelector;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Frontend\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Shows at most one prompt of the "notice" placement per page, at the top of the
 * admin screen. Which screens is up to each prompt's conditions (OnScreens).
 */
final class NoticePlacement implements Hookable {

	const PLACEMENT = 'notice';

	/**
	 * Selector.
	 *
	 * @var PromptSelector
	 */
	private $selector;

	/**
	 * Context factory.
	 *
	 * @var PromptContextFactory
	 */
	private $context;

	/**
	 * View.
	 *
	 * @var PromptView
	 */
	private $view;

	/**
	 * Prompt picked for this page, false until picked.
	 *
	 * @var Prompt|null|false
	 */
	private $picked = false;

	/**
	 * Constructor.
	 *
	 * @param PromptSelector       $selector Selector.
	 * @param PromptContextFactory $context  Context factory.
	 * @param PromptView           $view     View.
	 */
	public function __construct( PromptSelector $selector, PromptContextFactory $context, PromptView $view ) {
		$this->selector = $selector;
		$this->context  = $context;
		$this->view     = $view;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * The prompt of this page, if any.
	 */
	public function prompt(): ?Prompt {
		if ( false === $this->picked ) {
			$prompts      = is_user_logged_in() ? $this->selector->select( self::PLACEMENT, $this->context->current() ) : array();
			$this->picked = $prompts[0] ?? null;
		}

		return $this->picked;
	}

	/**
	 * Loads the styles in the head when a notice will show.
	 */
	public function enqueue(): void {
		if ( null !== $this->prompt() ) {
			wp_enqueue_style( Assets::PROMPTS );
		}
	}

	/**
	 * Prints the notice.
	 */
	public function render(): void {
		$prompt = $this->prompt();

		if ( null !== $prompt ) {
			echo $this->view->render( $prompt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
		}
	}
}
