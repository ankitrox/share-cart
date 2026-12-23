<?php
/**
 * Picks the prompts to show.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Prompts;

use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * For a placement: the prompts the gate allows, the user has not closed and whose
 * conditions pass, highest priority first. After the user closes any promotional
 * prompt, no promotional prompt shows to them for a cool-down period.
 */
final class PromptSelector {

	const COOLDOWN_DAYS = 7;

	/**
	 * Registry.
	 *
	 * @var PromptRegistry
	 */
	private $registry;

	/**
	 * Dismissals.
	 *
	 * @var Dismissals
	 */
	private $dismissals;

	/**
	 * Gate.
	 *
	 * @var PromotionsGate
	 */
	private $gate;

	/**
	 * Cool-down in seconds.
	 *
	 * @var int
	 */
	private $cooldown;

	/**
	 * Constructor.
	 *
	 * @param PromptRegistry $registry      Registry.
	 * @param Dismissals     $dismissals    Dismissals.
	 * @param PromotionsGate $gate          Gate.
	 * @param int            $cooldown_days Days without promotions after one is closed.
	 */
	public function __construct( PromptRegistry $registry, Dismissals $dismissals, PromotionsGate $gate, int $cooldown_days = self::COOLDOWN_DAYS ) {
		$this->registry   = $registry;
		$this->dismissals = $dismissals;
		$this->gate       = $gate;
		$this->cooldown   = max( 0, $cooldown_days ) * DismissPolicy::DAY;
	}

	/**
	 * Prompts to show at a placement.
	 *
	 * @param string        $placement Placement.
	 * @param PromptContext $context   Context.
	 * @param int           $limit     Most prompts to return.
	 * @return Prompt[]
	 */
	public function select( string $placement, PromptContext $context, int $limit = 1 ): array {
		$candidates = $this->registry->for_placement( $placement );
		$positions  = array_keys( $candidates );

		// Highest priority first; registration order among equals.
		usort(
			$positions,
			static function ( int $a, int $b ) use ( $candidates ): int {
				return array( $candidates[ $b ]->priority(), $a ) <=> array( $candidates[ $a ]->priority(), $b );
			}
		);
		$candidates = array_map(
			static function ( int $position ) use ( $candidates ): Prompt {
				return $candidates[ $position ];
			},
			$positions
		);

		$selected = array();
		$user     = $context->user_id();

		foreach ( $candidates as $prompt ) {
			if ( count( $selected ) >= $limit ) {
				break;
			}

			// Cheap checks first; conditions may query activity.
			if ( ! $this->gate->allows( $prompt, $context ) ) {
				continue;
			}

			if ( $prompt->is_dismissible() && $this->dismissals->is_hidden( $user, $prompt->id() ) ) {
				continue;
			}

			if ( $prompt->is_promotional() && $this->in_cooldown( $context ) ) {
				continue;
			}

			if ( $prompt->passes( $context ) ) {
				$selected[] = $prompt;
			}
		}

		return $selected;
	}

	/**
	 * Whether the user closed a prompt too recently for another promotion.
	 *
	 * @param PromptContext $context Context.
	 */
	private function in_cooldown( PromptContext $context ): bool {
		if ( 0 === $this->cooldown ) {
			return false;
		}

		$last = $this->dismissals->last_dismissed_at( $context->user_id() );

		return $last > 0 && $context->now() - $last < $this->cooldown;
	}
}
