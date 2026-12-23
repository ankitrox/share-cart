<?php
/**
 * An admin prompt.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts;

use Ankit\WCSSC\Contracts\PromptCondition;

defined( 'ABSPATH' ) || exit;

/**
 * A notice, card or one-line teaser shown at a placement of the admin when its
 * conditions pass. A prompt with a dismiss policy can be closed; one without is
 * always shown while its conditions pass. Promotional prompts all go away when
 * promotions are turned off (see Application\Prompts\PromotionsGate).
 */
final class Prompt {

	/**
	 * Views the admin can render.
	 */
	const VIEWS = array( 'notice', 'banner', 'card', 'line', 'popover' );

	/**
	 * Prompt id.
	 *
	 * @var string
	 */
	private $id;

	/**
	 * Placement: "notice" or a slot name.
	 *
	 * @var string
	 */
	private $placement;

	/**
	 * View.
	 *
	 * @var string
	 */
	private $view;

	/**
	 * Higher shows first.
	 *
	 * @var int
	 */
	private $priority;

	/**
	 * Policy of its close button; null if it cannot be closed.
	 *
	 * @var DismissPolicy|null
	 */
	private $dismiss;

	/**
	 * Conditions, all needed.
	 *
	 * @var PromptCondition[]
	 */
	private $conditions;

	/**
	 * Whether it promotes something.
	 *
	 * @var bool
	 */
	private $promotional;

	/**
	 * Data for the view (title, text, links…).
	 *
	 * @var array<string, mixed>
	 */
	private $data;

	/**
	 * Constructor.
	 *
	 * @param string               $id          Prompt id (lower-case letters, digits, - and _).
	 * @param string               $placement   "notice" or a slot name.
	 * @param string               $view        One of VIEWS.
	 * @param array<string, mixed> $data        Data for the view.
	 * @param PromptCondition[]    $conditions  Conditions, all needed; cheap ones first.
	 * @param DismissPolicy|null   $dismiss     Policy of its close button; null if it cannot be closed.
	 * @param int                  $priority    Higher shows first.
	 * @param bool                 $promotional Whether it promotes something.
	 *
	 * @throws \InvalidArgumentException When the id, placement, view or a condition is invalid.
	 */
	public function __construct( string $id, string $placement, string $view, array $data = array(), array $conditions = array(), ?DismissPolicy $dismiss = null, int $priority = 10, bool $promotional = false ) {
		if ( ! Dismissal::is_valid_id( $id ) ) {
			throw new \InvalidArgumentException( 'Invalid prompt id.' );
		}

		if ( ! Dismissal::is_valid_id( $placement ) ) {
			throw new \InvalidArgumentException( 'Invalid prompt placement.' );
		}

		if ( ! in_array( $view, self::VIEWS, true ) ) {
			throw new \InvalidArgumentException( 'Invalid prompt view.' );
		}

		foreach ( $conditions as $condition ) {
			if ( ! $condition instanceof PromptCondition ) {
				throw new \InvalidArgumentException( 'Prompt conditions must implement PromptCondition.' );
			}
		}

		$this->id          = $id;
		$this->placement   = $placement;
		$this->view        = $view;
		$this->data        = $data;
		$this->conditions  = array_values( $conditions );
		$this->dismiss     = $dismiss;
		$this->priority    = $priority;
		$this->promotional = $promotional;
	}

	/**
	 * Builds a prompt from an array, as add-ons pass them to the wcssc_prompts
	 * filter: id, placement, view, data, conditions, dismiss, priority, promotional.
	 * dismiss is a DismissPolicy, a number of days, "forever", or false/null for none.
	 *
	 * @param array<string, mixed> $args Arguments.
	 *
	 * @throws \InvalidArgumentException When an argument is invalid.
	 */
	public static function from_array( array $args ): self {
		$dismiss = $args['dismiss'] ?? null;

		if ( 'forever' === $dismiss ) {
			$dismiss = DismissPolicy::forever();
		} elseif ( is_int( $dismiss ) && $dismiss > 0 ) {
			$dismiss = DismissPolicy::for_days( $dismiss );
		} elseif ( ! $dismiss instanceof DismissPolicy ) {
			$dismiss = null;
		}

		return new self(
			(string) ( $args['id'] ?? '' ),
			(string) ( $args['placement'] ?? '' ),
			(string) ( $args['view'] ?? '' ),
			is_array( $args['data'] ?? null ) ? $args['data'] : array(),
			is_array( $args['conditions'] ?? null ) ? $args['conditions'] : array(),
			$dismiss,
			(int) ( $args['priority'] ?? 10 ),
			! empty( $args['promotional'] )
		);
	}

	/**
	 * Prompt id.
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * Placement.
	 */
	public function placement(): string {
		return $this->placement;
	}

	/**
	 * View.
	 */
	public function view(): string {
		return $this->view;
	}

	/**
	 * Data for the view.
	 *
	 * @return array<string, mixed>
	 */
	public function data(): array {
		return $this->data;
	}

	/**
	 * Higher shows first.
	 */
	public function priority(): int {
		return $this->priority;
	}

	/**
	 * Policy of its close button; null if it cannot be closed.
	 */
	public function dismiss_policy(): ?DismissPolicy {
		return $this->dismiss;
	}

	/**
	 * Whether it can be closed.
	 */
	public function is_dismissible(): bool {
		return null !== $this->dismiss;
	}

	/**
	 * Whether it promotes something.
	 */
	public function is_promotional(): bool {
		return $this->promotional;
	}

	/**
	 * Whether every condition passes. Stops at the first that fails.
	 *
	 * @param PromptContext $context Context.
	 */
	public function passes( PromptContext $context ): bool {
		foreach ( $this->conditions as $condition ) {
			if ( ! $condition->passes( $context ) ) {
				return false;
			}
		}

		return true;
	}
}
