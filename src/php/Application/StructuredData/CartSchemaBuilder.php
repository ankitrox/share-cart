<?php
/**
 * Schema.org structured data of a cart page.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\StructuredData;

use Ankit\WCSSC\Application\Preview\CartPreview;
use Ankit\WCSSC\Application\Preview\CartPreviewLine;
use Ankit\WCSSC\Domain\ProductSummary;
use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * Describes a cart page as a JSON-LD graph, so that assistants, shopping agents and
 * link previews that read a cart link understand what it holds:
 *
 * - WebSite and WebPage nodes for the store and the page;
 * - the cart as a ProductCollection whose includesObject lists each line with its
 *   quantity (TypeAndQuantityNode), with an Offer for the estimated total and an
 *   AddAction that loads the cart;
 * - one Product node per product, with its own Offer. Product ids follow
 *   WooCommerce's own structured data ("<permalink>#product").
 *
 * Nothing about who shared the cart, or when, is included. Deleted products are
 * left out; products whose page is not public get no URL.
 */
final class CartSchemaBuilder {

	const SCHEMA = 'https://schema.org/';

	/**
	 * Builds the graph. Empty when no product of the cart exists any more.
	 *
	 * @param SharedCart        $cart    Cart.
	 * @param CartPreview       $preview The cart's lines with their products.
	 * @param CartSchemaContext $context Page and store details.
	 * @return array<string, mixed> JSON-LD document, or an empty array.
	 */
	public function build( SharedCart $cart, CartPreview $preview, CartSchemaContext $context ): array {
		$lines = array_values(
			array_filter(
				$preview->lines(),
				static function ( CartPreviewLine $line ): bool {
					return $line->exists();
				}
			)
		);

		if ( ! $lines ) {
			return array();
		}

		$cart_id  = $context->url() . '#cart';
		$products = array();
		$parts    = array();

		foreach ( $lines as $line ) {
			$node = $this->product( $line, $context );

			/**
			 * Filters the Product node of a cart line in the cart page's structured data.
			 * Return an empty array to leave the product out.
			 *
			 * @since 3.1.1
			 *
			 * @param array<string, mixed> $node Product node.
			 * @param CartPreviewLine      $line Cart line with its product.
			 * @param SharedCart           $cart Cart.
			 */
			$node = apply_filters( 'wcssc_structured_data_product', $node, $line, $cart );

			if ( ! is_array( $node ) || empty( $node['@id'] ) ) {
				continue;
			}

			$id = (string) $node['@id'];

			// Lines of the same product (e.g. with different add-on data) share one node.
			if ( ! isset( $products[ $id ] ) ) {
				$products[ $id ] = $node;
			}

			$parts[] = array(
				'@type'            => 'TypeAndQuantityNode',
				'amountOfThisGood' => $line->quantity(),
				'unitCode'         => 'C62',
				'typeOfGood'       => array( '@id' => $id ),
			);
		}

		if ( ! $parts ) {
			return array();
		}

		$graph = array(
			$this->website( $context ),
			$this->webpage( $context, $cart_id, $products ),
			$this->collection( $lines, $parts, $products, $context, $cart_id ),
		);

		$document = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( array_filter( array_merge( $graph, array_values( $products ) ) ) ),
		);

		/**
		 * Filters the structured data (JSON-LD) of a cart page. Return an empty array
		 * to print none.
		 *
		 * @since 3.1.1
		 *
		 * @param array<string, mixed> $document JSON-LD document with an @graph.
		 * @param SharedCart           $cart     Cart.
		 * @param CartPreview          $preview  The cart's lines with their products.
		 */
		$document = apply_filters( 'wcssc_structured_data', $document, $cart, $preview );

