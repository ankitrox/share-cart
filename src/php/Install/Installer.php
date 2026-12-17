<?php
/**
 * Activation and deactivation.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Install;

use Ankit\WCSSC\Infrastructure\Database\Schema;
use Ankit\WCSSC\Infrastructure\GuestAccount;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on (de)activation. Anything that must also run after an automatic update
 * lives in Upgrader, because activation hooks do not fire on updates.
 */
final class Installer {

	const GUEST_USER_LOGIN = GuestAccount::LOGIN;

	/**
	 * Activation hook.
	 */
	public static function activate(): void {
		self::ensure_guest_user();
		Schema::install();
		update_option( 'wcssc_flush_rewrite', 'yes', false );
	}

	/**
	 * Deactivation hook.
	 */
	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'wcssc_cleanup_expired_carts' );
			as_unschedule_all_actions( 'wcssc_migrate_legacy_carts' );
			as_unschedule_all_actions( 'wcssc_rollup_stats' );
			as_unschedule_all_actions( 'wcssc_prune_events' );
		}

		flush_rewrite_rules();
	}

	/**
	 * Returns the id of the user that owns carts shared by guests, creating it if needed.
	 * Kept for code that called it in 3.0; see GuestAccount.
	 */
	public static function ensure_guest_user(): int {
		return GuestAccount::ensure();
	}
}
