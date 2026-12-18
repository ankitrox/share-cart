<?php
/**
 * Finds the post meta line of block themes.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Block themes print a line like "Mar 3, 2026 — by Jane in News" (Twenty Twenty-Four)
 * or "Written by Jane in News" (Twenty Twenty-Five): a group of meta blocks joined
 * by short paragraphs. Hiding the meta blocks on cart pages leaves "— by" behind,
 * so a group made only of meta blocks and such connectors is hidden as a whole.
 */
final class PostMetaBlocks {

	// Blocks that only arrange other blocks.
	const CONTAINERS = array( 'core/group', 'core/columns', 'core/column' );

	// Blocks that only join or space meta blocks, when short.
	const CONNECTORS = array( 'core/paragraph', 'core/separator', 'core/spacer' );

	// Longest connector text, e.g. "Written by" or "Posted in".
	const CONNECTOR_MAX_LENGTH = 20;

	/**
	 * Whether a parsed block is meta only: a hidden block, or a container holding at
	 * least one of them and nothing else but connectors.
	 *
	 * @param array    $block  Parsed block.
	 * @param string[] $hidden Names of hidden blocks.
	 */
	public static function is_meta_only( array $block, array $hidden ): bool {
		$name = (string) ( $block['blockName'] ?? '' );

		if ( in_array( $name, $hidden, true ) ) {
			return true;
		}

		if ( ! in_array( $name, self::CONTAINERS, true ) || empty( $block['innerBlocks'] ) ) {
			return false;
		}

		$has_meta = false;

		foreach ( (array) $block['innerBlocks'] as $inner ) {
			if ( ! is_array( $inner ) ) {
				return false;
			}

			if ( self::is_meta_only( $inner, $hidden ) ) {
				$has_meta = true;
			} elseif ( ! self::is_connector( $inner ) ) {
				return false;
			}
		}

		return $has_meta;
	}

	/**
	 * Whether a parsed block only joins meta blocks: a separator, a spacer or a
	 * paragraph with a few characters of text.
	 *
	 * @param array $block Parsed block.
	 */
	public static function is_connector( array $block ): bool {
		$name = (string) ( $block['blockName'] ?? '' );

		if ( ! in_array( $name, self::CONNECTORS, true ) ) {
			// Freeform whitespace between blocks has no name.
			return '' === $name && '' === trim( (string) ( $block['innerHTML'] ?? '' ) );
		}

		if ( 'core/paragraph' !== $name ) {
			return true;
		}

		$html = (string) ( $block['innerHTML'] ?? '' );

		if ( false !== stripos( $html, '<img' ) || false !== stripos( $html, '<a ' ) ) {
			return false;
		}

		$text = trim( html_entity_decode( strip_tags( $html ), ENT_QUOTES, 'UTF-8' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- pure helper, tested without WordPress.

		return ( function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text ) ) <= self::CONNECTOR_MAX_LENGTH;
	}
}
