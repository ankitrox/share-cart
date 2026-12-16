<?php
/**
 * Records cart activity.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Analytics;

use Ankit\WCSSC\Application\LoadResult;
use Ankit\WCSSC\Application\OrderAttribution;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Domain\Event;
use Ankit\WCSSC\Domain\EventType;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\VisitorHasher;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the plugin's own lifecycle hooks into rows of the events table, so the
 * share, load and email services do not know analytics exist. Revenue is
 * recorded when an attributed order is paid, and refunds as negative amounts.
 *
 * Extensions can record their own event types with record() after adding them
 * through the wcssc_event_types filter.
 */
class EventRecorder implements Hookable {

	const ORDER_RECORDED_META = '_wcssc_order_recorded';

	/**
	 * Store.
	 *
	 * @var EventStore
	 */
	private $events;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Visitor hashes.
	 *
	 * @var VisitorHasher
	 */
	private $visitors;

	/**
	 * Allowed types, built on first use.
	 *
	 * @var string[]|null
	 */
	private $types = null;

	/**
	 * Constructor.
	 *
	 * @param EventStore         $events   Store.
	 * @param SettingsRepository $settings Settings.
	 * @param VisitorHasher      $visitors Visitor hashes.
	 */
	public function __construct( EventStore $events, SettingsRepository $settings, VisitorHasher $visitors ) {
		$this->events   = $events;
		$this->settings = $settings;
		$this->visitors = $visitors;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'wcssc_cart_shared', array( $this, 'on_shared' ) );
		add_action( 'wcssc_cart_saved', array( $this, 'on_saved' ) );
		add_action( 'wcssc_cart_deleted', array( $this, 'on_deleted' ), 10, 2 );
		add_action( 'wcssc_cart_viewed', array( $this, 'on_viewed' ), 10, 2 );
		add_action( 'wcssc_cart_loaded', array( $this, 'on_loaded' ), 10, 3 );
		add_action( 'wcssc_cart_emailed', array( $this, 'on_emailed' ) );
		add_action( 'wcssc_order_attributed', array( $this, 'on_order_attributed' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_order_status_changed' ), 10, 4 );
		add_action( 'woocommerce_order_refunded', array( $this, 'on_order_refunded' ), 10, 2 );
	}

	/**
	 * Event types that may be recorded.
	 *
	 * @return string[]
	 */
	public function types(): array {
		if ( null === $this->types ) {
			/**
			 * Filters the event types that can be recorded. Add-ons add their own here.
			 *
			 * @since 3.0.0
			 *
			 * @param string[] $types Types.
			 */
			$types       = (array) apply_filters( 'wcssc_event_types', EventType::core() );
			$this->types = array_values( array_filter( array_map( 'strval', $types ), array( EventType::class, 'is_valid' ) ) );
		}

		return $this->types;
	}

	/**
	 * Stores an event unless recording is off or a filter skips it.
	 *
	 * @param Event $event Event.
	 * @return Event|null The stored event, or null when it was skipped.
	 */
	public function record( Event $event ): ?Event {
		if ( ! $this->settings->record_events() || ! in_array( $event->type(), $this->types(), true ) ) {
			return null;
		}

		/**
		 * Filters whether an event is recorded, e.g. to skip staff or test orders.
		 *
		 * @since 3.0.0
		 *
		 * @param bool  $record Whether to record it.
		 * @param Event $event  Event.
		 */
		if ( ! apply_filters( 'wcssc_record_event', true, $event ) ) {
			return null;
		}

		$stored = $this->events->record( $event );

		if ( null === $stored->id() ) {
			return null;
		}

		/**
		 * Fires after an event was recorded, e.g. to send it to another service.
		 *
		 * @since 3.0.0
		 *
		 * @param Event $event Event, with its id.
		 */
		do_action( 'wcssc_event_recorded', $stored );

		return $stored;
	}

	/**
	 * A link was created.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function on_shared( $cart ): void {
		if ( $cart instanceof SharedCart && $cart->id() ) {
			$this->record( Event::create( EventType::SHARE, $cart->id(), array( 'user_id' => get_current_user_id() ) ) );
		}
	}

	/**
	 * A customer saved a cart.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function on_saved( $cart ): void {
		if ( $cart instanceof SharedCart && $cart->id() ) {
			$this->record( Event::create( EventType::SAVE, $cart->id(), array( 'user_id' => $cart->author_id() ) ) );
		}
	}

	/**
	 * A customer deleted a saved cart.
	 *
	 * @param int $cart_id Cart id.
	 * @param int $user_id Customer.
	 */
	public function on_deleted( $cart_id, $user_id = 0 ): void {
		$this->record( Event::create( EventType::DELETE, (int) $cart_id, array( 'user_id' => (int) $user_id ) ) );
	}

	/**
	 * Someone opened a link.
	 *
	 * @param SharedCart       $cart        Cart.
	 * @param Attribution|null $attribution Channel and UTM tags.
	 */
	public function on_viewed( $cart, $attribution = null ): void {
		if ( ! $cart instanceof SharedCart || ! $cart->id() ) {
			return;
		}

		$this->record(
			Event::create(
				EventType::VIEW,
				$cart->id(),
				array(
					'user_id'      => get_current_user_id(),
					'visitor_hash' => $this->visitors->current(),
				),
				$attribution instanceof Attribution ? $attribution : null
			)
		);
	}

	/**
	 * Someone loaded a cart into theirs.
	 *
	 * @param SharedCart       $cart        Cart.
	 * @param LoadResult|null  $result      Result.
	 * @param Attribution|null $attribution Channel and UTM tags.
	 */
	public function on_loaded( $cart, $result = null, $attribution = null ): void {
		if ( ! $cart instanceof SharedCart || ! $cart->id() ) {
			return;
		}

		$meta = $result instanceof LoadResult ? array(
			'added'   => $result->added,
			'skipped' => $result->skipped,
		) : array();

		$this->record(
			Event::create(
				EventType::LOAD,
				$cart->id(),
				array(
					'user_id'      => get_current_user_id(),
					'visitor_hash' => $this->visitors->current(),
					'meta'         => $meta,
				),
				$attribution instanceof Attribution ? $attribution : null
			)
		);
	}

	/**
	 * A cart was emailed. The recipient is not stored.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function on_emailed( $cart ): void {
		if ( $cart instanceof SharedCart && $cart->id() ) {
			$this->record(
				Event::create(
					EventType::EMAIL,
					$cart->id(),
					array(
						'channel' => 'email',
						'user_id' => get_current_user_id(),
					)
				)
			);
		}
	}

	/**
	 * Orders that are already paid when they are attributed.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function on_order_attributed( $order ): void {
		if ( $order instanceof \WC_Order && $order->is_paid() ) {
			$this->record_order( $order );
		}
	}

	/**
	 * Records revenue once an attributed order is paid.
	 *
	 * @param int            $order_id Order id.
	 * @param string         $from     Old status.
	 * @param string         $to       New status.
	 * @param \WC_Order|null $order    Order.
	 */
	public function on_order_status_changed( $order_id, $from, $to, $order = null ): void {
		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( (int) $order_id );
		}

		if ( $order instanceof \WC_Order && in_array( (string) $to, wc_get_is_paid_statuses(), true ) ) {
			$this->record_order( $order );
		}
	}

