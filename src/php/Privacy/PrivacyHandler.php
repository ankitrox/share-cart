<?php
/**
 * Personal data export and erasure.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Privacy;

use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into Tools > Export/Erase Personal Data for customers' saved and shared carts.
 */
final class PrivacyHandler implements Hookable {

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Activity.
	 *
	 * @var EventStore
	 */
	private $events;

	const EVENTS_PAGE = 500;

	/**
	 * Constructor.
	 *
	 * @param CartRepository $carts  Repository.
	 * @param EventStore     $events Activity.
	 */
	public function __construct( CartRepository $carts, EventStore $events ) {
		$this->carts  = $carts;
		$this->events = $events;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'admin_init', array( $this, 'policy_text' ) );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function exporters( $exporters ) {
		$exporters['wcssc'] = array(
			'exporter_friendly_name' => __( 'Saved carts', 'wcssc' ),
			'callback'               => array( $this, 'export' ),
		);

		$exporters['wcssc-activity'] = array(
			'exporter_friendly_name' => __( 'Shared cart activity', 'wcssc' ),
			'callback'               => array( $this, 'export_activity' ),
		);

		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function erasers( $erasers ) {
		$erasers['wcssc'] = array(
			'eraser_friendly_name' => __( 'Saved carts', 'wcssc' ),
			'callback'             => array( $this, 'erase' ),
		);

		$erasers['wcssc-activity'] = array(
			'eraser_friendly_name' => __( 'Shared cart activity', 'wcssc' ),
			'callback'             => array( $this, 'erase_activity' ),
		);

		return $erasers;
	}

	/**
	 * Exports a user's saved carts.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public function export( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();

		if ( $user ) {
			foreach ( $this->carts->find_saved_by_author( (int) $user->ID, 500 ) as $cart ) {
				$data[] = array(
					'group_id'    => 'wcssc-carts',
					'group_label' => __( 'Saved carts', 'wcssc' ),
					'item_id'     => 'wcssc-cart-' . $cart->id(),
					'data'        => array(
						array(
							'name'  => __( 'Name', 'wcssc' ),
							'value' => $cart->title(),
						),
						array(
							'name'  => __( 'Description', 'wcssc' ),
							'value' => $cart->description(),
						),
						array(
							'name'  => __( 'Products', 'wcssc' ),
							'value' => implode( ', ', $this->product_names( $cart ) ),
						),
						array(
							'name'  => __( 'Link', 'wcssc' ),
							'value' => $this->carts->url( $cart ),
						),
					),
				);
			}
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Deletes a user's saved carts.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public function erase( $email ) {
		$user    = get_user_by( 'email', $email );
		$removed = false;

		if ( $user ) {
			foreach ( $this->carts->find_saved_by_author( (int) $user->ID, 500 ) as $cart ) {
				$removed = $this->carts->delete( (int) $cart->id() ) || $removed;
			}
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Exports a user's cart activity, one page at a time.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page, from 1.
	 * @return array
	 */
	public function export_activity( $email, $page = 1 ) {
		$user = get_user_by( 'email', $email );
		$data = array();
		$rows = array();

		if ( $user ) {
			$rows = $this->events->latest( array( 'user_id' => (int) $user->ID ), self::EVENTS_PAGE, ( max( 1, (int) $page ) - 1 ) * self::EVENTS_PAGE );

			foreach ( $rows as $event ) {
				$data[] = array(
					'group_id'    => 'wcssc-activity',
					'group_label' => __( 'Shared cart activity', 'wcssc' ),
					'item_id'     => 'wcssc-event-' . $event->id(),
					'data'        => array(
						array(
							'name'  => __( 'Activity', 'wcssc' ),
							'value' => StatsService::label( $event->type() ),
						),
						array(
							'name'  => __( 'Cart', 'wcssc' ),
							'value' => '#' . $event->cart_id(),
						),
						array(
							'name'  => __( 'Date', 'wcssc' ),
							'value' => $event->created_at()->format( 'Y-m-d H:i:s' ) . ' UTC',
						),
					),
				);
			}
		}

		return array(
			'data' => $data,
			'done' => count( $rows ) < self::EVENTS_PAGE,
		);
	}

	/**
	 * Unlinks a user's cart activity from their account. Anonymous totals stay.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public function erase_activity( $email ) {
		$user    = get_user_by( 'email', $email );
		$removed = $user ? $this->events->anonymize_user( (int) $user->ID ) > 0 : false;

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public function policy_text(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				__( 'Save and Share Cart for WooCommerce', 'wcssc' ),
				wp_kses_post( wpautop( __( 'When you share or save a cart we store the products and quantities in it. Saved carts are linked to your account until you delete them. Anyone with a cart link can see the products in that cart. To count how often cart links are opened and turned into orders, we record when a link is opened, added to a cart or ordered from. We do not store IP addresses: visitors are counted with an anonymous id that changes every day.', 'wcssc' ) ) )
			);
		}
	}

	/**
	 * Product names of a cart.
	 *
	 * @param SharedCart $cart Cart.
	 * @return string[]
	 */
	private function product_names( SharedCart $cart ): array {
		$names = array();

		foreach ( $cart->items() as $item ) {
			$product = wc_get_product( $item->purchasable_id() );
			$names[] = ( $product ? $product->get_name() : '#' . $item->purchasable_id() ) . ' × ' . $item->quantity();
		}

		return $names;
	}
}
