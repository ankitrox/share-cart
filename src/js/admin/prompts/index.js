/**
 * Admin prompt buttons: a click hides the prompt and stores the choice through
 * the REST API instead of following the no-JS link. Prompts marked
 * data-wcssc-prompt-confirm get a status line with Undo, which stays until the
 * page is left so that keyboard and screen reader users can reach it.
 */
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';
import {
	afterSelectors,
	confirmation,
	fetchOptions,
	readAction,
} from './logic';

/**
 * Listens for clicks on prompt buttons, once per document.
 *
 * @param {Document} doc Document.
 * @return {boolean} Whether the listener was added.
 */
export function initPrompts( doc = document ) {
	const root = doc.documentElement;

	if ( root.dataset.wcsscPromptsReady ) {
		return false;
	}
	root.dataset.wcsscPromptsReady = '1';

	movePrompts( doc );

	doc.addEventListener( 'click', ( event ) => {
		const button = event.target.closest?.( '[data-wcssc-prompt-action]' );
		const prompt = button?.closest( '[data-wcssc-prompt]' );

		if ( ! prompt ) {
			return;
		}

		const request = readAction( prompt.dataset, button.dataset );

		if ( ! request ) {
			return;
		}

		event.preventDefault();
		dismiss( prompt, button, request );
	} );

	return true;
}

/**
 * Moves prompts that ask for it (data-wcssc-prompt-after) after another element,
 * e.g. next to the page title. Selectors are tried in order; the last match of
 * the first selector that matches wins.
 *
 * @param {Document} doc Document.
 */
function movePrompts( doc ) {
	doc.querySelectorAll( '[data-wcssc-prompt-after]' ).forEach( ( prompt ) => {
		for ( const selector of afterSelectors(
			prompt.dataset.wcsscPromptAfter
		) ) {
			let matches;
			try {
				matches = doc.querySelectorAll( selector );
			} catch {
				continue;
			}
			if ( matches.length ) {
				matches[ matches.length - 1 ].after( prompt );
				return;
			}
		}
	} );
}

/**
 * Hides the prompt, then stores the choice. If the request fails, the prompt
 * comes back and the no-JS link takes over.
 *
 * @param {HTMLElement} prompt  Prompt element.
 * @param {HTMLElement} button  Clicked button.
 * @param {Object}      request Request.
 */
async function dismiss( prompt, button, request ) {
	prompt.hidden = true;

	let response;
	try {
		response = await apiFetch( fetchOptions( request ) );
	} catch {
		prompt.hidden = false;
		if ( button.href ) {
			prompt.ownerDocument.defaultView.location.assign( button.href );
		}
		return;
	}

	if ( 'wcsscPromptConfirm' in prompt.dataset ) {
		showStatus( prompt, request.id, confirmation( response ) );
	}
}

/**
 * Status line after the prompt, with Undo.
 *
 * @param {HTMLElement} prompt  Prompt element.
 * @param {string}      id      Prompt id.
 * @param {Object}      confirm Result of confirmation().
 */
function showStatus( prompt, id, confirm ) {
	if ( confirm.kind === 'none' ) {
		return;
	}

	const doc = prompt.ownerDocument;
	const lang = doc.documentElement.lang || undefined;
	const status = doc.createElement( 'div' );
	const text = doc.createElement( 'span' );
	const undo = doc.createElement( 'button' );

	status.className = 'wcssc-prompt-status';
	status.setAttribute( 'role', 'status' );
	status.tabIndex = -1;

	text.textContent =
		confirm.kind === 'forever'
			? __( 'Got it. You won’t see this again.', 'wcssc' )
			: sprintf(
					/* translators: %s: date */
					__( 'Got it. We’ll show this again after %s.', 'wcssc' ),
					confirm.until.toLocaleDateString( lang, {
						dateStyle: 'long',
					} )
				);

	undo.type = 'button';
	undo.className = 'button-link wcssc-prompt-status__undo';
	undo.textContent = __( 'Undo', 'wcssc' );

	status.append( text, ' ', undo );
	prompt.after( status );
	status.focus();

	undo.addEventListener( 'click', async () => {
		status.remove();
		prompt.hidden = false;
		prompt.querySelector( 'a, button' )?.focus();

		try {
			await apiFetch( fetchOptions( { id, action: 'undo', days: 0 } ) );
		} catch {
			// The prompt shows again on this page either way.
		}
	} );
}
