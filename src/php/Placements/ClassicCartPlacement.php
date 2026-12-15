<?php
/**
 * Classic [woocommerce_cart] placement.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Placements;

use Ankit\WCSSC\Contracts\Placement;
use Ankit\WCSSC\Frontend\MountPoint;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the mount point on the hook chosen in the settings (2.x option).
 */
final class ClassicCartPlacement implements Placement {

	/**
	 * Mount point.
	 *
	 * @var MountPoint
	 */
	private $mount;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param MountPoint         $mount    Mount point.
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( MountPoint $mount, SettingsRepository $settings ) {
		$this->mount    = $mount;
		$this->settings = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'classic_cart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Classic cart page', 'wcssc' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action(
			$this->settings->classic_cart_hook(),
			function () {
				$this->mount->output( 'classic-cart' );
			},
			20
		);
	}
}
