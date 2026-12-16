<?php
/**
 * Links orders to the shared cart they came from.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Infrastructure\WooCartGateway;

defined( 'ABSPATH' ) || exit;

/**
 * When a visitor loads a shared cart and then checks out, the order gets the
 * _wcssc_source_cart meta and the cart's "orders" counter goes up. Works with the
 * classic checkout and the Checkout block, and with HPOS.
 */
final class OrderAttribution implements Hookable {

	const ORDER_META       = '_wcssc_source_cart';
	const ATTRIBUTION_META = '_wcssc_attribution';

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * WooCommerce cart.
	 *
	 * @var WooCartGateway
	 */
	private $woo;

	/**
	 * Constructor.
	 *
	 * @param CartRepository $carts Repository.
	 * @param WooCartGateway $woo   WooCommerce cart.
	 */
	public function __construct( CartRepository $carts, WooCartGateway $woo ) {
		$this->carts = $carts;
		$this->woo   = $woo;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'woocommerce_checkout_order_created', array( $this, 'attribute' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'attribute' ) );
	}

	/**
	 * Channel and UTM tags stored on an order.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function order_attribution( \WC_Order $order ): Attribution {
		return Attribution::from_array( $order->get_meta( self::ATTRIBUTION_META ) );
	}

	/**
	 * Stores the source cart on the order.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function attribute( $order ): void {
		$cart_id = $this->woo->source();

		if ( ! $cart_id || ! $order instanceof \WC_Order || $order->get_meta( self::ORDER_META ) ) {
			return;
		}

		$attribution = $this->woo->source_attribution();

		$order->update_meta_data( self::ORDER_META, (string) $cart_id );
		if ( ! $attribution->is_empty() ) {
			$order->update_meta_data( self::ATTRIBUTION_META, $attribution->to_array() );
		}
		$order->save_meta_data();
		$this->carts->increment_stat( $cart_id, 'orders' );
		$this->woo->forget_source();

		/**
		 * Fires when an order is linked to the shared cart it came from.
		 *
		 * @since 3.0.0
		 *
		 * @param \WC_Order   $order       Order.
		 * @param int         $cart_id     Cart id.
		 * @param Attribution $attribution Channel and UTM tags of the visit.
		 */
		do_action( 'wcssc_order_attributed', $order, $cart_id, $attribution );
	}
}
