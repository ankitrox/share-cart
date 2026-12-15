<?php
/**
 * Cart and Checkout block placements.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Placements;

use Ankit\WCSSC\Blocks\BlocksIntegration;
use Ankit\WCSSC\Contracts\Placement;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the blocks integration with the Cart (or Checkout) block. The
 * integration loads the script that registers the "Share Cart Button" inner block.
 */
final class CartBlockPlacement implements Placement {

	/**
	 * Integration.
	 *
	 * @var BlocksIntegration
	 */
	private $integration;

	/**
	 * Which block: cart or checkout.
	 *
	 * @var string
	 */
	private $block;

	/**
	 * Constructor.
	 *
	 * @param BlocksIntegration $integration Integration.
	 * @param string            $block       cart or checkout.
	 */
	public function __construct( BlocksIntegration $integration, string $block ) {
		$this->integration = $integration;
		$this->block       = 'checkout' === $block ? 'checkout' : 'cart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return $this->block . '_block';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'checkout' === $this->block ? __( 'Checkout block', 'wcssc' ) : __( 'Cart block', 'wcssc' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action(
			'woocommerce_blocks_' . $this->block . '_block_registration',
			function ( $registry ) {
				if ( ! $registry->is_registered( $this->integration->get_name() ) ) {
					$registry->register( $this->integration );
				}
			}
		);
	}
}
