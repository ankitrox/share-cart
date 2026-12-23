<?php
/**
 * What prompt conditions look at.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts;

defined( 'ABSPATH' ) || exit;

/**
 * The current screen, user and time, when the plugin was installed, and the
 * store's activity. Activity counts and capability checks are callbacks, run at
 * most once per question, so conditions that are never reached cost nothing.
 */
final class PromptContext {

	/**
	 * Screen id.
	 *
	 * @var string
	 */
	private $screen;

	/**
	 * User id.
	 *
	 * @var int
	 */
	private $user_id;

	/**
	 * Current time.
	 *
	 * @var int
	 */
	private $now;

	/**
	 * When the plugin was installed; 0 if unknown.
	 *
	 * @var int
	 */
	private $installed_at;

	/**
	 * Counts events: ( string $type, int $days ) => int.
	 *
	 * @var callable
	 */
	private $count_events;

	/**
	 * Checks a capability: ( string $capability ) => bool.
	 *
	 * @var callable
	 */
	private $can;

	/**
	 * Checks what the user has seen: ( string $key ) => bool.
	 *
	 * @var callable|null
	 */
	private $has_seen;

	/**
	 * Answers already computed.
	 *
	 * @var array<string, int|bool>
	 */
	private $memo = array();

	/**
	 * Constructor.
	 *
	 * @param string   $screen       Screen id.
	 * @param int      $user_id      User id.
	 * @param int      $now          Current time.
	 * @param int      $installed_at When the plugin was installed; 0 if unknown.
	 * @param callable $count_events ( string $type, int $days ) => int.
	 * @param callable $can          ( string $capability ) => bool.
	 * @param callable $has_seen     ( string $key ) => bool; without it nothing counts as seen.
	 */
	public function __construct( string $screen, int $user_id, int $now, int $installed_at, callable $count_events, callable $can, ?callable $has_seen = null ) {
		$this->screen       = $screen;
		$this->user_id      = $user_id;
		$this->now          = $now;
		$this->installed_at = $installed_at;
		$this->count_events = $count_events;
		$this->can          = $can;
		$this->has_seen     = $has_seen;
	}

	/**
	 * Screen id.
	 */
	public function screen(): string {
		return $this->screen;
	}

	/**
	 * User id.
	 */
	public function user_id(): int {
		return $this->user_id;
	}

	/**
	 * Current time.
	 */
	public function now(): int {
		return $this->now;
	}

	/**
	 * When the plugin was installed; 0 if unknown.
	 */
	public function installed_at(): int {
		return $this->installed_at;
	}

	/**
	 * Events of a type in the last days, today included.
	 *
	 * @param string $type Event type.
	 * @param int    $days Days.
	 */
	public function event_count( string $type, int $days ): int {
		$key = 'events:' . $type . ':' . $days;

		if ( ! isset( $this->memo[ $key ] ) ) {
			$this->memo[ $key ] = (int) call_user_func( $this->count_events, $type, $days );
		}

		return (int) $this->memo[ $key ];
	}

	/**
	 * Whether the user has a capability.
	 *
	 * @param string $capability Capability.
	 */
	public function can( string $capability ): bool {
		$key = 'can:' . $capability;

		if ( ! isset( $this->memo[ $key ] ) ) {
			$this->memo[ $key ] = (bool) call_user_func( $this->can, $capability );
		}

		return (bool) $this->memo[ $key ];
	}

	/**
	 * Whether the user has seen a key (Application\Seen\SeenTracker).
	 *
	 * @param string $key Seen key.
	 */
	public function has_seen( string $key ): bool {
		if ( null === $this->has_seen ) {
			return false;
		}

		$memo = 'seen:' . $key;

		if ( ! isset( $this->memo[ $memo ] ) ) {
			$this->memo[ $memo ] = (bool) call_user_func( $this->has_seen, $key );
		}

		return (bool) $this->memo[ $memo ];
	}
}
