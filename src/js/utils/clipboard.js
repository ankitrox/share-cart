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

	const field = document.createElement( 'textarea' );
	field.value = text;
	field.setAttribute( 'readonly', '' );
	field.style.position = 'fixed';
	field.style.opacity = '0';
	document.body.appendChild( field );
	field.select();

	let ok = false;
	try {
		ok = document.execCommand( 'copy' );
	} catch {
		ok = false;
	}
	document.body.removeChild( field );

	return ok;
}
