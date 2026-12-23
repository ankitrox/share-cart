<?php
/**
 * What users have seen.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Seen;

use Ankit\WCSSC\Contracts\Clock;
use Ankit\WCSSC\Contracts\SeenStore;
use Ankit\WCSSC\Domain\Identifier;

defined( 'ABSPATH' ) || exit;

/**
 * Remembers, per user, that they have seen something (opened a tab, tried a
 * feature, read a page), so a "new" marker or a first-time prompt shows until
 * then. Keys are Domain\Identifier strings; namespace add-on keys, e.g.
 * "myaddon-reports-tab". Guests have seen nothing and are never recorded.
 */
final class SeenTracker {

	/**
	 * Store.
	 *
	 * @var SeenStore
	 */
	private $store;

	/**
	 * Clock.
	 *
	 * @var Clock
	 */
	private $clock;

	/**
	 * Constructor.
	 *
	 * @param SeenStore $store Store.
	 * @param Clock     $clock Clock.
	 */
	public function __construct( SeenStore $store, Clock $clock ) {
		$this->store = $store;
		$this->clock = $clock;
	}

	/**
	 * Whether a user has seen a key.
	 *
	 * @param int    $user_id User id.
	 * @param string $key     Key.
	 */
	public function has_seen( int $user_id, string $key ): bool {
		return $user_id > 0 && $this->store->get( $user_id )->has( $key );
	}

	/**
	 * When a user first saw a key, 0 if never.
	 *
	 * @param int    $user_id User id.
	 * @param string $key     Key.
	 */
	public function seen_at( int $user_id, string $key ): int {
		return $user_id > 0 ? $this->store->get( $user_id )->seen_at( $key ) : 0;
	}

	/**
	 * Records that a user saw a key.
	 *
	 * @param int    $user_id User id.
	 * @param string $key     Key.
	 * @return bool True the first time, false if seen before, for a guest or an invalid key.
	 */
	public function mark_seen( int $user_id, string $key ): bool {
		if ( $user_id <= 0 || ! Identifier::is_valid( $key ) ) {
			return false;
		}

		$items = $this->store->get( $user_id );

		if ( $items->has( $key ) ) {
			return false;
		}

		$this->store->save( $user_id, $items->with( $key, $this->clock->now() ) );

		return true;
	}

	/**
	 * Forgets that a user saw a key, so it is new to them again.
	 *
	 * @param int    $user_id User id.
	 * @param string $key     Key.
	 */
	public function forget( int $user_id, string $key ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		$items = $this->store->get( $user_id );

		if ( $items->has( $key ) ) {
			$this->store->save( $user_id, $items->without( $key ) );
		}
	}
}
