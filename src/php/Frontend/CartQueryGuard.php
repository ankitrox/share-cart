<?php
/**
 * Keeps share links secret on the front end.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Carts are publicly queryable so that /wcssc-cart/<token>/ (or ?wcssc-cart=<token>
 * with plain permalinks) opens a cart. WordPress would also answer other queries
 * for the post type: ?post_type=wcssc-cart lists every cart with its link, and
 * ?p=<id>&post_type=wcssc-cart redirects to the link of any cart. Only a lookup by
 * token is allowed; anything else is a 404.
 */
final class CartQueryGuard implements Hookable {

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'request', array( $this, 'filter_request' ), 99 );
	}

	/**
	 * Turns front-end cart queries that are not a lookup by token into a 404.
	 *
	 * @param array $query_vars Parsed query variables.
	 * @return array
	 */
	public function filter_request( $query_vars ) {
		if ( is_admin() || ! is_array( $query_vars ) || ! self::is_blocked( $query_vars ) ) {
			return $query_vars;
		}

		// Editors may already list and open every cart in wp-admin.
		if ( current_user_can( 'edit_others_posts' ) ) {
			return $query_vars;
		}

		return array( 'error' => '404' );
	}

	/**
	 * Whether a query asks for carts without naming one by its token.
	 *
	 * @param array $query_vars Parsed query variables.
	 */
	public static function is_blocked( array $query_vars ): bool {
		$post_types = isset( $query_vars['post_type'] ) ? (array) $query_vars['post_type'] : array();

		if ( ! in_array( PostType::NAME, $post_types, true ) ) {
			return false;
		}

		$name = $query_vars['name'] ?? '';

		return ! is_string( $name ) || '' === trim( $name );
	}
}
