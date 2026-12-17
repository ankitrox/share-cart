/**
 * Copy buttons rendered by PHP:
 * <button data-wcssc-copy="field-id" data-wcssc-copied="Copied">Copy</button>
 */
import { copyText } from '../utils/clipboard';

const RESET_AFTER = 2000;

/**
 * Wires up every copy button inside a root element.
 *
 * @param {Document|Element} root Root element.
 * @return {number} Number of buttons wired up.
 */
export function initCopyButtons( root = document ) {
	const buttons = root.querySelectorAll( '[data-wcssc-copy]' );

	buttons.forEach( ( button ) => {
		if ( button.dataset.wcsscCopyReady ) {
			return;
		}
		button.dataset.wcsscCopyReady = '1';

		const label = button.textContent;

		button.addEventListener( 'click', async () => {
			const field = button.ownerDocument.getElementById(
				button.dataset.wcsscCopy
			);

			if ( ! field ) {
				return;
			}

			const ok = await copyText( field.value );

			if ( ! ok ) {
				// Let the user copy it by hand.
				field.focus();
				field.select();
				return;
			}

			button.textContent = button.dataset.wcsscCopied || label;
			button.ownerDocument.defaultView.setTimeout( () => {
				button.textContent = label;
			}, RESET_AFTER );
		} );
	} );

	return buttons.length;
}
