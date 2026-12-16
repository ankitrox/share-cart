<?php
/**
 * Boxes on a cart's edit screen.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Products (read-only) and the latest activity of one cart.
 */
final class CartMetaBoxes implements Hookable {

	const ACTIVITY_LIMIT = 20;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Stats.
	 *
	 * @var StatsService
	 */
	private $stats;

	/**
	 * Formatter.
	 *
	 * @var ActivityFormatter
	 */
	private $format;

	/**
	 * Constructor.
	 *
	 * @param CartRepository    $carts  Repository.
	 * @param StatsService      $stats  Stats.
	 * @param ActivityFormatter $format Formatter.
	 */
	public function __construct( CartRepository $carts, StatsService $stats, ActivityFormatter $format ) {
		$this->carts  = $carts;
		$this->stats  = $stats;
		$this->format = $format;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'add_meta_boxes_' . PostType::NAME, array( $this, 'add' ) );
	}

	/**
	 * Adds the boxes.
	 */
	public function add(): void {
		add_meta_box( 'wcssc-cart-products', __( 'Products', 'wcssc' ), array( $this, 'products' ), PostType::NAME, 'normal', 'high' );

		if ( Capability::current_user_can() ) {
			add_meta_box( 'wcssc-cart-activity', __( 'Activity', 'wcssc' ), array( $this, 'activity' ), PostType::NAME, 'normal', 'default' );
		}
	}

	/**
	 * Products box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function products( $post ): void {
		$cart = $this->carts->find( (int) $post->ID );

		if ( ! $cart || ! $cart->items() ) {
			echo '<p>' . esc_html__( 'This cart is empty.', 'wcssc' ) . '</p>';
			return;
		}

		echo '<ul class="wcssc-cart-products">';
		foreach ( $cart->items() as $item ) {
			$product = wc_get_product( $item->purchasable_id() );
			$name    = $product ? $product->get_formatted_name() : '#' . $item->purchasable_id() . ' ' . __( '(deleted)', 'wcssc' );
			echo '<li>' . wp_kses_post( $name ) . ' × ' . esc_html( (string) $item->quantity() ) . '</li>';
		}
		echo '</ul>';
		printf( '<p><a href="%s" target="_blank" rel="noopener">%s</a></p>', esc_url( (string) get_permalink( $post ) ), esc_html__( 'Open the cart page', 'wcssc' ) );
	}

	/**
	 * Activity box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function activity( $post ): void {
		$cart = $this->carts->find( (int) $post->ID );

		if ( $cart ) {
			printf(
				'<p>%s</p>',
				esc_html(
					sprintf(
						/* translators: 1: views, 2: loads, 3: orders. */
						__( 'Opened %1$s times, added to a cart %2$s times, %3$s orders.', 'wcssc' ),
						number_format_i18n( $cart->stat( 'views' ) ),
						number_format_i18n( $cart->stat( 'loads' ) ),
						number_format_i18n( $cart->stat( 'orders' ) )
					)
				)
			);
		}

		$events = $this->stats->recent( self::ACTIVITY_LIMIT, (int) $post->ID );

		if ( ! $events ) {
			echo '<p>' . esc_html__( 'No activity recorded yet.', 'wcssc' ) . '</p>';
			return;
		}

		echo wp_kses_post( $this->format->events_table( $events, false ) );
	}
}
