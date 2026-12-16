<?php
/**
 * Registry of placements.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Placements;

use Ankit\WCSSC\Contracts\Placement;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Holds every placement and registers the ones the merchant enabled.
 */
final class PlacementRegistry {

	/**
	 * Placements keyed by id.
	 *
	 * @var array<string, Placement>
	 */
	private $placements = array();

	/**
	 * Adds a placement.
	 *
	 * @param Placement $placement Placement.
	 */
	public function add( Placement $placement ): void {
		$this->placements[ $placement->id() ] = $placement;
	}

	/**
	 * All placements.
	 *
	 * @return Placement[]
	 */
	public function all(): array {
		return array_values( $this->placements );
	}

	/**
	 * Registers the enabled placements.
	 *
	 * @param SettingsRepository $settings Settings.
	 */
	public function register_enabled( SettingsRepository $settings ): void {
		/**
		 * Register additional placements.
		 *
		 * @since 3.0.0
		 *
		 * @param PlacementRegistry $registry Registry.
		 */
		do_action( 'wcssc_register_placements', $this );

		$enabled = $settings->placements();

		foreach ( $this->placements as $id => $placement ) {
			if ( in_array( $id, $enabled, true ) ) {
				$placement->register();
			}
		}
	}
}
