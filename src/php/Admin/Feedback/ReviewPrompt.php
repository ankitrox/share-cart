<?php
/**
 * Asks store managers for a review on WordPress.org.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Feedback;

use Ankit\WCSSC\Admin\Capability;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\AdminScreens;
use Ankit\WCSSC\Domain\EventType;
use Ankit\WCSSC\Domain\Prompts\Conditions\AnyOf;
use Ankit\WCSSC\Domain\Prompts\Conditions\MinEventCount;
use Ankit\WCSSC\Domain\Prompts\Conditions\OnScreens;
use Ankit\WCSSC\Domain\Prompts\Conditions\UserCan;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;

defined( 'ABSPATH' ) || exit;

/**
 * One notice, once the plugin has proven useful (a shared cart led to an order,
 * or shoppers shared a few carts), asking for a review, plus a "Rate" link on
 * the Plugins screen. Shown only to store managers on the plugin's own screens
 * and the Plugins screen; it can be snoozed or turned off for good.
 */
final class ReviewPrompt implements Hookable {

	/**
	 * Prompt id.
	 */
	const ID = 'ask-review';

	/**
	 * Where reviews are written.
	 */
	const REVIEW_URL = 'https://wordpress.org/support/plugin/woo-save-and-share-cart/reviews/#new-post';

	/**
	 * Screens of the notice.
	 */
	const SCREENS = array( 'plugins', AdminScreens::PAGE, 'edit-wcssc-cart' );

	/**
	 * Shares in the last year after which the plugin has proven useful.
	 */
	const MIN_SHARES = 5;

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'wcssc_prompts', array( $this, 'add_prompt' ), 5 );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 20, 2 );
	}

	/**
	 * Adds the prompt. Runs on the wcssc_prompts filter.
	 *
	 * @param mixed $prompts Prompts by id.
	 * @return mixed
	 */
	public function add_prompt( $prompts ) {
		if ( ! is_array( $prompts ) ) {
			return $prompts;
		}

		$prompt                   = $this->prompt();
		$prompts[ $prompt->id() ] = $prompt;

		return $prompts;
	}

	/**
	 * The prompt. It goes before the milestone notices, so a store sees it first.
	 */
	public function prompt(): Prompt {
		return new Prompt(
			self::ID,
			'notice',
			'notice',
			array(
				'title'   => __( 'Is Save and Share Cart working well for your store?', 'wcssc' ),
				'text'    => __( 'A short review on WordPress.org helps other store owners find the plugin, and keeps it free and maintained. It takes a minute.', 'wcssc' ),
				'image'   => WCSSC_URL . 'assets/images/promotions/mark.svg',
				'confirm' => true,
				'actions' => array(
					array(
						'label' => __( 'Write a review', 'wcssc' ),
						'url'   => self::REVIEW_URL,
						'style' => 'primary',
					),
					array(
						'label'  => __( 'Maybe later', 'wcssc' ),
						'action' => 'snooze',
						'days'   => 15,
						'style'  => 'secondary',
					),
					array(
						'label'  => __( 'I already did', 'wcssc' ),
						'action' => 'forever',
						'style'  => 'muted',
					),
				),
			),
			array(
				new OnScreens( self::SCREENS ),
				new UserCan( Capability::manage() ),
				new AnyOf(
					new MinEventCount( EventType::ORDER, 1, 365 ),
					new MinEventCount( EventType::SHARE, self::MIN_SHARES, 365 )
				),
			),
			DismissPolicy::for_days( 15, 3 ),
			40
		);
	}

	/**
	 * "Rate the plugin" under the plugin's row on the Plugins screen.
	 *
	 * @param mixed $meta Links.
	 * @param mixed $file Plugin file.
	 * @return mixed
	 */
	public function row_meta( $meta, $file ) {
		if ( ! is_array( $meta ) || plugin_basename( WCSSC_BASE_FILE ) !== $file ) {
			return $meta;
		}

		$meta[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( self::REVIEW_URL ),
			esc_html__( 'Rate the plugin', 'wcssc' ),
			esc_html__( '(opens in a new tab)', 'wcssc' )
		);

		return $meta;
	}
}
