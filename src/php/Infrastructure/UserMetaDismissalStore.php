<?php
/**
 * Dismissals in user meta.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Contracts\DismissalStore;
use Ankit\WCSSC\Domain\Prompts\Dismissal;

defined( 'ABSPATH' ) || exit;

/**
 * Stores each user's dismissals in one user meta value: prompt id => at, until, count.
 */
final class UserMetaDismissalStore implements DismissalStore {

	const META_KEY = 'wcssc_dismissed_prompts';

	/**
	 * {@inheritDoc}
	 */
	public function all( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}

		$stored = get_user_meta( $user_id, self::META_KEY, true );

		if ( ! is_array( $stored ) ) {
			return array();
		}

		$dismissals = array();

		foreach ( $stored as $id => $value ) {
			$dismissal = Dismissal::from_array( (string) $id, $value );

			if ( null !== $dismissal ) {
				$dismissals[ $dismissal->id() ] = $dismissal;
			}
		}

		return $dismissals;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save_all( int $user_id, array $dismissals ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		$value = array();

		foreach ( $dismissals as $dismissal ) {
			if ( $dismissal instanceof Dismissal ) {
				$value[ $dismissal->id() ] = $dismissal->to_array();
			}
		}

		if ( array() === $value ) {
			delete_user_meta( $user_id, self::META_KEY );
			return;
		}

		update_user_meta( $user_id, self::META_KEY, $value );
	}
}
