<?php
/**
 * Product lookups through WooCommerce.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Contracts\ProductCatalog;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\ProductSummary;

defined( 'ABSPATH' ) || exit;

/**
 * Builds product summaries from WC_Product objects, with live prices and stock.
 */
final class WooProductCatalog implements ProductCatalog {

	/**
	 * {@inheritDoc}
	 */
	public function describe( CartItem $item ): ?ProductSummary {
		$product = wc_get_product( $item->purchasable_id() );

		if ( ! $product instanceof \WC_Product ) {
			return null;
		}

		$parent_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$image_id  = (int) $product->get_image_id();
		$image     = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
		$price     = '' !== (string) $product->get_price() ? wc_get_price_to_display( $product ) : null;

		$summary = ProductSummary::from_array(
			array(
				'id'          => $product->get_id(),
				'name'        => $product->get_title(),
				'sku'         => $product->get_sku(),
				'image_url'   => $image ? $image : wc_placeholder_img_src( 'woocommerce_thumbnail' ),
				'price'       => $price,
				'permalink'   => $product->get_permalink(),
				'edit_url'    => (string) get_edit_post_link( $parent_id, 'raw' ),
				'attributes'  => $this->attributes( $item, $product ),
				'in_stock'    => $product->is_in_stock(),
				'purchasable' => $product->is_purchasable(),
			)
		);

		/**
		 * Filters what a cart line shows about its product (admin previews).
		 *
		 * @since 3.0.1
		 *
		 * @param ProductSummary $summary Summary.
		 * @param CartItem       $item    Cart line.
		 * @param \WC_Product    $product Product.
		 */
		$filtered = apply_filters( 'wcssc_product_summary', $summary, $item, $product );

		return $filtered instanceof ProductSummary ? $filtered : $summary;
	}

	/**
	 * Selected variation attributes as label => value.
	 *
	 * @param CartItem    $item    Cart line.
	 * @param \WC_Product $product Product.
	 * @return array<string, string>
	 */
	private function attributes( CartItem $item, \WC_Product $product ): array {
		$selected = $item->variation();

		if ( ! $selected && $product instanceof \WC_Product_Variation ) {
			$selected = $product->get_variation_attributes();
		}

		$attributes = array();
		foreach ( $selected as $key => $value ) {
			$name = 0 === strpos( (string) $key, 'attribute_' ) ? substr( (string) $key, 10 ) : (string) $key;

			if ( '' === (string) $value ) {
				continue;
			}

			if ( taxonomy_exists( $name ) ) {
				$term  = get_term_by( 'slug', $value, $name );
				$value = $term instanceof \WP_Term ? $term->name : $value;
			}

			$attributes[ wc_attribute_label( $name, $product ) ] = (string) $value;
		}

		return $attributes;
	}
}
