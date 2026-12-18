<?php
/**
 * Cart repository contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * Persistence for shared and saved carts. Services depend on this, never on posts.
 */
interface CartRepository {

	/**
	 * Finds a cart by id.
	 *
	 * @param int $id Cart id.
	 */
	public function find( int $id ): ?SharedCart;

	/**
	 * Finds a cart by its public token (the slug in its URL).
	 *
	 * @param string $token Token.
	 */
	public function find_by_token( string $token ): ?SharedCart;

	/**
	 * Finds an existing shared cart with the same contents for the same author.
	 *
	 * @param string $fingerprint Contents fingerprint.
	 * @param int    $author_id   Author.
	 */
	public function find_shared_by_fingerprint( string $fingerprint, int $author_id ): ?SharedCart;

	/**
	 * Saved carts of one user, newest first.
	 *
	 * @param int $author_id Author.
	 * @param int $limit     Maximum number of carts.
	 * @return SharedCart[]
	 */
	public function find_saved_by_author( int $author_id, int $limit = 100 ): array;

	/**
	 * Inserts or updates a cart.
	 *
	 * @param SharedCart $cart Cart.
	 * @return SharedCart The stored cart, with its id and final token.
	 */
	public function save( SharedCart $cart ): SharedCart;

	/**
	 * Deletes a cart permanently.
	 *
	 * @param int $id Cart id.
	 */
	public function delete( int $id ): bool;

	/**
	 * Increments a counter (views, loads, orders).
	 *
	 * @param int    $id   Cart id.
	 * @param string $stat Counter name.
	 */
	public function increment_stat( int $id, string $stat ): void;

	/**
	 * Ids of shared (not saved) carts created before a date, oldest id first.
	 *
	 * @param \DateTimeImmutable $before Cut-off.
	 * @param int                $limit  Batch size.
	 * @param int                $offset Number of matching carts to skip (those kept on an earlier pass).
	 * @return int[]
	 */
	public function find_expired_shared_ids( \DateTimeImmutable $before, int $limit, int $offset = 0 ): array;

	/**
	 * Ids of carts still stored in the 2.x format.
	 *
	 * @param int $limit Batch size.
	 * @return int[]
	 */
	public function find_legacy_ids( int $limit ): array;

	/**
	 * Public URL of a cart.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function url( SharedCart $cart ): string;
}
