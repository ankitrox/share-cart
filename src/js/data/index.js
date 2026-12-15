/**
 * The share dialog store.
 *
 * Both front-end bundles (classic mounts and the Cart block) include this file.
 * The store is registered once, under a name, so every button on the page drives
 * the same dialog.
 */
import { createReduxStore, register, select } from '@wordpress/data';
import reducer from './reducer';
import * as actions from './actions';
import * as selectors from './selectors';
import { STORE_NAME } from './constants';

export { STORE_NAME, STATUS, VIEW } from './constants';

export const store = createReduxStore( STORE_NAME, {
	reducer,
	actions,
	selectors,
} );

/**
 * Registers the store unless another bundle already did.
 */
export function ensureStore() {
	if ( window.wcsscStoreRegistered || select( STORE_NAME ) ) {
		window.wcsscStoreRegistered = true;
		return;
	}
	register( store );
	window.wcsscStoreRegistered = true;
}
