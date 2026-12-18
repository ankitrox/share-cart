<?php
/**
 * REST controller for wp/v2/wcssc-cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Compat;

use WP_Error;
use WP_REST_Posts_Controller;

defined( 'ABSPATH' ) || exit;

/**
 * The 2.x front end listed and deleted saved carts through the core posts endpoint.
 * It stays available (and locked down) for code that still uses it; the plugin
 * itself uses wcssc/v2/carts.
 *
 * Reading one cart by id is limited to its owner and editors: the response holds
 * the slug, which is the secret token of the share link, and ids are sequential.
 */
class LegacyPostsController extends WP_REST_Posts_Controller {

	/**
	 * Only the owner (or a user who can edit the cart) may read a cart by id.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		$post = $this->get_post( $request['id'] );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$owner = is_user_logged_in() && get_current_user_id() === (int) $post->post_author;

		if ( ! $owner && ! current_user_can( 'edit_post', $post->ID ) ) {
			// Same answer as for a cart that does not exist, so ids cannot be probed.
			return new WP_Error( 'rest_post_invalid_id', __( 'Invalid post ID.' ), array( 'status' => 404 ) ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own message.
		}

		return parent::get_item_permissions_check( $request );
	}

	/**
	 * Logged-in users may list carts; the query is limited to their own.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_forbidden', __( 'You must be logged in to view saved carts.', 'wcssc' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Restricts listing to the current user's saved carts unless they manage others' posts.
	 *
	 * @param array            $prepared_args Query args.
	 * @param \WP_REST_Request $request       Request.
	 * @return array
	 */
	protected function prepare_items_query( $prepared_args = array(), $request = null ) {
		$args = parent::prepare_items_query( $prepared_args, $request );

		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$args['author']      = get_current_user_id();
			$args['post_status'] = 'publish';
		}

		return $args;
	}

	/**
	 * Only the owner (or an editor) may delete a cart.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function delete_item_permissions_check( $request ) {
		$post = $this->get_post( $request['id'] );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( ! $this->check_delete_permission( $post ) ) {
			return new WP_Error( 'rest_cannot_delete', __( 'You are not allowed to delete this cart.', 'wcssc' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Whether the current user may delete a cart.
	 *
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	protected function check_delete_permission( $post ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		return get_current_user_id() === (int) $post->post_author || current_user_can( 'delete_others_posts' );
	}
}
