/**
 * Backward compatibility: links and carts created by version 2.x keep working.
 *
 * Create the fixtures first with tests/fixtures/create-legacy-carts.php and pass
 * the shared cart slug in WCSSC_E2E_LEGACY_SLUG.
 */
const { test, expect } = require( '../fixtures' );
const { env, emptyCart, getCart } = require( '../utils' );

test.describe( 'Legacy (2.x) shared carts', () => {
	test.skip( ! env.legacySlug, 'WCSSC_E2E_LEGACY_SLUG is not set' );

	test( 'legacy shared link still renders the cart contents', async ( {
		page,
	} ) => {
		const response = await page.goto( `/wcssc-cart/${ env.legacySlug }/` );
		expect( response.status() ).toBe( 200 );
		await expect( page.locator( '.wcssc-shared-cart' ) ).toBeVisible();
		await expect(
			page.locator( '.wcssc-shared-cart__item' ).first()
		).toBeVisible();
		await expect( page.locator( '.wcssc-load-cart' ) ).toBeVisible();
	} );

	test( 'loading a legacy cart restores its items', async ( { page } ) => {
		await emptyCart( page );
		await page.goto( `/wcssc-cart/${ env.legacySlug }/` );
		await page.locator( '.wcssc-load-cart' ).click();
		await page.waitForURL( /\/cart\/?/ );
		const cart = await getCart( page );
		expect( cart.items_count ).toBeGreaterThan( 0 );
	} );

	test( 'legacy v1 get-link endpoint still answers', async ( { page } ) => {
		await page.goto( `/?add-to-cart=${ env.productId }` );
		const result = await page.evaluate( async () => {
			const res = await fetch( '/wp-json/wcssc/v1/get-link', {
				method: 'POST',
				credentials: 'include',
			} );
			return { status: res.status, body: await res.json() };
		} );
		expect( result.status ).toBe( 200 );
		expect( result.body.link ).toMatch( /wcssc-cart\// );
	} );
} );
