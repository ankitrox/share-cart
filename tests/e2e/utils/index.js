/**
 * Shared helpers for the end-to-end tests.
 */
const { execSync } = require( 'child_process' );
const { expect } = require( '@playwright/test' );

const env = {
	productId: process.env.WCSSC_E2E_PRODUCT_ID || '',
	user: process.env.WCSSC_E2E_USER || '',
	pass: process.env.WCSSC_E2E_PASS || '',
	legacySlug: process.env.WCSSC_E2E_LEGACY_SLUG || '',
	classicCartPath: process.env.WCSSC_E2E_CLASSIC_CART_PATH || '',
	cartPath: process.env.WCSSC_E2E_CART_PATH || '/cart/',
	adminUser: process.env.WCSSC_E2E_ADMIN_USER || '',
	adminPass: process.env.WCSSC_E2E_ADMIN_PASS || '',
	// Command that runs WP-CLI against the test site, e.g. `wp --path=/site/app/public`.
	wpCli: process.env.WCSSC_E2E_WP_CLI || '',
};

/**
 * Empties the cart through the Store API so every test starts clean.
 *
 * @param {import('@playwright/test').Page} page
 */
async function emptyCart( page ) {
	await page.goto( '/' );
	await page.evaluate( async () => {
		const res = await fetch( '/wp-json/wc/store/v1/cart', {
			credentials: 'include',
		} );
		const nonce = res.headers.get( 'Nonce' );
		const cart = await res.json();
		for ( const item of cart.items || [] ) {
			await fetch( '/wp-json/wc/store/v1/cart/remove-item', {
				method: 'POST',
				credentials: 'include',
				headers: { 'Content-Type': 'application/json', Nonce: nonce },
				body: JSON.stringify( { key: item.key } ),
			} );
		}
	} );
}

/**
 * Adds a product to the cart using WooCommerce's ?add-to-cart= URL.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string|number}                   productId
 * @param {number}                          quantity
 */
async function addToCart( page, productId = env.productId, quantity = 1 ) {
	await page.goto( `/?add-to-cart=${ productId }&quantity=${ quantity }` );
}

/**
 * Reads the current cart through the Store API.
 *
 * @param {import('@playwright/test').Page} page
 * @return {Promise<{items_count:number, items:Array}>} Cart.
 */
async function getCart( page ) {
	return page.evaluate( async () => {
		const res = await fetch( '/wp-json/wc/store/v1/cart', {
			credentials: 'include',
		} );
		return res.json();
	} );
}

/**
 * Logs in through wp-login.php with the test user from the environment.
 *
 * @param {import('@playwright/test').Page} page
 */
async function login( page ) {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', env.user );
	await page.fill( '#user_pass', env.pass );
	await page.click( '#wp-submit' );
	await expect( page ).not.toHaveURL( /wp-login\.php/ );
}

/**
 * Opens the share dialog from the first visible share button and returns the link.
 *
 * @param {import('@playwright/test').Page} page
 * @return {Promise<string>} Shared cart URL.
 */
async function openShareDialog( page ) {
	const button = page.locator( '.wcssc-share-button' ).first();
	await expect( button ).toBeVisible();
	await button.click();
	const dialog = page.getByRole( 'dialog' );
	await expect( dialog ).toBeVisible();
	const field = dialog.locator( '.wcssc-link-field input' );
	await expect( field ).toHaveValue( /wcssc-cart\// );
	return field.inputValue();
}

/**
 * Logs in as the store manager from the environment.
 *
 * @param {import('@playwright/test').Page} page
 */
async function loginAdmin( page ) {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', env.adminUser );
	await page.fill( '#user_pass', env.adminPass );
	await page.click( '#wp-submit' );
	await expect( page ).not.toHaveURL( /wp-login\.php/ );
}

/**
 * Quotes a value for the shell.
 *
 * @param {string} value Value.
 * @return {string} Single-quoted value.
 */
function shellQuote( value ) {
	return `'${ String( value ).replace( /'/g, `'\\''` ) }'`;
}

/**
 * Runs a WP-CLI command against the test site and returns its output, without
 * PHP warnings (WP-CLI prints them to stdout, e.g. from --exec on LocalWP).
 *
 * @param {string} args Arguments after `wp`, already shell-quoted.
 * @return {string} Output.
 */
function wp( args ) {
	return execSync( `${ env.wpCli } ${ args }`, {
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'ignore' ],
	} )
		.split( '\n' )
		.filter(
			( line ) => ! /^(PHP )?(Warning|Notice|Deprecated):/.test( line )
		)
		.join( '\n' )
		.trim();
}

/**
 * Runs PHP through `wp eval` and returns the value it echoes as JSON.
 *
 * @param {string} php PHP code that ends with `echo wp_json_encode( … );`.
 * @return {Object|Array|string|number|boolean|null} Decoded value.
 */
function wpEval( php ) {
	const out = wp( `eval ${ shellQuote( php ) }` );
	return JSON.parse( out.split( '\n' ).pop() );
}

module.exports = {
	env,
	emptyCart,
	addToCart,
	getCart,
	login,
	loginAdmin,
	openShareDialog,
	shellQuote,
	wp,
	wpEval,
};
