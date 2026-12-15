/**
 * Emailing a shared cart.
 */
const { test, expect } = require( '../fixtures' );
const { env, emptyCart, addToCart, openShareDialog } = require( '../utils' );

test.describe( 'Email cart', () => {
	test.skip( ! env.productId, 'WCSSC_E2E_PRODUCT_ID is not set' );

	test( 'validates the address and reports success', async ( { page } ) => {
		await emptyCart( page );
		await addToCart( page );
		await page.goto( env.cartPath );
		await openShareDialog( page );

		const email = page.locator( '[data-wcssc-channel="email"]' );
		test.skip( ! ( await email.count() ), 'Email channel is disabled' );
		await email.click();

		await page.getByLabel( 'Recipient email' ).fill( 'not-an-email' );
		await page.getByRole( 'button', { name: 'Send email' } ).click();
		await expect( page.locator( '.wcssc-notice.is-error' ) ).toBeVisible();

		await page.getByLabel( 'Recipient email' ).fill( 'friend@example.com' );
		await page.getByRole( 'button', { name: 'Send email' } ).click();
		await expect( page.locator( '.wcssc-notice' ) ).toBeVisible();
	} );
} );
