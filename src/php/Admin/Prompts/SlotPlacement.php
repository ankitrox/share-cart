<?php
/**
 * Prompts at fixed spots of the plugin's screens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Prompts;

use Ankit\WCSSC\Application\Prompts\PromptSelector;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\AdminScreens;
use Ankit\WCSSC\Domain\Prompts\Dismissal;
use Ankit\WCSSC\Frontend\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Screens call do_action( 'wcssc_admin_slot', $slot ) where a prompt may show;
 * settings sections use a field of type wcssc_slot with a slot key. Each slot
 * shows its first selected prompt, or nothing. The plugin's screens load the
 * prompt styles in the head, so prompts there do not flash unstyled.
 */
final class SlotPlacement implements Hookable {

	const FIELD_TYPE = 'wcssc_slot';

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
		add_action( 'wcssc_admin_slot', array( $this, 'render' ) );
		add_action( 'woocommerce_admin_field_' . self::FIELD_TYPE, array( $this, 'render_field' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * HTML of a slot, empty when no prompt shows there.
	 *
	 * @param string $slot Slot name.
	 */
	public function html( string $slot ): string {
		if ( ! Dismissal::is_valid_id( $slot ) || ! is_user_logged_in() ) {
			return '';
		}

		$html = '';
		foreach ( $this->selector->select( $slot, $this->context->current() ) as $prompt ) {
			$html .= $this->view->render( $prompt );
		}

		return $html;
	}

	/**
	 * Prints a slot.
	 *
	 * @param string $slot Slot name.
	 */
	public function render( $slot ): void {
		echo $this->html( (string) $slot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the templates.
	}

	/**
	 * Prints a settings row for a wcssc_slot field, nothing when the slot is empty.
	 * Declare the field with is_option false so WooCommerce does not save it.
	 *
	 * @param array<string, mixed> $field Field: slot.
	 */
	public function render_field( $field ): void {
		$html = $this->html( is_array( $field ) && isset( $field['slot'] ) ? (string) $field['slot'] : '' );

		if ( '' !== $html ) {
			echo '<tr class="wcssc-prompt-row"><th scope="row" class="titledesc"></th><td class="forminp">' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the templates.
		}
	}

	/**
	 * Loads the prompt styles in the head of screens that have slots.
	 */
	public function enqueue(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && in_array( AdminScreens::normalize( (string) $screen->id ), self::screens(), true ) ) {
			wp_enqueue_style( Assets::PROMPTS );
		}
	}

	/**
	 * Screens that have slots.
	 *
	 * @return string[]
	 */
	public static function screens(): array {
		/**
		 * Filters the admin screens that have prompt slots, so their styles load
		 * in the head. The Share Cart page's id from before 3.1.3
		 * (woocommerce_page_wcssc) is still accepted.
		 *
		 * @since 3.1.2
		 *
		 * @param string[] $screens Screen ids.
		 */
		$screens = apply_filters(
			'wcssc_prompt_screens',
			array( AdminScreens::PAGE, 'edit-wcssc-cart', 'woocommerce_page_wc-settings' )
		);

		return AdminScreens::normalize_all( (array) $screens );
	}
}
