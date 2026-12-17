<?php
/**
 * Boxes of the cart edit screen.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of the boxes on a cart's edit screen. Core boxes are added by
 * CartMetaBoxes; extensions add, replace or remove boxes with the
 * wcssc_cart_edit_boxes filter (e.g. swap the read-only products box for an editor).
 */
final class CartBoxes {

	const CONTEXTS   = array( 'normal', 'side', 'advanced' );
	const PRIORITIES = array( 'high', 'core', 'default', 'low' );

	/**
	 * Core boxes.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $core = array();

	/**
	 * Adds a core box.
	 *
	 * @param string               $id  Box id.
	 * @param array<string, mixed> $box title, render, and optionally context, priority, capability.
	 */
	public function add( string $id, array $box ): void {
		$this->core[ $id ] = $box;
	}

	/**
	 * Boxes for one cart, filtered and normalized.
	 *
	 * Each box has a title, a render callback that receives the cart (null for a
	 * cart that is not stored yet) and the post, a context (normal, side,
	 * advanced), a priority (high, core, default, low) and a capability ('' when
	 * editing the post is enough).
	 *
	 * @param SharedCart|null $cart Cart, null when not stored yet.
	 * @param \WP_Post|null   $post Post being edited.
	 * @return array<string, array{title: string, render: callable, context: string, priority: string, capability: string}>
	 */
	public function all( ?SharedCart $cart, $post = null ): array {
		/**
		 * Filters the boxes of the cart edit screen.
		 *
		 * @since 3.0.1
		 *
		 * @param array<string, array<string, mixed>> $boxes Boxes keyed by id: title, render( ?SharedCart $cart, WP_Post $post ), context, priority, capability.
		 * @param SharedCart|null                     $cart  Cart, null when not stored yet.
		 * @param \WP_Post|null                       $post  Post being edited.
		 */
		$boxes = apply_filters( 'wcssc_cart_edit_boxes', $this->core, $cart, $post );

		$normalized = array();
		foreach ( (array) $boxes as $id => $box ) {
			$id = sanitize_key( (string) $id );

			if ( '' === $id || ! is_array( $box ) || empty( $box['title'] ) || ! isset( $box['render'] ) || ! is_callable( $box['render'] ) ) {
				continue;
			}

			$context  = isset( $box['context'] ) ? (string) $box['context'] : 'normal';
			$priority = isset( $box['priority'] ) ? (string) $box['priority'] : 'default';

			$normalized[ $id ] = array(
				'title'      => (string) $box['title'],
				'render'     => $box['render'],
				'context'    => in_array( $context, self::CONTEXTS, true ) ? $context : 'normal',
				'priority'   => in_array( $priority, self::PRIORITIES, true ) ? $priority : 'default',
				'capability' => isset( $box['capability'] ) ? (string) $box['capability'] : '',
			);
		}

		return $normalized;
	}
}
