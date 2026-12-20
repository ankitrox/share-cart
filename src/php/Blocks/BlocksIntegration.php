<?php
/**
 * WooCommerce Blocks integration.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Blocks;

use Ankit\WCSSC\Frontend\Assets;
use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the inner block script with the Cart/Checkout blocks (front end and
 * editor), plus the add-on scripts of the wcssc_frontend_extension_scripts
 * filter, and passes the configuration through wcSettings as "wcssc_data".
 */
final class BlocksIntegration implements IntegrationInterface {

	/**
	 * Assets.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * Constructor.
	 *
	 * @param Assets $assets Assets.
	 */
	public function __construct( Assets $assets ) {
		$this->assets = $assets;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_name() {
		return 'wcssc';
	}

	/**
	 * {@inheritDoc}
	 */
	public function initialize() {
		if ( is_admin() ) {
			return;
		}

		foreach ( array_merge( array( Assets::BLOCKS ), $this->assets->extension_handles( 'blocks' ) ) as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) ) {
				wp_enqueue_style( $handle );
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_script_handles() {
		if ( ! wp_script_is( Assets::BLOCKS, 'registered' ) ) {
			return array();
		}

		// Add-on scripts that extend the share UI load after the block script.
		return array_merge( array( Assets::BLOCKS ), $this->assets->extension_handles( 'blocks' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_editor_script_handles() {
		return wp_script_is( Assets::EDITOR, 'registered' ) ? array( Assets::EDITOR ) : array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_script_data() {
		return $this->assets->config();
	}
}
