<?php
/**
 * Links a guest shared during their session.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Maps cart fingerprints to the carts one guest shared, so sharing the same cart
 * again in the same session returns the same link. Carts of other guests are never
 * reused: all guests share one owner, so the owner cannot tell them apart.
 */
final class GuestShares {

	const LIMIT = 20;

	/**
	 * Cart id by fingerprint, oldest first.
	 *
	 * @var array<string, int>
	 */
	private $carts;

	/**
	 * Constructor.
	 *
	 * @param array<string, int> $carts Cart id by fingerprint.
	 */
	private function __construct( array $carts ) {
		$this->carts = $carts;
	}

	/**
	 * Builds the map from what the session stored, ignoring anything malformed.
	 *
	 * @param mixed $stored Session value.
	 */
	public static function from_array( $stored ): self {
		$carts = array();

		if ( is_array( $stored ) ) {
			foreach ( $stored as $fingerprint => $id ) {
				// PHP turns numeric string keys into integers.
				if ( '' !== (string) $fingerprint && is_numeric( $id ) && (int) $id > 0 ) {
					$carts[ (string) $fingerprint ] = (int) $id;
				}
			}
		}

		return new self( array_slice( $carts, -self::LIMIT, null, true ) );
	}

	/**
	 * Cart shared for a fingerprint, 0 if none.
	 *
	 * @param string $fingerprint Cart fingerprint.
	 */
	public function find( string $fingerprint ): int {
		return $this->carts[ $fingerprint ] ?? 0;
	}

	/**
	 * Copy that remembers a cart, dropping the oldest entries beyond the limit.
	 *
	 * @param string $fingerprint Cart fingerprint.
	 * @param int    $cart_id     Cart id.
	 */
	public function with( string $fingerprint, int $cart_id ): self {
		$carts = $this->carts;
		unset( $carts[ $fingerprint ] );
		$carts[ $fingerprint ] = $cart_id;

		return self::from_array( $carts );
	}

	/**
	 * Value to store in the session.
	 *
	 * @return array<string, int>
	 */
	public function to_array(): array {
		return $this->carts;
	}
}
