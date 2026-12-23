<?php
/**
 * Seen items store contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\Seen\SeenItems;

defined( 'ABSPATH' ) || exit;

/**
 * Persistence for what each user has seen.
 */
interface SeenStore {

	/**
	 * What a user has seen.
	 *
	 * @param int $user_id User id.
	 */
	public function get( int $user_id ): SeenItems;

	/**
	 * Replaces what a user has seen; an empty set removes the stored value.
	 *
	 * @param int       $user_id User id.
	 * @param SeenItems $items   Items.
	 */
	public function save( int $user_id, SeenItems $items ): void;
}
