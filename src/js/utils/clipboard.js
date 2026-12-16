/**
 * Copies text, with a fallback for browsers without the async clipboard API
 * (or pages not served over HTTPS).
 *
 * @param {string} text Text.
 * @return {Promise<boolean>} Whether it worked.
 */
export async function copyText( text ) {
	try {
		if ( window.navigator.clipboard && window.isSecureContext ) {
			await window.navigator.clipboard.writeText( text );
			return true;
		}
	} catch {
		// Fall through to the legacy method.
	}

	// A modal <dialog> makes the rest of the page inert, so a field appended to
	// <body> cannot be selected while the share dialog is open. Put it inside the
	// open dialog instead, and give focus back afterwards.
	const dialogs = document.querySelectorAll( 'dialog[open]' );
	const parent = dialogs.length
		? dialogs[ dialogs.length - 1 ]
		: document.body;
	const doc = parent.ownerDocument;
	const previous = doc.activeElement;

	const field = doc.createElement( 'textarea' );
	field.value = text;
	field.setAttribute( 'readonly', '' );
	field.setAttribute( 'aria-hidden', 'true' );
	field.tabIndex = -1;
	field.style.position = 'fixed';
	field.style.top = '0';
	field.style.left = '0';
	field.style.opacity = '0';
	parent.appendChild( field );
	field.focus();
	field.select();

	let ok = false;
	try {
		ok = doc.execCommand( 'copy' );
	} catch {
		ok = false;
	}
	parent.removeChild( field );

	if ( previous && typeof previous.focus === 'function' ) {
		previous.focus();
	}

	return ok;
}
