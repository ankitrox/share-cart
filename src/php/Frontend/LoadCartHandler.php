<?php
/**
 * Handles "Load cart" links.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Application\LoadCartService;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Infrastructure\PostType;
use Ankit\WCSSC\Infrastructure\WooCartGateway;

defined( 'ABSPATH' ) || exit;

/**
 * /wcssc-cart/<token>/?wcssc_load=1 loads the cart and redirects to the cart page.
 * Like WooCommerce's ?add-to-cart= it needs no nonce, so it works on cached pages.
 * The 2.x ?load_cart=<nonce> form is still understood.
 */
final class LoadCartHandler implements Hookable {

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Load service.
	 *
	 * @var LoadCartService
	 */
	private $loader;

	/**
	 * WooCommerce cart.
	 *
	 * @var WooCartGateway
	 */
	private $woo;

	/**
	 * Share service.
	 *
	 * @var ShareCartService
	 */
	private $share;

	/**
	 * Constructor.
	 *
	 * @param CartRepository   $carts  Repository.
	 * @param LoadCartService  $loader Load service.
	 * @param WooCartGateway   $woo    WooCommerce cart.
	 * @param ShareCartService $share  Share service.
	 */
	public function __construct( CartRepository $carts, LoadCartService $loader, WooCartGateway $woo, ShareCartService $share ) {
		$this->carts  = $carts;
		$this->loader = $loader;
		$this->woo    = $woo;
		$this->share  = $share;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'maybe_load' ), 5 );
	}

	/**
	 * Loads the cart when requested.
	 */
	public function maybe_load(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- intentionally nonce-free, see class doc.
		if ( ! is_singular( PostType::NAME ) || ( ! isset( $_GET['wcssc_load'] ) && ! isset( $_GET['load_cart'] ) ) ) {
			return;
		}

		$cart = $this->carts->find( (int) get_queried_object_id() );

		if ( ! $cart ) {
			return;
		}

		nocache_headers();

		$access = $this->share->check_access( $cart, 'load' );

		if ( true !== $access ) {
			wc_add_notice( $access->get_error_message(), 'error' );
			wp_safe_redirect( $this->carts->url( $cart ) );
			exit;
		}

		$result = $this->loader->load( $cart, null, Attribution::from_query( wp_unslash( $_GET ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tracking parameters.

		if ( 0 === $result->added ) {
			wc_add_notice( __( 'None of the products in this cart are available any more.', 'wcssc' ), 'error' );
		} elseif ( $result->skipped > 0 ) {
			/* translators: %d: number of products. */
			wc_add_notice( sprintf( _n( 'The cart was loaded, but %d product is no longer available.', 'The cart was loaded, but %d products are no longer available.', $result->skipped, 'wcssc' ), $result->skipped ), 'notice' );
		} else {
			wc_add_notice( __( 'The shared cart was added to your cart.', 'wcssc' ), 'success' );
		}

		/**
		 * Filters where visitors go after loading a cart.
		 *
		 * @since 3.0.0
		 */
		$redirect = apply_filters( 'wcssc_load_cart_redirect', $this->woo->cart_url(), $cart, $result );

		wp_safe_redirect( $redirect );
		exit;
	}
}
