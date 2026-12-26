<?php
/**
 * Event store contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Persistence for cart activity (shares, views, loads, orders…) and the daily totals
 * built from it. Reports read through StatsService, never through SQL of their own.
 */
interface EventStore {

	/**
	 * Group-by fields accepted by totals().
	 */
	const GROUP_FIELDS = array( 'day', 'event_type', 'cart_id', 'channel', 'currency', 'utm_source', 'utm_medium', 'utm_campaign' );

	/**
	 * Group-by fields that only the raw events hold. Grouping by one of them reads raw
	 * events for the whole range, so it covers only the days still kept (retention).
	 *
	 * @since 3.2.0
	 */
	const RAW_ONLY_FIELDS = array( 'utm_source', 'utm_medium', 'utm_campaign' );

	/**
	 * Stores an event.
	 *
	 * @param Event $event Event.
	 * @return Event The stored event, with its id.
	 */
	public function record( Event $event ): Event;

	/**
	 * Latest events, newest first.
	 *
	 * @param array{cart_id?: int, user_id?: int, types?: string[]} $where  Filters.
	 * @param int                                                   $limit  Maximum rows.
	 * @param int                                                   $offset Offset.
	 * @return Event[]
	 */
	public function latest( array $where = array(), int $limit = 20, int $offset = 0 ): array;

	/**
	 * Totals over whole store days (midnight to midnight in the time zone of
	 * Settings > General), from the daily table where it is filled in and from the
	 * raw events for the rest.
	 *
	 * Each row has the group-by fields plus events, uniques and amount. Uniques are
	 * distinct visitors per cart and day, so they are an estimate once summed.
	 *
	 * @param \DateTimeImmutable                     $from     First store day (its date is used).
	 * @param \DateTimeImmutable                     $to       Last store day, inclusive (its date is used).
	 * @param string[]                               $group_by Fields from GROUP_FIELDS.
	 * @param array{cart_id?: int, types?: string[]} $where    Filters.
	 * @return array<int, array<string, mixed>>
	 */
	public function totals( \DateTimeImmutable $from, \DateTimeImmutable $to, array $group_by = array( 'event_type' ), array $where = array() ): array;

	/**
	 * Rebuilds the daily totals of one store day from the raw events.
	 *
	 * @param \DateTimeImmutable $day Store day (its date is used).
	 * @return int Number of daily rows written.
	 */
	public function rollup( \DateTimeImmutable $day ): int;

	/**
	 * First store day whose raw events are not in the daily table yet, as local
	 * midnight in the store's time zone, or null before the first rollup.
	 */
	public function rolled_until(): ?\DateTimeImmutable;

	/**
	 * Records that every store day before $day is in the daily table.
	 *
	 * @param \DateTimeImmutable $day Store day (its date is used).
	 */
	public function mark_rolled_until( \DateTimeImmutable $day ): void;

	/**
	 * Time of the oldest raw event (UTC), or null when there is none.
	 */
	public function oldest(): ?\DateTimeImmutable;

	/**
	 * Deletes raw events older than a time. Only events of store days that were rolled
	 * up are deleted.
	 *
	 * @param \DateTimeImmutable $before Cut-off.
	 * @param int                $limit  Batch size.
	 * @return int Number of deleted events.
	 */
	public function prune( \DateTimeImmutable $before, int $limit ): int;

	/**
	 * Removes the link between a user and their events (privacy erasure).
	 *
	 * @param int $user_id User.
	 * @return int Number of updated events.
	 */
	public function anonymize_user( int $user_id ): int;
}
