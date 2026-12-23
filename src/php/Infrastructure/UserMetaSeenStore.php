<?php
/**
 * Seen items in user meta.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Contracts\SeenStore;
use Ankit\WCSSC\Domain\Seen\SeenItems;

defined( 'ABSPATH' ) || exit;

/**
 * Stores what each user has seen in one user meta value: key => first-seen time.
 */
final class UserMetaSeenStore implements SeenStore {

	const META_KEY = 'wcssc_seen';

	/**
	 * {@inheritDoc}
	 */
	public function get( int $user_id ): SeenItems {
		return SeenItems::from_array( $user_id > 0 ? get_user_meta( $user_id, self::META_KEY, true ) : array() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function save( int $user_id, SeenItems $items ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		if ( array() === $items->to_array() ) {
			delete_user_meta( $user_id, self::META_KEY );
			return;
		}

		update_user_meta( $user_id, self::META_KEY, $items->to_array() );
	}
}
