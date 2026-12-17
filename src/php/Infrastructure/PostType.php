<?php
/**
 * Registers the cart post type and post status.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Compat\LegacyPostsController;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * The post type name, rewrite slug and "formed" status are unchanged since 2.x so
 * that links already shared keep working.
 */
final class PostType implements Hookable {

	const NAME = 'wcssc-cart';

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
		add_action( 'init', array( $this, 'register_post_status' ), 5 );
		add_filter( 'rest_user_query', array( $this, 'exclude_from_rest_user_query' ) );
	}

	/**
	 * Core's public users endpoint lists the authors of published posts of every post
	 * type in REST. Saved carts are published posts, so customers who saved a cart
	 * would be listed (name, slug, avatar) to anyone. Carts do not count as posts there.
	 *
	 * @param array $args WP_User_Query arguments.
	 * @return array
	 */
	public function exclude_from_rest_user_query( $args ) {
		return is_array( $args ) ? self::without_cart_post_type( $args ) : $args;
	}

	/**
	 * Removes the cart post type from a user query's "has_published_posts".
	 *
	 * @param array $args WP_User_Query arguments.
	 */
	public static function without_cart_post_type( array $args ): array {
		// true means public post types, which carts are not.
		if ( empty( $args['has_published_posts'] ) || true === $args['has_published_posts'] ) {
			return $args;
		}

		$types = array_values( array_diff( (array) $args['has_published_posts'], array( self::NAME ) ) );

		// An empty list would drop the condition and list every user: match no post type instead.
		$args['has_published_posts'] = $types ? $types : array( self::NAME . '-none' );

		return $args;
	}

	/**
	 * Registers the wcssc-cart post type.
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => _x( 'Saved Carts', 'Post type general name', 'wcssc' ),
			'singular_name'      => _x( 'Saved Cart', 'Post type singular name', 'wcssc' ),
			'menu_name'          => _x( 'Saved Carts', 'Admin Menu text', 'wcssc' ),
			'name_admin_bar'     => _x( 'Saved Cart', 'Add New on Toolbar', 'wcssc' ),
			'add_new'            => __( 'Add New', 'wcssc' ),
			'add_new_item'       => __( 'Add New Saved Cart', 'wcssc' ),
			'new_item'           => __( 'New Saved Cart', 'wcssc' ),
			'edit_item'          => __( 'Edit Saved Cart', 'wcssc' ),
			'view_item'          => __( 'View Saved Cart', 'wcssc' ),
			'all_items'          => __( 'All Shared & Saved Carts', 'wcssc' ),
			'search_items'       => __( 'Search Carts', 'wcssc' ),
			'not_found'          => __( 'No carts found.', 'wcssc' ),
			'not_found_in_trash' => __( 'No carts found in Trash.', 'wcssc' ),
			'filter_items_list'  => _x( 'Filter carts list', 'Screen reader text', 'wcssc' ),
			'items_list'         => _x( 'Carts list', 'Screen reader text', 'wcssc' ),
		);

		/** This filter is documented since 2.0.0. */
		$labels = apply_filters( 'wcssc_post_type_labels', $labels );

		$args = array(
			'labels'                => $labels,
			'public'                => false,
			'publicly_queryable'    => true,
			'exclude_from_search'   => true,
			'show_ui'               => true,
			// Listed under WooCommerce > Share Cart > Carts (see Admin\AdminMenu).
			'show_in_menu'          => false,
			'show_in_nav_menus'     => false,
			'query_var'             => true,
			'rewrite'               => array(
				'slug'       => 'wcssc-cart',
				'with_front' => false,
			),
			'capability_type'       => 'post',
			'capabilities'          => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'          => true,
			'has_archive'           => false,
			'hierarchical'          => false,
			'show_in_rest'          => true,
			'rest_controller_class' => LegacyPostsController::class,
			/** This filter is documented since 2.0.0. */
			'supports'              => apply_filters( 'wcssc_post_type_supports', array( 'title', 'author', 'editor' ) ),
		);

		/** This filter is documented since 2.0.0. */
		$args = apply_filters( 'wcssc_post_type_args', $args );

		register_post_type( self::NAME, $args );
	}

	/**
	 * Registers the "formed" status used for anonymous shared carts.
	 */
	public function register_post_status(): void {
		register_post_status(
			SharedCart::STATUS_SHARED,
			array(
				'label'                     => _x( 'Shared', 'Cart status', 'wcssc' ),
				'public'                    => true,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of carts. */
				'label_count'               => _n_noop( 'Shared <span class="count">(%s)</span>', 'Shared <span class="count">(%s)</span>', 'wcssc' ),
			)
		);
	}
}
