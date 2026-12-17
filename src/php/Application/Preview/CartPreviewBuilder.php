<?php
/**
 * Builds cart previews.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application\Preview;

use Ankit\WCSSC\Contracts\ProductCatalog;
use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * Pairs stored lines with live products. Takes a list of lines rather than a stored
 * cart so that screens which build a cart (before it is saved) can preview it too.
 */
final class CartPreviewBuilder {

	/**
	 * Products.
	 *
	 * @var ProductCatalog
	 */
	private $catalog;

	/**
	 * Constructor.
	 *
	 * @param ProductCatalog $catalog Products.
	 */
	public function __construct( ProductCatalog $catalog ) {
		$this->catalog = $catalog;
	}

	/**
	 * Preview of a stored cart.
	 *
	 * @param SharedCart $cart Cart.
	 */
	public function for_cart( SharedCart $cart ): CartPreview {
		return $this->build( $cart->items() );
	}

	/**
	 * Preview of a list of lines.
	 *
	 * @param CartItem[] $items Lines.
	 */
	public function build( array $items ): CartPreview {
		$lines = array();

		foreach ( $items as $item ) {
			if ( $item instanceof CartItem ) {
				$lines[] = new CartPreviewLine( $item, $this->catalog->describe( $item ) );
			}
		}

		return new CartPreview( $lines );
	}
}
