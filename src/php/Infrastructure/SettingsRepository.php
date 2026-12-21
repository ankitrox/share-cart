<?php
/**
 * Typed access to the plugin options.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

defined( 'ABSPATH' ) || exit;

/**
 * Every option keeps its 2.x name. New options default to the 2.x behaviour, so an
 * upgraded store looks and works the same until the merchant changes something.
 */
final class SettingsRepository {

	const CLASSIC_CART_HOOKS = array(
		'woocommerce_before_cart_table',
		'woocommerce_after_cart_table',
		'woocommerce_before_cart',
		'woocommerce_after_cart',
		'woocommerce_cart_actions',
		'woocommerce_proceed_to_checkout',
	);

	const DEFAULT_PLACEMENTS = array( 'classic_cart', 'cart_block', 'mini_cart' );

	/**
	 * Reads an option, falling back to a default when it was never saved.
	 *
	 * @param string $name    Option name.
	 * @param mixed  $fallback Default.
	 * @return mixed
	 */
	public function get( string $name, $fallback = null ) {
		$value = get_option( $name, null );

		return ( null === $value || false === $value ) ? $fallback : $value;
	}

	/**
	 * Reads a WooCommerce yes/no checkbox.
	 *
	 * @param string $name     Option name.
	 * @param bool   $fallback Default.
	 */
	public function flag( string $name, bool $fallback = false ): bool {
		$value = $this->get( $name, null );

		if ( null === $value ) {
			return $fallback;
		}

		return 'yes' === $value || true === $value || '1' === $value;
	}

	/**
	 * Reads a non-empty string option.
	 *
	 * @param string $name     Option name.
	 * @param string $fallback Default used when empty.
	 */
	public function text( string $name, string $fallback = '' ): string {
		$value = $this->get( $name, '' );

		return ( is_string( $value ) && '' !== trim( $value ) ) ? $value : $fallback;
	}

	/**
	 * Share button label.
	 */
	public function button_text(): string {
		return $this->text( 'wcssc_btn_txt', __( 'Share cart', 'wcssc' ) );
	}

	/**
	 * Title of shared cart pages that have no title of their own.
	 */
	public function shared_cart_title(): string {
		return $this->text( 'wcssc_shared_cart_page_title', __( 'Shared cart', 'wcssc' ) );
	}

	/**
	 * My Account menu label.
	 */
	public function saved_carts_title(): string {
		return $this->text( 'wcssc_saved_cart_title', __( 'Saved carts', 'wcssc' ) );
	}

	/**
	 * Label of the cart name field when saving.
	 */
	public function save_cart_name_label(): string {
		return $this->text( 'wcssc_save_cart_name', __( 'Cart name', 'wcssc' ) );
	}

	/**
	 * Classic cart hook the button is printed on.
	 */
	public function classic_cart_hook(): string {
		$hook = $this->text( 'wc_wcssc_button_pos', 'woocommerce_after_cart_table' );

		return in_array( $hook, self::CLASSIC_CART_HOOKS, true ) ? $hook : 'woocommerce_after_cart_table';
	}

	/**
	 * Enabled placement ids.
	 *
	 * @return string[]
	 */
	public function placements(): array {
		$value = $this->get( 'wcssc_placements', null );

		return is_array( $value ) ? array_values( array_map( 'strval', $value ) ) : self::DEFAULT_PLACEMENTS;
	}

	/**
	 * Captcha provider: none, recaptcha_v2 or turnstile.
	 */
	public function captcha_provider(): string {
		$provider = $this->text( 'wcssc_captcha_provider', '' );

		if ( '' === $provider ) {
			// 2.x only had reCAPTCHA v2, enabled by entering a site key.
			$provider = '' !== $this->captcha_site_key() ? 'recaptcha_v2' : 'none';
		}

		return in_array( $provider, array( 'none', 'recaptcha_v2', 'turnstile' ), true ) ? $provider : 'none';
	}

	/**
	 * Captcha site key (option name kept from 2.x).
	 */
	public function captcha_site_key(): string {
		return trim( $this->text( 'wcssc_captcha_key' ) );
	}

	/**
	 * Captcha secret key.
	 */
	public function captcha_secret(): string {
		return trim( $this->text( 'wcssc_captcha_secret' ) );
	}

	/**
	 * Email "From" address.
	 */
	public function email_from(): string {
		return sanitize_email( $this->text( 'wcssc_email_from' ) );
	}

	/**
	 * Email "From" name.
	 */
	public function email_from_name(): string {
		return $this->text( 'wcssc_email_from_name' );
	}

	/**
	 * Email body template with {cart_link}, {blogname} and {siteurl} placeholders.
	 */
	public function email_body(): string {
		return $this->text( 'wcssc_email_body', self::default_email_body() );
	}

	/**
	 * Default email body.
	 */
	public static function default_email_body(): string {
		return __( "Hi,\n\nSomeone shared a shopping cart from {blogname} with you.\n\nOpen it here: {cart_link}\n\n{siteurl}", 'wcssc' );
	}

	/**
	 * Emails a visitor may send per hour.
	 */
	public function email_rate_limit(): int {
		return max( 1, (int) $this->get( 'wcssc_email_rate_limit', 5 ) );
	}

	/**
	 * How a loaded cart is combined with the visitor's cart: replace or merge.
	 */
	public function load_mode(): string {
		return 'merge' === $this->get( 'wcssc_load_mode', 'replace' ) ? 'merge' : 'replace';
	}

	/**
	 * Days after which anonymous shared links are deleted. 0 keeps them forever.
	 */
	public function shared_link_expiry_days(): int {
		return max( 0, (int) $this->get( 'wcssc_link_expiry_days', 0 ) );
	}

	/**
	 * Whether uninstalling deletes carts and settings.
	 */
	public function delete_data_on_uninstall(): bool {
		return $this->flag( 'wcssc_delete_data_on_uninstall', false );
	}

	/**
	 * Whether Open Graph tags are added to shared cart pages.
	 */
	public function open_graph_enabled(): bool {
		return $this->flag( 'wcssc_open_graph', true );
	}

	/**
	 * Whether cart pages describe their products in structured data (JSON-LD).
	 */
	public function structured_data_enabled(): bool {
		return $this->flag( 'wcssc_structured_data', true );
	}

	/**
	 * Attachment id of the default link preview image, 0 when none is set.
	 */
	public function open_graph_image_id(): int {
		return max( 0, (int) $this->get( 'wcssc_og_image_id', 0 ) );
	}

	/**
	 * Link preview title template, '' for the automatic title.
	 */
	public function preview_title_template(): string {
		return trim( $this->text( 'wcssc_og_title' ) );
	}

	/**
	 * Link preview description template, '' for the automatic description.
	 */
	public function preview_description_template(): string {
		return trim( $this->text( 'wcssc_og_description' ) );
	}

	/**
	 * Whether cart activity (shares, views, loads, orders) is recorded.
	 */
	public function record_events(): bool {
		return $this->flag( 'wcssc_record_events', true );
	}

	/**
	 * Days raw activity is kept before only daily totals remain. At least 30.
	 */
	public function events_retention_days(): int {
		/**
		 * Filters how long raw events are kept, in days.
		 *
		 * @since 3.0.0
		 *
		 * @param int $days Days.
		 */
		return max( 30, (int) apply_filters( 'wcssc_events_retention_days', 365 ) );
	}
}
