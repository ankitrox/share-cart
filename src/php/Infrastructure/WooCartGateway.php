<?php
/**
 * Adapter around the WooCommerce cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\GuestShares;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps WC()->cart out of the services and loads the session-backed cart in REST
 * requests, where WooCommerce does not load it by itself (same approach as the
 * Store API).
 */
class WooCartGateway {

	/**
	 * Makes sure the cart is loaded from the session.
	 */
	public function ensure_loaded(): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}

		if ( ! did_action( 'woocommerce_load_cart_from_session' ) && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! WC()->cart instanceof \WC_Cart ) {
			return false;
		}

		WC()->cart->get_cart();

		return true;
	}

	/**
	 * Lines of the current cart.
	 *
	 * @return CartItem[]
	 */
	public function current_items(): array {
		if ( ! $this->ensure_loaded() ) {
			return array();
		}

		$items = array();

		foreach ( WC()->cart->get_cart() as $line ) {
			try {
				$items[] = CartItem::from_array( $line );
			} catch ( \InvalidArgumentException $e ) {
				continue;
			}
		}

		return $items;
	}

	/**
	 * Empties the current cart.
	 */
	public function empty_cart(): void {
		if ( $this->ensure_loaded() ) {
			WC()->cart->empty_cart();
		}
	}

	/**
	 * Adds a line to the current cart.
	 *
	 * @param CartItem $item Line.
	 * @return bool Whether it was added.
	 */
	public function add( CartItem $item ): bool {
		if ( ! $this->ensure_loaded() ) {
			return false;
		}

		$product = wc_get_product( $item->purchasable_id() );

		if ( ! $product || ! $product->exists() || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return false;
		}

		try {
			$key = WC()->cart->add_to_cart(
				$item->product_id(),
				$item->quantity(),
				$item->variation_id(),
				$item->variation(),
				$item->cart_item_data()
			);
		} catch ( \Exception $e ) {
			return false;
		}

		return false !== $key;
	}

	/**
	 * Remembers which stored cart the visitor loaded, for order attribution.
	 *
	 * @param int              $cart_id     Cart id.
	 * @param Attribution|null $attribution Channel and UTM tags of the visit.
	 */
	public function remember_source( int $cart_id, ?Attribution $attribution = null ): void {
		if ( $this->ensure_loaded() && WC()->session ) {
			WC()->session->set( 'wcssc_source_cart', $cart_id );
			WC()->session->set( 'wcssc_source_attribution', $attribution ? $attribution->to_array() : null );
		}
	}

	/**
	 * Channel and UTM tags of the visit that loaded the cart.
	 */
	public function source_attribution(): Attribution {
		return Attribution::from_array( ( function_exists( 'WC' ) && WC()->session ) ? WC()->session->get( 'wcssc_source_attribution' ) : null );
	}

	/**
	 * Stored cart the visitor loaded, if any.
	 */
	public function source(): int {
		return ( function_exists( 'WC' ) && WC()->session ) ? (int) WC()->session->get( 'wcssc_source_cart', 0 ) : 0;
	}

	/**
	 * Forgets the loaded cart.
	 */
	public function forget_source(): void {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'wcssc_source_cart', null );
			WC()->session->set( 'wcssc_source_attribution', null );
		}
	}

	/**
	 * Carts the visitor shared as a guest during this session.
	 */
	public function guest_shares(): GuestShares {
		return GuestShares::from_array( $this->ensure_loaded() && WC()->session ? WC()->session->get( 'wcssc_guest_shares' ) : null );
	}

	/**
	 * Remembers a cart the visitor shared as a guest, for this session only.
	 *
	 * @param string $fingerprint Cart fingerprint.
	 * @param int    $cart_id     Cart id.
	 */
	public function remember_guest_share( string $fingerprint, int $cart_id ): void {
		if ( $this->ensure_loaded() && WC()->session ) {
			WC()->session->set( 'wcssc_guest_shares', $this->guest_shares()->with( $fingerprint, $cart_id )->to_array() );
		}
	}

	/**
	 * Cart page URL.
	 */
	public function cart_url(): string {
		return wc_get_cart_url();
	}
}
