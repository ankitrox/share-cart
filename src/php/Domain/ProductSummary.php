<?php
/**
 * What a cart line shows about its product.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only snapshot of a product, taken live when a cart is displayed. Built by a
 * Contracts\ProductCatalog so that previews do not depend on WooCommerce objects.
 */
final class ProductSummary {

	/**
	 * Purchasable id (the variation id for variations).
	 *
	 * @var int
	 */
	private $id;

	/**
	 * Name, without the variation attributes.
	 *
	 * @var string
	 */
	private $name;

	/**
	 * SKU.
	 *
	 * @var string
	 */
	private $sku;

	/**
	 * Thumbnail URL.
	 *
	 * @var string
	 */
	private $image_url;

	/**
	 * Unit price as displayed in the store, null when the product has no price.
	 *
	 * @var float|null
	 */
	private $price;

	/**
	 * Product page URL.
	 *
	 * @var string
	 */
	private $permalink;

	/**
	 * Admin edit URL, empty when the user cannot edit the product.
	 *
	 * @var string
	 */
	private $edit_url;

	/**
	 * Variation attributes, label => value.
	 *
	 * @var array<string, string>
	 */
	private $attributes;

	/**
	 * Whether it is in stock.
	 *
	 * @var bool
	 */
	private $in_stock;

	/**
	 * Whether it can be bought.
	 *
	 * @var bool
	 */
	private $purchasable;

	/**
	 * Parent product id of a variation, 0 for other products.
	 *
	 * @var int
	 */
	private $parent_id;

	/**
	 * Parent product name of a variation.
	 *
	 * @var string
	 */
	private $parent_name;

	/**
	 * Parent product page URL of a variation.
	 *
	 * @var string
	 */
	private $parent_permalink;

	/**
	 * Large image URL (structured data, previews), empty without an image.
	 *
	 * @var string
	 */
	private $large_image_url;

	/**
	 * Short description, plain text.
	 *
	 * @var string
	 */
	private $description;

	/**
	 * GTIN, UPC, EAN or ISBN.
	 *
	 * @var string
	 */
	private $gtin;

	/**
	 * Brand name.
	 *
	 * @var string
	 */
	private $brand;

	/**
	 * Main category name.
	 *
	 * @var string
	 */
	private $category;

	/**
	 * Whether it is out of stock but can be ordered.
	 *
	 * @var bool
	 */
	private $on_backorder;

	/**
	 * Whether its page is public (published and not hidden from the catalog).
	 *
	 * @var bool
	 */
	private $visible;

	/**
	 * Whether only one can be bought per order.
	 *
	 * @var bool
	 */
	private $sold_individually;

	/**
	 * Use from_array().
	 */
	private function __construct() {}

