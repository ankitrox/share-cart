import { describe, it, expect } from 'vitest';
import reducer, { initialState } from '../reducer';
import { STATUS, VIEW } from '../constants';

describe( 'share dialog reducer', () => {
	it( 'opens straight into loading without a captcha', () => {
		const state = reducer( initialState, {
			type: 'OPEN',
			placement: 'cart-block',
			needsCaptcha: false,
		} );
		expect( state.status ).toBe( STATUS.LOADING );
		expect( state.placement ).toBe( 'cart-block' );
	} );

	it( 'opens into the captcha step when needed', () => {
		expect(
			reducer( initialState, { type: 'OPEN', needsCaptcha: true } ).status
		).toBe( STATUS.VERIFYING );
	} );

	it( 'stores the link and the human verification token', () => {
		const cart = {
			url: 'https://example.test/wcssc-cart/abc/',
			token: 'abc',
			verification: 'v1',
		};
		const state = reducer(
			{ ...initialState, status: STATUS.LOADING },
			{ type: 'RECEIVE_LINK', cart }
		);
		expect( state.status ).toBe( STATUS.READY );
		expect( state.cart ).toBe( cart );
		expect( state.verification ).toBe( 'v1' );
	} );

	it( 'keeps the verification token across close and reopen', () => {
		const ready = {
			...initialState,
			status: STATUS.READY,
			verification: 'v1',
			cart: {},
		};
		const closed = reducer( ready, { type: 'CLOSE' } );
		expect( closed.status ).toBe( STATUS.CLOSED );
		expect( closed.cart ).toBeNull();
		expect(
			reducer( closed, { type: 'OPEN', needsCaptcha: false } )
				.verification
		).toBe( 'v1' );
	} );

	it( 'goes back to the captcha when it was rejected', () => {
		const state = reducer(
			{ ...initialState, status: STATUS.LOADING, verification: 'old' },
			{ type: 'LINK_ERROR', message: 'Nope', captcha: true }
		);
		expect( state.status ).toBe( STATUS.VERIFYING );
		expect( state.verification ).toBe( '' );
	} );

	it( 'only switches views when the link is ready', () => {
		expect(
			reducer(
				{ ...initialState, status: STATUS.LOADING },
				{ type: 'SET_VIEW', view: VIEW.EMAIL }
			).view
		).toBe( VIEW.CHANNELS );
		const state = reducer(
			{
				...initialState,
				status: STATUS.READY,
				notice: { type: 'error' },
			},
			{ type: 'SET_VIEW', view: VIEW.EMAIL }
		);
		expect( state.view ).toBe( VIEW.EMAIL );
		expect( state.notice ).toBeNull();
	} );

	it( 'does not mutate the previous state', () => {
		const before = Object.freeze( { ...initialState } );
		expect( () =>
			reducer( before, { type: 'OPEN', needsCaptcha: false } )
		).not.toThrow();
	} );
} );
