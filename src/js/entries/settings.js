/**
 * WooCommerce > Settings > Share Cart > Advanced: default link preview image picker.
 */
import domReady from '@wordpress/dom-ready';

import { initPicker } from '../admin/og-image/picker';
import '../../scss/settings.scss';

domReady( () => {
	document.querySelectorAll( '.wcssc-og-image' ).forEach( initPicker );
} );
