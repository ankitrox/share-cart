<?php
/**
 * Product lookup contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Domain\CartItem;
use Ankit\WCSSC\Domain\ProductSummary;

defined( 'ABSPATH' ) || exit;

/**
 * Reads what a cart line shows about its product. Previews and admin screens
 * depend on this instead of calling wc_get_product() themselves.
 */
interface ProductCatalog {

	/**
	 * The product of a cart line, null when it no longer exists.
	 *
	 * @param CartItem $item Cart line.
	 */
	public function describe( CartItem $item ): ?ProductSummary;
}
