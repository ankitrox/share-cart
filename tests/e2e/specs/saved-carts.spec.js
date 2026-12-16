/**
 * Saving carts and managing them from My Account.
 */
const { test, expect } = require( '../fixtures' );
const {
	env,
	emptyCart,
	addToCart,
	login,
	openShareDialog,
} = require( '../utils' );

test.describe( 'Saved carts', () => {
	test.skip(
		! env.user || ! env.pass || ! env.productId,
		'WCSSC_E2E_USER, WCSSC_E2E_PASS or WCSSC_E2E_PRODUCT_ID is not set'
	);

	test( 'a logged-in customer can save, list and delete a cart', async ( {
		page,
	} ) => {
		const title = `E2E cart ${ Date.now() }`;

		await login( page );
		await emptyCart( page );
		await addToCart( page );
		await page.goto( env.cartPath );
		await openShareDialog( page );

		await page.locator( '[data-wcssc-channel="save"]' ).click();
		await page.getByLabel( 'Cart name' ).fill( title );
		await page.getByRole( 'button', { name: 'Save cart' } ).click();
		await expect(
			page.locator( '.wcssc-notice.is-success' )
		).toBeVisible();

		await page.goto( '/my-account/saved-carts/' );
		const row = page.locator( '.wcssc-saved-cart', { hasText: title } );
		await expect( row ).toBeVisible();

		await row.getByRole( 'button', { name: /Delete/ } ).click();
		await row.getByRole( 'button', { name: /Yes, delete/ } ).click();
		await expect( row ).toHaveCount( 0 );
	} );

	test( 'guests do not see the save option', async ( { newVisitor } ) => {
		const context = await newVisitor();
		const page = await context.newPage();
		await addToCart( page );
		await page.goto( env.cartPath );
		await openShareDialog( page );
		await expect(
			page.locator( '[data-wcssc-channel="save"]' )
		).toHaveCount( 0 );
	} );
} );
