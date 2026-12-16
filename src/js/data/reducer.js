import { STATUS, VIEW } from './constants';

export const initialState = {
	status: STATUS.CLOSED,
	view: VIEW.CHANNELS,
	placement: '',
	cart: null,
	verification: '',
	error: null,
	notice: null,
	busy: false,
};

/**
 * Dialog reducer. Pure: no lodash, no mutation.
 *
 * @param {typeof initialState} state  State.
 * @param {Object}              action Action.
 * @return {typeof initialState} New state.
 */
export default function reducer( state = initialState, action ) {
	switch ( action.type ) {
		case 'OPEN':
			return {
				...initialState,
				status: action.needsCaptcha ? STATUS.VERIFYING : STATUS.LOADING,
				placement: action.placement || '',
				verification: state.verification,
			};
		case 'CLOSE':
			return { ...initialState, verification: state.verification };
		case 'REQUEST_LINK':
			return {
				...state,
				status: STATUS.LOADING,
				error: null,
				notice: null,
			};
		case 'RECEIVE_LINK':
			return {
				...state,
				status: STATUS.READY,
				view: VIEW.CHANNELS,
				cart: action.cart,
				verification: action.cart.verification || state.verification,
				error: null,
			};
		case 'LINK_ERROR':
			return {
				...state,
				status: action.captcha ? STATUS.VERIFYING : STATUS.ERROR,
				error: action.message,
				verification: action.captcha ? '' : state.verification,
			};
		case 'SET_VIEW':
			return state.status === STATUS.READY
				? { ...state, view: action.view, notice: null }
				: state;
		case 'SET_NOTICE':
			return { ...state, notice: action.notice };
		case 'SET_BUSY':
			return { ...state, busy: action.busy };
		default:
			return state;
	}
}
