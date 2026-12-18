<?php
/**
 * Deletes expired share links.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Maintenance;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Every share creates a post; this daily Action Scheduler job deletes anonymous
 * links older than the configured number of days. Saved carts are never touched.
 */
final class ExpiredCartsCleaner implements Hookable {

	const HOOK  = 'wcssc_cleanup_expired_carts';
	const BATCH = 100;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param CartRepository     $carts    Repository.
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( CartRepository $carts, SettingsRepository $settings ) {
		$this->carts    = $carts;
		$this->settings = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'handle' ) );
		add_action( 'action_scheduler_init', array( $this, 'schedule' ) );
	}

	/**
	 * Schedules the daily job when expiry is enabled, and removes it otherwise.
	 */
	public function schedule(): void {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}

		$scheduled = as_has_scheduled_action( self::HOOK, array(), 'wcssc' );

		if ( $this->settings->shared_link_expiry_days() > 0 && ! $scheduled ) {
			as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, self::HOOK, array(), 'wcssc' );
		} elseif ( 0 === $this->settings->shared_link_expiry_days() && $scheduled ) {
			as_unschedule_all_actions( self::HOOK, array(), 'wcssc' );
		}
	}

	/**
	 * Action Scheduler callback.
	 *
	 * @param mixed $offset Carts kept by earlier batches of this run.
	 */
	public function handle( $offset = 0 ): void {
		$this->run( is_numeric( $offset ) ? (int) $offset : 0 );
	}

	/**
	 * Deletes one batch; schedules another run if more remain.
	 *
	 * Carts that an extension keeps (wcssc_cart_expires) stay at the start of the
	 * list, so the next batch skips them.
	 *
	 * @param int $offset Carts kept by earlier batches of this run.
	 * @return int Number of deleted carts.
	 */
	public function run( int $offset = 0 ): int {
		$days = $this->settings->shared_link_expiry_days();

		if ( $days <= 0 ) {
			return 0;
		}

		$before  = new \DateTimeImmutable( '-' . $days . ' days', new \DateTimeZone( 'UTC' ) );
		$ids     = $this->carts->find_expired_shared_ids( $before, self::BATCH, $offset );
		$deleted = 0;

		foreach ( $ids as $id ) {
			$cart = $this->carts->find( $id );

			/**
			 * Filters whether an old shared link is deleted by the expiry job.
			 * Return false to keep it, e.g. for links built by a store manager.
			 *
			 * @since 3.2.0
			 *
			 * @param bool       $expires Whether to delete it.
			 * @param SharedCart $cart    Cart.
			 */
			if ( $cart && ! apply_filters( 'wcssc_cart_expires', true, $cart ) ) {
				++$offset;
				continue;
			}

			$this->carts->delete( $id );
			++$deleted;
		}

		if ( count( $ids ) === self::BATCH && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array( $offset ), 'wcssc' );
		}

		return $deleted;
	}
}
