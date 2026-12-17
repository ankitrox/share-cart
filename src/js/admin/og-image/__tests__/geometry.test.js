import { describe, expect, it } from 'vitest';

import {
	MIN_HEIGHT,
	MIN_WIDTH,
	centerCrop,
	cropDetails,
	cropSelectOptions,
	isExactSize,
	isLargeEnough,
} from '../geometry';

describe( 'isLargeEnough', () => {
	it( 'accepts the minimum size and larger images', () => {
		expect( isLargeEnough( 1200, 630 ) ).toBe( true );
		expect( isLargeEnough( 4000, 3000 ) ).toBe( true );
		expect( isLargeEnough( '1600', '900' ) ).toBe( true );
	} );

	it( 'rejects images smaller in either direction', () => {
		expect( isLargeEnough( 1199, 630 ) ).toBe( false );
		expect( isLargeEnough( 1200, 629 ) ).toBe( false );
		expect( isLargeEnough( 800, 600 ) ).toBe( false );
		expect( isLargeEnough( undefined, undefined ) ).toBe( false );
	} );
} );

describe( 'isExactSize', () => {
	it( 'is true only for 1200 × 630', () => {
		expect( isExactSize( MIN_WIDTH, MIN_HEIGHT ) ).toBe( true );
		expect( isExactSize( 2400, 1260 ) ).toBe( false );
		expect( isExactSize( 1200, 631 ) ).toBe( false );
	} );
} );

describe( 'centerCrop', () => {
	it( 'crops tall images in the vertical centre, full width', () => {
		expect( centerCrop( 2000, 2000 ) ).toEqual( {
			x1: 0,
			y1: 475,
			x2: 2000,
			y2: 1525,
			width: 2000,
			height: 1050,
		} );
	} );

	it( 'crops wide images in the horizontal centre, full height', () => {
		expect( centerCrop( 3000, 630 ) ).toEqual( {
			x1: 900,
			y1: 0,
			x2: 2100,
			y2: 630,
			width: 1200,
			height: 630,
		} );
	} );

	it( 'keeps the whole image when it already has the ratio', () => {
		expect( centerCrop( 2400, 1260 ) ).toEqual( {
			x1: 0,
			y1: 0,
			x2: 2400,
			y2: 1260,
			width: 2400,
			height: 1260,
		} );
	} );

	it( 'never crops smaller than the minimum for an image that is large enough', () => {
		const crop = centerCrop( 1201, 4000 );
		expect( crop.width ).toBeGreaterThanOrEqual( MIN_WIDTH );
		expect( crop.height ).toBeGreaterThanOrEqual( MIN_HEIGHT );
	} );
} );

describe( 'cropSelectOptions', () => {
	it( 'starts with the centred selection, locked to the ratio and minimum size', () => {
		const options = cropSelectOptions( 1600, 1600 );

		expect( options ).toMatchObject( {
			imageWidth: 1600,
			imageHeight: 1600,
			minWidth: 1200,
			minHeight: 630,
			aspectRatio: '1200:630',
			x1: 0,
			y1: 380,
			x2: 1600,
			y2: 1220,
			persistent: true,
		} );
	} );
} );

describe( 'cropDetails', () => {
	it( 'scales the selection to 1200 × 630', () => {
		expect(
			cropDetails( { x1: 10.4, y1: 20.6, width: 2400.2, height: 1260 } )
		).toEqual( {
			x1: 10,
			y1: 21,
			width: 2400,
			height: 1260,
			dst_width: 1200,
			dst_height: 630,
		} );
	} );
} );
