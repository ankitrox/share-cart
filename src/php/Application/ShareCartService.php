<?php
/**
 * Creates share links.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\TokenGenerator;
use Ankit\WCSSC\Infrastructure\WooCartGateway;
use Ankit\WCSSC\Install\Installer;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the visitor's current cart into a shared cart. Sharing the same contents
 * again returns the existing link instead of creating a new post.
 */
class ShareCartService {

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
	 * Tokens.
	 *
	 * @var TokenGenerator
	 */
	private $tokens;

	/**
	 * Constructor.
	 *
	 * @param CartRepository     $carts    Repository.
	 * @param WooCartGateway     $woo      WooCommerce cart.
	 * @param SettingsRepository $settings Settings.
	 * @param TokenGenerator     $tokens   Tokens.
	 */
	public function __construct( CartRepository $carts, WooCartGateway $woo, SettingsRepository $settings, TokenGenerator $tokens ) {
		$this->carts    = $carts;
		$this->woo      = $woo;
		$this->settings = $settings;
		$this->tokens   = $tokens;
	}

	/**
	 * Shares the current cart.
	 *
	 * @param int $user_id Current user, 0 for guests.
	 * @throws CartException When the cart is empty.
	 */
	public function share_current_cart( int $user_id ): SharedCart {
		$items = $this->woo->current_items();

		if ( ! $items ) {
			throw new CartException( 'wcssc_empty_cart', __( 'Your cart is empty, there is nothing to share yet.', 'wcssc' ) );
		}

		$author   = $user_id > 0 ? $user_id : Installer::ensure_guest_user();
		$existing = $this->carts->find_shared_by_fingerprint( SharedCart::fingerprint( $items ), $author );

		if ( $existing ) {
			return $existing;
		}

		$cart = $this->carts->save(
			SharedCart::new_shared( $items, $author, $this->settings->shared_cart_title(), $this->tokens->generate() )
		);

		/**
		 * Fires when a new share link is created.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $cart Cart.
		 */
		do_action( 'wcssc_cart_shared', $cart );

		return $cart;
	}

	/**
	 * Finds a cart by token.
	 *
	 * @param string $token Token.
	 * @throws CartException When it does not exist.
	 */
	public function get( string $token ): SharedCart {
		$cart = $this->carts->find_by_token( $token );

		if ( ! $cart ) {
			throw new CartException( 'wcssc_cart_not_found', __( 'This cart link is no longer available.', 'wcssc' ), 404 );
		}

		return $cart;
	}

	/**
	 * Title to show for a cart: saved carts keep their name, shared links use the
	 * configured title (2.x stored "Shared cart - <hash>" as their title).
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function display_title( SharedCart $cart ): string {
		return $cart->is_saved() ? $cart->title() : $this->settings->shared_cart_title();
	}

	/**
	 * Public URL of a cart.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function url( SharedCart $cart ): string {
		return $this->carts->url( $cart );
	}

	/**
	 * URL that loads a cart into the visitor's cart.
	 *
	 * Plain GET link like WooCommerce's own ?add-to-cart= links: no nonce, so it
	 * keeps working on cached pages.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function load_url( SharedCart $cart ): string {
		return add_query_arg( 'wcssc_load', '1', $this->url( $cart ) );
	}
}
