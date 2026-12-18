<?php
/**
 * Creates share links.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\Attribution;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\TokenGenerator;
use Ankit\WCSSC\Infrastructure\WooCartGateway;
use Ankit\WCSSC\Infrastructure\GuestAccount;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the visitor's current cart into a shared cart. Sharing the same contents
 * again returns the existing link instead of creating a new post: for customers,
 * any link of theirs; for guests, only a link shared in the same session, because
 * all guests have the same owner.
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

		$fingerprint = SharedCart::fingerprint( $items );
		$author      = $user_id > 0 ? $user_id : GuestAccount::ensure();
		$existing    = $user_id > 0
			? $this->carts->find_shared_by_fingerprint( $fingerprint, $author )
			: $this->guest_share( $fingerprint, $author );

		/**
		 * Filters whether an existing shared cart with the same contents is reused
		 * instead of creating a new link. Restricted carts are never reused by
		 * default.
		 *
		 * @since 3.2.0
		 *
		 * @param bool       $reuse    Whether to reuse it.
		 * @param SharedCart $existing Existing cart.
		 * @param int        $user_id  Current user, 0 for guests.
		 */
		if ( $existing && apply_filters( 'wcssc_reuse_shared_cart', ! $existing->is_restricted(), $existing, $user_id ) ) {
			return $existing;
		}

		$cart = $this->carts->save(
			self::prepare(
				SharedCart::new_shared( $items, $author, $this->settings->shared_cart_title(), $this->tokens->generate() ),
				'share'
			)
		);

		if ( $user_id <= 0 && $cart->id() ) {
			$this->woo->remember_guest_share( $fingerprint, (int) $cart->id() );
		}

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
	 * Link the guest already shared for these contents in this session, if it still
	 * exists unchanged.
	 *
	 * @param string $fingerprint Cart fingerprint.
	 * @param int    $guest_id    Guest owner.
	 */
	private function guest_share( string $fingerprint, int $guest_id ): ?SharedCart {
		$id   = $this->woo->guest_shares()->find( $fingerprint );
		$cart = $id > 0 ? $this->carts->find( $id ) : null;

		if (
			! $cart
			|| $cart->is_saved()
			|| $cart->author_id() !== $guest_id
			|| $cart->contents_fingerprint() !== $fingerprint
		) {
			return null;
		}

		return $cart;
	}

	/**
	 * Lets extensions add attributes to a new cart before it is stored.
	 *
	 * @param SharedCart $cart    New cart.
	 * @param string     $context share or save.
	 */
	public static function prepare( SharedCart $cart, string $context ): SharedCart {
		/**
		 * Filters a new cart before it is stored, e.g. to add attributes.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $cart    Cart (immutable: return a modified copy).
		 * @param string     $context share or save.
		 */
		$prepared = apply_filters( 'wcssc_prepare_cart', $cart, $context );

		return $prepared instanceof SharedCart ? $prepared : $cart;
	}

	/**
	 * Whether a cart may be viewed or loaded right now.
	 *
	 * @param SharedCart $cart    Cart.
	 * @param string     $context view or load.
	 * @return true|\WP_Error
	 */
	public function check_access( SharedCart $cart, string $context ) {
		/**
		 * Filters access to a cart. Return a WP_Error to block it, e.g. for expired
		 * or password-protected links. Its message is shown to the visitor.
		 * Restricted carts (SharedCart::is_restricted()) start with a
		 * wcssc_cart_restricted error: return true to grant access.
		 *
		 * @since 3.0.0
		 *
		 * @param true|\WP_Error $access  Access.
		 * @param SharedCart     $cart    Cart.
		 * @param string         $context view or load.
		 */
		$access = apply_filters( 'wcssc_cart_access', $this->default_access( $cart ), $cart, $context );

		return is_wp_error( $access ) ? $access : true;
	}

	/**
	 * Access before extensions decide: open, unless the cart is restricted.
	 *
	 * @param SharedCart $cart Cart.
	 * @return true|\WP_Error
	 */
	private function default_access( SharedCart $cart ) {
		if ( ! $cart->is_restricted() ) {
			return true;
		}

		return new \WP_Error( 'wcssc_cart_restricted', __( 'This cart link is not available.', 'wcssc' ), array( 'status' => 403 ) );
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
		return self::filter_display_title( $cart->is_saved() ? $cart->title() : $this->settings->shared_cart_title(), $cart );
	}

	/**
	 * Lets extensions change the title shown for a cart: the cart page heading,
	 * the {title} of the link preview and the REST responses.
	 *
	 * @param string     $title Default title.
	 * @param SharedCart $cart  Cart.
	 */
	public static function filter_display_title( string $title, SharedCart $cart ): string {
		/**
		 * Filters the title shown for a cart (page heading, link preview {title},
		 * REST responses), e.g. to show a name chosen for a shared link.
		 *
		 * @since 3.2.0
		 *
		 * @param string     $title Title: the cart's name for saved carts, the configured title for shared links.
		 * @param SharedCart $cart  Cart.
		 */
		$filtered = apply_filters( 'wcssc_cart_display_title', $title, $cart );

		return is_string( $filtered ) && '' !== trim( $filtered ) ? $filtered : $title;
	}

	/**
	 * Public URL of a cart.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function url( SharedCart $cart ): string {
		/**
		 * Filters the public URL of a cart, e.g. to use a short link.
		 *
		 * @since 3.0.0
		 *
		 * @param string     $url  URL.
		 * @param SharedCart $cart Cart.
		 */
		return (string) apply_filters( 'wcssc_cart_url', $this->carts->url( $cart ), $cart );
	}

	/**
	 * URL that loads a cart into the visitor's cart.
	 *
	 * Plain GET link like WooCommerce's own ?add-to-cart= links: no nonce, so it
	 * keeps working on cached pages.
	 *
	 * The channel and UTM tags of the visit are passed on, so the order can be
	 * attributed to them.
	 *
	 * @param SharedCart       $cart        Cart.
	 * @param Attribution|null $attribution Channel and UTM tags of the current visit.
	 */
	public function load_url( SharedCart $cart, ?Attribution $attribution = null ): string {
		$args = array_merge( $attribution ? $attribution->to_query() : array(), array( 'wcssc_load' => '1' ) );

		return add_query_arg( array_map( 'rawurlencode', $args ), $this->carts->url( $cart ) );
	}
}
