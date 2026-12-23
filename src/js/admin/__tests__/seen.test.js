import { describe, it, expect, vi } from 'vitest';
import apiFetch from '@wordpress/api-fetch';
import { isSeenKey, markSeen, seenRequest } from '../seen';

vi.mock( '@wordpress/api-fetch', () => ( { default: vi.fn() } ) );

describe( 'seen keys', () => {
	it( 'accepts the same keys as the server', () => {
		expect( isSeenKey( 'pro-tab' ) ).toBe( true );
		expect( isSeenKey( 'my_addon-reports' ) ).toBe( true );
		expect( isSeenKey( '' ) ).toBe( false );
		expect( isSeenKey( 'Pro Tab' ) ).toBe( false );
		expect( isSeenKey( 'a/b' ) ).toBe( false );
		expect( isSeenKey( 'x'.repeat( 65 ) ) ).toBe( false );
	} );

	it( 'posts to the seen route', () => {
		expect( seenRequest( 'pro-tab' ) ).toEqual( {
			path: '/wcssc/v2/seen/pro-tab',
			method: 'POST',
		} );
		expect( seenRequest( 'bad key' ) ).toBeNull();
	} );

	it( 'never throws and skips invalid keys', async () => {
		apiFetch.mockRejectedValueOnce( new Error( 'offline' ) );
		await expect( markSeen( 'pro-tab' ) ).resolves.toBeNull();

		apiFetch.mockClear();
		await expect( markSeen( 'bad key' ) ).resolves.toBeNull();
		expect( apiFetch ).not.toHaveBeenCalled();
	} );
} );
