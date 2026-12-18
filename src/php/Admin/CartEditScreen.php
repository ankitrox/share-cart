<?php
/**
 * The cart edit screen.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Frontend\Assets;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Carts are edited on the classic screen: a cart has no block content, and its
 * products, link and activity live in boxes (see CartBoxes). The screen also
 * hides the core boxes that could break a cart (status, slug, author).
 */
final class CartEditScreen implements Hookable {

	/**
	 * Core boxes hidden on the screen: the status select would turn a shared link
	 * into a draft, and a new slug would break links already shared.
	 */
	const HIDDEN_CORE_BOXES = array(
		'submitdiv' => 'side',
		'slugdiv'   => 'normal',
		'authordiv' => 'normal',
	);

	/**
	 * Box registry.
	 *
	 * @var CartBoxes
	 */
	private $boxes;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Whether the post type supported the editor before this screen removed it.
	 *
	 * @var bool
	 */
	private $has_description = false;

	/**
	 * Constructor.
	 *
	 * @param CartBoxes      $boxes Box registry.
	 * @param CartRepository $carts Repository.
	 */
	public function __construct( CartBoxes $boxes, CartRepository $carts ) {
		$this->boxes = $boxes;
		$this->carts = $carts;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'use_block_editor_for_post_type', array( $this, 'use_block_editor' ), 10, 2 );
		add_action( 'load-post.php', array( $this, 'load' ) );
		add_action( 'load-post-new.php', array( $this, 'load' ) );
		add_action( 'add_meta_boxes_' . PostType::NAME, array( $this, 'add_boxes' ) );
		add_filter( 'get_sample_permalink_html', array( $this, 'sample_permalink' ), 10, 5 );
		add_action( 'edit_form_after_title', array( $this, 'description' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_filter( 'post_updated_messages', array( $this, 'updated_messages' ) );
	}

	/**
	 * "Cart updated." instead of "Post updated. View post".
	 *
	 * @param array<string, array<int, string>> $messages Messages by post type.
	 * @return array<string, array<int, string>>
	 */
	public function updated_messages( $messages ) {
		$updated = __( 'Cart updated.', 'wcssc' );
		$saved   = __( 'Cart saved.', 'wcssc' );

		$messages[ PostType::NAME ] = array(
			0  => '',
			1  => $updated,
			4  => $updated,
			6  => $saved,
			7  => $saved,
			10 => $updated,
		);

		return $messages;
	}

	/**
	 * Carts use the classic edit screen.
	 *
	 * @param bool   $use_block_editor Whether to use the block editor.
	 * @param string $post_type        Post type.
	 * @return bool
	 */
	public function use_block_editor( $use_block_editor, $post_type ) {
		return PostType::NAME === $post_type ? false : $use_block_editor;
	}

	/**
	 * Replaces the content editor with a plain description field on this screen only
	 * (the REST API still exposes the content, as in 2.x).
	 */
	public function load(): void {
		if ( ! $this->is_screen() ) {
			return;
		}

		$this->has_description = post_type_supports( PostType::NAME, 'editor' );
		remove_post_type_support( PostType::NAME, 'editor' );
	}

	/**
	 * Adds the registered boxes and hides the core ones.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function add_boxes( $post ): void {
		/**
		 * Filters the core boxes hidden on the cart edit screen.
		 *
		 * @since 3.1.0
		 *
		 * @param array<string, string> $hidden Box id => context.
		 */
		$hidden = (array) apply_filters( 'wcssc_cart_edit_hidden_core_boxes', self::HIDDEN_CORE_BOXES );

		foreach ( $hidden as $id => $context ) {
			remove_meta_box( (string) $id, PostType::NAME, (string) $context );
		}

		$cart = $this->carts->find( (int) $post->ID );

		foreach ( $this->boxes->all( $cart, $post ) as $id => $box ) {
			if ( '' !== $box['capability'] && ! current_user_can( $box['capability'] ) ) { // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- per-box capability.
				continue;
			}

			$render = $box['render'];
			add_meta_box(
				$id,
				$box['title'],
				static function ( $post ) use ( $render, $cart ) {
					call_user_func( $render, $cart, $post );
				},
				PostType::NAME,
				$box['context'],
				$box['priority']
			);
		}
	}

	/**
	 * No slug editor under the title: the link is in the cart box, read-only.
	 *
	 * @param string        $html    HTML.
	 * @param int           $post_id Post id.
	 * @param string|null   $title   New title.
	 * @param string|null   $slug    New slug.
	 * @param \WP_Post|null $post    Post.
	 * @return string
	 */
	public function sample_permalink( $html, $post_id, $title = null, $slug = null, $post = null ) {
		$post = $post instanceof \WP_Post ? $post : get_post( (int) $post_id );

		return $post && PostType::NAME === $post->post_type ? '' : $html;
	}

	/**
	 * Description of a saved cart, shown on its page.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function description( $post ): void {
		if ( ! $this->has_description || ! $post instanceof \WP_Post || PostType::NAME !== $post->post_type ) {
			return;
		}

		/**
		 * Filters whether the cart edit screen shows the description field. Shared
		 * links have none by default; saved carts and new carts do.
		 *
		 * @since 3.2.0
		 *
		 * @param bool     $show Whether to show it.
		 * @param \WP_Post $post Post.
		 */
		if ( ! apply_filters( 'wcssc_cart_edit_show_description', SharedCart::STATUS_SHARED !== $post->post_status, $post ) ) {
			return;
		}

		printf(
			'<div class="wcssc-cart-description"><label for="wcssc-cart-description">%1$s</label><textarea id="wcssc-cart-description" name="content" rows="3" class="widefat">%2$s</textarea></div>',
			esc_html__( 'Description', 'wcssc' ),
			esc_textarea( $post->post_content )
		);
	}

	/**
	 * Styles and the copy button script.
	 */
	public function enqueue(): void {
		if ( $this->is_screen() ) {
			wp_enqueue_style( Assets::ADMIN );
			wp_enqueue_script( Assets::ADMIN );
		}
	}

	/**
	 * Body class for the screen's styles.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		return $this->is_screen() ? $classes . ' wcssc-cart-edit ' : $classes;
	}

	/**
	 * Whether this is a cart's edit (or new cart) screen.
	 */
	private function is_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && 'post' === $screen->base && PostType::NAME === $screen->post_type;
	}
}
