<?php
/**
 * Preview of a cart's contents.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Preview;

defined( 'ABSPATH' ) || exit;

/**
 * Lines with live products and the totals shown under them.
 */
final class CartPreview {

	/**
	 * Lines.
	 *
	 * @var CartPreviewLine[]
	 */
	private $lines;

	/**
	 * Constructor.
	 *
	 * @param CartPreviewLine[] $lines Lines.
	 */
	public function __construct( array $lines ) {
		$this->lines = array_values(
			array_filter(
				$lines,
				static function ( $line ): bool {
					return $line instanceof CartPreviewLine;
				}
			)
		);
	}

	/**
	 * Lines.
	 *
	 * @return CartPreviewLine[]
	 */
	public function lines(): array {
		return $this->lines;
	}

	/**
	 * Whether there are no lines.
	 */
	public function is_empty(): bool {
		return ! $this->lines;
	}

	/**
	 * Total quantity.
	 */
	public function item_count(): int {
		$count = 0;
		foreach ( $this->lines as $line ) {
			$count += $line->quantity();
		}
		return $count;
	}

	/**
	 * Sum of the line totals at today's prices. Lines without a product or price are left out.
	 */
	public function subtotal(): float {
		$total = 0.0;
		foreach ( $this->lines as $line ) {
			$total += (float) $line->total();
		}
		return $total;
	}

	/**
	 * Number of lines that cannot be added to a cart today (deleted, out of stock, not for sale).
	 */
	public function unavailable_count(): int {
		return count(
			array_filter(
				$this->lines,
				static function ( CartPreviewLine $line ): bool {
					return ! $line->is_available();
				}
			)
		);
	}
}
