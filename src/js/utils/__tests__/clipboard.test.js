import { describe, it, expect, vi, afterEach } from 'vitest';
import { copyText } from '../clipboard';

/**
 * Just enough of a DOM to follow where the copy field goes. The tests run in
 * Node, without jsdom.
 *
 * @param {boolean} withDialog Whether a dialog is open.
 */
function fakeDom( withDialog ) {
	const doc = {
		activeElement: null,
		execCommand: vi.fn( () => true ),
	};
	const node = () => ( {
		ownerDocument: doc,
		children: [],
		appendChild( child ) {
			child.parentNode = this;
			this.children.push( child );
		},
		removeChild( child ) {
			this.children = this.children.filter( ( c ) => c !== child );
		},
	} );

	doc.body = node();
	const dialog = node();
	const button = { focus: vi.fn( () => ( doc.activeElement = button ) ) };

	doc.querySelectorAll = () => ( withDialog ? [ dialog ] : [] );
	doc.createElement = () => ( {
		style: {},
		setAttribute() {},
		focus() {
			doc.activeElement = this;
		},
		select() {},
	} );
	doc.execCommand = vi.fn( () => {
		doc.copiedFrom = doc.activeElement.parentNode;
		return true;
	} );
	button.focus();

	vi.stubGlobal( 'document', doc );
	vi.stubGlobal( 'window', { navigator: {}, isSecureContext: false } );

	return { doc, dialog, button };
}

describe( 'copyText fallback', () => {
	afterEach( () => {
		vi.unstubAllGlobals();
	} );

	it( 'copies from inside the open dialog and restores focus', async () => {
		const { doc, dialog, button } = fakeDom( true );

		await expect( copyText( 'https://example.test/c' ) ).resolves.toBe(
			true
		);
		expect( doc.copiedFrom ).toBe( dialog );
		expect( dialog.children ).toHaveLength( 0 );
		expect( doc.activeElement ).toBe( button );
	} );

	it( 'uses the body when no dialog is open', async () => {
		const { doc } = fakeDom( false );

		await copyText( 'x' );
		expect( doc.copiedFrom ).toBe( doc.body );
	} );
} );
