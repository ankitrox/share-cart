<?php
/**
 * Screen ids of the Share Cart admin page.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The Share Cart page (admin.php?page=wcssc) has its own top-level menu, so
 * WordPress gives it the screen id "toplevel_page_wcssc". Before 3.1.3 it was a
 * WooCommerce submenu with the id "woocommerce_page_wcssc". Code that still names
 * the old id (prompt conditions, the wcssc_prompt_screens filter) keeps working
 * because ids are normalised here.
 */
final class AdminScreens {

	/**
	 * Screen id of the Share Cart page.
	 */
	const PAGE = 'toplevel_page_wcssc';

	/**
	 * Screen id of the page while it was under WooCommerce.
	 */
	const LEGACY_PAGE = 'woocommerce_page_wcssc';

	/**
	 * The current id of a screen id, mapping the legacy page id to the new one.
	 *
	 * @param string $screen_id Screen id.
	 */
	public static function normalize( string $screen_id ): string {
		return self::LEGACY_PAGE === $screen_id ? self::PAGE : $screen_id;
	}

	/**
	 * Normalised, unique screen ids.
	 *
	 * @param array<mixed> $screen_ids Screen ids.
	 * @return string[]
	 */
	public static function normalize_all( array $screen_ids ): array {
		$ids = array();

		foreach ( $screen_ids as $screen_id ) {
			if ( is_scalar( $screen_id ) ) {
				$ids[] = self::normalize( (string) $screen_id );
			}
		}

		return array_values( array_unique( $ids ) );
	}
}
