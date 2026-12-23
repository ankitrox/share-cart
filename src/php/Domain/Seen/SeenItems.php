<?php
/**
 * What one user has seen.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Seen;

use Ankit\WCSSC\Domain\Identifier;

defined( 'ABSPATH' ) || exit;

/**
 * Keys of things a user has seen (a tab, a feature, a page) and when they first
 * saw each one. Immutable; at most LIMIT keys, the oldest dropped first.
 */
final class SeenItems {

	const LIMIT = 200;

	/**
	 * First-seen time by key, oldest first.
	 *
	 * @var array<string, int>
	 */
	private $items;

	/**
	 * Constructor.
	 *
	 * @param array<string, int> $items First-seen time by key.
	 */
	private function __construct( array $items ) {
		$this->items = $items;
	}

	/**
	 * Builds the set from its stored form, ignoring anything malformed.
	 *
	 * @param mixed $stored Stored value.
	 */
	public static function from_array( $stored ): self {
		$items = array();

		if ( is_array( $stored ) ) {
			foreach ( $stored as $key => $time ) {
				$key = (string) $key;
				if ( Identifier::is_valid( $key ) && is_numeric( $time ) && (int) $time > 0 ) {
					$items[ $key ] = (int) $time;
				}
			}
		}

		asort( $items );

		return new self( array_slice( $items, -self::LIMIT, null, true ) );
	}

	/**
	 * Whether a key was seen.
	 *
	 * @param string $key Key.
	 */
	public function has( string $key ): bool {
		return isset( $this->items[ $key ] );
	}

	/**
	 * When a key was first seen, 0 if never.
	 *
	 * @param string $key Key.
	 */
	public function seen_at( string $key ): int {
		return $this->items[ $key ] ?? 0;
	}

	/**
	 * Copy with a key seen at a time. A key seen before keeps its first time.
	 *
	 * @param string $key  Key.
	 * @param int    $time Time.
	 */
	public function with( string $key, int $time ): self {
		if ( $this->has( $key ) ) {
			return $this;
		}

		$items         = $this->items;
		$items[ $key ] = $time;

		return self::from_array( $items );
	}

	/**
	 * Copy without a key.
	 *
	 * @param string $key Key.
	 */
	public function without( string $key ): self {
		$items = $this->items;
		unset( $items[ $key ] );

		return new self( $items );
	}

	/**
	 * Stored form.
	 *
	 * @return array<string, int>
	 */
	public function to_array(): array {
		return $this->items;
	}
}
