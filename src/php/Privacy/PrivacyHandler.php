<?php
/**
 * Personal data export and erasure.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Privacy;

use Ankit\WCSSC\Contracts\CartRepository;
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
	 * Constructor.
	 *
	 * @param CartRepository $carts Repository.
	 */
	public function __construct( CartRepository $carts ) {
		$this->carts = $carts;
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
	 * Suggested privacy policy text.
	 */
	public function policy_text(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				__( 'Save and Share Cart for WooCommerce', 'wcssc' ),
				wp_kses_post( wpautop( __( 'When you share or save a cart we store the products and quantities in it. Saved carts are linked to your account until you delete them. Anyone with a cart link can see the products in that cart.', 'wcssc' ) ) )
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
