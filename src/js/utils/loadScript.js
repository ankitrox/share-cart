const pending = {};

/**
 * Loads an external script once.
 *
 * @param {string} src URL.
 * @return {Promise<void>} Resolves when loaded.
 */
export function loadScript( src ) {
	if ( ! pending[ src ] ) {
		pending[ src ] = new Promise( ( resolve, reject ) => {
			const script = document.createElement( 'script' );
			script.src = src;
			script.async = true;
			script.onload = () => resolve();
			script.onerror = () => {
				delete pending[ src ];
				reject( new Error( `Failed to load ${ src }` ) );
			};
			document.head.appendChild( script );
		} );
	}
	return pending[ src ];
}
