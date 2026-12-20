/**
 * Shared start-up for every entry point.
 */
import { doAction } from '@wordpress/hooks';
import { setConfig } from './config';
import { ensureStore } from './data';
import { registerChannel } from './channels/registry';
import { registerDefaultChannels } from './channels/defaults';

/**
 * Sets the configuration, registers the store and the channel behaviours, and
 * exposes a tiny public API on window.wcssc.
 *
 * Then fires the wcssc.ready action (once per page) with that API, so add-on
 * scripts can register channels whether they run before or after this bundle:
 *
 *     const init = ( api ) => api.registerChannel( 'my-id', { ... } );
 *     if ( window.wcssc?.registerChannel ) {
 *         init( window.wcssc );
 *     } else {
 *         wp.hooks.addAction( 'wcssc.ready', 'my-plugin', init );
 *     }
 *
 * @param {Object} config Configuration from PHP.
 */
export function bootstrap( config ) {
	setConfig( config );
	ensureStore();
	registerDefaultChannels();

	window.wcssc = window.wcssc || {};
	window.wcssc.registerChannel =
		window.wcssc.registerChannel || registerChannel;

	if ( ! window.wcssc.ready ) {
		window.wcssc.ready = true;
		doAction( 'wcssc.ready', window.wcssc );
	}
}
