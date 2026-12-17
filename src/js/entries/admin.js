/**
 * Styles of WooCommerce > Share Cart and the cart edit screen. The admin screens
 * are server-rendered; the script only wires up the copy buttons.
 */
import '../../scss/admin.scss';
import { initCopyButtons } from '../admin/copyButtons';

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', () => initCopyButtons() );
} else {
	initCopyButtons();
}
