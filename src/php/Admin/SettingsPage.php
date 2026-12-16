<?php
/**
 * WooCommerce > Settings > Share Cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab. Only instantiated from the woocommerce_get_settings_pages filter,
 * when WC_Settings_Page is available.
 */
final class SettingsPage extends \WC_Settings_Page {

	/**
	 * Field definitions.
	 *
	 * @var SettingsSchema
	 */
	private $schema;

	/**
	 * Constructor.
	 *
	 * @param SettingsSchema $schema Field definitions.
	 */
	public function __construct( SettingsSchema $schema ) {
		$this->id     = 'wcssc';
		$this->label  = __( 'Share Cart', 'wcssc' );
		$this->schema = $schema;

		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_own_sections() {
		return $this->schema->sections();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $section_id Section; "general" is accepted for 2.x links.
	 */
	protected function get_settings_for_section_core( $section_id ) {
		return $this->schema->fields( 'general' === $section_id ? '' : (string) $section_id );
	}
}
