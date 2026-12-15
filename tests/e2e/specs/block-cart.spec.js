/**
 * Sharing from the Cart block (the default cart since WooCommerce 8.3).
 */
const { test, expect } = require( '../fixtures' );
const {
	env,
	emptyCart,
	addToCart,
	getCart,
	openShareDialog,
} = require( '../utils' );

test.describe( 'Cart block', () => {
	test.skip( ! env.productId, 'WCSSC_E2E_PRODUCT_ID is not set' );

	test( 'shows the share button and creates a link that loads the same cart', async ( {
		page,
		newVisitor,
	} ) => {
		await emptyCart( page );
		await addToCart( page, env.productId, 3 );
		await page.goto( env.cartPath );
		await expect(
			page.locator( '.wp-block-woocommerce-cart' )
		).toBeVisible();

		const link = await openShareDialog( page );

		// Sharing the same cart twice returns the same link.
		await page.keyboard.press( 'Escape' );
		const again = await openShareDialog( page );
		expect( again ).toBe( link );

		// A different visitor opens the link and loads the cart.
		const visitor = await newVisitor();
		const other = await visitor.newPage();
		await other.goto( link );
		await expect( other.locator( '.wcssc-shared-cart__item' ) ).toHaveCount(
			1
		);
		await other.locator( '.wcssc-load-cart' ).click();
		await other.waitForURL( /\/cart\/?/ );
		const cart = await getCart( other );
		expect( cart.items_count ).toBe( 3 );
	} );

	test( 'channel buttons point at the shared link', async ( { page } ) => {
		await emptyCart( page );
		await addToCart( page );
		await page.goto( env.cartPath );
		const link = await openShareDialog( page );
		const facebook = page.locator( '[data-wcssc-channel="facebook"]' );
		if ( await facebook.count() ) {
			await expect( facebook ).toHaveAttribute(
				'href',
				new RegExp(
					encodeURIComponent( link ).replace(
						/[.*+?^${}()|[\]\\]/g,
						'\\$&'
					)
				)
			);
		}
	} );
} );
