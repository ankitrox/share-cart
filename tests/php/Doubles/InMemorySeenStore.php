<?php
namespace Ankit\WCSSC\Tests\Doubles;

use Ankit\WCSSC\Contracts\SeenStore;
use Ankit\WCSSC\Domain\Seen\SeenItems;

/**
 * Seen store for unit tests.
 */
class InMemorySeenStore implements SeenStore {

	/**
	 * Stored form by user.
	 *
	 * @var array<int, array<string, int>>
	 */
	public $data = array();

	public function get( int $user_id ): SeenItems {
		return SeenItems::from_array( $this->data[ $user_id ] ?? array() );
	}

	public function save( int $user_id, SeenItems $items ): void {
		$this->data[ $user_id ] = $items->to_array();
	}
}
