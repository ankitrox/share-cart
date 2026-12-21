/**
 * Front-end configuration.
 *
 * PHP prints it as window.wcsscSettings (classic placements) and passes it to the
 * Cart/Checkout blocks as wcSettings.wcssc_data. Both have the same shape.
 */

/**
 * @typedef {Object} ChannelConfig
 * @property {string} id    Channel id, e.g. "facebook", "email".
 * @property {string} label Human label.
 * @property {string} type  "url" opens a share URL, "action" is handled in the dialog.
 * @property {string} [url] URL template with {url} and {text} placeholders.
 */

/**
 * @typedef {Object} Config
 * @property {string}                              restUrl     Base URL of wcssc/v2, ending with a slash.
 * @property {string}                              nonce       wp_rest nonce for logged-in users, empty for guests.
 * @property {boolean}                             isLoggedIn  Whether the visitor is logged in.
 * @property {string}                              buttonText  Share button label.
 * @property {string}                              shareText   Text used by social channels.
 * @property {ChannelConfig[]}                     channels    Enabled channels.
 * @property {{provider: string, siteKey: string}} captcha     Captcha settings.
 * @property {{cartName: string}}                  labels      Labels from the settings.
 * @property {{savedCarts: string}}                urls        Useful URLs.
 * @property {Array<Object>}                       emailFields Extra fields of the Email form (wcssc_email_fields).
 */

const DEFAULTS = {
	restUrl: '/wp-json/wcssc/v2/',
	nonce: '',
	isLoggedIn: false,
	buttonText: 'Share cart',
	shareText: '',
	channels: [],
	captcha: { provider: 'none', siteKey: '' },
	labels: { cartName: 'Cart name' },
	urls: { savedCarts: '' },
	emailFields: [],
};

let current = null;

/**
 * Sets the configuration (called once by each entry point).
 *
 * @param {Partial<Config>} config Configuration.
 * @return {Config} Merged configuration.
 */
export function setConfig( config ) {
	current = { ...DEFAULTS, ...( config || {} ) };
	return current;
}

/**
 * Returns the configuration.
 *
 * @return {Config} Configuration.
 */
export function getConfig() {
	if ( ! current ) {
		setConfig( typeof window !== 'undefined' ? window.wcsscSettings : {} );
	}
	return current;
}
