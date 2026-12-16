/**
 * ESLint flat config: the @wordpress/scripts defaults plus the packages that are
 * provided at runtime by WordPress and WooCommerce (externals, not installed).
 */
const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaultConfig,
	{
		settings: {
			'import/core-modules': [
				'@woocommerce/blocks-checkout',
				'@woocommerce/settings',
				'@wordpress/blocks',
				'@wordpress/block-editor',
			],
		},
	},
];