		return is_array( $document ) ? $document : array();
	}

	/**
	 * WebSite node.
	 *
	 * @param CartSchemaContext $context Context.
	 * @return array<string, mixed>
	 */
	private function website( CartSchemaContext $context ): array {
		if ( '' === $context->site_url() ) {
			return array();
		}

		return self::clean(
			array(
				'@type' => 'WebSite',
				'@id'   => $context->site_url() . '#website',
				'url'   => $context->site_url(),
				'name'  => $context->site_name(),
			)
		);
	}

	/**
	 * WebPage node.
	 *
	 * @param CartSchemaContext                   $context  Context.
	 * @param string                              $cart_id  Cart node id.
	 * @param array<string, array<string, mixed>> $products Product nodes.
	 * @return array<string, mixed>
	 */
	private function webpage( CartSchemaContext $context, string $cart_id, array $products ): array {
		$image = self::first_image( $products );

		return self::clean(
			array(
				'@type'              => 'WebPage',
				'@id'                => $context->url() . '#webpage',
				'url'                => $context->url(),
				'name'               => '' !== $context->page_title() ? $context->page_title() : $context->title(),
				'description'        => $context->page_description(),
				'inLanguage'         => $context->language(),
				'isPartOf'           => '' !== $context->site_url() ? array( '@id' => $context->site_url() . '#website' ) : null,
				'mainEntity'         => array( '@id' => $cart_id ),
				'primaryImageOfPage' => '' !== $image ? array(
					'@type' => 'ImageObject',
					'url'   => $image,
				) : null,
			)
		);
	}

	/**
	 * The cart: a ProductCollection with the quantity of each product, the estimated
	 * total and the action that loads it.
	 *
	 * @param CartPreviewLine[]                   $lines    Lines whose product exists.
	 * @param array<int, array<string, mixed>>    $parts    TypeAndQuantityNode of each line.
	 * @param array<string, array<string, mixed>> $products Product nodes.
	 * @param CartSchemaContext                   $context  Context.
	 * @param string                              $cart_id  Cart node id.
	 * @return array<string, mixed>
	 */
	private function collection( array $lines, array $parts, array $products, CartSchemaContext $context, string $cart_id ): array {
		$count     = 0;
		$total     = 0.0;
		$priced    = false;
		$available = 0;

		foreach ( $lines as $line ) {
			$count += $line->quantity();

			if ( null !== $line->total() ) {
				$total += (float) $line->total();
				$priced = true;
			}

			if ( $line->is_available() ) {
				++$available;
			}
		}

		if ( count( $lines ) === $available ) {
			$availability = 'InStock';
		} elseif ( $available > 0 ) {
			$availability = 'LimitedAvailability';
		} else {
			$availability = 'OutOfStock';
		}

		$offer = null;
		if ( $priced && '' !== $context->currency() ) {
			$offer = self::clean(
				array(
					'@type'              => 'Offer',
					'price'              => $this->price( $total, $context ),
					'priceCurrency'      => $context->currency(),
					'availability'       => self::SCHEMA . $availability,
					'url'                => $context->url(),
					'priceSpecification' => $this->price_specification( $total, $context ),
				)
			);
		}

		$action = null;
		if ( '' !== $context->load_url() ) {
			$action = self::clean(
				array(
					'@type'  => 'AddAction',
					'name'   => $context->action_name(),
					'target' => array(
						'@type'          => 'EntryPoint',
						'urlTemplate'    => $context->load_url(),
						'actionPlatform' => array( self::SCHEMA . 'DesktopWebPlatform', self::SCHEMA . 'MobileWebPlatform' ),
					),
				)
			);
		}

		$image = self::first_image( $products );

		return self::clean(
			array(
				'@type'           => 'ProductCollection',
				'@id'             => $cart_id,
				'name'            => $context->title(),
				'description'     => '' !== $context->cart_description() ? $context->cart_description() : $context->page_description(),
				'url'             => $context->url(),
				'image'           => '' !== $image ? $image : null,
				'collectionSize'  => $count,
				'includesObject'  => $parts,
				'offers'          => $offer,
				'potentialAction' => $action,
			)
		);
	}

	/**
	 * Product node of a line.
	 *
	 * @param CartPreviewLine   $line    Line whose product exists.
	 * @param CartSchemaContext $context Context.
	 * @return array<string, mixed>
	 */
	private function product( CartPreviewLine $line, CartSchemaContext $context ): array {
		$product = $line->product();

		if ( ! $product instanceof ProductSummary ) {
			return array();
		}

		$url        = $product->visible() ? $product->permalink() : '';
		$attributes = array();
		foreach ( $product->attributes() as $label => $value ) {
			$attributes[ self::text( (string) $label ) ] = self::text( $value );
		}

		$name = self::text( $product->name() );
		if ( $attributes ) {
			$name .= ' – ' . implode( ', ', array_values( $attributes ) );
		}

		$properties = array();
		foreach ( $attributes as $label => $value ) {
			$properties[] = array(
				'@type' => 'PropertyValue',
				'name'  => (string) $label,
				'value' => $value,
			);
		}

		$group = null;
		if ( $product->parent_id() > 0 ) {
			$parent_url = $product->visible() ? $product->parent_permalink() : '';
			$group      = self::clean(
				array(
					'@type' => 'ProductGroup',
					'@id'   => '' !== $parent_url ? $parent_url . '#product' : null,
					'name'  => self::text( '' !== $product->parent_name() ? $product->parent_name() : $product->name() ),
					'url'   => $parent_url,
				)
			);
		}

		$image = '' !== $product->large_image_url() ? $product->large_image_url() : $product->image_url();

		return self::clean(
			array(
				'@type'              => 'Product',
				'@id'                => '' !== $url ? $url . '#product' : $context->url() . '#product-' . $product->id(),
				'name'               => $name,
				'url'                => $url,
				'image'              => $image,
				'description'        => self::text( $product->description() ),
				'sku'                => self::text( $product->sku() ),
				'gtin'               => self::text( $product->gtin() ),
				'brand'              => '' !== $product->brand() ? array(
					'@type' => 'Brand',
					'name'  => self::text( $product->brand() ),
				) : null,
				'category'           => self::text( $product->category() ),
				'isVariantOf'        => $group,
				'additionalProperty' => $properties,
				'offers'             => $this->offer( $product, $url, $context ),
			)
		);
	}

	/**
	 * Offer of a product at today's price, null without a price or currency.
	 *
	 * @param ProductSummary    $product Product.
	 * @param string            $url     Public product URL, '' when not public.
	 * @param CartSchemaContext $context Context.
	 * @return array<string, mixed>|null
	 */
	private function offer( ProductSummary $product, string $url, CartSchemaContext $context ): ?array {
		if ( null === $product->price() || '' === $context->currency() ) {
			return null;
		}

		if ( $product->on_backorder() ) {
			$availability = 'BackOrder';
		} elseif ( $product->in_stock() && $product->purchasable() ) {
			$availability = 'InStock';
		} else {
			$availability = 'OutOfStock';
		}

		return self::clean(
			array(
				'@type'              => 'Offer',
				'price'              => $this->price( (float) $product->price(), $context ),
				'priceCurrency'      => $context->currency(),
				'availability'       => self::SCHEMA . $availability,
				'url'                => $url,
				'priceSpecification' => $this->price_specification( (float) $product->price(), $context ),
			)
		);
	}

	/**
	 * Price specification with the tax mode, null when taxes are off.
	 *
	 * @param float             $amount  Amount.
	 * @param CartSchemaContext $context Context.
	 * @return array<string, mixed>|null
	 */
	private function price_specification( float $amount, CartSchemaContext $context ): ?array {
		if ( null === $context->tax_included() ) {
			return null;
		}

		return array(
			'@type'                 => 'UnitPriceSpecification',
			'price'                 => $this->price( $amount, $context ),
			'priceCurrency'         => $context->currency(),
			'valueAddedTaxIncluded' => $context->tax_included(),
		);
	}

	/**
	 * A price as a decimal string with the store's decimals, e.g. "49.90".
	 *
	 * @param float             $amount  Amount.
	 * @param CartSchemaContext $context Context.
	 */
	private function price( float $amount, CartSchemaContext $context ): string {
		return number_format( $amount, $context->price_decimals(), '.', '' );
	}

	/**
	 * URL of the first product image.
	 *
	 * @param array<string, array<string, mixed>> $products Product nodes.
	 */
	private static function first_image( array $products ): string {
		foreach ( $products as $node ) {
			if ( ! empty( $node['image'] ) && is_string( $node['image'] ) ) {
				return $node['image'];
			}
		}

		return '';
	}

	/**
	 * Plain text: WordPress stores names and terms with HTML entities ("&amp;"),
	 * which JSON-LD readers would show as they are.
	 *
	 * @param string $text Text, possibly with tags and entities.
	 */
	private static function text( string $text ): string {
		$text = html_entity_decode( strip_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- plain text, no WordPress needed here.

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Removes empty values.
	 *
	 * @param array<string, mixed> $node Node.
	 * @return array<string, mixed>
	 */
	private static function clean( array $node ): array {
		return array_filter(
			$node,
			static function ( $value ): bool {
				return null !== $value && '' !== $value && array() !== $value;
			}
		);
	}
}
