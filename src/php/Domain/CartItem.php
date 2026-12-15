<?php
/**
 * Cart line value object.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * One line of a stored cart: enough to add it to a WooCommerce cart again.
 *
 * Unlike 2.x, product objects and calculated totals are never stored: prices
 * and stock are always read live when the cart is displayed or loaded.
 */
final class CartItem {

	/**
	 * Keys of a WooCommerce cart item that are derived at runtime and never stored.
	 */
	const RUNTIME_KEYS = array(
		'key',
		'product_id',
		'variation_id',
		'variation',
		'quantity',
		'data',
		'data_hash',
		'line_tax_data',
		'line_subtotal',
		'line_subtotal_tax',
		'line_total',
		'line_tax',
	);

	/**
	 * Product id (the parent for variations).
	 *
	 * @var int
	 */
	private $product_id;

	/**
	 * Variation id, 0 for simple products.
	 *
	 * @var int
	 */
	private $variation_id;

	/**
	 * Selected variation attributes, e.g. [ 'attribute_pa_size' => 'large' ].
	 *
	 * @var array<string, string>
	 */
	private $variation;

	/**
	 * Quantity.
	 *
	 * @var int
	 */
	private $quantity;

	/**
	 * Extra cart item data added by other plugins (add-ons, bundles...).
	 *
	 * @var array<string, mixed>
	 */
	private $cart_item_data;

	/**
	 * Constructor.
	 *
	 * @param int                   $product_id     Product id.
	 * @param int                   $quantity       Quantity.
	 * @param int                   $variation_id   Variation id.
	 * @param array<string, string> $variation      Variation attributes.
	 * @param array<string, mixed>  $cart_item_data Extra data.
	 * @throws \InvalidArgumentException When the product id or quantity is invalid.
	 */
	public function __construct( int $product_id, int $quantity, int $variation_id = 0, array $variation = array(), array $cart_item_data = array() ) {
		if ( $product_id <= 0 ) {
			throw new \InvalidArgumentException( 'A cart item needs a product id.' );
		}

		if ( $quantity <= 0 ) {
			throw new \InvalidArgumentException( 'A cart item needs a positive quantity.' );
		}

		$this->product_id     = $product_id;
		$this->quantity       = $quantity;
		$this->variation_id   = max( 0, $variation_id );
		$this->variation      = array_map( 'strval', array_filter( $variation, 'is_scalar' ) );
		$this->cart_item_data = self::clean_data( $cart_item_data );
	}

	/**
	 * Builds an item from a stored array (3.x format) or a WooCommerce cart item (2.x format).
	 *
	 * @param array<string, mixed> $data Item data.
	 * @throws \InvalidArgumentException When required fields are missing.
	 */
	public static function from_array( array $data ): self {
		$extra = isset( $data['cart_item_data'] ) && is_array( $data['cart_item_data'] )
			? $data['cart_item_data']
			: array_diff_key( $data, array_flip( self::RUNTIME_KEYS ) );

		return new self(
			isset( $data['product_id'] ) ? (int) $data['product_id'] : 0,
			isset( $data['quantity'] ) ? (int) $data['quantity'] : 0,
			isset( $data['variation_id'] ) ? (int) $data['variation_id'] : 0,
			isset( $data['variation'] ) && is_array( $data['variation'] ) ? $data['variation'] : array(),
			$extra
		);
	}

	/**
	 * Stored representation.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'product_id'     => $this->product_id,
			'variation_id'   => $this->variation_id,
			'variation'      => $this->variation,
			'quantity'       => $this->quantity,
			'cart_item_data' => $this->cart_item_data,
		);
	}

	/**
	 * Product id.
	 */
	public function product_id(): int {
		return $this->product_id;
	}

	/**
	 * Variation id.
	 */
	public function variation_id(): int {
		return $this->variation_id;
	}

	/**
	 * Id of the purchasable product (variation if any).
	 */
	public function purchasable_id(): int {
		return $this->variation_id > 0 ? $this->variation_id : $this->product_id;
	}

	/**
	 * Variation attributes.
	 *
	 * @return array<string, string>
	 */
	public function variation(): array {
		return $this->variation;
	}

	/**
	 * Quantity.
	 */
	public function quantity(): int {
		return $this->quantity;
	}

	/**
	 * Extra cart item data.
	 *
	 * @return array<string, mixed>
	 */
	public function cart_item_data(): array {
		return $this->cart_item_data;
	}

	/**
	 * Keeps only scalar and array values: objects from other plugins are not portable.
	 *
	 * @param array<string, mixed> $data Data.
	 * @return array<string, mixed>
	 */
	private static function clean_data( array $data ): array {
		$clean = array();

		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$clean[ $key ] = self::clean_data( $value );
			} elseif ( is_scalar( $value ) || null === $value ) {
				$clean[ $key ] = $value;
			}
		}

		return $clean;
	}
}