	/**
	 * Builds a summary.
	 *
	 * @param array<string, mixed> $data id (required), name, sku, image_url, price, permalink, edit_url, attributes, in_stock, purchasable,
	 *                                   parent_id, parent_name, parent_permalink, large_image_url, description, gtin, brand, category,
	 *                                   on_backorder, visible, sold_individually.
	 * @throws \InvalidArgumentException Without an id.
	 */
	public static function from_array( array $data ): self {
		$id = isset( $data['id'] ) ? (int) $data['id'] : 0;

		if ( $id <= 0 ) {
			throw new \InvalidArgumentException( 'A product summary needs an id.' );
		}

		$attributes = array();
		if ( isset( $data['attributes'] ) && is_array( $data['attributes'] ) ) {
			foreach ( $data['attributes'] as $label => $value ) {
				if ( is_scalar( $value ) && '' !== (string) $value ) {
					$attributes[ (string) $label ] = (string) $value;
				}
			}
		}

		$summary              = new self();
		$summary->id          = $id;
		$summary->name        = isset( $data['name'] ) ? (string) $data['name'] : '';
		$summary->sku         = isset( $data['sku'] ) ? (string) $data['sku'] : '';
		$summary->image_url   = isset( $data['image_url'] ) ? (string) $data['image_url'] : '';
		$summary->price       = isset( $data['price'] ) && is_numeric( $data['price'] ) ? (float) $data['price'] : null;
		$summary->permalink   = isset( $data['permalink'] ) ? (string) $data['permalink'] : '';
		$summary->edit_url    = isset( $data['edit_url'] ) ? (string) $data['edit_url'] : '';
		$summary->attributes  = $attributes;
		$summary->in_stock    = ! isset( $data['in_stock'] ) || (bool) $data['in_stock'];
		$summary->purchasable = ! isset( $data['purchasable'] ) || (bool) $data['purchasable'];

		$summary->parent_id         = isset( $data['parent_id'] ) ? max( 0, (int) $data['parent_id'] ) : 0;
		$summary->parent_name       = isset( $data['parent_name'] ) ? (string) $data['parent_name'] : '';
		$summary->parent_permalink  = isset( $data['parent_permalink'] ) ? (string) $data['parent_permalink'] : '';
		$summary->large_image_url   = isset( $data['large_image_url'] ) ? (string) $data['large_image_url'] : '';
		$summary->description       = isset( $data['description'] ) ? (string) $data['description'] : '';
		$summary->gtin              = isset( $data['gtin'] ) ? (string) $data['gtin'] : '';
		$summary->brand             = isset( $data['brand'] ) ? (string) $data['brand'] : '';
		$summary->category          = isset( $data['category'] ) ? (string) $data['category'] : '';
		$summary->on_backorder      = ! empty( $data['on_backorder'] );
		$summary->visible           = ! isset( $data['visible'] ) || (bool) $data['visible'];
		$summary->sold_individually = ! empty( $data['sold_individually'] );

		return $summary;
	}

	/**
	 * Purchasable id.
	 */
	public function id(): int {
		return $this->id;
	}

	/**
	 * Name.
	 */
	public function name(): string {
		return '' !== $this->name ? $this->name : '#' . $this->id;
	}

	/**
	 * SKU.
	 */
	public function sku(): string {
		return $this->sku;
	}

	/**
	 * Thumbnail URL.
	 */
	public function image_url(): string {
		return $this->image_url;
	}

	/**
	 * Unit price, null without a price.
	 */
	public function price(): ?float {
		return $this->price;
	}

	/**
	 * Product page URL.
	 */
	public function permalink(): string {
		return $this->permalink;
	}

	/**
	 * Admin edit URL.
	 */
	public function edit_url(): string {
		return $this->edit_url;
	}

	/**
	 * Variation attributes, label => value.
	 *
	 * @return array<string, string>
	 */
	public function attributes(): array {
		return $this->attributes;
	}

	/**
	 * Whether it is in stock.
	 */
	public function in_stock(): bool {
		return $this->in_stock;
	}

	/**
	 * Whether it can be bought.
	 */
	public function purchasable(): bool {
		return $this->purchasable;
	}

	/**
	 * Parent product id of a variation, 0 for other products.
	 */
	public function parent_id(): int {
		return $this->parent_id;
	}

	/**
	 * Parent product name of a variation.
	 */
	public function parent_name(): string {
		return $this->parent_name;
	}

	/**
	 * Parent product page URL of a variation.
	 */
	public function parent_permalink(): string {
		return $this->parent_permalink;
	}

	/**
	 * Large image URL, empty without an image.
	 */
	public function large_image_url(): string {
		return $this->large_image_url;
	}

	/**
	 * Short description, plain text.
	 */
	public function description(): string {
		return $this->description;
	}

	/**
	 * GTIN, UPC, EAN or ISBN.
	 */
	public function gtin(): string {
		return $this->gtin;
	}

	/**
	 * Brand name.
	 */
	public function brand(): string {
		return $this->brand;
	}

	/**
	 * Main category name.
	 */
	public function category(): string {
		return $this->category;
	}

	/**
	 * Whether it is out of stock but can be ordered.
	 */
	public function on_backorder(): bool {
		return $this->on_backorder;
	}

	/**
	 * Whether its page is public.
	 */
	public function visible(): bool {
		return $this->visible;
	}

	/**
	 * Whether only one can be bought per order.
	 */
	public function sold_individually(): bool {
		return $this->sold_individually;
	}
}
