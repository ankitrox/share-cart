<?php
/**
 * [wcssc_share_cart] shortcode and the standalone "Share Cart" block.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Put the share button anywhere: page builders, block themes, widgets.
 */
final class Shortcode implements Hookable {

	/**
	 * Mount point.
	 *
	 * @var MountPoint
	 */
	private $mount;

	/**
	 * Constructor.
	 *
	 * @param MountPoint $mount Mount point.
	 */
	public function __construct( MountPoint $mount ) {
		$this->mount = $mount;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_shortcode( 'wcssc_share_cart', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Attributes: variant (button|link), class.
	 */
	public function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'variant' => 'button',
				'class'   => '',
			),
			$atts,
			'wcssc_share_cart'
		);

		return $this->mount->render(
			'shortcode',
			array(
				'variant'   => $atts['variant'],
				'className' => $atts['class'],
			)
		);
	}

	/**
	 * Registers the standalone block (server-rendered).
	 */
	public function register_block(): void {
		register_block_type(
			WCSSC_PATH . 'blocks/share-cart',
			array(
				'render_callback' => function ( $attributes ) {
					$wrapper = get_block_wrapper_attributes();
					preg_match( '/class="([^"]*)"/', $wrapper, $matches );

					return $this->mount->render(
						'block',
						array(
							'variant'   => isset( $attributes['variant'] ) ? (string) $attributes['variant'] : 'button',
							'className' => $matches[1] ?? '',
						)
					);
				},
			)
		);
	}
}
