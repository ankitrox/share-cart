<?php
/**
 * Page and store details for a cart's structured data.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\StructuredData;

defined( 'ABSPATH' ) || exit;

/**
 * Everything CartSchemaBuilder needs besides the cart, gathered by the caller from
 * WordPress and WooCommerce, so the builder stays free of WordPress calls.
 */
final class CartSchemaContext {

	/**
	 * Public URL of the cart page.
	 *
	 * @var string
	 */
	private $url;

	/**
	 * URL that adds the cart's products to the visitor's cart.
	 *
	 * @var string
	 */
	private $load_url;

	/**
	 * Home URL.
	 *
	 * @var string
	 */
	private $site_url;

	/**
	 * Site name.
	 *
	 * @var string
	 */
	private $site_name;

	/**
	 * Cart title, as shown on the page.
	 *
	 * @var string
	 */
	private $title;

	/**
	 * Page title (the link preview title).
	 *
	 * @var string
	 */
	private $page_title;

	/**
	 * Page description (the link preview description).
	 *
	 * @var string
	 */
	private $page_description;

	/**
	 * Description written for the cart (saved carts), plain text.
	 *
	 * @var string
	 */
	private $cart_description;

	/**
	 * Page language, e.g. en-US.
	 *
	 * @var string
	 */
	private $language;

	/**
	 * ISO 4217 currency code.
	 *
	 * @var string
	 */
	private $currency;

	/**
	 * Decimals of prices.
	 *
	 * @var int
	 */
	private $price_decimals;

	/**
	 * Whether displayed prices include tax, null when taxes are off.
	 *
	 * @var bool|null
	 */
	private $tax_included;

	/**
	 * Name of the "add to cart" action.
	 *
	 * @var string
	 */
	private $action_name;

	/**
	 * Use from_array().
	 */
	private function __construct() {}

	/**
	 * Builds a context.
	 *
	 * @param array<string, mixed> $data url, load_url, site_url, site_name, title, page_title, page_description,
	 *                                   cart_description, language, currency, price_decimals, tax_included, action_name.
	 */
	public static function from_array( array $data ): self {
		$context = new self();

		$context->url              = self::text( $data, 'url' );
		$context->load_url         = self::text( $data, 'load_url' );
		$context->site_url         = self::text( $data, 'site_url' );
		$context->site_name        = self::text( $data, 'site_name' );
		$context->title            = self::text( $data, 'title' );
		$context->page_title       = self::text( $data, 'page_title' );
		$context->page_description = self::text( $data, 'page_description' );
		$context->cart_description = self::text( $data, 'cart_description' );
		$context->language         = self::text( $data, 'language' );
		$context->currency         = strtoupper( self::text( $data, 'currency' ) );
		$context->price_decimals   = isset( $data['price_decimals'] ) ? max( 0, (int) $data['price_decimals'] ) : 2;
		$context->tax_included     = isset( $data['tax_included'] ) ? (bool) $data['tax_included'] : null;
		$context->action_name      = self::text( $data, 'action_name' );

		return $context;
	}

	/**
	 * A trimmed string value.
	 *
	 * @param array<string, mixed> $data Data.
	 * @param string               $key  Key.
	 */
	private static function text( array $data, string $key ): string {
		return isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';
	}

	/**
	 * Public URL of the cart page.
	 */
	public function url(): string {
		return $this->url;
	}

	/**
	 * URL that adds the cart's products to the visitor's cart.
	 */
	public function load_url(): string {
		return $this->load_url;
	}

	/**
	 * Home URL.
	 */
	public function site_url(): string {
		return $this->site_url;
	}

	/**
	 * Site name.
	 */
	public function site_name(): string {
		return $this->site_name;
	}

	/**
	 * Cart title.
	 */
	public function title(): string {
		return $this->title;
	}

	/**
	 * Page title.
	 */
	public function page_title(): string {
		return $this->page_title;
	}

	/**
	 * Page description.
	 */
	public function page_description(): string {
		return $this->page_description;
	}

	/**
	 * Description written for the cart.
	 */
	public function cart_description(): string {
		return $this->cart_description;
	}

	/**
	 * Page language.
	 */
	public function language(): string {
		return $this->language;
	}

	/**
	 * Currency code.
	 */
	public function currency(): string {
		return $this->currency;
	}

	/**
	 * Decimals of prices.
	 */
	public function price_decimals(): int {
		return $this->price_decimals;
	}

	/**
	 * Whether displayed prices include tax, null when taxes are off.
	 */
	public function tax_included(): ?bool {
		return $this->tax_included;
	}

	/**
	 * Name of the "add to cart" action.
	 */
	public function action_name(): string {
		return $this->action_name;
	}
}
