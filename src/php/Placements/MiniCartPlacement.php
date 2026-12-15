<?php
/**
 * Mini cart placement (classic widget and Mini-Cart block).
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Placements;

use Ankit\WCSSC\Contracts\Placement;
use Ankit\WCSSC\Frontend\MountPoint;

defined( 'ABSPATH' ) || exit;

/**
 * The classic widget has a buttons hook. The Mini-Cart block is server-rendered
 * (Interactivity API), so the mount point is added after its footer block.
 */
final class MiniCartPlacement implements Placement {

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
	public function id(): string {
		return 'mini_cart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Mini cart (widget and block)', 'wcssc' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action(
			'woocommerce_widget_shopping_cart_buttons',
			function () {
				$this->mount->output( 'mini-cart' );
			},
			30
		);

		add_filter( 'render_block_woocommerce/mini-cart-footer-block', array( $this, 'append_to_block' ) );
	}

	/**
	 * Adds the mount point below the Mini-Cart footer.
	 *
	 * @param string $content Block HTML.
	 */
	public function append_to_block( $content ): string {
		return $content . $this->mount->render( 'mini-cart-block', array( 'variant' => 'link' ) );
	}
}
