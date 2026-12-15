<?php
/**
 * Loads a stored cart into the visitor's cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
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
	 * @param SharedCart  $cart Cart.
	 * @param string|null $mode replace or merge; defaults to the setting.
	 */
	public function load( SharedCart $cart, ?string $mode = null ): LoadResult {
		$mode = $mode ? $mode : $this->settings->load_mode();

		if ( 'merge' !== $mode ) {
			$this->woo->empty_cart();
		}

		$added   = 0;
		$skipped = 0;

		foreach ( $cart->items() as $item ) {
			if ( $this->woo->add( $item ) ) {
				++$added;
			} else {
				++$skipped;
			}
		}

		if ( $cart->id() ) {
			$this->carts->increment_stat( $cart->id(), 'loads' );
			$this->woo->remember_source( $cart->id() );
		}

		$result = new LoadResult( $added, $skipped );

		/**
		 * Fires after a stored cart was loaded into the visitor's cart.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $cart   Cart.
		 * @param LoadResult $result Result.
		 */
		do_action( 'wcssc_cart_loaded', $cart, $result );

		return $result;
	}
}
