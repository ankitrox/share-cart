<?php
/**
 * JSON-LD on cart pages.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Application\LinkPreviewText;
use Ankit\WCSSC\Application\Preview\CartPreviewBuilder;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Application\StructuredData\CartSchemaBuilder;
use Ankit\WCSSC\Application\StructuredData\CartSchemaContext;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the schema.org description of the cart (products, quantities, prices and
 * the action that loads it) in the head of cart pages, for assistants, shopping
 * agents and link previews that open the link. Cart pages stay noindex.
 */
final class StructuredData implements Hookable {

	/**
	 * Cart page.
	 *
	 * @var SharedCartPage
	 */
	private $page;

	/**
	 * Share service.
	 *
	 * @var ShareCartService
	 */
	private $share;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Link preview title and description.
	 *
	 * @var LinkPreviewText
	 */
	private $preview_text;

	/**
	 * Cart previews.
	 *
	 * @var CartPreviewBuilder
	 */
	private $previews;

	/**
	 * Graph builder.
	 *
	 * @var CartSchemaBuilder
	 */
	private $builder;

	/**
	 * Constructor.
	 *
	 * @param SharedCartPage     $page         Cart page.
	 * @param ShareCartService   $share        Share service.
	 * @param SettingsRepository $settings     Settings.
	 * @param LinkPreviewText    $preview_text Link preview title and description.
	 * @param CartPreviewBuilder $previews     Cart previews.
	 * @param CartSchemaBuilder  $builder      Graph builder.
	 */
	public function __construct( SharedCartPage $page, ShareCartService $share, SettingsRepository $settings, LinkPreviewText $preview_text, CartPreviewBuilder $previews, CartSchemaBuilder $builder ) {
		$this->page         = $page;
		$this->share        = $share;
		$this->settings     = $settings;
		$this->preview_text = $preview_text;
		$this->previews     = $previews;
		$this->builder      = $builder;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print' ), 6 );
	}

	/**
	 * Prints the JSON-LD script.
	 */
	public function print(): void {
		$cart = $this->page->current();

		if ( ! $cart || ! $this->settings->structured_data_enabled() || true !== $this->share->check_access( $cart, 'view' ) ) {
			return;
		}

		$document = $this->builder->build( $cart, $this->previews->for_cart( $cart ), $this->context( $cart ) );

		if ( ! $document ) {
			return;
		}

		// JSON_HEX_TAG writes < and > as Unicode escapes, so text such as a product
		// name cannot close the script element.
		$json = wp_json_encode( $document, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( is_string( $json ) ) {
			printf( "<script type=\"application/ld+json\" class=\"wcssc-structured-data\">%s</script>\n", $json ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG.
		}
	}

	/**
	 * Page and store details.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function context( SharedCart $cart ): CartSchemaContext {
		$site  = (string) get_bloginfo( 'name' );
		$names = $this->page->product_names( $cart );

		return CartSchemaContext::from_array(
			array(
				'url'              => $this->share->url( $cart ),
				// Without the visitor's channel and UTM tags.
				'load_url'         => $this->share->load_url( $cart ),
				'site_url'         => home_url( '/' ),
				'site_name'        => $this->plain_text( $site ),
				'title'            => $this->plain_text( $this->share->display_title( $cart ) ),
				'page_title'       => $this->plain_text( $this->preview_text->title( $cart, $names, $site ) ),
				'page_description' => $this->plain_text( $this->preview_text->description( $cart, $names, $site ) ),
				'cart_description' => $cart->is_saved() ? $this->plain_text( $cart->description() ) : '',
				'language'         => (string) get_bloginfo( 'language' ),
				'currency'         => get_woocommerce_currency(),
				'price_decimals'   => wc_get_price_decimals(),
				'tax_included'     => wc_tax_enabled() ? 'incl' === get_option( 'woocommerce_tax_display_shop' ) : null,
				'action_name'      => __( 'Add these products to my cart', 'wcssc' ),
			)
		);
	}

	/**
	 * HTML as one line of plain text.
	 *
	 * @param string $html HTML.
	 */
	private function plain_text( string $html ): string {
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $html ) ), ENT_QUOTES, 'UTF-8' );

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}
}
