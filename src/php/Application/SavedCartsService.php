<?php
/**
 * Saved carts of logged-in customers.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\TokenGenerator;
use Ankit\WCSSC\Infrastructure\WooCartGateway;

defined( 'ABSPATH' ) || exit;

/**
 * Save, list and delete named carts.
 */
class SavedCartsService {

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
	 * Tokens.
	 *
	 * @var TokenGenerator
	 */
	private $tokens;

	/**
	 * Constructor.
	 *
	 * @param CartRepository $carts  Repository.
	 * @param WooCartGateway $woo    WooCommerce cart.
	 * @param TokenGenerator $tokens Tokens.
	 */
	public function __construct( CartRepository $carts, WooCartGateway $woo, TokenGenerator $tokens ) {
		$this->carts  = $carts;
		$this->woo    = $woo;
		$this->tokens = $tokens;
	}

	/**
	 * Saves the current cart for a customer.
	 *
	 * @param int    $user_id     Customer.
	 * @param string $title       Name.
	 * @param string $description Notes.
	 * @throws CartException When not logged in, the name is missing or the cart is empty.
	 */
	public function save_current_cart( int $user_id, string $title, string $description = '' ): SharedCart {
		if ( $user_id <= 0 ) {
			throw new CartException( 'wcssc_login_required', __( 'Please log in to save carts.', 'wcssc' ), 401 );
		}

		$title = trim( $title );

		if ( '' === $title ) {
			throw new CartException( 'wcssc_title_required', __( 'Please give your cart a name.', 'wcssc' ) );
		}

		$items = $this->woo->current_items();

		if ( ! $items ) {
			throw new CartException( 'wcssc_empty_cart', __( 'Your cart is empty, there is nothing to save yet.', 'wcssc' ) );
		}

		$cart = $this->carts->save(
			ShareCartService::prepare(
				SharedCart::new_saved( $items, $user_id, mb_substr( $title, 0, 100 ), mb_substr( trim( $description ), 0, 1000 ), $this->tokens->generate() ),
				'save'
			)
		);

		/**
		 * Fires when a customer saves a cart.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $cart Cart.
		 */
		do_action( 'wcssc_cart_saved', $cart );

		return $cart;
	}

	/**
	 * A customer's saved carts.
	 *
	 * @param int $user_id Customer.
	 * @return SharedCart[]
	 */
	public function for_user( int $user_id ): array {
		return $this->carts->find_saved_by_author( $user_id );
	}

	/**
	 * Deletes one of the customer's carts.
	 *
	 * @param int $user_id Customer.
	 * @param int $cart_id Cart.
	 * @throws CartException When the cart does not exist or belongs to someone else.
	 */
	public function delete( int $user_id, int $cart_id ): void {
		$cart = $this->carts->find( $cart_id );

		if ( ! $cart || $cart->author_id() !== $user_id || $user_id <= 0 ) {
			throw new CartException( 'wcssc_cart_not_found', __( 'This cart does not exist.', 'wcssc' ), 404 );
		}

		$this->carts->delete( $cart_id );

		/**
		 * Fires after a customer deleted a saved cart.
		 *
		 * @since 3.0.0
		 *
		 * @param int $cart_id Cart id.
		 * @param int $user_id Customer.
		 */
		do_action( 'wcssc_cart_deleted', $cart_id, $user_id );
	}
}
