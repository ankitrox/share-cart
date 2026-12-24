/**
 * Webpack configuration.
 *
 * Extends @wordpress/scripts and swaps its dependency extraction plugin for the
 * WooCommerce one, so imports such as @woocommerce/blocks-checkout resolve to the
 * scripts WooCommerce already registers instead of being bundled.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const WooCommerceDependencyExtractionWebpackPlugin = require( '@woocommerce/dependency-extraction-webpack-plugin' );

const config = Array.isArray( defaultConfig ) ? defaultConfig[ 0 ] : defaultConfig;

module.exports = {
	...config,
	entry: {
		// Classic placements (classic cart/checkout, mini cart, shortcode, block) and My Account.
		frontend: path.resolve( __dirname, 'src/js/entries/frontend.js' ),
		// Inner block for the Cart and Checkout blocks (front end).
		'cart-blocks': path.resolve( __dirname, 'src/js/entries/cart-blocks.js' ),
		// Editor registration for the inner block and the standalone block.
		'blocks-editor': path.resolve( __dirname, 'src/js/entries/blocks-editor.js' ),
		// Styles of Save & Share Cart.
		admin: path.resolve( __dirname, 'src/js/entries/admin.js' ),
		// "New" dots in the Save & Share Cart admin menu (styles only).
		'menu-badge': path.resolve( __dirname, 'src/js/entries/menu-badge.js' ),
		// Default link preview image picker in Settings > Share Cart > Advanced.
		settings: path.resolve( __dirname, 'src/js/entries/settings.js' ),
		// Admin prompts (notices, teasers) and their close, snooze and undo buttons.
		prompts: path.resolve( __dirname, 'src/js/entries/prompts.js' ),
	},
	output: {
		...config.output,
		path: path.resolve( __dirname, 'build' ),
	},
	plugins: [
		...config.plugins.filter(
			( plugin ) => plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		new WooCommerceDependencyExtractionWebpackPlugin(),
	],
};
