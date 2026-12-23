import { describe, it, expect } from 'vitest';
import {
	afterSelectors,
	confirmation,
	fetchOptions,
	readAction,
} from '../logic';

describe( 'readAction', () => {
	it( 'reads a close button, the default action', () => {
		expect( readAction( { wcsscPrompt: 'email-teaser' }, {} ) ).toEqual( {
			id: 'email-teaser',
			action: 'close',
			days: 0,
		} );
	} );

	it( 'reads a snooze with its days', () => {
		expect(
			readAction(
				{ wcsscPrompt: 'notice' },
				{ wcsscPromptAction: 'snooze', wcsscPromptDays: '30' }
			)
		).toEqual( { id: 'notice', action: 'snooze', days: 30 } );
	} );

	it( 'drops days for other actions', () => {
		expect(
			readAction(
				{ wcsscPrompt: 'notice' },
				{ wcsscPromptAction: 'forever', wcsscPromptDays: '30' }
			).days
		).toBe( 0 );
	} );

	it( 'rejects invalid ids, actions and days', () => {
		expect( readAction( {}, {} ) ).toBeNull();
		expect( readAction( { wcsscPrompt: 'Bad Id' }, {} ) ).toBeNull();
		expect(
			readAction( { wcsscPrompt: 'a' }, { wcsscPromptAction: 'delete' } )
		).toBeNull();
		expect(
			readAction( { wcsscPrompt: 'a' }, { wcsscPromptAction: 'snooze' } )
		).toBeNull();
		expect(
			readAction(
				{ wcsscPrompt: 'a' },
				{ wcsscPromptAction: 'snooze', wcsscPromptDays: '400' }
			)
		).toBeNull();
	} );
} );

describe( 'fetchOptions', () => {
	it( 'posts the action to the prompt route', () => {
		expect(
			fetchOptions( { id: 'notice', action: 'snooze', days: 30 } )
		).toEqual( {
			path: '/wcssc/v2/prompts/notice/dismiss',
			method: 'POST',
			data: { action: 'snooze', days: 30 },
		} );
		expect(
			fetchOptions( { id: 'notice', action: 'close', days: 0 } ).data
		).toEqual( { action: 'close' } );
	} );
} );

describe( 'confirmation', () => {
	it( 'says nothing when the prompt still shows', () => {
		expect( confirmation( { hidden: false } ) ).toEqual( { kind: 'none' } );
		expect( confirmation( null ) ).toEqual( { kind: 'none' } );
	} );

	it( 'distinguishes for good from until a date', () => {
		expect(
			confirmation( { hidden: true, permanent: true, expires_at: null } )
		).toEqual( { kind: 'forever' } );

		const result = confirmation( {
			hidden: true,
			permanent: false,
			expires_at: 1800000000,
		} );
		expect( result.kind ).toBe( 'until' );
		expect( result.until.getTime() ).toBe( 1800000000000 );
	} );
} );

describe( 'afterSelectors', () => {
	it( 'splits and trims, dropping empty parts', () => {
		expect(
			afterSelectors(
				'.wrap .page-title-action, .wrap .wp-heading-inline,'
			)
		).toEqual( [ '.wrap .page-title-action', '.wrap .wp-heading-inline' ] );
		expect( afterSelectors() ).toEqual( [] );
	} );
} );
