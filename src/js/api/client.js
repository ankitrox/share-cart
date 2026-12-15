/**
 * Minimal REST client for wcssc/v2.
 *
 * Uses fetch directly instead of `@wordpress/api-fetch`: core's api-fetch always
 * sends a wp_rest nonce, and for guests on a cached page that nonce goes stale and
 * every request would fail with 403. Here the nonce is only sent to logged-in users.
 */
import { __ } from '@wordpress/i18n';
import { getConfig } from '../config';

export class ApiError extends Error {
	/**
	 * @param {string} message Message safe to show.
	 * @param {string} code    Error code.
	 * @param {number} status  HTTP status.
	 */
	constructor( message, code = 'wcssc_error', status = 0 ) {
		super( message );
		this.code = code;
		this.status = status;
	}
}

/**
 * Performs a request.
 *
 * @param {string} path             Path relative to wcssc/v2/.
 * @param {Object} [options]
 * @param {string} [options.method] HTTP method.
 * @param {Object} [options.data]   JSON body.
 * @return {Promise<Object>} Parsed JSON.
 */
export async function request( path, { method = 'GET', data } = {} ) {
	const config = getConfig();
	const headers = { Accept: 'application/json' };

	if ( data !== undefined ) {
		headers[ 'Content-Type' ] = 'application/json';
	}
	if ( config.nonce ) {
		headers[ 'X-WP-Nonce' ] = config.nonce;
	}

	let response;
	try {
		response = await window.fetch( config.restUrl + path, {
			method,
			headers,
			credentials: 'same-origin',
			body: data !== undefined ? JSON.stringify( data ) : undefined,
		} );
	} catch {
		throw new ApiError(
			__(
				'Could not reach the store. Please check your connection.',
				'wcssc'
			),
			'wcssc_network'
		);
	}

	// WordPress refreshes the nonce for logged-in users.
	const refreshed = response.headers.get( 'X-WP-Nonce' );
	if ( refreshed && config.nonce ) {
		config.nonce = refreshed;
	}

	let body = null;
	try {
		body = await response.json();
	} catch {
		body = null;
	}

	if ( ! response.ok ) {
		throw new ApiError(
			( body && body.message ) ||
				__( 'Something went wrong. Please try again.', 'wcssc' ),
			( body && body.code ) || 'wcssc_error',
			response.status
		);
	}

	return body;
}
