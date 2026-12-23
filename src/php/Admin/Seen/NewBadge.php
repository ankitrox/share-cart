<?php
/**
 * "New" marker.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin\Seen;

defined( 'ABSPATH' ) || exit;

/**
 * A small red dot that marks something as new, with its meaning for screen
 * readers. Show it while SeenTracker::has_seen() is false; elements with
 * data-wcssc-mark-seen hide their dot when clicked (see src/js/admin/seen.js).
 * Styled by .wcssc-new-badge in the admin and prompt styles.
 */
final class NewBadge {

	/**
	 * HTML of the dot.
	 *
	 * @param string $label Text for screen readers; "New" by default.
	 */
	public static function html( string $label = '' ): string {
		return sprintf(
			'<span class="wcssc-new-badge"><span class="screen-reader-text">%s</span></span>',
			esc_html( '' !== $label ? $label : __( 'New', 'wcssc' ) )
		);
	}
}