	/**
	 * Records refunds of attributed orders as negative amounts.
	 *
	 * @param int $order_id  Order id.
	 * @param int $refund_id Refund id.
	 */
	public function on_order_refunded( $order_id, $refund_id ): void {
		$order  = wc_get_order( (int) $order_id );
		$refund = wc_get_order( (int) $refund_id );

		if ( ! $order instanceof \WC_Order || ! $refund instanceof \WC_Order_Refund || 'yes' !== $order->get_meta( self::ORDER_RECORDED_META ) ) {
			return;
		}

		$cart_id = (int) $order->get_meta( OrderAttribution::ORDER_META );

		if ( $cart_id <= 0 ) {
			return;
		}

		$this->record(
			Event::create(
				EventType::REFUND,
				$cart_id,
				array(
					'user_id'  => (int) $order->get_customer_id(),
					'order_id' => (int) $order->get_id(),
					'amount'   => -1 * abs( (float) $refund->get_amount() ),
					'currency' => $order->get_currency(),
				),
				OrderAttribution::order_attribution( $order )
			)
		);
	}

	/**
	 * Records the revenue of an attributed order, once.
	 *
	 * @param \WC_Order $order Order.
	 */
	private function record_order( \WC_Order $order ): void {
		$cart_id = (int) $order->get_meta( OrderAttribution::ORDER_META );

		if ( $cart_id <= 0 || 'yes' === $order->get_meta( self::ORDER_RECORDED_META ) ) {
			return;
		}

		$event = $this->record(
			Event::create(
				EventType::ORDER,
				$cart_id,
				array(
					'user_id'  => (int) $order->get_customer_id(),
					'order_id' => (int) $order->get_id(),
					'amount'   => (float) $order->get_total(),
					'currency' => $order->get_currency(),
				),
				OrderAttribution::order_attribution( $order )
			)
		);

		if ( $event ) {
			$order->update_meta_data( self::ORDER_RECORDED_META, 'yes' );
			$order->save_meta_data();
		}
	}
}
