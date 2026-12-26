<?php
namespace Ankit\WCSSC\Tests\Doubles;

use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Domain\Event;

/**
 * Event store for unit tests: records what the services ask of it.
 */
class InMemoryEventStore implements EventStore {

	/**
	 * Oldest raw event, or null.
	 *
	 * @var \DateTimeImmutable|null
	 */
	public $oldest;

	/**
	 * Rolled-until marker, as stored (Y-m-d) or null.
	 *
	 * @var string|null
	 */
	public $rolled;

	/**
	 * Days passed to rollup(), Y-m-d.
	 *
	 * @var string[]
	 */
	public $rolled_up = array();

	/**
	 * Zone used to turn the marker back into a date.
	 *
	 * @var \DateTimeZone
	 */
	private $zone;

	public function __construct( ?\DateTimeZone $zone = null ) {
		$this->zone = $zone ? $zone : new \DateTimeZone( 'UTC' );
	}

	public function record( Event $event ): Event {
		return $event;
	}

	public function latest( array $where = array(), int $limit = 20, int $offset = 0 ): array {
		return array();
	}

	public function totals( \DateTimeImmutable $from, \DateTimeImmutable $to, array $group_by = array( 'event_type' ), array $where = array() ): array {
		return array();
	}

	public function rollup( \DateTimeImmutable $day ): int {
		$this->rolled_up[] = $day->format( 'Y-m-d' );
		return 1;
	}

	public function rolled_until(): ?\DateTimeImmutable {
		return null === $this->rolled ? null : new \DateTimeImmutable( $this->rolled . ' 00:00:00', $this->zone );
	}

	public function mark_rolled_until( \DateTimeImmutable $day ): void {
		$this->rolled = $day->format( 'Y-m-d' );
	}

	public function oldest(): ?\DateTimeImmutable {
		return $this->oldest;
	}

	public function prune( \DateTimeImmutable $before, int $limit ): int {
		return 0;
	}

	public function anonymize_user( int $user_id ): int {
		return 0;
	}
}
