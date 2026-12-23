<?php
namespace Ankit\WCSSC\Tests\Doubles;

use Ankit\WCSSC\Contracts\DismissalStore;

/**
 * Dismissal store for unit tests.
 */
class InMemoryDismissalStore implements DismissalStore {

	/**
	 * Dismissals by user, then prompt id.
	 *
	 * @var array<int, array<string, \Ankit\WCSSC\Domain\Prompts\Dismissal>>
	 */
	public $data = array();

	/**
	 * Number of saves.
	 *
	 * @var int
	 */
	public $writes = 0;

	public function all( int $user_id ): array {
		return $this->data[ $user_id ] ?? array();
	}

	public function save_all( int $user_id, array $dismissals ): void {
		++$this->writes;
		$this->data[ $user_id ] = array();
		foreach ( $dismissals as $dismissal ) {
			$this->data[ $user_id ][ $dismissal->id() ] = $dismissal;
		}
	}
}
