<?php
/**
 * Prompts users closed.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Prompts;

use Ankit\WCSSC\Contracts\Clock;
use Ankit\WCSSC\Contracts\DismissalStore;
use Ankit\WCSSC\Domain\Prompts\Dismissal;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;

defined( 'ABSPATH' ) || exit;

/**
 * Records that a user closed, snoozed or turned off a prompt, and answers whether
 * it is hidden. Entries that expired more than a year ago are dropped on write, and
 * at most MAX_ENTRIES are kept per user (the most recent).
 */
final class Dismissals {

	const MAX_ENTRIES = 200;

	/**
	 * Store.
	 *
	 * @var DismissalStore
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
	 * @param DismissalStore $store Store.
	 * @param Clock          $clock Clock.
	 */
	public function __construct( DismissalStore $store, Clock $clock ) {
		$this->store = $store;
		$this->clock = $clock;
	}

	/**
	 * Closes a prompt for a user, as its policy says.
	 *
	 * @param int           $user_id User id.
	 * @param string        $id      Prompt id.
	 * @param DismissPolicy $policy  How long a close hides it.
	 * @return Dismissal|null The stored dismissal, null for no user or an invalid id.
	 */
	public function dismiss( int $user_id, string $id, DismissPolicy $policy ): ?Dismissal {
		if ( $user_id <= 0 || ! Dismissal::is_valid_id( $id ) ) {
			return null;
		}

		$now        = $this->clock->now();
		$dismissals = $this->store->all( $user_id );
		$previous   = $dismissals[ $id ] ?? null;
		$count      = null === $previous ? 1 : $previous->count() + 1;
		$expires_at = $policy->expires_at( $now, $count );

		$dismissal = null === $previous
			? new Dismissal( $id, $now, $expires_at, $count )
			: $previous->closed_again( $now, $expires_at );

		$dismissals[ $id ] = $dismissal;
		$this->save( $user_id, $dismissals, $now );

		return $dismissal;
	}

	/**
	 * Hides a prompt for a number of days ("Remind me later").
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 * @param int    $days    Days, at least 1.
	 */
	public function snooze( int $user_id, string $id, int $days ): ?Dismissal {
		return $this->dismiss( $user_id, $id, DismissPolicy::for_days( $days ) );
	}

	/**
	 * Hides a prompt for good ("Don't show again").
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 */
	public function forever( int $user_id, string $id ): ?Dismissal {
		return $this->dismiss( $user_id, $id, DismissPolicy::forever() );
	}

	/**
	 * Takes back the last close: the prompt shows again and the close no longer counts.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 */
	public function undo( int $user_id, string $id ): void {
		$dismissals = $this->store->all( $user_id );
		$current    = $dismissals[ $id ] ?? null;

		if ( null === $current ) {
			return;
		}

		$now = $this->clock->now();

		if ( $current->count() > 1 ) {
			// Earlier closes still count, but none of them hides the prompt any more.
			$dismissals[ $id ] = new Dismissal( $id, $current->dismissed_at(), $now, $current->count() - 1 );
		} else {
			unset( $dismissals[ $id ] );
		}

		$this->save( $user_id, $dismissals, $now );
	}

	/**
	 * Forgets everything about a prompt for a user.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 */
	public function forget( int $user_id, string $id ): void {
		$dismissals = $this->store->all( $user_id );

		if ( isset( $dismissals[ $id ] ) ) {
			unset( $dismissals[ $id ] );
			$this->save( $user_id, $dismissals, $this->clock->now() );
		}
	}

	/**
	 * A user's dismissal of a prompt, expired or not.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 */
	public function find( int $user_id, string $id ): ?Dismissal {
		return $this->store->all( $user_id )[ $id ] ?? null;
	}

	/**
	 * Whether a prompt is hidden for a user right now.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 */
	public function is_hidden( int $user_id, string $id ): bool {
		$dismissal = $this->find( $user_id, $id );

		return null !== $dismissal && $dismissal->is_active( $this->clock->now() );
	}

	/**
	 * When the user last closed any prompt, 0 if never. Used for a cool-down
	 * between prompts.
	 *
	 * @param int $user_id User id.
	 */
	public function last_dismissed_at( int $user_id ): int {
		$last = 0;

		foreach ( $this->store->all( $user_id ) as $dismissal ) {
			$last = max( $last, $dismissal->dismissed_at() );
		}

		return $last;
	}

	/**
	 * Saves dismissals, dropping stale entries and the oldest beyond the limit.
	 *
	 * @param int                      $user_id    User id.
	 * @param array<string, Dismissal> $dismissals Dismissals.
	 * @param int                      $now        Current time.
	 */
	private function save( int $user_id, array $dismissals, int $now ): void {
		$kept = array_filter(
			$dismissals,
			static function ( Dismissal $dismissal ) use ( $now ): bool {
				return ! $dismissal->is_stale( $now );
			}
		);

		if ( count( $kept ) > self::MAX_ENTRIES ) {
			uasort(
				$kept,
				static function ( Dismissal $a, Dismissal $b ): int {
					return $b->dismissed_at() <=> $a->dismissed_at();
				}
			);
			$kept = array_slice( $kept, 0, self::MAX_ENTRIES, true );
		}

		$this->store->save_all( $user_id, array_values( $kept ) );
	}
}
