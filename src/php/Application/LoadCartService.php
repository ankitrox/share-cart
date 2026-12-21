<?php
/**
 * Loads a stored cart into the visitor's cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\WooCartGateway;

defined( 'ABSPATH' ) || exit;

/**
 * Re-adds every line with live prices and stock. Lines that can no longer be
 * bought are skipped and reported instead of failing the whole load.
 */
class LoadCartService {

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
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param CartRepository     $carts    Repository.
	 * @param WooCartGateway     $woo      WooCommerce cart.
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( CartRepository $carts, WooCartGateway $woo, SettingsRepository $settings ) {
		$this->carts    = $carts;
		$this->woo      = $woo;
		$this->settings = $settings;
	}

	/**
	 * Loads a cart.
	 *
	 * @param SharedCart       $cart        Cart.
	 * @param string|null      $mode        replace or merge; defaults to the setting.
	 * @param Attribution|null $attribution Channel and UTM tags of the visit.
	 */
	public function load( SharedCart $cart, ?string $mode = null, ?Attribution $attribution = null ): LoadResult {
		$mode = $mode ? $mode : $this->settings->load_mode();

		/**
		 * Filters how a cart is loaded: replace empties the visitor's cart first,
		 * merge adds to it.
		 *
		 * @since 3.1.1
		 *
		 * @param string     $mode replace or merge.
		 * @param SharedCart $cart Cart.
		 */
		$mode        = 'merge' === apply_filters( 'wcssc_load_cart_mode', $mode, $cart ) ? 'merge' : 'replace';
		$attribution = $attribution ? $attribution : new Attribution();

		/**
		 * Fires before a stored cart is loaded into the visitor's cart.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $cart Cart.
		 * @param string     $mode replace or merge.
		 */
		do_action( 'wcssc_before_load_cart', $cart, $mode );

		/**
		 * Filters the lines that are added to the visitor's cart.
		 *
		 * @since 3.0.0
		 *
		 * @param CartItem[] $items Lines.
		 * @param SharedCart $cart  Cart.
		 */
		$items = apply_filters( 'wcssc_load_cart_items', $cart->items(), $cart );

		if ( 'merge' !== $mode ) {
			$this->woo->empty_cart();
		}

		$added   = 0;
		$skipped = 0;

		foreach ( (array) $items as $item ) {
			if ( $item instanceof CartItem && $this->woo->add( $item ) ) {
				++$added;
			} else {
				++$skipped;
			}
		}

		if ( $cart->id() ) {
			$this->carts->increment_stat( $cart->id(), 'loads' );
			$this->woo->remember_source( $cart->id(), $attribution );
		}

		$result = new LoadResult( $added, $skipped );

		/**
		 * Fires after a stored cart was loaded into the visitor's cart.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart  $cart        Cart.
		 * @param LoadResult  $result      Result.
		 * @param Attribution $attribution Channel and UTM tags of the visit.
		 */
		do_action( 'wcssc_cart_loaded', $cart, $result, $attribution );

		return $result;
	}
}
