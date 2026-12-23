<?php
/**
 * Database upgrades.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Install;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Infrastructure\Database\Schema;
use Ankit\WCSSC\Infrastructure\GuestAccount;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Compares the stored schema version with the code and runs the missing steps.
 * Runs on every request (cheaply), because activation hooks do not fire when
 * WordPress updates a plugin automatically.
 */
final class Upgrader implements Hookable {

	const OPTION = 'wcssc_db_version';

	const GUEST_ACCOUNT_OPTION = 'wcssc_guest_account_secured';

	/**
	 * When the plugin was installed, or first upgraded to a version that records it.
	 */
	const INSTALLED_AT_OPTION = 'wcssc_installed_at';

	/**
	 * Cart repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Constructor.
	 *
	 * @param CartRepository $carts Cart repository.
	 */
	public function __construct( CartRepository $carts ) {
		$this->carts = $carts;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'maybe_upgrade' ), 99 );
	}

	/**
	 * Runs pending upgrade steps and flushes rewrite rules when asked to.
	 */
	public function maybe_upgrade(): void {
		// Own tables are versioned separately so add-ons can rely on them.
		Schema::maybe_install();

		$installed = (string) get_option( self::OPTION, '' );

		if ( version_compare( $installed, WCSSC_VERSION, '<' ) ) {
			$this->upgrade( $installed );
			update_option( self::OPTION, WCSSC_VERSION, true );
		}

		// Once per site: replaces a guest user the plugin did not create and removes the
		// role 2.x gave it. Not tied to a version so that it also runs on 3.0.x sites.
		// Marked done even if the user cannot be created (e.g. a plugin blocks new users),
		// so it is not retried on every request: the next guest share calls ensure() again.
		if ( 'yes' !== get_option( self::GUEST_ACCOUNT_OPTION ) ) {
			GuestAccount::ensure();
			update_option( self::GUEST_ACCOUNT_OPTION, 'yes', true );
		}

		// Existing sites get the time of this upgrade, so prompts that wait some days
		// after installation do not show at once.
		if ( false === get_option( self::INSTALLED_AT_OPTION ) ) {
			add_option( self::INSTALLED_AT_OPTION, time(), '', true );
		}

		if ( 'yes' === get_option( 'wcssc_flush_rewrite' ) ) {
			delete_option( 'wcssc_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Upgrade steps.
	 *
	 * @param string $from Installed version, empty for 2.x or a fresh install.
	 */
	private function upgrade( string $from ): void {
		if ( '' === $from || version_compare( $from, '3.0.0', '<' ) ) {
			$this->upgrade_to_3_0_0();
		}

		/**
		 * Fires after the plugin upgraded its data.
		 *
		 * @since 3.0.0
		 *
		 * @param string $from Previous version.
		 * @param string $to   New version.
		 */
		do_action( 'wcssc_upgraded', $from, WCSSC_VERSION );
	}

	/**
	 * 2.x to 3.0.0.
	 *
	 * New options get values that keep the 2.x behaviour. 2.x carts are converted
	 * lazily when read, and in the background by Action Scheduler.
	 */
	private function upgrade_to_3_0_0(): void {
		GuestAccount::ensure();

		add_option( 'wcssc_placements', SettingsRepository::DEFAULT_PLACEMENTS );
		add_option( 'wcssc_captcha_provider', '' !== trim( (string) get_option( 'wcssc_captcha_key', '' ) ) ? 'recaptcha_v2' : 'none' );

		// 2.x left an empty body when the merchant never filled it in, which sent blank emails.
		if ( '' === trim( (string) get_option( 'wcssc_email_body', '' ) ) ) {
			update_option( 'wcssc_email_body', SettingsRepository::default_email_body() );
		}

		if ( $this->carts->find_legacy_ids( 1 ) && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'wcssc_migrate_legacy_carts', array(), 'wcssc' );
		}

		update_option( 'wcssc_flush_rewrite', 'yes', false );
	}
}
