<?php
/**
 * Settings fields.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Contracts\Channel;
use Ankit\WCSSC\Domain\OpenGraphImage;
use Ankit\WCSSC\Placements\PlacementRegistry;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions for WooCommerce > Settings > Share Cart, in the WooCommerce
 * settings API format. Option ids and the 2.x field filters are unchanged.
 */
final class SettingsSchema {

	/**
	 * Channels.
	 *
	 * @var ChannelRegistry
	 */
	private $channels;

	/**
	 * Placements.
	 *
	 * @var PlacementRegistry
	 */
	private $placements;

	/**
	 * Constructor.
	 *
	 * @param ChannelRegistry   $channels   Channels.
	 * @param PlacementRegistry $placements Placements.
	 */
	public function __construct( ChannelRegistry $channels, PlacementRegistry $placements ) {
		$this->channels   = $channels;
		$this->placements = $placements;
	}

	/**
	 * Section labels keyed by section id ('' is the default section).
	 *
	 * @return array<string, string>
	 */
	public function sections(): array {
		$core = array(
			''          => __( 'General', 'wcssc' ),
			'email'     => __( 'Email', 'wcssc' ),
			'save-cart' => __( 'Saved carts', 'wcssc' ),
			'security'  => __( 'Security', 'wcssc' ),
			'advanced'  => __( 'Advanced', 'wcssc' ),
		);

		/**
		 * Filters the settings sections. Fields of a new section come from the
		 * wcssc_settings_fields_{section} filter (dashes become underscores).
		 *
		 * @since 3.0.0
		 *
		 * @param array<string, string> $sections Labels keyed by section id.
		 */
		$sections = (array) apply_filters( 'wcssc_settings_sections', $core );

		// The built-in sections always stay.
		return array_merge( $core, $sections );
	}

	/**
	 * Fields of a section.
	 *
	 * @param string $section Section id.
	 * @return array<int|string, array<string, mixed>>
	 */
	public function fields( string $section ): array {
		switch ( $section ) {
			case 'email':
				/** This filter is documented since 2.0.0. */
				return apply_filters( 'wcssc_settings_fields_email', $this->email_fields() );
			case 'save-cart':
				/** This filter is documented since 2.0.0. */
				return apply_filters( 'wcssc_settings_fields_save_cart', $this->save_cart_fields() );
			case 'security':
				return apply_filters( 'wcssc_settings_fields_security', $this->security_fields() );
			case 'advanced':
				return apply_filters( 'wcssc_settings_fields_advanced', $this->advanced_fields() );
			case '':
			case 'general':
				/** This filter is documented since 2.0.0. */
				return apply_filters( 'wcssc_settings_fields_general', $this->general_fields() );
			default:
				// Sections added with the wcssc_settings_sections filter.
				return (array) apply_filters( 'wcssc_settings_fields_' . str_replace( '-', '_', sanitize_key( $section ) ), array() );
		}
	}

