<?php
/**
 * Boxes on a cart's edit screen.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Application\Preview\CartPreview;
use Ankit\WCSSC\Application\Preview\CartPreviewBuilder;
use Ankit\WCSSC\Application\Preview\CartPreviewLine;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\GuestAccount;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * The core boxes: cart summary (with the save button), products and activity.
 * They are added to the CartBoxes registry, where extensions can replace them.
 */
final class CartMetaBoxes implements Hookable {

	const ACTIVITY_LIMIT = 20;

	/**
	 * Box registry.
	 *
	 * @var CartBoxes
	 */
	private $boxes;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Previews.
	 *
	 * @var CartPreviewBuilder
	 */
	private $previews;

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
	 * @param CartBoxes          $boxes    Box registry.
	 * @param CartRepository     $carts    Repository.
	 * @param CartPreviewBuilder $previews Previews.
	 * @param StatsService       $stats    Stats.
	 * @param ActivityFormatter  $format   Formatter.
	 */
	public function __construct( CartBoxes $boxes, CartRepository $carts, CartPreviewBuilder $previews, StatsService $stats, ActivityFormatter $format ) {
		$this->boxes    = $boxes;
		$this->carts    = $carts;
		$this->previews = $previews;
		$this->stats    = $stats;
		$this->format   = $format;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Before CartEditScreen adds the registered boxes (priority 10), so filtered capabilities are known.
		add_action( 'add_meta_boxes_' . PostType::NAME, array( $this, 'add_core_boxes' ), 5 );
	}

	/**
	 * Adds the core boxes to the registry.
	 */
	public function add_core_boxes(): void {
		$this->boxes->add(
			'wcssc-cart-summary',
			array(
				'title'    => __( 'Cart', 'wcssc' ),
				'render'   => array( $this, 'summary' ),
				'context'  => 'side',
				'priority' => 'high',
			)
		);
		$this->boxes->add(
			'wcssc-cart-products',
			array(
				'title'    => __( 'Products', 'wcssc' ),
				'render'   => array( $this, 'products' ),
				'context'  => 'normal',
				'priority' => 'high',
			)
		);
		$this->boxes->add(
			'wcssc-cart-activity',
			array(
				'title'      => __( 'Activity', 'wcssc' ),
				'render'     => array( $this, 'activity' ),
				'context'    => 'normal',
				'priority'   => 'default',
				'capability' => Capability::manage(),
			)
		);
	}

