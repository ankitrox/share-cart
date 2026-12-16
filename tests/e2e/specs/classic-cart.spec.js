/**
 * Sharing from the classic [woocommerce_cart] shortcode cart.
 *
 * Point WCSSC_E2E_CLASSIC_CART_PATH at a page that contains the shortcode.
 */
const { test, expect } = require( '../fixtures' );
const { env, emptyCart, addToCart, openShareDialog } = require( '../utils' );

test.describe( 'Classic cart', () => {
	test.skip(
		! env.classicCartPath || ! env.productId,
		'WCSSC_E2E_CLASSIC_CART_PATH or WCSSC_E2E_PRODUCT_ID is not set'
	);

	test( 'shows the share button and survives cart updates', async ( {
		page,
	} ) => {
		await emptyCart( page );
		await addToCart( page, env.productId, 1 );
		await page.goto( env.classicCartPath );
		await expect( page.locator( '.woocommerce-cart-form' ) ).toBeVisible();
		await openShareDialog( page );
		await page.keyboard.press( 'Escape' );

		// WooCommerce re-renders the cart table over AJAX; the button must come back.
		// Some themes print a hidden copy of each quantity field for small screens.
		await page.locator( 'input.qty:visible' ).first().fill( '2' );
		await page.locator( 'button[name="update_cart"]' ).click();
		await page.waitForResponse(
			( res ) =>
				res.url().includes( 'cart' ) &&
				res.request().method() === 'POST'
		);
		await expect(
			page.locator( '.wcssc-share-button' ).first()
		).toBeVisible();
	} );
} );