	/**
	 * General section.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function general_fields(): array {
		$placement_options = array();
		foreach ( $this->placements->all() as $placement ) {
			$placement_options[ $placement->id() ] = $placement->label();
		}

		$fields = array(
			array(
				'name' => __( 'Share button', 'wcssc' ),
				'type' => 'title',
				'desc' => __( 'Shoppers press this button to get a link to their cart.', 'wcssc' ),
				'id'   => 'wcssc_title',
			),
			array(
				'name'     => __( 'Show the button in', 'wcssc' ),
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'id'       => 'wcssc_placements',
				'options'  => $placement_options,
				'default'  => SettingsRepository::DEFAULT_PLACEMENTS,
				'desc_tip' => __( 'In the Cart and Checkout blocks the button is a block inside the order summary: you can move it in the Site Editor. It can also be placed anywhere with the "Share Cart" block or the [wcssc_share_cart] shortcode.', 'wcssc' ),
			),
			array(
				'name'    => __( 'Position in the classic cart', 'wcssc' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'id'      => 'wc_wcssc_button_pos',
				'default' => 'woocommerce_after_cart_table',
				'options' => array(
					'woocommerce_before_cart_table'   => __( 'Before cart table', 'wcssc' ),
					'woocommerce_after_cart_table'    => __( 'After cart table', 'wcssc' ),
					'woocommerce_before_cart'         => __( 'Before cart', 'wcssc' ),
					'woocommerce_after_cart'          => __( 'After cart', 'wcssc' ),
					'woocommerce_cart_actions'        => __( 'Beside the "Update cart" button', 'wcssc' ),
					'woocommerce_proceed_to_checkout' => __( 'Below "Proceed to checkout"', 'wcssc' ),
				),
			),
			array(
				'name'    => __( 'Button text', 'wcssc' ),
				'type'    => 'text',
				'default' => __( 'Share cart', 'wcssc' ),
				'id'      => 'wcssc_btn_txt',
			),
			array(
				'name'     => __( 'Shared cart page title', 'wcssc' ),
				'type'     => 'text',
				'default'  => __( 'Shared cart', 'wcssc' ),
				'id'       => 'wcssc_shared_cart_page_title',
				'desc_tip' => __( 'Title of shared cart pages. Saved carts use the name the customer gave them.', 'wcssc' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wcssc_title',
			),
			array(
				'name' => __( 'Sharing options', 'wcssc' ),
				'type' => 'title',
				'desc' => __( 'Choose how shoppers can share their cart link.', 'wcssc' ),
				'id'   => 'wcssc_title_sm',
			),
		);

		$channels = $this->channels->all();
		foreach ( $channels as $index => $channel ) {
			/** Channel. @var Channel $channel */
			$fields[] = array(
				'name'          => 0 === $index ? __( 'Enabled options', 'wcssc' ) : '',
				'desc'          => $channel->label(),
				'type'          => 'checkbox',
				'id'            => $channel->option_name(),
				'default'       => $channel->enabled_by_default() ? 'yes' : 'no',
				'checkboxgroup' => 0 === $index ? 'start' : ( count( $channels ) - 1 === $index ? 'end' : '' ),
			);
		}

		// Prompts about sharing (nothing when none shows).
		$fields[] = array(
			'type'      => 'wcssc_slot',
			'id'        => 'wcssc_slot_share_channels',
			'slot'      => 'share-channels',
			'is_option' => false,
		);

		$fields[] = array(
			'type' => 'sectionend',
			'id'   => 'wcssc_title_sm',
		);

		return $fields;
	}

	/**
	 * Email section.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function email_fields(): array {
		return array(
			'section_title'          => array(
				'name' => __( 'Email cart settings', 'wcssc' ),
				'type' => 'title',
				'desc' => '',
				'id'   => 'wcssc_title',
			),
			'wcssc_email_from'       => array(
				'name'     => __( '"From" address', 'wcssc' ),
				'type'     => 'email',
				'desc_tip' => __( 'Leave empty to use the WordPress default.', 'wcssc' ),
				'id'       => 'wcssc_email_from',
			),
			'wcssc_email_from_name'  => array(
				'name' => __( '"From" name', 'wcssc' ),
				'type' => 'text',
				'id'   => 'wcssc_email_from_name',
			),
			'wcssc_email_body'       => array(
				'name'              => __( 'Email body', 'wcssc' ),
				'type'              => 'textarea',
				'default'           => SettingsRepository::default_email_body(),
				'custom_attributes' => array( 'rows' => 8 ),
				'css'               => 'width: 100%; max-width: 600px;',
				'desc'              => __( 'Placeholders: {cart_link} the shared cart link, {blogname} the site name, {siteurl} the site address.', 'wcssc' ),
				'id'                => 'wcssc_email_body',
			),
			'wcssc_slot_email'       => array(
				'type'      => 'wcssc_slot',
				'id'        => 'wcssc_slot_email',
				'slot'      => 'email-settings',
				'is_option' => false,
			),
			'wcssc_email_rate_limit' => array(
				'name'              => __( 'Emails per visitor per hour', 'wcssc' ),
				'type'              => 'number',
				'default'           => 5,
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
				'id'                => 'wcssc_email_rate_limit',
			),
			'section_end'            => array(
				'type' => 'sectionend',
				'id'   => 'wcssc_section_end',
			),
		);
	}

	/**
	 * Saved carts section.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function save_cart_fields(): array {
		return array(
			'section_title'          => array(
				'name' => __( 'Saved carts', 'wcssc' ),
				'type' => 'title',
				'desc' => __( 'Logged-in customers can save carts and find them in My Account. Enable the "Save cart" sharing option in General.', 'wcssc' ),
				'id'   => 'wcssc_title',
			),
			'wcssc_saved_cart_title' => array(
				'name'    => __( 'My Account menu label', 'wcssc' ),
				'type'    => 'text',
				'id'      => 'wcssc_saved_cart_title',
				'default' => __( 'Saved carts', 'wcssc' ),
			),
			'wcssc_save_cart_name'   => array(
				'name'    => __( 'Cart name field label', 'wcssc' ),
				'type'    => 'text',
				'id'      => 'wcssc_save_cart_name',
				'default' => __( 'Cart name', 'wcssc' ),
			),
			'section_end'            => array(
				'type' => 'sectionend',
				'id'   => 'wcssc_section_end',
			),
		);
	}

	/**
	 * Security section.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function security_fields(): array {
		return array(
			array(
				'name' => __( 'Bot protection', 'wcssc' ),
				'type' => 'title',
				'desc' => __( 'Ask visitors to solve a captcha before they can share or email a cart. Emails are also rate limited (see Email).', 'wcssc' ),
				'id'   => 'wcssc_security',
			),
			array(
				'name'    => __( 'Captcha', 'wcssc' ),
				'type'    => 'select',
				'id'      => 'wcssc_captcha_provider',
				'default' => 'none',
				'options' => array(
					'none'         => __( 'None', 'wcssc' ),
					'recaptcha_v2' => __( 'Google reCAPTCHA v2 (checkbox)', 'wcssc' ),
					'turnstile'    => __( 'Cloudflare Turnstile', 'wcssc' ),
				),
			),
			array(
				'name' => __( 'Site key', 'wcssc' ),
				'type' => 'text',
				'id'   => 'wcssc_captcha_key',
			),
			array(
				'name'     => __( 'Secret key', 'wcssc' ),
				'type'     => 'password',
				'id'       => 'wcssc_captcha_secret',
				'desc_tip' => __( 'Required to verify captchas on the server. Without it the captcha is only checked in the browser.', 'wcssc' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wcssc_security',
			),
		);
	}

	/**
	 * Advanced section.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function advanced_fields(): array {
		return array(
			array(
				'name' => __( 'Advanced', 'wcssc' ),
				'type' => 'title',
				'id'   => 'wcssc_advanced',
			),
			array(
				'name'    => __( 'When a shared cart is loaded', 'wcssc' ),
				'type'    => 'select',
				'id'      => 'wcssc_load_mode',
				'default' => 'replace',
				'options' => array(
					'replace' => __( 'Replace the visitor\'s cart', 'wcssc' ),
					'merge'   => __( 'Add to the visitor\'s cart', 'wcssc' ),
				),
			),
			array(
				'name'              => __( 'Delete shared links after (days)', 'wcssc' ),
				'type'              => 'number',
				'id'                => 'wcssc_link_expiry_days',
				'default'           => 0,
				'custom_attributes' => array(
					'min'  => 0,
					'step' => 1,
				),
				'desc_tip'          => __( 'Anonymous share links older than this are deleted daily. Saved carts are never deleted. 0 keeps links forever.', 'wcssc' ),
			),
			array(
				'name'    => __( 'Link previews', 'wcssc' ),
				'desc'    => __( 'Add Open Graph tags (title, image) to shared cart pages', 'wcssc' ),
				'type'    => 'checkbox',
				'id'      => 'wcssc_open_graph',
				'default' => 'yes',
			),
			array(
				'name'    => __( 'Default preview image', 'wcssc' ),
				'type'    => OpenGraphImageField::TYPE,
				'id'      => OpenGraphImageField::OPTION,
				'default' => '',
				'desc'    => sprintf(
					/* translators: 1: minimum width, 2: minimum height, in pixels. */
					__( 'Used in link previews of every shared cart. Without one, the first product image is used. At least %1$d × %2$d pixels; larger images can be cropped to that size. Images with a short headline and a call to action (for example "Tap to add to your cart") get more clicks.', 'wcssc' ),
					OpenGraphImage::MIN_WIDTH,
					OpenGraphImage::MIN_HEIGHT
				),
			),
			array(
				'name'        => __( 'Preview title', 'wcssc' ),
				'type'        => 'text',
				'id'          => 'wcssc_og_title',
				'default'     => '',
				'placeholder' => __( '{title}: {products}', 'wcssc' ),
				'css'         => 'width: 100%; max-width: 600px;',
				'desc'        => __( 'Page title and og:title of cart pages, up to 70 characters. Placeholders: {title} the cart title, {products} the product names, {count} the number of items, {site} the site name. Leave empty for "{title}: {products}".', 'wcssc' ),
			),
			array(
				'name'              => __( 'Preview description', 'wcssc' ),
				'type'              => 'textarea',
				'id'                => 'wcssc_og_description',
				'default'           => '',
				'placeholder'       => __( '{products}, picked for you at {site}. Open the link to add all {count} items to your cart in one click.', 'wcssc' ),
				'custom_attributes' => array( 'rows' => 3 ),
				'css'               => 'width: 100%; max-width: 600px;',
				'desc'              => __( 'og:description and meta description of cart pages. Aim for 80 to 125 characters; longer text is cut at 160. Same placeholders as the title. Leave empty for a description built from the cart\'s products.', 'wcssc' ),
			),
			array(
				'name'     => __( 'Structured data', 'wcssc' ),
				'desc'     => __( 'Describe the products of cart pages in schema.org structured data (JSON-LD)', 'wcssc' ),
				'type'     => 'checkbox',
				'id'       => 'wcssc_structured_data',
				'default'  => 'yes',
				'desc_tip' => __( 'Helps assistants, shopping agents and link previews understand a cart link: products, quantities, prices and availability. Cart pages stay hidden from search engines.', 'wcssc' ),
			),
			array(
				'name'     => __( 'Activity', 'wcssc' ),
				'desc'     => __( 'Record cart activity (links shared, views, loads and orders) for the Share Cart overview', 'wcssc' ),
				'type'     => 'checkbox',
				'id'       => 'wcssc_record_events',
				'default'  => 'yes',
				'desc_tip' => __( 'No IP addresses are stored. Visitors are counted with an anonymous id that changes every day.', 'wcssc' ),
			),
			array(
				'name'    => __( 'Uninstall', 'wcssc' ),
				'desc'    => __( 'Delete all carts, activity and settings when the plugin is deleted', 'wcssc' ),
				'type'    => 'checkbox',
				'id'      => 'wcssc_delete_data_on_uninstall',
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'wcssc_advanced',
			),
		);
	}
}
