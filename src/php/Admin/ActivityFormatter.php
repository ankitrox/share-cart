<?php
/**
 * Formats activity for admin screens.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Cart names, amounts and event rows shared by the overview and the cart screen.
 */
final class ActivityFormatter {

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Constructor.
	 *
	 * @param CartRepository $carts Repository.
	 */
	public function __construct( CartRepository $carts ) {
		$this->carts = $carts;
	}

	/**
	 * Linked cart name: the saved name, or "Shared link #id".
	 *
	 * @param int $cart_id Cart id.
	 */
	public function cart_link( int $cart_id ): string {
		$cart = $cart_id > 0 ? $this->carts->find( $cart_id ) : null;

		if ( ! $cart ) {
			/* translators: %d: cart id. */
			return esc_html( sprintf( __( 'Deleted cart #%d', 'wcssc' ), $cart_id ) );
		}

		/* translators: %d: cart id. */
		$name = $cart->is_saved() ? $cart->title() : sprintf( __( 'Shared link #%d', 'wcssc' ), $cart_id );
		$url  = get_edit_post_link( $cart_id );

		return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
	}

	/**
	 * Money in one or more currencies.
	 *
	 * @param array<string, float> $amounts Amounts keyed by currency.
	 */
	public function money( array $amounts ): string {
		if ( ! $amounts ) {
			return wp_kses_post( wc_price( 0 ) );
		}

		$base = get_woocommerce_currency();
		uksort(
			$amounts,
			static function ( $a, $b ) use ( $base ): int {
				return ( $b === $base ) <=> ( $a === $base );
			}
		);

		$parts = array();
		foreach ( $amounts as $currency => $amount ) {
			$parts[] = wc_price( $amount, array( 'currency' => (string) $currency ) );
		}

		return wp_kses_post( implode( ' + ', $parts ) );
	}

	/**
	 * Table of events.
	 *
	 * @param Event[] $events    Events.
	 * @param bool    $with_cart Whether to show the cart column.
	 */
	public function events_table( array $events, bool $with_cart = true ): string {
		$html  = '<table class="widefat striped wcssc-activity"><thead><tr>';
		$html .= '<th scope="col">' . esc_html__( 'When', 'wcssc' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Activity', 'wcssc' ) . '</th>';
		if ( $with_cart ) {
			$html .= '<th scope="col">' . esc_html__( 'Cart', 'wcssc' ) . '</th>';
		}
		$html .= '<th scope="col">' . esc_html__( 'Source', 'wcssc' ) . '</th>';
		$html .= '</tr></thead><tbody>';

		foreach ( $events as $event ) {
			$html .= '<tr>';
			$html .= '<td>' . $this->when( $event ) . '</td>';
			$html .= '<td>' . $this->activity( $event ) . '</td>';
			if ( $with_cart ) {
				$html .= '<td>' . $this->cart_link( $event->cart_id() ) . '</td>';
			}
			$html .= '<td>' . esc_html( $this->source( $event ) ) . '</td>';
			$html .= '</tr>';
		}

		return $html . '</tbody></table>';
	}

	/**
	 * "5 minutes ago", with the full date as a tooltip.
	 *
	 * @param Event $event Event.
	 */
	private function when( Event $event ): string {
		$time = $event->created_at()->getTimestamp();

		return sprintf(
			'<span title="%1$s">%2$s</span>',
			esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ),
			/* translators: %s: time difference, e.g. "5 minutes". */
			esc_html( sprintf( __( '%s ago', 'wcssc' ), human_time_diff( $time ) ) )
		);
	}

	/**
	 * Activity label, with the order link and amount for orders and refunds.
	 *
	 * @param Event $event Event.
	 */
	private function activity( Event $event ): string {
		$html = esc_html( StatsService::label( $event->type() ) );

		if ( $event->order_id() ) {
			$order = wc_get_order( $event->order_id() );
			$label = '#' . $event->order_id();
			$html .= ' ' . ( $order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label ) );
		}

		if ( null !== $event->amount() ) {
			$html .= ' · ' . wp_kses_post( wc_price( (float) $event->amount(), array( 'currency' => $event->currency() ? $event->currency() : get_woocommerce_currency() ) ) );
		}

		return $html;
	}

	/**
	 * Channel and campaign.
	 *
	 * @param Event $event Event.
	 */
	private function source( Event $event ): string {
		$parts = array_filter(
			array( $event->channel(), $event->utm( 'source' ), $event->utm( 'campaign' ) ),
			static function ( string $value ): bool {
				return '' !== $value;
			}
		);

		return $parts ? implode( ' / ', array_unique( $parts ) ) : '—';
	}
}
