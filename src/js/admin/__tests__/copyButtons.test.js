import { describe, it, expect, vi, beforeEach } from 'vitest';
import { copyText } from '../../utils/clipboard';
import { initCopyButtons } from '../copyButtons';

vi.mock( '../../utils/clipboard', () => ( { copyText: vi.fn() } ) );

/**
 * A copy button and its field, without jsdom.
 *
 * @param {Object} dataset Button data attributes.
 */
function fakeButton( dataset ) {
	const timers = [];
	const field = {
		value: 'https://example.com/wcssc-cart/abc/',
		focus: vi.fn(),
		select: vi.fn(),
	};
	const doc = {
		getElementById: ( id ) => ( id === 'wcssc-cart-link' ? field : null ),
		defaultView: { setTimeout: ( fn ) => timers.push( fn ) },
	};
	const listeners = {};
	const button = {
		dataset: { ...dataset },
		textContent: 'Copy',
		ownerDocument: doc,
		addEventListener: ( type, fn ) => ( listeners[ type ] = fn ),
		click: () => listeners.click(),
	};
	const root = { querySelectorAll: () => [ button ] };

	return { root, button, field, timers };
}

describe( 'initCopyButtons', () => {
	beforeEach( () => copyText.mockReset() );

	it( 'copies the field value and shows the copied label for a while', async () => {
		copyText.mockResolvedValue( true );
		const { root, button, timers } = fakeButton( {
			wcsscCopy: 'wcssc-cart-link',
			wcsscCopied: 'Copied',
		} );

		expect( initCopyButtons( root ) ).toBe( 1 );
		await button.click();

		expect( copyText ).toHaveBeenCalledWith(
			'https://example.com/wcssc-cart/abc/'
		);
		expect( button.textContent ).toBe( 'Copied' );

		timers.forEach( ( fn ) => fn() );
		expect( button.textContent ).toBe( 'Copy' );
	} );

	it( 'selects the field when copying fails', async () => {
		copyText.mockResolvedValue( false );
		const { root, button, field } = fakeButton( {
			wcsscCopy: 'wcssc-cart-link',
		} );

		initCopyButtons( root );
		await button.click();

		expect( field.select ).toHaveBeenCalled();
		expect( button.textContent ).toBe( 'Copy' );
	} );

	it( 'ignores buttons whose field is missing', async () => {
		const { root, button } = fakeButton( { wcsscCopy: 'missing' } );

		initCopyButtons( root );
		await button.click();

		expect( copyText ).not.toHaveBeenCalled();
	} );

	it( 'wires each button once', () => {
		const { root, button } = fakeButton( {
			wcsscCopy: 'wcssc-cart-link',
		} );
		const add = vi.spyOn( button, 'addEventListener' );

		initCopyButtons( root );
		initCopyButtons( root );

		expect( add ).toHaveBeenCalledTimes( 1 );
	} );
} );
