<?php
/**
 * Plugin Name:          Save and Share Cart for WooCommerce
 * Plugin URI:           https://github.com/ankitrox/share-cart
 * Description:          Let shoppers share their WooCommerce cart as a link (social, email, clipboard) and save carts for later.
 * Version:              3.0.0
 * Requires at least:    6.6
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.3
 * WC tested up to:      11.3
 * Author:               Ankit Gade
 * Author URI:           https://ankitgade.in/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wcssc
 * Domain Path:          /languages
 * 
 * @package Ankit\WCSSC
 */

defined( 'ABSPATH' ) || exit;

define( 'WCSSC_VERSION', '3.0.0' );
define( 'WCSSC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCSSC_URL', plugin_dir_url( __FILE__ ) );

// Constants kept from 2.x for third-party code that may rely on them.
define( 'WCSSC_BASE', __DIR__ );
define( 'WCSSC_BASE_FILE', __FILE__ );
define( 'WCSSC_BASE_URL', untrailingslashit( WCSSC_URL ) );

if ( ! file_exists( WCSSC_PATH . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Save and Share Cart for WooCommerce is missing its Composer autoloader. Run "composer install" in the plugin folder.', 'wcssc' );
			echo '</p></div>';
		}
	);
	return;
}

require WCSSC_PATH . 'vendor/autoload.php';

register_activation_hook( __FILE__, array( \Ankit\WCSSC\Install\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Ankit\WCSSC\Install\Installer::class, 'deactivate' ) );

// Declare compatibility with WooCommerce features before WooCommerce initialises.
add_action( 'before_woocommerce_init', array( \Ankit\WCSSC\Compat\FeaturesCompat::class, 'declare' ) );

add_action( 'plugins_loaded', array( \Ankit\WCSSC\Plugin::class, 'boot' ), 20 );

/**
 * Returns the plugin instance.
 *
 * @return \Ankit\WCSSC\Plugin|null Null until WooCommerce has loaded.
 */
function wcssc() {
	return \Ankit\WCSSC\Plugin::instance();
}
