<?php
/**
 * Script and style registration.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the built bundles with the dependencies and version that
 *
 * @wordpress/scripts writes to build/*.asset.php. Scripts are only enqueued when a
 * mount point is rendered, so pages without a share button load nothing.
 */
final class Assets implements Hookable {

	const FRONTEND = 'wcssc-frontend';
	const BLOCKS   = 'wcssc-cart-blocks';
	const EDITOR   = 'wcssc-blocks-editor';
	const ADMIN    = 'wcssc-admin';
	const SETTINGS = 'wcssc-settings';

	/**
	 * Front-end configuration.
	 *
	 * @var ClientConfig
	 */
	private $config;

	/**
	 * Whether the configuration was printed.
	 *
	 * @var bool
	 */
	private $config_printed = false;

	/**
	 * Constructor.
	 *
	 * @param ClientConfig $config Configuration.
	 */
	public function __construct( ClientConfig $config ) {
		$this->config = $config;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
	}

	/**
	 * Registers every bundle.
	 */
	public function register_assets(): void {
		$this->register_bundle( self::FRONTEND, 'frontend' );
		$this->register_bundle( self::BLOCKS, 'cart-blocks' );
		$this->register_bundle( self::EDITOR, 'blocks-editor' );
		$this->register_bundle( self::ADMIN, 'admin' );
		$this->register_bundle( self::SETTINGS, 'settings' );
	}

	/**
	 * Honours the 2.x wcssc_enqueue_scripts filter for themes that render their own mount points.
	 */
	public function maybe_enqueue(): void {
		/** This filter is documented since 2.0.0. */
		if ( apply_filters( 'wcssc_enqueue_scripts', false ) ) {
			$this->enqueue_frontend();
		}
	}

	/**
	 * Enqueues the classic front-end bundle and its configuration.
	 */
	public function enqueue_frontend(): void {
		$this->print_config( self::FRONTEND );
		wp_enqueue_script( self::FRONTEND );
		wp_enqueue_style( self::FRONTEND );
	}

	/**
	 * Adds the configuration to a script, once per page.
	 *
	 * @param string $handle Script handle.
	 */
	public function print_config( string $handle ): void {
		if ( $this->config_printed || ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		$this->config_printed = true;
		wp_add_inline_script(
			$handle,
			'window.wcsscSettings = window.wcsscSettings || ' . wp_json_encode( $this->config->to_array() ) . ';',
			'before'
		);
	}

	/**
	 * Registers one bundle and its stylesheet.
	 *
	 * @param string $handle Handle.
	 * @param string $name   Bundle name in build/.
	 */
	private function register_bundle( string $handle, string $name ): void {
		$asset_file = WCSSC_PATH . 'build/' . $name . '.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_register_script(
			$handle,
			WCSSC_URL . 'build/' . $name . '.js',
			$asset['dependencies'],
			$asset['version'],
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_set_script_translations( $handle, 'wcssc', WCSSC_PATH . 'languages' );

		if ( file_exists( WCSSC_PATH . 'build/' . $name . '.css' ) ) {
			wp_register_style( $handle, WCSSC_URL . 'build/' . $name . '.css', array(), $asset['version'] );
			wp_style_add_data( $handle, 'rtl', 'replace' );
		}
	}

	/**
	 * Data for the configuration, for the blocks integration.
	 *
	 * @return array<string, mixed>
	 */
	public function config(): array {
		return $this->config->to_array();
	}
}
