import { describe, it, expect } from 'vitest';
import {
	buildShareUrl,
	registerChannel,
	availableChannels,
	getChannelBehaviour,
	channelUrl,
} from '../registry';

describe( 'channel registry', () => {
	it( 'fills URL templates with encoded values', () => {
		expect(
			buildShareUrl(
				'https://x.com/intent/post?url={url}&text={text}',
				'https://shop.test/wcssc-cart/a b/',
				'My cart & more'
			)
		).toBe(
			'https://x.com/intent/post?url=https%3A%2F%2Fshop.test%2Fwcssc-cart%2Fa%20b%2F&text=My%20cart%20%26%20more'
		);
	} );

	it( 'hides channels that are unavailable on this device', () => {
		registerChannel( 'test-hidden', { isAvailable: () => false } );
		registerChannel( 'test-shown', { isAvailable: () => true } );
		const ids = availableChannels( [
			{ id: 'test-hidden' },
			{ id: 'test-shown' },
			{ id: 'unknown' },
		] ).map( ( c ) => c.id );
		expect( ids ).toEqual( [ 'test-shown', 'unknown' ] );
	} );

	it( 'shares behaviours page-wide, so every bundle sees them', () => {
		registerChannel( 'test-shared', { inline: true } );
		expect(
			globalThis.wcsscChannelBehaviours.get( 'test-shared' )
		).toEqual( { inline: true } );

		// Registered through another bundle's copy of the registry.
		globalThis.wcsscChannelBehaviours.set( 'test-other', {
			inline: false,
		} );
		expect( getChannelBehaviour( 'test-other' ) ).toEqual( {
			inline: false,
		} );
	} );

	it( 'merges behaviours registered in several steps', () => {
		registerChannel( 'test-merge', { inline: true } );
		registerChannel( 'test-merge', { onSelect: () => {} } );
		const behaviour = getChannelBehaviour( 'test-merge' );
		expect( behaviour.inline ).toBe( true );
		expect( typeof behaviour.onSelect ).toBe( 'function' );
	} );
} );

describe( 'channelUrl', () => {
	it( 'adds the channel as ?via=', () => {
		expect(
			channelUrl( 'https://shop.test/wcssc-cart/abc/', 'whatsapp' )
		).toBe( 'https://shop.test/wcssc-cart/abc/?via=whatsapp' );
	} );

	it( 'keeps other query arguments and replaces an old channel', () => {
		expect(
			channelUrl( 'https://shop.test/?wcssc-cart=abc&via=x', 'facebook' )
		).toBe( 'https://shop.test/?wcssc-cart=abc&via=facebook' );
	} );

	it( 'returns the URL unchanged when it cannot be parsed', () => {
		expect( channelUrl( 'not a url', 'x' ) ).toBe( 'not a url' );
		expect( channelUrl( '', 'x' ) ).toBe( '' );
	} );
} );
