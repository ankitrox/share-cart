<?php
/**
 * Reads cart activity.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Analytics;

use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Domain\Event;
use Ankit\WCSSC\Domain\EventType;

defined( 'ABSPATH' ) || exit;

/**
 * Read side of the activity data, used by the admin overview, the cart activity
 * box and the wcssc/v2/stats route. Days are UTC days.
 */
class StatsService {

	/**
	 * Store.
	 *
	 * @var EventStore
	 */
	private $events;

	/**
	 * Constructor.
	 *
	 * @param EventStore $events Store.
	 */
	public function __construct( EventStore $events ) {
		$this->events = $events;
	}

	/**
	 * Raw totals, see EventStore::totals().
	 *
	 * @param \DateTimeImmutable                     $from     First day.
	 * @param \DateTimeImmutable                     $to       Last day (inclusive).
	 * @param string[]                               $group_by Fields.
	 * @param array{cart_id?: int, types?: string[]} $where    Filters.
	 * @return array<int, array<string, mixed>>
	 */
	public function totals( \DateTimeImmutable $from, \DateTimeImmutable $to, array $group_by = array( 'event_type' ), array $where = array() ): array {
		return $this->events->totals( $from, $to, $group_by, $where );
	}

	/**
	 * Summary of the last $days days, today included.
	 *
	 * @param int $days Days.
	 * @return array{from: string, to: string, counts: array<string, int>, revenue: array<string, float>, top_carts: array<int, array<string, mixed>>}
	 */
	public function overview( int $days = 30 ): array {
		list( $from, $to ) = $this->range( $days );

		$counts = array_fill_keys( EventType::core(), 0 );
		foreach ( $this->events->totals( $from, $to, array( 'event_type' ) ) as $row ) {
			$counts[ (string) $row['event_type'] ] = (int) $row['events'];
		}

		$revenue = array();
		$carts   = array();
		$rows    = $this->events->totals( $from, $to, array( 'cart_id', 'event_type', 'currency' ), array( 'types' => array( EventType::ORDER, EventType::REFUND ) ) );

		foreach ( $rows as $row ) {
			$currency             = '' !== $row['currency'] ? (string) $row['currency'] : get_woocommerce_currency();
			$revenue[ $currency ] = ( $revenue[ $currency ] ?? 0.0 ) + (float) $row['amount'];

			$id = (int) $row['cart_id'];
			if ( ! isset( $carts[ $id ] ) ) {
				$carts[ $id ] = array(
					'cart_id' => $id,
					'orders'  => 0,
					'revenue' => array(),
				);
			}
			if ( EventType::ORDER === $row['event_type'] ) {
				$carts[ $id ]['orders'] += (int) $row['events'];
			}
			$carts[ $id ]['revenue'][ $currency ] = ( $carts[ $id ]['revenue'][ $currency ] ?? 0.0 ) + (float) $row['amount'];
		}

		$base = get_woocommerce_currency();
		usort(
			$carts,
			static function ( array $a, array $b ) use ( $base ): int {
				return array( $b['revenue'][ $base ] ?? 0, $b['orders'] ) <=> array( $a['revenue'][ $base ] ?? 0, $a['orders'] );
			}
		);

		return array(
			'from'      => $from->format( 'Y-m-d' ),
			'to'        => $to->format( 'Y-m-d' ),
			'counts'    => $counts,
			'revenue'   => $revenue,
			'top_carts' => array_slice(
				array_values(
					array_filter(
						$carts,
						static function ( array $cart ): bool {
							return $cart['orders'] > 0;
						}
					)
				),
				0,
				5
			),
		);
	}

	/**
	 * Latest activity, optionally of one cart.
	 *
	 * @param int $limit   Maximum events.
	 * @param int $cart_id Cart id, 0 for all carts.
	 * @return Event[]
	 */
	public function recent( int $limit = 10, int $cart_id = 0 ): array {
		return $this->events->latest( $cart_id > 0 ? array( 'cart_id' => $cart_id ) : array(), $limit );
	}

	/**
	 * First and last day of the last $days days.
	 *
	 * @param int $days Days.
	 * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable}
	 */
	public function range( int $days ): array {
		$to = new \DateTimeImmutable( 'today', new \DateTimeZone( 'UTC' ) );

		return array( $to->modify( '-' . max( 0, $days - 1 ) . ' days' ), $to );
	}

	/**
	 * Human label of an event type.
	 *
	 * @param string $type Type.
	 */
	public static function label( string $type ): string {
		$labels = array(
			EventType::SHARE  => __( 'Link shared', 'wcssc' ),
			EventType::SAVE   => __( 'Cart saved', 'wcssc' ),
			EventType::DELETE => __( 'Saved cart deleted', 'wcssc' ),
			EventType::VIEW   => __( 'Link opened', 'wcssc' ),
			EventType::LOAD   => __( 'Added to a cart', 'wcssc' ),
			EventType::EMAIL  => __( 'Emailed', 'wcssc' ),
			EventType::ORDER  => __( 'Order', 'wcssc' ),
			EventType::REFUND => __( 'Refund', 'wcssc' ),
		);

		/**
		 * Filters the labels of event types, for types added by extensions.
		 *
		 * @since 3.0.0
		 *
		 * @param array<string, string> $labels Labels.
		 */
		$labels = (array) apply_filters( 'wcssc_event_type_labels', $labels );

		return isset( $labels[ $type ] ) ? (string) $labels[ $type ] : $type;
	}
}
