import { __ } from '@wordpress/i18n';
import * as api from '../api';
import { getConfig } from '../config';
import { STATUS, VIEW } from './constants';

/**
 * Opens the dialog and, unless a captcha must be solved first, requests the link.
 *
 * @param {string} placement Where the button was pressed.
 */
export const open =
	( placement = '' ) =>
	async ( { dispatch, select } ) => {
		const { captcha } = getConfig();
		const needsCaptcha =
			captcha.provider !== 'none' && ! select.getVerification();

		dispatch( { type: 'OPEN', placement, needsCaptcha } );

		if ( ! needsCaptcha ) {
			await dispatch.requestLink();
		}
	};

export const close = () => ( { type: 'CLOSE' } );

/**
 * Requests the share link.
 *
 * @param {string} captcha Captcha widget response, if any.
 */
export const requestLink =
	( captcha = '' ) =>
	async ( { dispatch, select } ) => {
		dispatch( { type: 'REQUEST_LINK' } );

		try {
			const cart = await api.createShareLink( {
				captcha,
				verification: select.getVerification(),
			} );
			// Ignore late answers when the dialog was closed meanwhile.
			if ( select.getStatus() === STATUS.CLOSED ) {
				return;
			}
			dispatch( { type: 'RECEIVE_LINK', cart } );
		} catch ( error ) {
			if ( select.getStatus() === STATUS.CLOSED ) {
				return;
			}
			dispatch( {
				type: 'LINK_ERROR',
				message: error.message,
				captcha: error.code === 'wcssc_captcha_failed',
			} );
		}
	};

export const setView = ( view ) => ( { type: 'SET_VIEW', view } );

/**
 * Shows a notice in the dialog.
 *
 * @param {'success'|'error'|'info'} type    Notice type.
 * @param {string}                   message Message.
 */
export const setNotice = ( type, message ) => ( {
	type: 'SET_NOTICE',
	notice: message ? { type, message } : null,
} );

export const clearNotice = () => ( { type: 'SET_NOTICE', notice: null } );

/**
 * Emails the current link.
 *
 * @param {{to: string, subject?: string, fields?: Object<string, string>}} form Form values; `fields` holds the extra fields (wcssc_email_fields).
 * @return {Promise<boolean>} Whether it was sent.
 */
export const sendEmail =
	( { to, subject = '', fields = {} } ) =>
	async ( { dispatch, select } ) => {
		const cart = select.getCart();
		if ( ! cart ) {
			return false;
		}

		dispatch( { type: 'SET_BUSY', busy: true } );
		try {
			const result = await api.emailCart( {
				cart: cart.token,
				to,
				subject,
				// Only when there are extra fields, so requests stay as before otherwise.
				...( Object.keys( fields ).length ? { fields } : {} ),
				verification: select.getVerification(),
			} );
			dispatch.setNotice(
				'success',
				result.message || __( 'Email sent.', 'wcssc' )
			);
			return true;
		} catch ( error ) {
			dispatch.setNotice( 'error', error.message );
			return false;
		} finally {
			dispatch( { type: 'SET_BUSY', busy: false } );
		}
	};

/**
 * Saves the current cart for the logged-in customer.
 *
 * @param {{title: string, description?: string}} fields Form fields.
 * @return {Promise<boolean>} Whether it was saved.
 */
export const saveCurrentCart =
	( { title, description = '' } ) =>
	async ( { dispatch } ) => {
		dispatch( { type: 'SET_BUSY', busy: true } );
		try {
			await api.saveCart( { title, description } );
			// Back to the share options; setView clears notices, so set it afterwards.
			dispatch.setView( VIEW.CHANNELS );
			dispatch.setNotice(
				'success',
				__( 'Your cart was saved. Find it under My Account.', 'wcssc' )
			);
			return true;
		} catch ( error ) {
			dispatch.setNotice( 'error', error.message );
			return false;
		} finally {
			dispatch( { type: 'SET_BUSY', busy: false } );
		}
	};
