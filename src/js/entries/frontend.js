/**
 * Classic placements (classic cart and checkout, mini cart, shortcode, block)
 * and My Account > Saved carts.
 *
 * PHP prints empty .wcssc-mount elements. WooCommerce replaces parts of the page
 * over AJAX (cart totals, mini cart, checkout review), so mount points are also
 * picked up when they are added later.
 */
import domReady from '@wordpress/dom-ready';
import { createRoot } from '@wordpress/element';
import { bootstrap } from '../bootstrap';
import ShareButton from '../components/ShareButton';
import SavedCarts from '../components/SavedCarts/SavedCarts';
import '../../scss/frontend.scss';

const MOUNT_SELECTOR = '.wcssc-mount, #wcssc-button-container';

function mountButtons( root = document ) {
	root.querySelectorAll( MOUNT_SELECTOR ).forEach( ( element ) => {
		if ( element.dataset.wcsscMounted ) {
			return;
		}
		element.dataset.wcsscMounted = '1';
		createRoot( element ).render(
			<ShareButton
				variant={ element.dataset.variant || 'button' }
				placement={ element.dataset.placement || 'legacy' }
			/>
		);
	} );
}

function mountSavedCarts() {
	const element = document.getElementById( 'saved-carts-table' );
	if ( element && ! element.dataset.wcsscMounted ) {
		element.dataset.wcsscMounted = '1';
		createRoot( element ).render( <SavedCarts /> );
	}
}

function observe() {
	let scheduled = false;
	const observer = new window.MutationObserver( () => {
		if ( scheduled ) {
			return;
		}
		scheduled = true;
		window.requestAnimationFrame( () => {
			scheduled = false;
			mountButtons();
		} );
	} );
	observer.observe( document.body, { childList: true, subtree: true } );
}

domReady( () => {
	bootstrap( window.wcsscSettings );
	mountButtons();
	mountSavedCarts();
	observe();
} );
