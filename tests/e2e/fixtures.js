/**
 * Test fixtures.
 *
 * Stores in WooCommerce "coming soon" mode hide shop pages from visitors. When the
 * store's private link is enabled (option woocommerce_private_link) and
 * WCSSC_E2E_WOO_SHARE holds its share key (option woocommerce_share_key), every
 * browser context gets WooCommerce's own "woo-share" preview cookie.
 */
const base = require( '@playwright/test' );

/**
 * Adds the coming-soon preview cookie to a context.
 *
 * @param {import('@playwright/test').BrowserContext} context Context.
 * @param {string}                                    baseURL Site URL.
 */
async function allowPreview( context, baseURL ) {
	if ( process.env.WCSSC_E2E_WOO_SHARE ) {
		await context.addCookies( [
			{
				name: 'woo-share',
				value: process.env.WCSSC_E2E_WOO_SHARE,
				url: baseURL,
			},
		] );
	}
}

const test = base.test.extend( {
	context: async ( { context, baseURL }, provide ) => {
		await allowPreview( context, baseURL );
		await provide( context );
	},
	/**
	 * Creates an extra visitor context (another shopper).
	 *
	 * @param {Object}                                          fixtures
	 * @param {Object}                                          fixtures.browser Browser.
	 * @param {string}                                          fixtures.baseURL Site URL.
	 * @param {(value: () => Promise<Object>) => Promise<void>} provide          Fixture callback.
	 */
	newVisitor: async ( { browser, baseURL }, provide ) => {
		const contexts = [];
		await provide( async () => {
			const context = await browser.newContext( { baseURL } );
			await allowPreview( context, baseURL );
			contexts.push( context );
			return context;
		} );
		await Promise.all( contexts.map( ( context ) => context.close() ) );
	},
} );

module.exports = { test, expect: base.expect };
