<?php
/**
 * Placeholder the share button is rendered into.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * PHP prints an empty element; the front-end bundle finds every .wcssc-mount
 * (including ones inserted later by AJAX) and renders the button into it.
 */
final class MountPoint {

	/**
	 * Assets.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * Constructor.
	 *
	 * @param Assets $assets Assets.
	 */
	public function __construct( Assets $assets ) {
		$this->assets = $assets;
	}

	/**
	 * Markup of a mount point.
	 *
	 * @param string               $placement Placement id, exposed as data-placement.
	 * @param array<string, mixed> $args      Options: className, variant (button|link).
	 */
	public function render( string $placement, array $args = array() ): string {
		$this->assets->enqueue_frontend();

		$classes = trim( 'wcssc-mount wcssc-mount--' . sanitize_html_class( $placement ) . ' ' . ( isset( $args['className'] ) ? (string) $args['className'] : '' ) );

		return sprintf(
			'<div class="%s" data-placement="%s" data-variant="%s"></div>',
			esc_attr( $classes ),
			esc_attr( $placement ),
			esc_attr( isset( $args['variant'] ) ? (string) $args['variant'] : 'button' )
		);
	}

	/**
	 * Echoes a mount point (for action hooks).
	 *
	 * @param string $placement Placement id.
	 */
	public function output( string $placement ): void {
		echo $this->render( $placement ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render().
	}
}
