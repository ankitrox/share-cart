/**
 * Pure helpers of the admin prompts script (no DOM, no WordPress globals), so
 * they run in unit tests.
 *
 * Markup contract, rendered by PHP:
 * <div data-wcssc-prompt="prompt-id" data-wcssc-prompt-confirm="1">
 *   <a href="(no-JS admin-post URL)" data-wcssc-prompt-action="snooze" data-wcssc-prompt-days="30">…</a>
 * </div>
 */

export const ACTIONS = [ 'close', 'snooze', 'forever', 'undo' ];

export const MAX_SNOOZE_DAYS = 365;

const ID_PATTERN = /^[a-z0-9_-]{1,64}$/;

/**
 * The request a prompt button stands for, or null if its attributes are invalid.
 *
 * @param {Object} promptData Dataset of the prompt element.
 * @param {Object} buttonData Dataset of the clicked button.
 * @return {{id: string, action: string, days: number}|null} Request.
 */
export function readAction( promptData = {}, buttonData = {} ) {
	const id = String( promptData.wcsscPrompt || '' );
	const action = String( buttonData.wcsscPromptAction || 'close' );
	const days = parseInt( buttonData.wcsscPromptDays || '0', 10 ) || 0;

	if ( ! ID_PATTERN.test( id ) || ! ACTIONS.includes( action ) ) {
		return null;
	}

	if ( action === 'snooze' && ( days < 1 || days > MAX_SNOOZE_DAYS ) ) {
		return null;
	}

	return { id, action, days: action === 'snooze' ? days : 0 };
}

/**
 * apiFetch options for a request.
 *
 * @param {{id: string, action: string, days: number}} request Request.
 * @return {Object} apiFetch options.
 */
export function fetchOptions( { id, action, days } ) {
	const data = { action };

	if ( action === 'snooze' ) {
		data.days = days;
	}

	return {
		path: `/wcssc/v2/prompts/${ encodeURIComponent( id ) }/dismiss`,
		method: 'POST',
		data,
	};
}

/**
 * Which confirmation to show after a response.
 *
 * @param {Object} response REST response: hidden, permanent, expires_at.
 * @return {{kind: 'none'|'forever'|'until', until?: Date}} Confirmation.
 */
export function confirmation( response ) {
	if ( ! response || ! response.hidden ) {
		return { kind: 'none' };
	}

	if ( response.permanent || ! response.expires_at ) {
		return { kind: 'forever' };
	}

	return { kind: 'until', until: new Date( response.expires_at * 1000 ) };
}

/**
 * Selectors of data-wcssc-prompt-after, in order (comma-separated).
 *
 * @param {string} value Attribute value.
 * @return {string[]} Selectors.
 */
export function afterSelectors( value = '' ) {
	return String( value )
		.split( ',' )
		.map( ( selector ) => selector.trim() )
		.filter( Boolean );
}
