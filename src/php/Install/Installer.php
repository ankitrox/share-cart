<?php
/**
 * Activation and deactivation.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Install;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on (de)activation. Anything that must also run after an automatic update
 * lives in Upgrader, because activation hooks do not fire on updates.
 */
final class Installer {

	const GUEST_USER_LOGIN = 'wcssc_user';

	/**
	 * Activation hook.
	 */
	public static function activate(): void {
		self::ensure_guest_user();
		update_option( 'wcssc_flush_rewrite', 'yes', false );
	}

	/**
	 * Deactivation hook.
	 */
	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'wcssc_cleanup_expired_carts' );
			as_unschedule_all_actions( 'wcssc_migrate_legacy_carts' );
		}

		flush_rewrite_rules();
	}

	/**
	 * Returns the id of the user that owns carts shared by guests, creating it if needed.
	 * The user and its "wcssc_user" option exist since 2.x.
	 */
	public static function ensure_guest_user(): int {
		$id = (int) get_option( 'wcssc_user', 0 );

		if ( $id > 0 && get_userdata( $id ) ) {
			return $id;
		}

		$id = (int) username_exists( self::GUEST_USER_LOGIN );

		if ( ! $id ) {
			$id = wp_insert_user(
				array(
					'user_login'   => self::GUEST_USER_LOGIN,
					'user_pass'    => wp_generate_password( 64, true, true ),
					'display_name' => __( 'Guest shopper', 'wcssc' ),
					'role'         => '',
				)
			);

			if ( is_wp_error( $id ) ) {
				return 0;
			}
		}

		update_option( 'wcssc_user', (int) $id, true );

		return (int) $id;
	}
}
