<?php
/**
 * One line of a cart preview.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Preview;

use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\ProductSummary;

defined( 'ABSPATH' ) || exit;

/**
 * A stored cart line with its live product, or none when the product was deleted.
 */
final class CartPreviewLine {

	/**
	 * Stored line.
	 *
	 * @var CartItem
	 */
	private $item;

	/**
	 * Product, null when deleted.
	 *
	 * @var ProductSummary|null
	 */
	private $product;

	/**
	 * Constructor.
	 *
	 * @param CartItem            $item    Stored line.
	 * @param ProductSummary|null $product Product, null when deleted.
	 */
	public function __construct( CartItem $item, ?ProductSummary $product ) {
		$this->item    = $item;
		$this->product = $product;
	}

	/**
	 * Stored line.
	 */
	public function item(): CartItem {
		return $this->item;
	}

	/**
	 * Product, null when deleted.
	 */
	public function product(): ?ProductSummary {
		return $this->product;
	}

	/**
	 * Quantity: 1 for products sold individually, as WooCommerce adds them.
	 */
	public function quantity(): int {
		return $this->product && $this->product->sold_individually() ? 1 : $this->item->quantity();
	}

	/**
	 * Whether the product still exists.
	 */
	public function exists(): bool {
		return null !== $this->product;
	}

	/**
	 * Whether the line can be added to a cart today.
	 */
	public function is_available(): bool {
		return $this->product && $this->product->purchasable() && $this->product->in_stock();
	}

	/**
	 * Unit price × quantity at today's price, null without a price.
	 */
	public function total(): ?float {
		$price = $this->product ? $this->product->price() : null;

		return null === $price ? null : $price * $this->quantity();
	}
}