	/**
	 * Summary box: type, owner, link, and the save and trash actions.
	 *
	 * @param SharedCart|null $cart Cart, null when not stored yet.
	 * @param \WP_Post        $post Post.
	 */
	public function summary( ?SharedCart $cart, $post ): void {
		$url = $cart ? $this->carts->url( $cart ) : '';

		echo '<div class="wcssc-cart-summary">';

		if ( $cart ) {
			printf(
				'<p class="wcssc-cart-summary__type"><span class="wcssc-badge wcssc-badge--%1$s">%2$s</span></p>',
				esc_attr( $cart->is_saved() ? 'saved' : 'shared' ),
				esc_html( $cart->is_saved() ? __( 'Saved cart', 'wcssc' ) : __( 'Shared link', 'wcssc' ) )
			);

			echo '<dl class="wcssc-cart-summary__facts">';
			$this->fact( __( 'Owner', 'wcssc' ), $this->owner( $cart ) );
			if ( $cart->created_at() ) {
				$this->fact(
					__( 'Created', 'wcssc' ),
					esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $cart->created_at()->getTimestamp() ) )
				);
			}
			$this->fact( __( 'Items', 'wcssc' ), esc_html( number_format_i18n( $cart->item_count() ) ) );
			echo '</dl>';
		}

		if ( $url ) {
			echo '<div class="wcssc-cart-summary__link">';
			printf( '<label for="wcssc-cart-link">%s</label>', esc_html__( 'Cart link', 'wcssc' ) );
			printf(
				'<div class="wcssc-copy-field"><input type="text" id="wcssc-cart-link" class="code" value="%1$s" readonly /><button type="button" class="button" data-wcssc-copy="wcssc-cart-link" data-wcssc-copied="%2$s">%3$s</button></div>',
				esc_attr( $url ),
				esc_attr__( 'Copied', 'wcssc' ),
				esc_html__( 'Copy', 'wcssc' )
			);
			printf(
				'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
				esc_url( $url ),
				esc_html__( 'Open the cart page', 'wcssc' ),
				/* translators: Accessibility text. */
				esc_html__( '(opens in a new tab)', 'wcssc' )
			);
			echo '</div>';
		}

		$status = in_array( $post->post_status, array( SharedCart::STATUS_SHARED, SharedCart::STATUS_SAVED ), true ) ? $post->post_status : SharedCart::STATUS_SAVED;

		// id="submitpost" lets WordPress's post.js handle these buttons as on any
		// edit screen: without it, the "Leave site?" warning stays on after saving.
		echo '<div id="submitpost" class="wcssc-cart-summary__actions">';
		$trash = current_user_can( 'delete_post', $post->ID ) ? get_delete_post_link( $post->ID ) : '';
		if ( $trash && $cart ) {
			printf( '<a class="submitdelete deletion" href="%1$s">%2$s</a>', esc_url( $trash ), esc_html__( 'Move to Trash', 'wcssc' ) );
		}
		// The status never changes here: a shared link must not become a draft or a saved cart.
		printf( '<input type="hidden" name="post_status" value="%s" />', esc_attr( $status ) );
		printf(
			'<button type="submit" name="save" id="publish" class="button button-primary button-large">%s</button>',
			esc_html( $cart ? __( 'Update', 'wcssc' ) : __( 'Save', 'wcssc' ) )
		);
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Products box.
	 *
	 * @param SharedCart|null $cart Cart, null when not stored yet.
	 */
	public function products( ?SharedCart $cart ): void {
		$preview = $cart ? $this->previews->for_cart( $cart ) : null;

		if ( ! $preview || $preview->is_empty() ) {
			echo '<p class="wcssc-cart-preview__empty">' . esc_html__( 'This cart is empty.', 'wcssc' ) . '</p>';
		} else {
			$this->render_preview( $preview );
		}

		/**
		 * Fires at the end of the products box of the cart edit screen.
		 *
		 * @since 3.1.0
		 *
		 * @param SharedCart|null  $cart    Cart, null when not stored yet.
		 * @param CartPreview|null $preview Preview, null when not stored yet.
		 */
		do_action( 'wcssc_cart_products_box_after', $cart, $preview );
	}

	/**
	 * Activity box.
	 *
	 * @param SharedCart|null $cart Cart, null when not stored yet.
	 */
	public function activity( ?SharedCart $cart ): void {
		if ( ! $cart || ! $cart->id() ) {
			echo '<p>' . esc_html__( 'No activity recorded yet.', 'wcssc' ) . '</p>';
			return;
		}

		$tiles = array(
			__( 'Views', 'wcssc' )           => $cart->stat( 'views' ),
			__( 'Added to a cart', 'wcssc' ) => $cart->stat( 'loads' ),
			__( 'Orders', 'wcssc' )          => $cart->stat( 'orders' ),
		);

		echo '<div class="wcssc-cart-stats">';
		foreach ( $tiles as $label => $value ) {
			printf(
				'<div class="wcssc-cart-stats__tile"><span class="wcssc-cart-stats__value">%1$s</span><span class="wcssc-cart-stats__label">%2$s</span></div>',
				esc_html( number_format_i18n( $value ) ),
				esc_html( $label )
			);
		}
		echo '</div>';

		$events = $this->stats->recent( self::ACTIVITY_LIMIT, (int) $cart->id() );

		if ( ! $events ) {
			echo '<p>' . esc_html__( 'No activity recorded yet.', 'wcssc' ) . '</p>';
			return;
		}

		echo wp_kses_post( $this->format->events_table( $events, false ) );
	}

	/**
	 * Lines and totals.
	 *
	 * @param CartPreview $preview Preview.
	 */
	private function render_preview( CartPreview $preview ): void {
		echo '<div class="wcssc-cart-preview">';
		printf(
			'<div class="wcssc-cart-preview__head" aria-hidden="true"><span>%1$s</span><span>%2$s</span><span>%3$s</span></div>',
			esc_html__( 'Product', 'wcssc' ),
			esc_html__( 'Quantity', 'wcssc' ),
			esc_html__( 'Total', 'wcssc' )
		);

		echo '<ul class="wcssc-cart-preview__lines">';
		foreach ( $preview->lines() as $line ) {
			$this->render_line( $line );
		}
		echo '</ul>';

		$count = $preview->item_count();
		echo '<div class="wcssc-cart-preview__footer"><div class="wcssc-cart-preview__count">';
		/* translators: %s: number of items. */
		echo esc_html( sprintf( _n( '%s item', '%s items', $count, 'wcssc' ), number_format_i18n( $count ) ) );

		$unavailable = $preview->unavailable_count();
		if ( $unavailable ) {
			printf(
				'<span class="wcssc-cart-preview__warning">%s</span>',
				/* translators: %s: number of cart lines. */
				esc_html( sprintf( _n( '%s product can no longer be bought.', '%s products can no longer be bought.', $unavailable, 'wcssc' ), number_format_i18n( $unavailable ) ) )
			);
		}

		printf(
			'</div><div class="wcssc-cart-preview__subtotal"><span>%1$s</span> <strong>%2$s</strong><small>%3$s</small></div></div>',
			esc_html__( 'Subtotal', 'wcssc' ),
			wp_kses_post( wc_price( $preview->subtotal() ) ),
			esc_html__( 'At today’s prices', 'wcssc' )
		);
		echo '</div>';
	}

	/**
	 * One line.
	 *
	 * @param CartPreviewLine $line Line.
	 */
	private function render_line( CartPreviewLine $line ): void {
		$product = $line->product();
		$classes = array( 'wcssc-cart-preview__line' );
		$badges  = array();

		if ( ! $product ) {
			$classes[] = 'is-missing';
			$badges[]  = __( 'Deleted', 'wcssc' );
		} elseif ( ! $product->purchasable() ) {
			$classes[] = 'is-unavailable';
			$badges[]  = __( 'Not for sale', 'wcssc' );
		} elseif ( ! $product->in_stock() ) {
			$classes[] = 'is-unavailable';
			$badges[]  = __( 'Out of stock', 'wcssc' );
		}

		$image = $product && $product->image_url() ? $product->image_url() : wc_placeholder_img_src( 'woocommerce_thumbnail' );
		/* translators: %d: product id. */
		$name = $product ? $product->name() : sprintf( __( 'Product #%d', 'wcssc' ), $line->item()->purchasable_id() );

		printf( '<li class="%s">', esc_attr( implode( ' ', $classes ) ) );
		printf( '<span class="wcssc-cart-preview__thumb"><img src="%1$s" alt="" loading="lazy" width="56" height="56" /></span>', esc_url( $image ) );

		echo '<div class="wcssc-cart-preview__details">';
		if ( $product && $product->edit_url() ) {
			printf( '<a class="wcssc-cart-preview__name" href="%1$s">%2$s</a>', esc_url( $product->edit_url() ), esc_html( $name ) );
		} else {
			printf( '<span class="wcssc-cart-preview__name">%s</span>', esc_html( $name ) );
		}

		$attributes = $product ? $product->attributes() : $line->item()->variation();
		if ( $attributes ) {
			echo '<dl class="wcssc-cart-preview__attributes">';
			foreach ( $attributes as $label => $value ) {
				printf( '<div><dt>%1$s:</dt> <dd>%2$s</dd></div>', esc_html( (string) $label ), esc_html( (string) $value ) );
			}
			echo '</dl>';
		}

		echo '<div class="wcssc-cart-preview__meta">';
		if ( $product && '' !== $product->sku() ) {
			/* translators: %s: product SKU. */
			printf( '<span class="wcssc-cart-preview__sku">%s</span>', esc_html( sprintf( __( 'SKU: %s', 'wcssc' ), $product->sku() ) ) );
		}
		foreach ( $badges as $badge ) {
			printf( '<span class="wcssc-badge wcssc-badge--warning">%s</span>', esc_html( $badge ) );
		}
		echo '</div></div>';

		printf(
			'<span class="wcssc-cart-preview__qty"><span class="screen-reader-text">%1$s </span>× %2$s</span>',
			esc_html__( 'Quantity:', 'wcssc' ),
			esc_html( number_format_i18n( $line->quantity() ) )
		);

		echo '<span class="wcssc-cart-preview__price">';
		$total = $line->total();
		if ( null === $total || ! $product ) {
			echo '<span aria-hidden="true">—</span>';
		} else {
			echo '<strong>' . wp_kses_post( wc_price( $total ) ) . '</strong>';
			if ( $line->quantity() > 1 ) {
				/* translators: %s: unit price. */
				printf( '<small>%s</small>', wp_kses_post( sprintf( __( '%s each', 'wcssc' ), wc_price( (float) $product->price() ) ) ) );
			}
		}
		echo '</span>';

		echo '</li>';
	}

	/**
	 * One term of the summary list.
	 *
	 * @param string $label Label.
	 * @param string $html  Escaped value.
	 */
	private function fact( string $label, string $html ): void {
		printf( '<div><dt>%1$s</dt><dd>%2$s</dd></div>', esc_html( $label ), wp_kses_post( $html ) );
	}

	/**
	 * Owner name, linked to the user, or "Guest" for anonymous shared links.
	 *
	 * @param SharedCart $cart Cart.
	 */
	private function owner( SharedCart $cart ): string {
		$author  = $cart->author_id();
		$created = $cart->created_at();

		if ( GuestAccount::owns_as_guest( $author, $created ? $created->getTimestamp() : null ) ) {
			return esc_html__( 'Guest', 'wcssc' );
		}

		$user = get_userdata( $author );

		if ( ! $user ) {
			/* translators: %d: user id. */
			return esc_html( sprintf( __( 'Deleted user #%d', 'wcssc' ), $author ) );
		}

		$link = get_edit_user_link( $author );

		return $link
			? '<a href="' . esc_url( $link ) . '">' . esc_html( $user->display_name ) . '</a>'
			: esc_html( $user->display_name );
	}
}
