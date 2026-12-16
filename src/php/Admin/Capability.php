<?php
/**
 * Capability of the Share Cart admin screens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * One place for the capability that opens the Share Cart admin page and stats.
 */
final class Capability {

	/**
	 * Capability name, manage_woocommerce by default.
	 */
	public static function manage(): string {
		/**
		 * Filters the capability needed for the Share Cart admin page and stats,
		 * e.g. to give a sales role access.
		 *
		 * @since 3.0.0
		 *
		 * @param string $capability Capability.
		 */
		return (string) apply_filters( 'wcssc_admin_capability', 'manage_woocommerce' );
	}

	/**
	 * Whether the current user has it.
	 */
	public static function current_user_can(): bool {
		return current_user_can( self::manage() ); // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- filtered capability.
	}
}
