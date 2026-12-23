/**
 * "New" markers that go away once the user has seen something. The server
 * renders the dot (Admin\Seen\NewBadge) while the user has not seen a key;
 * elements with data-wcssc-mark-seen="key" record it when clicked, for parts of a
 * screen that open without a page load (a popover, a panel), and hide the dot
 * inside them straight away.
 */
import apiFetch from '@wordpress/api-fetch';

const KEY_PATTERN = /^[a-z0-9_-]{1,64}$/;

/**
 * Whether a string is a valid seen key.
 *
 * @param {string} key Candidate.
 * @return {boolean} Valid.
 */
export function isSeenKey( key ) {
	return KEY_PATTERN.test( String( key || '' ) );
}

/**
 * apiFetch options to record a key.
 *
 * @param {string} key Seen key.
 * @return {Object|null} Options, null for an invalid key.
 */
export function seenRequest( key ) {
	return isSeenKey( key )
		? {
				path: `/wcssc/v2/seen/${ encodeURIComponent( key ) }`,
				method: 'POST',
			}
		: null;
}

/**
 * Records that the current user has seen a key.
 *
 * @param {string} key Seen key.
 * @return {Promise<Object|null>} Response, or null.
 */
export async function markSeen( key ) {
	const request = seenRequest( key );

	if ( ! request ) {
		return null;
	}

	try {
		return await apiFetch( request );
	} catch {
		return null;
	}
}

/**
 * Marks keys as seen on click, once per document.
 *
 * @param {Document} doc Document.
 * @return {boolean} Whether the listener was added.
 */
export function initSeenMarkers( doc = document ) {
	const root = doc.documentElement;

	if ( root.dataset.wcsscSeenReady ) {
		return false;
	}
	root.dataset.wcsscSeenReady = '1';

	doc.addEventListener( 'click', ( event ) => {
		const element = event.target.closest?.( '[data-wcssc-mark-seen]' );
		const key = element?.dataset.wcsscMarkSeen;

		if ( ! isSeenKey( key ) ) {
			return;
		}

		element
			.querySelectorAll( '.wcssc-new-badge' )
			.forEach( ( badge ) => badge.remove() );
		delete element.dataset.wcsscMarkSeen;
		markSeen( key );
	} );

	return true;
}
