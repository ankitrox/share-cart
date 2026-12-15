<?php
/**
 * Background conversion of 2.x carts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Maintenance;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Infrastructure\PostTypeCartRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Carts are converted on first read anyway; this job converts the rest in
 * batches so serialized product objects disappear from the database.
 */
final class LegacyCartMigrator implements Hookable {

	const HOOK  = 'wcssc_migrate_legacy_carts';
	const BATCH = 50;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Constructor.
	 *
	 * @param CartRepository $carts Repository.
	 */
	public function __construct( CartRepository $carts ) {
		$this->carts = $carts;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'handle' ) );
	}

	/**
	 * Action Scheduler callback.
	 */
	public function handle(): void {
		$this->run();
	}

	/**
	 * Converts one batch and queues the next.
	 *
	 * @return int Number of converted carts.
	 */
	public function run(): int {
		if ( ! $this->carts instanceof PostTypeCartRepository ) {
			return 0;
		}

		$ids = $this->carts->find_legacy_ids( self::BATCH );

		foreach ( $ids as $id ) {
			$this->carts->migrate( $id );
		}

		if ( count( $ids ) === self::BATCH && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK, array(), 'wcssc' );
		}

		return count( $ids );
	}
}
