<?php
/**
 * Classic [woocommerce_checkout] placement.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Placements;

use Ankit\WCSSC\Contracts\Placement;
use Ankit\WCSSC\Frontend\MountPoint;

defined( 'ABSPATH' ) || exit;

/**
 * Below the order review table. WooCommerce refreshes this area over AJAX; the
 * front end re-mounts automatically.
 */
final class ClassicCheckoutPlacement implements Placement {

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
		return 'classic_checkout';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Classic checkout page', 'wcssc' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action(
			'woocommerce_review_order_before_payment',
			function () {
				$this->mount->output( 'classic-checkout' );
			}
		);
	}
}
