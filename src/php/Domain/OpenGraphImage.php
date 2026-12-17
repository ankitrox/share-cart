<?php
/**
 * Size rules for link preview images.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The default og:image must be at least 1200 × 630 pixels, the size Facebook,
 * LinkedIn and X use for large link previews. Larger images are cropped to that
 * ratio in the media library, from the centre unless the merchant moves the crop.
 */
final class OpenGraphImage {

	const MIN_WIDTH  = 1200;
	const MIN_HEIGHT = 630;

	/**
	 * Whether an image is big enough.
	 *
	 * @param int $width  Width in pixels.
	 * @param int $height Height in pixels.
	 */
	public static function is_large_enough( int $width, int $height ): bool {
		return $width >= self::MIN_WIDTH && $height >= self::MIN_HEIGHT;
	}
}
