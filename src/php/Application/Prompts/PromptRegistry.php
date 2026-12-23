<?php
/**
 * All admin prompts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Prompts;

use Ankit\WCSSC\Contracts\DismissPolicies;
use Ankit\WCSSC\Domain\Prompts\DismissPolicy;
use Ankit\WCSSC\Domain\Prompts\Prompt;

defined( 'ABSPATH' ) || exit;

/**
 * Prompts the plugin adds, then the wcssc_prompts filter, applied once. Also says
 * how long closing each prompt hides it, so the dismiss route never trusts the
 * request for that.
 */
final class PromptRegistry implements DismissPolicies {

	/**
	 * Policy of prompts the registry does not know.
	 */
	const DEFAULT_DAYS = 30;

	/**
	 * Prompts added by the plugin, by id.
	 *
	 * @var array<string, Prompt>
	 */
	private $core = array();

	/**
	 * Filtered prompts, built on first use.
	 *
	 * @var array<string, Prompt>|null
	 */
	private $prompts = null;

	/**
	 * Adds a prompt; a later one with the same id replaces it.
	 *
	 * @param Prompt $prompt Prompt.
	 */
	public function add( Prompt $prompt ): void {
		$this->core[ $prompt->id() ] = $prompt;
		$this->prompts               = null;
	}

	/**
	 * Every prompt, by id.
	 *
	 * @return array<string, Prompt>
	 */
	public function all(): array {
		if ( null === $this->prompts ) {
			/**
			 * Filters the admin prompts: notices and teasers. Add a Prompt object or
			 * an array for Prompt::from_array() (id, placement, view, data,
			 * conditions, dismiss, priority, promotional); remove one by unsetting
			 * its id.
			 *
			 * @since 3.1.2
			 *
			 * @param array<string, Prompt|array<string, mixed>> $prompts Prompts by id.
			 */
			$filtered = (array) apply_filters( 'wcssc_prompts', $this->core );

			$this->prompts = array();
			foreach ( $filtered as $prompt ) {
				if ( is_array( $prompt ) ) {
					try {
						$prompt = Prompt::from_array( $prompt );
					} catch ( \InvalidArgumentException $e ) {
						continue;
					}
				}

				if ( $prompt instanceof Prompt ) {
					$this->prompts[ $prompt->id() ] = $prompt;
				}
			}
		}

		return $this->prompts;
	}

	/**
	 * A prompt by id.
	 *
	 * @param string $id Prompt id.
	 */
	public function get( string $id ): ?Prompt {
		return $this->all()[ $id ] ?? null;
	}

	/**
	 * Prompts of a placement, in registration order.
	 *
	 * @param string $placement Placement.
	 * @return Prompt[]
	 */
	public function for_placement( string $placement ): array {
		return array_values(
			array_filter(
				$this->all(),
				static function ( Prompt $prompt ) use ( $placement ): bool {
					return $prompt->placement() === $placement;
				}
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function for_prompt( string $id ): DismissPolicy {
		$prompt = $this->get( $id );
		$policy = null !== $prompt ? $prompt->dismiss_policy() : null;

		return $policy ?? DismissPolicy::for_days( self::DEFAULT_DAYS );
	}
}
