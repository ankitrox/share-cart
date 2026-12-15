<?php
/**
 * Converts stored cart data from any version into cart items.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Domain\CartItem;

defined( 'ABSPATH' ) || exit;

/**
 * Version 2.x stored WooCommerce's raw cart_contents, including serialized
 * WC_Product objects and calculated totals. Version 3 stores only what is needed
 * to rebuild the cart (see CartItem::to_array()). This class reads both.
 */
final class LegacyCartNormalizer {

	/**
	 * Current storage schema. 2.x carts have no schema meta, which reads as 0.
	 */
	const SCHEMA_VERSION = 2;

	/**
	 * Whether data with this schema needs converting.
	 *
	 * @param int $schema Stored schema version.
	 */
	public function is_legacy( int $schema ): bool {
		return $schema < self::SCHEMA_VERSION;
	}

	/**
	 * Builds cart items, skipping lines that cannot be read.
	 *
	 * @param mixed $raw Stored meta value.
	 * @return CartItem[]
	 */
	public function normalize( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$items = array();

		foreach ( $raw as $line ) {
			if ( ! is_array( $line ) ) {
				continue;
			}

			try {
				$items[] = CartItem::from_array( $line );
			} catch ( \InvalidArgumentException $e ) {
				continue;
			}
		}

		return $items;
	}

	/**
	 * Stored representation of items.
	 *
	 * @param CartItem[] $items Items.
	 * @return array<int, array<string, mixed>>
	 */
	public function denormalize( array $items ): array {
		return array_map(
			static function ( CartItem $item ) {
				return $item->to_array();
			},
			array_values( $items )
		);
	}
}
