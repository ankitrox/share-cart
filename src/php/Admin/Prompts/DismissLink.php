<?php
/**
 * Prompt buttons without JavaScript.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Prompts;

use Ankit\WCSSC\Application\Prompts\PromptActions;
use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Prompt buttons are links to admin-post.php with a nonce, so they work without
 * JavaScript; the prompts script turns a click into a REST request instead. The
 * handler runs the action and returns to the page.
 */
final class DismissLink implements Hookable {

	const ACTION = 'wcssc_prompt';

	/**
	 * Actions.
	 *
	 * @var PromptActions
	 */
	private $actions;

	/**
	 * Constructor.
	 *
	 * @param PromptActions $actions Actions.
	 */
	public function __construct( PromptActions $actions ) {
		$this->actions = $actions;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * URL of a prompt button.
	 *
	 * @param string $id     Prompt id.
	 * @param string $action close, snooze, forever or undo.
	 * @param int    $days   Days, for snooze.
	 */
	public static function url( string $id, string $action = PromptActions::CLOSE, int $days = 0 ): string {
		$args = array(
			'action'        => self::ACTION,
			'prompt'        => $id,
			'prompt_action' => $action,
		);

		if ( PromptActions::SNOOZE === $action ) {
			$args['days'] = $days;
		}

		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), self::nonce_action( $id ) );
	}

	/**
	 * Nonce action of a prompt.
	 *
	 * @param string $id Prompt id.
	 */
	public static function nonce_action( string $id ): string {
		return self::ACTION . '_' . $id;
	}

	/**
	 * Runs the action and goes back.
	 */
	public function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified below, per prompt.
		$id     = isset( $_GET['prompt'] ) ? sanitize_key( wp_unslash( $_GET['prompt'] ) ) : '';
		$action = isset( $_GET['prompt_action'] ) ? sanitize_key( wp_unslash( $_GET['prompt_action'] ) ) : '';
		$days   = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 0;
		// phpcs:enable

		check_admin_referer( self::nonce_action( $id ) );

		if ( ! current_user_can( 'read' ) || ! $this->actions->is_valid( $id, $action, $days ) ) {
			wp_die( esc_html__( 'This prompt action is not valid.', 'wcssc' ), '', array( 'response' => 400 ) );
		}

		$this->actions->run( get_current_user_id(), $id, $action, $days );

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
