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
		$parent    = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : null;
		$image_id  = (int) $product->get_image_id();
		$image     = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
		$large     = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
		$price     = '' !== (string) $product->get_price() ? wc_get_price_to_display( $product ) : null;

		$summary = ProductSummary::from_array(
			array(
				'id'                => $product->get_id(),
				'name'              => $product->get_title(),
				'sku'               => $product->get_sku(),
				'image_url'         => $image ? $image : wc_placeholder_img_src( 'woocommerce_thumbnail' ),
				'price'             => $price,
				'permalink'         => $product->get_permalink(),
				'edit_url'          => (string) get_edit_post_link( $parent_id, 'raw' ),
				'attributes'        => $this->attributes( $item, $product ),
				'in_stock'          => $product->is_in_stock(),
				'purchasable'       => $product->is_purchasable(),
				'parent_id'         => $parent instanceof \WC_Product ? $parent->get_id() : 0,
				'parent_name'       => $parent instanceof \WC_Product ? $parent->get_name() : '',
				'parent_permalink'  => $parent instanceof \WC_Product ? $parent->get_permalink() : '',
				'large_image_url'   => $large ? $large : '',
				'description'       => $this->short_description( $product, $parent ),
				'gtin'              => version_compare( WC_VERSION, '9.2', '>=' ) ? (string) $product->get_global_unique_id() : '',
				'brand'             => $this->first_term( $parent_id, 'product_brand' ),
				'category'          => $this->first_term( $parent_id, 'product_cat' ),
				'on_backorder'      => $product->is_on_backorder(),
				'visible'           => $product->is_visible(),
				'sold_individually' => $product->is_sold_individually(),
			)
		);

		/**
		 * Filters what a cart line shows about its product (admin previews).
		 *
		 * @since 3.1.0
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

	/**
	 * Short description as plain text: the variation's own description, else the
	 * product's short description, else the start of its description.
	 *
	 * @param \WC_Product      $product        Product.
	 * @param \WC_Product|null $parent_product Parent of a variation.
	 */
	private function short_description( \WC_Product $product, ?\WC_Product $parent_product ): string {
		$source = $parent_product instanceof \WC_Product ? $parent_product : $product;
		$text   = $parent_product instanceof \WC_Product ? (string) $product->get_description() : '';

		if ( '' === trim( $text ) ) {
			$text = (string) $source->get_short_description();
		}

		if ( '' === trim( $text ) ) {
			$text = (string) $source->get_description();
		}

		$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );

		return wp_html_excerpt( $text, 300, '…' );
	}

	/**
	 * Name of the first term of a product in a taxonomy, '' when none.
	 *
	 * @param int    $product_id Product id (the parent for variations).
	 * @param string $taxonomy   Taxonomy.
	 */
	private function first_term( int $product_id, string $taxonomy ): string {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return '';
		}

		$terms = get_the_terms( $product_id, $taxonomy );

		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}

		$term = reset( $terms );

		return $term instanceof \WP_Term ? wp_strip_all_tags( $term->name ) : '';
	}
}
