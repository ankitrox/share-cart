<?php
/**
 * Context of the current admin request.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Prompts;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Contracts\Clock;
use Ankit\WCSSC\Domain\Prompts\PromptContext;
use Ankit\WCSSC\Install\Upgrader;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the PromptContext of the current admin screen and user, once per request.
 */
final class PromptContextFactory {

	/**
	 * Stats.
	 *
	 * @var StatsService
	 */
	private $stats;

	/**
	 * Clock.
	 *
	 * @var Clock
	 */
	private $clock;

	/**
	 * What users have seen.
	 *
	 * @var SeenTracker|null
	 */
	private $seen;

	/**
	 * Context of this request.
	 *
	 * @var PromptContext|null
	 */
	private $current = null;

	/**
	 * Constructor.
	 *
	 * @param StatsService     $stats Stats.
	 * @param Clock            $clock Clock.
	 * @param SeenTracker|null $seen  What users have seen.
	 */
	public function __construct( StatsService $stats, Clock $clock, ?SeenTracker $seen = null ) {
		$this->stats = $stats;
		$this->clock = $clock;
		$this->seen  = $seen;
	}

	/**
	 * Context of the current screen and user.
	 */
	public function current(): PromptContext {
		if ( null === $this->current ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$stats  = $this->stats;
			$seen   = $this->seen;
			$user   = get_current_user_id();

			$this->current = new PromptContext(
				$screen ? (string) $screen->id : '',
				$user,
				$this->clock->now(),
				(int) get_option( Upgrader::INSTALLED_AT_OPTION, 0 ),
				static function ( string $type, int $days ) use ( $stats ): int {
					list( $from, $to ) = $stats->range( $days );
					$rows              = $stats->totals( $from, $to, array( 'event_type' ), array( 'types' => array( $type ) ) );

					return (int) array_sum( array_column( $rows, 'events' ) );
				},
				static function ( string $capability ): bool {
					return current_user_can( $capability ); // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- capability chosen by the prompt.
				},
				static function ( string $key ) use ( $seen, $user ): bool {
					return null !== $seen && $seen->has_seen( $user, $key );
				}
			);
		}

		return $this->current;
	}
}
