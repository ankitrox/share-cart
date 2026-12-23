<?php
/**
 * A prompt one user closed.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts;

use Ankit\WCSSC\Domain\Identifier;

defined( 'ABSPATH' ) || exit;

/**
 * When a user last closed a prompt, until when it stays hidden and how many times
 * they closed it. An entry outlives its expiry (see is_stale()) so that the count
 * still counts when the prompt is closed again.
 */
final class Dismissal {

	/**
	 * Seconds an expired entry is kept, so its count still applies.
	 */
	const RETENTION = 365 * DismissPolicy::DAY;

	/**
	 * Longest prompt id.
	 */
	const MAX_ID_LENGTH = Identifier::MAX_LENGTH;

	/**
	 * Prompt id.
	 *
	 * @var string
	 */
	private $id;

	/**
	 * Time of the last close.
	 *
	 * @var int
	 */
	private $dismissed_at;

	/**
	 * Hidden until this time; 0 for good.
	 *
	 * @var int
	 */
	private $expires_at;

	/**
	 * Number of closes.
	 *
	 * @var int
	 */
	private $count;

	/**
	 * Constructor.
	 *
	 * @param string $id           Prompt id.
	 * @param int    $dismissed_at Time of the last close.
	 * @param int    $expires_at   Hidden until; 0 for good.
	 * @param int    $count        Number of closes.
	 *
	 * @throws \InvalidArgumentException When the id is not a valid prompt id.
	 */
	public function __construct( string $id, int $dismissed_at, int $expires_at, int $count = 1 ) {
		if ( ! self::is_valid_id( $id ) ) {
			throw new \InvalidArgumentException( 'Invalid prompt id.' );
		}

		$this->id           = $id;
		$this->dismissed_at = max( 0, $dismissed_at );
		$this->expires_at   = max( 0, $expires_at );
		$this->count        = max( 1, $count );
	}

	/**
	 * Whether a string can be a prompt id: lower-case letters, digits, dashes and
	 * underscores, at most MAX_ID_LENGTH characters.
	 *
	 * @param string $id Candidate.
	 */
	public static function is_valid_id( string $id ): bool {
		return Identifier::is_valid( $id );
	}

	/**
	 * Builds a dismissal from its stored form, null if malformed.
	 *
	 * @param string $id     Prompt id.
	 * @param mixed  $stored Stored value: at, until and count.
	 */
	public static function from_array( string $id, $stored ): ?self {
		if ( ! self::is_valid_id( $id ) || ! is_array( $stored ) || ! isset( $stored['at'], $stored['until'] ) ) {
			return null;
		}

		if ( ! is_numeric( $stored['at'] ) || ! is_numeric( $stored['until'] ) ) {
			return null;
		}

		$count = isset( $stored['count'] ) && is_numeric( $stored['count'] ) ? (int) $stored['count'] : 1;

		return new self( $id, (int) $stored['at'], (int) $stored['until'], $count );
	}

	/**
	 * Stored form.
	 *
	 * @return array{at: int, until: int, count: int}
	 */
	public function to_array(): array {
		return array(
			'at'    => $this->dismissed_at,
			'until' => $this->expires_at,
			'count' => $this->count,
		);
	}

	/**
	 * Prompt id.
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * Time of the last close.
	 */
	public function dismissed_at(): int {
		return $this->dismissed_at;
	}

	/**
	 * Hidden until this time; 0 for good.
	 */
	public function expires_at(): int {
		return $this->expires_at;
	}

	/**
	 * Number of closes.
	 */
	public function count(): int {
		return $this->count;
	}

	/**
	 * Whether the prompt is hidden for good.
	 */
	public function is_permanent(): bool {
		return 0 === $this->expires_at;
	}

	/**
	 * Whether the prompt is still hidden.
	 *
	 * @param int $now Current time.
	 */
	public function is_active( int $now ): bool {
		return $this->is_permanent() || $now < $this->expires_at;
	}

	/**
	 * Whether the entry expired long enough ago to be dropped.
	 *
	 * @param int $now Current time.
	 */
	public function is_stale( int $now ): bool {
		return ! $this->is_permanent() && $now >= $this->expires_at + self::RETENTION;
	}

	/**
	 * The dismissal after one more close.
	 *
	 * @param int $now        Time of the close.
	 * @param int $expires_at Hidden until; 0 for good.
	 */
	public function closed_again( int $now, int $expires_at ): self {
		return new self( $this->id, $now, $expires_at, $this->count + 1 );
	}
}
