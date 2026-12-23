<?php
/**
 * Dismissal store contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\Prompts\Dismissal;

defined( 'ABSPATH' ) || exit;

/**
 * Persistence for the prompts each user closed. Plain reads and writes of the
 * whole set: Application\Prompts\Dismissals decides what to keep.
 */
interface DismissalStore {

	/**
	 * A user's dismissals.
	 *
	 * @param int $user_id User id.
	 * @return array<string, Dismissal> Keyed by prompt id.
	 */
	public function all( int $user_id ): array;

	/**
	 * Replaces a user's dismissals.
	 *
	 * @param int         $user_id    User id.
	 * @param Dismissal[] $dismissals Dismissals; an empty list removes the stored value.
	 */
	public function save_all( int $user_id, array $dismissals ): void;
}
