/**
 * Shared start-up for every entry point.
 */
import { setConfig } from './config';
import { ensureStore } from './data';
import { registerChannel } from './channels/registry';
import { registerDefaultChannels } from './channels/defaults';

/**
 * Sets the configuration, registers the store and the channel behaviours, and
 * exposes a tiny public API on window.wcssc.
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
}
