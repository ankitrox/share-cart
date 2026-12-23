<?php
/**
 * What a prompt's buttons do.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Prompts;

use Ankit\WCSSC\Contracts\DismissPolicies;
use Ankit\WCSSC\Domain\Prompts\Dismissal;

defined( 'ABSPATH' ) || exit;

/**
 * Runs a prompt button's action for a user, for the REST route and the no-JS link
 * alike: close (the prompt's own policy), snooze for some days, hide for good, or
 * undo the last close.
 */
final class PromptActions {

	const CLOSE   = 'close';
	const SNOOZE  = 'snooze';
	const FOREVER = 'forever';
	const UNDO    = 'undo';

	const ACTIONS = array( self::CLOSE, self::SNOOZE, self::FOREVER, self::UNDO );

	const MAX_SNOOZE_DAYS = 365;

	/**
	 * Dismissals.
	 *
	 * @var Dismissals
	 */
	private $dismissals;

	/**
	 * Policies.
	 *
	 * @var DismissPolicies
	 */
	private $policies;

	/**
	 * Constructor.
	 *
	 * @param Dismissals      $dismissals Dismissals.
	 * @param DismissPolicies $policies   Policies.
	 */
	public function __construct( Dismissals $dismissals, DismissPolicies $policies ) {
		$this->dismissals = $dismissals;
		$this->policies   = $policies;
	}

	/**
	 * Whether an action and its days are acceptable.
	 *
	 * @param string $id     Prompt id.
	 * @param string $action Action.
	 * @param int    $days   Days, for snooze.
	 */
	public function is_valid( string $id, string $action, int $days = 0 ): bool {
		if ( ! Dismissal::is_valid_id( $id ) || ! in_array( $action, self::ACTIONS, true ) ) {
			return false;
		}

		return self::SNOOZE !== $action || ( $days >= 1 && $days <= self::MAX_SNOOZE_DAYS );
	}

	/**
	 * Runs an action.
	 *
	 * @param int    $user_id User id.
	 * @param string $id      Prompt id.
	 * @param string $action  Action.
	 * @param int    $days    Days, for snooze.
	 * @return Dismissal|null The dismissal now stored, null after undo or for an invalid request.
	 */
	public function run( int $user_id, string $id, string $action, int $days = 0 ): ?Dismissal {
		if ( $user_id <= 0 || ! $this->is_valid( $id, $action, $days ) ) {
			return null;
		}

		switch ( $action ) {
			case self::SNOOZE:
				return $this->dismissals->snooze( $user_id, $id, $days );
			case self::FOREVER:
				return $this->dismissals->forever( $user_id, $id );
			case self::UNDO:
				$this->dismissals->undo( $user_id, $id );
				return $this->dismissals->is_hidden( $user_id, $id ) ? $this->dismissals->find( $user_id, $id ) : null;
			default:
				return $this->dismissals->dismiss( $user_id, $id, $this->policies->for_prompt( $id ) );
		}
	}
}
