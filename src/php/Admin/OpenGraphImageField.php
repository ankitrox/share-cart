<?php
/**
 * Default link preview image setting.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\OpenGraphImage;
use Ankit\WCSSC\Frontend\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Media library picker for the default og:image in Share Cart > Advanced.
 * Images smaller than 1200 × 630 pixels are refused, in the picker and when the
 * settings are saved. Larger images can be cropped in the picker.
 */
final class OpenGraphImageField implements Hookable {

	const TYPE    = 'wcssc_og_image';
	const OPTION  = 'wcssc_og_image_id';
	const SECTION = 'advanced';

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'woocommerce_admin_field_' . self::TYPE, array( $this, 'render' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . self::OPTION, array( $this, 'sanitize' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Why an attachment cannot be the preview image, or null when it can.
	 *
	 * @param int $attachment_id Attachment id.
	 */
	public function validate( int $attachment_id ): ?string {
		$size = $this->dimensions( $attachment_id );

		if ( null === $size ) {
			return __( 'The default preview image must be an image from the media library.', 'wcssc' );
		}

		if ( ! OpenGraphImage::is_large_enough( $size[0], $size[1] ) ) {
			return sprintf(
				/* translators: 1: image width, 2: image height, 3: minimum width, 4: minimum height, in pixels. */
				__( 'The default preview image is %1$d × %2$d pixels. Choose an image of at least %3$d × %4$d pixels.', 'wcssc' ),
				$size[0],
				$size[1],
				OpenGraphImage::MIN_WIDTH,
				OpenGraphImage::MIN_HEIGHT
			);
		}

		return null;
	}

	/**
	 * Keeps the previous image when the submitted one is not valid.
	 *
	 * @param mixed $value     Sanitized value.
	 * @param array $option    Field.
	 * @param mixed $raw_value Submitted value.
	 * @return string Attachment id, or '' for none.
	 */
	public function sanitize( $value, $option = array(), $raw_value = null ) {
		$attachment_id = absint( $value );

		if ( 0 === $attachment_id ) {
			return '';
		}

		$error = $this->validate( $attachment_id );

		if ( null === $error ) {
			return (string) $attachment_id;
		}

		if ( class_exists( '\WC_Admin_Settings' ) ) {
			\WC_Admin_Settings::add_error( $error );
		}

		$previous = absint( get_option( self::OPTION, 0 ) );

		return $previous ? (string) $previous : '';
	}

	/**
	 * Width and height of an image attachment, or null when it is not an image.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return array{0: int, 1: int}|null
	 */
	private function dimensions( int $attachment_id ): ?array {
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return null;
		}

		$meta = wp_get_attachment_metadata( $attachment_id );

		if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
			return null;
		}

		return array( (int) $meta['width'], (int) $meta['height'] );
	}

	/**
	 * Prints the field row.
	 *
	 * @param array $field Field.
	 */
	public function render( $field ): void {
		$attachment_id = absint( get_option( self::OPTION, 0 ) );
		$image         = $attachment_id ? wp_get_attachment_image( $attachment_id, 'medium', false, array( 'alt' => '' ) ) : '';
		$attachment_id = $image ? $attachment_id : 0;
		$id            = (string) $field['id'];
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<span id="<?php echo esc_attr( $id . '_label' ); ?>"><?php echo esc_html( (string) $field['title'] ); ?></span>
			</th>
			<td class="forminp forminp-<?php echo esc_attr( sanitize_title( (string) $field['type'] ) ); ?>">
				<div
					class="wcssc-og-image<?php echo $attachment_id ? ' has-image' : ''; ?>"
					role="group"
					aria-labelledby="<?php echo esc_attr( $id . '_label' ); ?>"
					data-min-width="<?php echo esc_attr( (string) OpenGraphImage::MIN_WIDTH ); ?>"
					data-min-height="<?php echo esc_attr( (string) OpenGraphImage::MIN_HEIGHT ); ?>"
				>
					<input type="hidden" name="<?php echo esc_attr( $id ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $attachment_id ? (string) $attachment_id : '' ); ?>" />
					<div class="wcssc-og-image__preview"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes. ?></div>
					<p class="wcssc-og-image__actions">
						<button type="button" class="button wcssc-og-image__choose" id="<?php echo esc_attr( $id . '_choose' ); ?>">
							<span class="wcssc-og-image__label-choose"><?php esc_html_e( 'Choose image', 'wcssc' ); ?></span>
							<span class="wcssc-og-image__label-replace"><?php esc_html_e( 'Replace image', 'wcssc' ); ?></span>
						</button>
						<button type="button" class="button-link button-link-delete wcssc-og-image__remove"><?php esc_html_e( 'Remove image', 'wcssc' ); ?></button>
					</p>
					<div class="wcssc-og-image__error notice notice-error inline" role="alert" hidden><p></p></div>
					<?php if ( ! empty( $field['desc'] ) ) : ?>
						<p class="description"><?php echo esc_html( (string) $field['desc'] ); ?></p>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Loads the media library and the picker on the Advanced section only.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function enqueue( $hook_suffix ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- navigation only.
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( 'woocommerce_page_wc-settings' !== $hook_suffix || 'wcssc' !== $tab || self::SECTION !== $section ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'imgareaselect' );
		wp_enqueue_style( 'imgareaselect' );
		wp_enqueue_script( Assets::SETTINGS );
		wp_enqueue_style( Assets::SETTINGS );
	}
}
