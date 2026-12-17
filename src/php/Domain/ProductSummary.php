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
	 * Use from_array().
	 */
	private function __construct() {}

	/**
	 * Builds a summary.
	 *
	 * @param array<string, mixed> $data id (required), name, sku, image_url, price, permalink, edit_url, attributes, in_stock, purchasable.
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
}
