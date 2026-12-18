<?php
/**
 * Title and description of link previews.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the page title, og:title, og:description and meta description of a cart
 * page from the templates in Share Cart > Advanced. Empty templates fall back to
 * text built from the cart's products. Placeholders: {title}, {products},
 * {count} and {site}.
 */
final class LinkPreviewText {

	const TITLE_MAX       = 70;
	const DESCRIPTION_MAX = 160;
	const LISTED_PRODUCTS = 3;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( SettingsRepository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Preview title, without the site name.
	 *
	 * @param SharedCart $cart          Cart.
	 * @param string[]   $product_names Names of the cart's products, in cart order.
	 * @param string     $site          Site name.
	 */
	public function title( SharedCart $cart, array $product_names, string $site ): string {
		$template = $this->settings->preview_title_template();

		if ( '' === $template ) {
			$template = $product_names ? '{title}: {products}' : '{title}';
		}

		$title = self::shorten( self::fill( $template, $this->vars( $cart, $product_names, $site ) ), self::TITLE_MAX );

		/**
		 * Filters the link preview title of a cart page (og:title and the page title).
		 *
		 * @since 3.1.0
		 *
		 * @param string     $title Title.
		 * @param SharedCart $cart  Cart.
		 */
		return (string) apply_filters( 'wcssc_link_preview_title', $title, $cart );
	}

	/**
	 * Preview description: og:description and the meta description.
	 *
	 * @param SharedCart $cart          Cart.
	 * @param string[]   $product_names Names of the cart's products, in cart order.
	 * @param string     $site          Site name.
	 */
	public function description( SharedCart $cart, array $product_names, string $site ): string {
		$template = $this->settings->preview_description_template();

		if ( '' === $template ) {
			$template = $product_names
				/* translators: Placeholders, keep them in English: {products} product names, {site} site name, {count} number of items. */
				? _n( '{products}, picked for you at {site}. Open the link to add it to your cart in one click.', '{products}, picked for you at {site}. Open the link to add all {count} items to your cart in one click.', max( 1, $cart->item_count() ), 'wcssc' )
				/* translators: Placeholder, keep it in English: {site} site name. */
				: __( 'A cart picked for you at {site}. Open the link to add the products to your cart in one click.', 'wcssc' );
		}

		$description = self::shorten( self::fill( $template, $this->vars( $cart, $product_names, $site ) ), self::DESCRIPTION_MAX );

		/**
		 * Filters the link preview description of a cart page (og:description and the meta description).
		 *
		 * @since 3.1.0
		 *
		 * @param string     $description Description.
		 * @param SharedCart $cart        Cart.
		 */
		return (string) apply_filters( 'wcssc_link_preview_description', $description, $cart );
	}

	/**
	 * Placeholder values.
	 *
	 * @param SharedCart $cart          Cart.
	 * @param string[]   $product_names Product names.
	 * @param string     $site          Site name.
	 * @return array<string, string>
	 */
	private function vars( SharedCart $cart, array $product_names, string $site ): array {
		$title = ShareCartService::filter_display_title( $cart->is_saved() && '' !== trim( $cart->title() ) ? $cart->title() : $this->settings->shared_cart_title(), $cart );

		return array(
			'{title}'    => $title,
			'{products}' => self::product_list( $product_names ),
			'{count}'    => (string) $cart->item_count(),
			'{site}'     => $site,
		);
	}

	/**
	 * "A", "A and B", "A, B and C" or "A, B, C and 2 more".
	 *
	 * @param string[] $names Product names.
	 */
	public static function product_list( array $names ): string {
		$names = array_values(
			array_filter(
				array_map( 'trim', array_map( 'strval', $names ) ),
				static function ( string $name ): bool {
					return '' !== $name;
				}
			)
		);
		$count = count( $names );

		if ( 0 === $count ) {
			return '';
		}

		if ( 1 === $count ) {
			return $names[0];
		}

		if ( $count > self::LISTED_PRODUCTS ) {
			return sprintf(
				/* translators: 1: comma-separated product names, 2: number of other products. */
				__( '%1$s and %2$d more', 'wcssc' ),
				implode( ', ', array_slice( $names, 0, self::LISTED_PRODUCTS ) ),
				$count - self::LISTED_PRODUCTS
			);
		}

		return sprintf(
			/* translators: 1: comma-separated product names, 2: last product name. */
			__( '%1$s and %2$s', 'wcssc' ),
			implode( ', ', array_slice( $names, 0, -1 ) ),
			$names[ $count - 1 ]
		);
	}

	/**
	 * Replaces placeholders, removes tags and collapses whitespace.
	 *
	 * @param string                $template Template.
	 * @param array<string, string> $vars     Values keyed by placeholder.
	 */
	public static function fill( string $template, array $vars ): string {
		$text = strip_tags( strtr( $template, $vars ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- plain text, no WordPress needed here.

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Cuts text to a length at a word boundary, with an ellipsis.
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum characters.
	 */
	public static function shorten( string $text, int $max ): string {
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}

		$cut   = mb_substr( $text, 0, $max - 1 );
		$space = mb_strrpos( $cut, ' ' );

		if ( false !== $space && $space > $max / 2 ) {
			$cut = mb_substr( $cut, 0, $space );
		}

		return rtrim( $cut, ' ,.;:-' ) . '…';
	}
}
