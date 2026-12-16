<?php
/**
 * WooCommerce feature compatibility.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Compat;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

/**
 * Declares support for HPOS and the Cart/Checkout blocks, so WooCommerce does not
 * flag the plugin as incompatible.
 */
final class FeaturesCompat {

	/**
	 * Hooked to before_woocommerce_init.
	 */
	public static function declare(): void {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}

		FeaturesUtil::declare_compatibility( 'custom_order_tables', WCSSC_BASE_FILE, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WCSSC_BASE_FILE, true );
	}
}
