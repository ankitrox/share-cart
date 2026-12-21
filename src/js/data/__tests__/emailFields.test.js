import { describe, it, expect, afterEach } from 'vitest';
import { addFilter, removeAllFilters } from '@wordpress/hooks';

import {
	emailFields,
	emptyValues,
	fieldError,
	trimmedValues,
} from '../emailFields';

const MESSAGE = {
	id: 'message',
	label: 'Message',
	type: 'textarea',
	required: false,
	maxLength: 10,
};

describe( 'email form fields', () => {
	afterEach( () => removeAllFilters( 'wcssc.emailForm.fields' ) );

	it( 'is empty without configured fields', () => {
		expect( emailFields( undefined ) ).toEqual( [] );
		expect( emailFields( 'nope' ) ).toEqual( [] );
	} );

	it( 'normalises fields and drops invalid ids', () => {
		const fields = emailFields( [
			MESSAGE,
			{ id: 'Bad Id', label: 'X' },
			{ id: 'name', type: 'select' },
			null,
		] );

		expect( fields.map( ( field ) => field.id ) ).toEqual( [
			'message',
			'name',
		] );
		expect( fields[ 1 ] ).toMatchObject( {
			label: 'name',
			type: 'text',
			required: false,
			maxLength: 200,
		} );
	} );

	it( 'lets scripts filter the fields', () => {
		addFilter( 'wcssc.emailForm.fields', 'test', ( fields ) => [
			...fields,
			{ id: 'extra', label: 'Extra' },
		] );

		expect(
			emailFields( [ MESSAGE ] ).map( ( field ) => field.id )
		).toEqual( [ 'message', 'extra' ] );
	} );

	it( 'checks required fields and lengths', () => {
		const fields = emailFields( [
			MESSAGE,
			{ id: 'name', label: 'Name', required: true },
		] );

		expect( fieldError( fields, { message: '', name: '  ' } ) ).toBe(
			'Name is required.'
		);
		expect(
			fieldError( fields, { message: 'x'.repeat( 11 ), name: 'A' } )
		).toBe( 'Message can be at most 10 characters long.' );
		expect( fieldError( fields, { message: 'Hi', name: 'A' } ) ).toBe( '' );
	} );

	it( 'builds empty and trimmed values', () => {
		const fields = emailFields( [ MESSAGE ] );

		expect( emptyValues( fields ) ).toEqual( { message: '' } );
		expect(
			trimmedValues( fields, { message: '  Hi ', other: 'x' } )
		).toEqual( { message: 'Hi' } );
	} );
} );
