/**
 * wcssc/v2 endpoints.
 */
import { request } from './client';

export { ApiError } from './client';

/**
 * @typedef {Object} CartPayload
 * @property {number|null} id             Id (saved carts only).
 * @property {string}      token          Public token, the slug in the URL.
 * @property {string}      title          Title.
 * @property {string}      description    Notes.
 * @property {string}      url            Cart page URL.
 * @property {string}      load_url       URL that loads the cart.
 * @property {number}      item_count     Total quantity.
 * @property {number}      line_count     Number of lines.
 * @property {string|null} created        Creation date (ISO 8601).
 * @property {string}      [verification] Human verification token (captcha).
 */

/**
 * Creates (or returns) the share link of the current cart.
 *
 * @param {{captcha?: string, verification?: string}} [args]
 * @return {Promise<CartPayload>} Cart.
 */
export const createShareLink = ( args = {} ) =>
	request( 'share', { method: 'POST', data: args } );

/**
 * Emails a cart.
 *
 * @param {{cart: string, to: string, subject?: string, fields?: Object<string, string>, verification?: string}} args
 * @return {Promise<{success: boolean, message: string}>} Result.
 */
export const emailCart = ( args ) =>
	request( 'email', { method: 'POST', data: args } );

/**
 * Saved carts of the current user.
 *
 * @return {Promise<CartPayload[]>} Carts.
 */
export const listSavedCarts = () => request( 'carts' );

/**
 * Saves the current cart.
 *
 * @param {{title: string, description?: string}} args
 * @return {Promise<CartPayload>} Saved cart.
 */
export const saveCart = ( args ) =>
	request( 'carts', { method: 'POST', data: args } );

/**
 * Deletes a saved cart.
 *
 * @param {number} id Cart id.
 * @return {Promise<{deleted: boolean}>} Result.
 */
export const deleteSavedCart = ( id ) =>
	request( `carts/${ id }`, { method: 'DELETE' } );
